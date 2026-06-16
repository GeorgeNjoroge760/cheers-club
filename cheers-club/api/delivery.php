<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$action = $_GET['action'] ?? '';
$input = json_decode(file_get_contents('php://input'), true);
$pdo = getDB();

switch ($action) {
    case 'confirm':
        $orderId = $input['order_id'] ?? 0;
        $paymentMethod = $input['payment_method'] ?? 'Cash';
        $transactionRef = $input['transaction_ref'] ?? null;
        $userId = $_SESSION['user_id'];

        $result = confirmDelivery($orderId, $paymentMethod, $userId, $transactionRef);
        echo json_encode($result);
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
