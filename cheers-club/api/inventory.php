<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$pdo = getDB();
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'logs':
        requireRole('admin');
        $productId = $_GET['product_id'] ?? 0;
        $sql = "SELECT il.*, p.name as product_name, u.full_name as user_name FROM inventory_logs il JOIN products p ON il.product_id = p.id LEFT JOIN users u ON il.user_id = u.id";
        $params = [];

        if ($productId) {
            $sql .= " WHERE il.product_id = ?";
            $params[] = $productId;
        }
        $sql .= " ORDER BY il.created_at DESC LIMIT 100";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        echo json_encode($stmt->fetchAll());
        break;

    case 'export':
        requireRole('admin');
        $stmt = $pdo->query("SELECT p.name, p.category, p.stock_quantity, p.minimum_stock, p.price, p.created_at FROM products p ORDER BY p.category, p.name");
        $products = $stmt->fetchAll();

        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="inventory_export_' . date('Ymd') . '.csv"');
        $output = fopen('php://output', 'w');
        fputcsv($output, ['Name', 'Category', 'Stock', 'Min Stock', 'Price', 'Created']);
        foreach ($products as $p) {
            fputcsv($output, $p);
        }
        fclose($output);
        exit;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
