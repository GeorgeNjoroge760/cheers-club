<?php
require_once __DIR__ . '/../config/database.php';

function generateOrderNumber() {
    $pdo = getDB();
    $prefix = 'ORD-';
    $date = date('Ymd');
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM orders WHERE DATE(created_at) = CURDATE()");
    $row = $stmt->fetch();
    $count = $row['count'] + 1;
    return $prefix . $date . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
}

function generateReceiptNumber() {
    $pdo = getDB();
    $prefix = 'RCT-';
    $date = date('Ymd');
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM receipts WHERE DATE(generated_at) = CURDATE()");
    $row = $stmt->fetch();
    $count = $row['count'] + 1;
    return $prefix . $date . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
}

function generateSaleNumber() {
    $pdo = getDB();
    $prefix = 'SAL-';
    $date = date('Ymd');
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM sales WHERE DATE(sale_date) = CURDATE()");
    $row = $stmt->fetch();
    $count = $row['count'] + 1;
    return $prefix . $date . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
}

function logInventoryChange($productId, $previousStock, $newStock, $changeType, $userId = null, $notes = null) {
    $pdo = getDB();
    $quantityChanged = abs($newStock - $previousStock);
    $stmt = $pdo->prepare("INSERT INTO inventory_logs (product_id, previous_stock, new_stock, quantity_changed, change_type, user_id, notes) VALUES (?, ?, ?, ?, ?, ?, ?)");
    return $stmt->execute([$productId, $previousStock, $newStock, $quantityChanged, $changeType, $userId, $notes]);
}

function deductStock($productId, $quantity, $userId = null) {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT stock_quantity FROM products WHERE id = ?");
    $stmt->execute([$productId]);
    $product = $stmt->fetch();

    if ($product && $product['stock_quantity'] >= $quantity) {
        $previousStock = $product['stock_quantity'];
        $newStock = $previousStock - $quantity;
        $updateStmt = $pdo->prepare("UPDATE products SET stock_quantity = ? WHERE id = ?");
        $updateStmt->execute([$newStock, $productId]);
        logInventoryChange($productId, $previousStock, $newStock, 'outgoing', $userId, 'Order delivery stock deduction');
        return true;
    }
    return false;
}

function checkLowStock() {
    $pdo = getDB();
    $stmt = $pdo->query("SELECT * FROM products WHERE stock_quantity <= minimum_stock");
    return $stmt->fetchAll();
}

function getLowStockAlerts() {
    $products = checkLowStock();
    $alerts = [];
    foreach ($products as $product) {
        $alerts[] = [
            'product' => $product['name'],
            'stock' => $product['stock_quantity'],
            'minimum' => $product['minimum_stock'],
            'message' => "Only {$product['stock_quantity']} {$product['name']} remaining."
        ];
    }
    return $alerts;
}

