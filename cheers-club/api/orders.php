<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/auth.php';

$action = $_GET['action'] ?? '';
$input = json_decode(file_get_contents('php://input'), true);
$pdo = getDB();

switch ($action) {
    case 'create':
        $customerName = $input['customer_name'] ?? '';
        $items = $input['items'] ?? [];
        $notes = $input['notes'] ?? '';

        if (!$customerName || empty($items)) {
            echo json_encode(['success' => false, 'message' => 'Customer name and items required']);
            exit;
        }

        $result = createOrder($customerName, $items, $notes);
        echo json_encode($result);
        break;

    case 'claim':
        requireLogin();
        $orderId = $input['order_id'] ?? 0;
        $waiterId = $_SESSION['user_id'];

        $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND status = 'Pending'");
        $stmt->execute([$orderId]);
        $order = $stmt->fetch();

        if (!$order) {
            echo json_encode(['success' => false, 'message' => 'Order not available']);
            exit;
        }

        $stmt = $pdo->prepare("UPDATE orders SET status = 'Claimed by Waiter', waiter_id = ? WHERE id = ?");
        $stmt->execute([$waiterId, $orderId]);

        // Notify counter attendants
        $stmt = $pdo->query("SELECT id FROM users WHERE role = 'counter'");
        while ($user = $stmt->fetch()) {
            addNotification("Order #{$order['order_number']} Claimed", "Order #{$order['order_number']} has been claimed by {$_SESSION['user_name']} and is ready for preparation.", $user['id']);
        }
        addNotification("Order #{$order['order_number']} Claimed", "You claimed order #{$order['order_number']}.", $waiterId);

        echo json_encode(['success' => true, 'message' => 'Order claimed successfully']);
        break;

    case 'update_status':
        requireLogin();
        $orderId = $input['order_id'] ?? 0;
        $newStatus = $input['status'] ?? '';

        $validStatuses = ['Claimed by Waiter', 'Preparing', 'Ready for Pickup', 'Picked Up', 'Delivered', 'Cancelled'];
        if (!in_array($newStatus, $validStatuses)) {
            echo json_encode(['success' => false, 'message' => 'Invalid status']);
            exit;
        }

        $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
        $stmt->execute([$orderId]);
        $order = $stmt->fetch();

        if (!$order) {
            echo json_encode(['success' => false, 'message' => 'Order not found']);
            exit;
        }

        $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $stmt->execute([$newStatus, $orderId]);

        // Handle notifications based on status
        switch ($newStatus) {
            case 'Preparing':
                $stmt = $pdo->query("SELECT id FROM users WHERE role IN ('admin')");
                while ($user = $stmt->fetch()) {
                    addNotification("Order #{$order['order_number']} Preparing", "Order #{$order['order_number']} is now being prepared.", $user['id']);
                }
                break;
            case 'Ready for Pickup':
                if ($order['waiter_id']) {
                    addNotification("Order #{$order['order_number']} Ready", "Order #{$order['order_number']} is ready for pickup!", $order['waiter_id']);
                }
                break;
            case 'Picked Up':
                // Counter can see it's been picked up
                break;
            case 'Cancelled':
                $stmt = $pdo->query("SELECT id FROM users WHERE role IN ('admin')");
                while ($user = $stmt->fetch()) {
                    addNotification("Order #{$order['order_number']} Cancelled", "Order #{$order['order_number']} has been cancelled.", $user['id']);
                }
                break;
        }

        echo json_encode(['success' => true, 'message' => "Order status updated to {$newStatus}"]);
        break;

    case 'list':
        requireLogin();
        $status = $_GET['status'] ?? '';
        $role = $_SESSION['user_role'];
        $userId = $_SESSION['user_id'];

        $sql = "SELECT o.*, u.full_name as waiter_name FROM orders o LEFT JOIN users u ON o.waiter_id = u.id";
        $conditions = [];
        $params = [];

        if ($status) {
            $conditions[] = "o.status = ?";
            $params[] = $status;
        }

        if ($role === 'waiter') {
            if ($status === 'pending') {
                $conditions[] = "o.status = 'Pending'";
            } else {
                $conditions[] = "o.waiter_id = ?";
                $params[] = $userId;
            }
        } elseif ($role === 'counter') {
            if (!$status) {
                $conditions[] = "o.status IN ('Claimed by Waiter', 'Preparing', 'Ready for Pickup')";
            }
        }

        if ($conditions) {
            $sql .= " WHERE " . implode(" AND ", $conditions);
        }
        $sql .= " ORDER BY o.created_at DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        echo json_encode($stmt->fetchAll());
        break;

    case 'get':
        requireLogin();
        $orderId = $_GET['id'] ?? 0;
        $stmt = $pdo->prepare("SELECT o.*, u.full_name as waiter_name FROM orders o LEFT JOIN users u ON o.waiter_id = u.id WHERE o.id = ?");
        $stmt->execute([$orderId]);
        $order = $stmt->fetch();

        if ($order) {
            $stmt = $pdo->prepare("SELECT oi.*, p.name as product_name, p.category FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
            $stmt->execute([$orderId]);
            $order['items'] = $stmt->fetchAll();
        }

        echo json_encode($order);
        break;

    case 'get_available':
        requireLogin();
        $stmt = $pdo->query("SELECT o.* FROM orders o WHERE o.status = 'Pending' ORDER BY o.created_at DESC");
        echo json_encode($stmt->fetchAll());
        break;

    case 'get_assigned':
        requireLogin();
        $userId = $_SESSION['user_id'];
        $stmt = $pdo->prepare("SELECT o.*, u.full_name as waiter_name FROM orders o LEFT JOIN users u ON o.waiter_id = u.id WHERE o.waiter_id = ? AND o.status NOT IN ('Delivered', 'Cancelled') ORDER BY o.created_at DESC");
        $stmt->execute([$userId]);
        echo json_encode($stmt->fetchAll());
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
