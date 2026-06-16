<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$pdo = getDB();
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'list':
        $search = $_GET['search'] ?? '';
        $sql = "SELECT r.*, o.order_number, o.customer_name, o.total_amount, o.payment_method FROM receipts r JOIN orders o ON r.order_id = o.id";
        $params = [];

        if ($search) {
            $sql .= " WHERE r.receipt_number LIKE ? OR o.order_number LIKE ? OR o.customer_name LIKE ?";
            $params[] = "%$search%";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }
        $sql .= " ORDER BY r.generated_at DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        echo json_encode($stmt->fetchAll());
        break;

    case 'get':
        $id = $_GET['id'] ?? 0;
        $stmt = $pdo->prepare("SELECT r.*, o.order_number, o.customer_name, o.total_amount, o.payment_method, o.waiter_id, u.full_name as waiter_name FROM receipts r JOIN orders o ON r.order_id = o.id LEFT JOIN users u ON o.waiter_id = u.id WHERE r.id = ?");
        $stmt->execute([$id]);
        $receipt = $stmt->fetch();

        if ($receipt) {
            $stmt = $pdo->prepare("SELECT oi.*, p.name as product_name FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
            $stmt->execute([$receipt['order_id']]);
            $receipt['items'] = $stmt->fetchAll();
        }

        echo json_encode($receipt);
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