function createOrder($customerName, $items, $notes = '') {
    $pdo = getDB();
    try {
        $pdo->beginTransaction();

        $orderNumber = generateOrderNumber();
        $totalAmount = 0;

        foreach ($items as $item) {
            $stmt = $pdo->prepare("SELECT price FROM products WHERE id = ?");
            $stmt->execute([$item['product_id']]);
            $product = $stmt->fetch();
            if ($product) {
                $totalAmount += $product['price'] * $item['quantity'];
            }
        }

        $stmt = $pdo->prepare("INSERT INTO orders (order_number, customer_name, status, total_amount, notes) VALUES (?, ?, 'Pending', ?, ?)");
        $stmt->execute([$orderNumber, $customerName, $totalAmount, $notes]);
        $orderId = $pdo->lastInsertId();

        foreach ($items as $item) {
            $stmt = $pdo->prepare("SELECT price FROM products WHERE id = ?");
            $stmt->execute([$item['product_id']]);
            $product = $stmt->fetch();
            if ($product) {
                $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)");
                $stmt->execute([$orderId, $item['product_id'], $item['quantity'], $product['price']]);
            }
        }

        // Notify all waiters and counter attendants
        $stmt = $pdo->query("SELECT id FROM users WHERE role IN ('waiter','counter')");
        $users = $stmt->fetchAll();
        foreach ($users as $user) {
            addNotification(
                "New Order #{$orderNumber}",
                "New order from {$customerName} - KES " . number_format($totalAmount, 2),
                $user['id']
            );
        }

        $pdo->commit();
        return ['success' => true, 'order_number' => $orderNumber, 'order_id' => $orderId];
    } catch (Exception $e) {
        $pdo->rollBack();
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

function confirmDelivery($orderId, $paymentMethod, $userId, $transactionRef = null) {
    $pdo = getDB();
    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
        $stmt->execute([$orderId]);
        $order = $stmt->fetch();

        if (!$order || $order['status'] !== 'Ready for Pickup') {
            throw new Exception("Order cannot be delivered in current status.");
        }

        // Update order status
        $stmt = $pdo->prepare("UPDATE orders SET status = 'Delivered', payment_method = ? WHERE id = ?");
        $stmt->execute([$paymentMethod, $orderId]);

        // Deduct stock for each item
        $stmt = $pdo->prepare("SELECT oi.*, p.stock_quantity FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
        $stmt->execute([$orderId]);
        $items = $stmt->fetchAll();

        foreach ($items as $item) {
            $previousStock = $item['stock_quantity'];
            $newStock = $previousStock - $item['quantity'];

            $updateStmt = $pdo->prepare("UPDATE products SET stock_quantity = ? WHERE id = ?");
            $updateStmt->execute([$newStock, $item['product_id']]);

            logInventoryChange($item['product_id'], $previousStock, $newStock, 'outgoing', $userId, "Order #{$order['order_number']} delivery");
        }

        // Generate receipt
        $receiptNumber = generateReceiptNumber();
        $stmt = $pdo->prepare("INSERT INTO receipts (receipt_number, order_id, total_amount) VALUES (?, ?, ?)");
        $stmt->execute([$receiptNumber, $orderId, $order['total_amount']]);

        // Record payment
        $stmt = $pdo->prepare("INSERT INTO payments (order_id, payment_method, amount, transaction_reference) VALUES (?, ?, ?, ?)");
        $stmt->execute([$orderId, $paymentMethod, $order['total_amount'], $transactionRef]);

        // Record sale
        $saleNumber = generateSaleNumber();
        $stmt = $pdo->prepare("INSERT INTO sales (sale_number, order_id, total_amount, payment_method) VALUES (?, ?, ?, ?)");
        $stmt->execute([$saleNumber, $orderId, $order['total_amount'], $paymentMethod]);

        // Notify waiter
        if ($order['waiter_id']) {
            addNotification(
                "Order Delivered #{$order['order_number']}",
                "Order #{$order['order_number']} has been delivered and receipt #{$receiptNumber} generated.",
                $order['waiter_id']
            );
        }

        // Check low stock alerts
        $lowStock = checkLowStock();
        foreach ($lowStock as $product) {
            $stmt = $pdo->query("SELECT id FROM users WHERE role = 'admin'");
            $admins = $stmt->fetchAll();
            foreach ($admins as $admin) {
                addNotification(
                    "Low Stock Alert: {$product['name']}",
                    "Only {$product['stock_quantity']} {$product['name']} remaining. Minimum stock is {$product['minimum_stock']}.",
                    $admin['id']
                );
            }
        }

        $pdo->commit();
        return ['success' => true, 'receipt_number' => $receiptNumber, 'sale_number' => $saleNumber];
    } catch (Exception $e) {
        $pdo->rollBack();
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

function getDashboardStats($role, $userId = null) {
    $pdo = getDB();
    $stats = [];

    switch ($role) {
        case 'admin':
            $stats['total_products'] = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
            $stats['total_orders'] = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
            $stats['pending_orders'] = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'Pending'")->fetchColumn();
            $stats['delivered_today'] = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'Delivered' AND DATE(created_at) = CURDATE()")->fetchColumn();
            $stats['revenue_today'] = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status = 'Delivered' AND DATE(created_at) = CURDATE()")->fetchColumn();
            $stats['total_revenue'] = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status = 'Delivered'")->fetchColumn();
            $stats['total_waiters'] = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'waiter'")->fetchColumn();
            $stats['low_stock_count'] = $pdo->query("SELECT COUNT(*) FROM products WHERE stock_quantity <= minimum_stock")->fetchColumn();
            break;

        case 'waiter':
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE waiter_id = ?");
            $stmt->execute([$userId]);
            $stats['total_claimed'] = $stmt->fetchColumn();

            $stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE waiter_id = ? AND status = 'Delivered'");
            $stmt->execute([$userId]);
            $stats['total_delivered'] = $stmt->fetchColumn();

            $stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE waiter_id = ? AND status = 'Claimed by Waiter'");
            $stmt->execute([$userId]);
            $stats['active_orders'] = $stmt->fetchColumn();

            $stmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE waiter_id = ? AND status = 'Delivered'");
            $stmt->execute([$userId]);
            $stats['total_sales'] = $stmt->fetchColumn();

            // Available orders for claiming
            $stats['available_orders'] = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'Pending'")->fetchColumn();
            break;

        case 'counter':
            $stats['pending_orders'] = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'Claimed by Waiter'")->fetchColumn();
            $stats['preparing'] = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'Preparing'")->fetchColumn();
            $stats['ready_pickup'] = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'Ready for Pickup'")->fetchColumn();
            $stats['delivered_today'] = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'Delivered' AND DATE(created_at) = CURDATE()")->fetchColumn();
            break;
    }

    return $stats;
}

function getSalesChartData($period = 'daily') {
    $pdo = getDB();
    $data = [];

    switch ($period) {
        case 'daily':
            $result = $pdo->query("SELECT DATE(created_at) as date, COUNT(*) as orders, COALESCE(SUM(total_amount), 0) as revenue FROM orders WHERE status = 'Delivered' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) GROUP BY DATE(created_at) ORDER BY date");
            while ($row = $result->fetch()) {
                $data[] = $row;
            }
            break;
        case 'monthly':
            $result = $pdo->query("SELECT DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as orders, COALESCE(SUM(total_amount), 0) as revenue FROM orders WHERE status = 'Delivered' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH) GROUP BY DATE_FORMAT(created_at, '%Y-%m') ORDER BY month");
            while ($row = $result->fetch()) {
                $data[] = $row;
            }
            break;
    }

    return $data;
}

function getBestSellingProducts($limit = 10) {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT p.id, p.name, p.category, SUM(oi.quantity) as total_sold, SUM(oi.quantity * oi.unit_price) as total_revenue FROM order_items oi JOIN products p ON oi.product_id = p.id JOIN orders o ON oi.order_id = o.id WHERE o.status = 'Delivered' GROUP BY p.id ORDER BY total_sold DESC LIMIT ?");
    $stmt->execute([$limit]);
    return $stmt->fetchAll();
}

function getWaiterPerformance() {
    $pdo = getDB();
    $stmt = $pdo->query("SELECT u.id, u.full_name, COUNT(o.id) as orders_delivered, COALESCE(SUM(o.total_amount), 0) as total_sales, COALESCE(AVG(TIMESTAMPDIFF(MINUTE, o.created_at, o.updated_at)), 0) as avg_delivery_minutes FROM users u LEFT JOIN orders o ON u.id = o.waiter_id AND o.status = 'Delivered' WHERE u.role = 'waiter' GROUP BY u.id");
    return $stmt->fetchAll();
}
