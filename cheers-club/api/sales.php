<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$pdo = getDB();
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'list':
        $search = $_GET['search'] ?? '';
        $sql = "SELECT s.*, o.order_number, o.customer_name, o.waiter_id, u.full_name as waiter_name FROM sales s JOIN orders o ON s.order_id = o.id LEFT JOIN users u ON o.waiter_id = u.id";
        $params = [];

        if ($search) {
            $sql .= " WHERE s.sale_number LIKE ? OR o.order_number LIKE ? OR o.customer_name LIKE ?";
            $params[] = "%$search%";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }
        $sql .= " ORDER BY s.sale_date DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        echo json_encode($stmt->fetchAll());
        break;

    case 'summary':
        $period = $_GET['period'] ?? 'daily';
        $date = date('Y-m-d');

        switch ($period) {
            case 'daily':
                $where = "DATE(s.sale_date) = ?";
                $param = $date;
                break;
            case 'weekly':
                $where = "YEARWEEK(s.sale_date) = YEARWEEK(CURDATE())";
                $param = null;
                break;
            case 'monthly':
                $where = "DATE_FORMAT(s.sale_date, '%Y-%m') = ?";
                $param = date('Y-m');
                break;
            case 'yearly':
                $where = "YEAR(s.sale_date) = ?";
                $param = date('Y');
                break;
            default:
                $where = "DATE(s.sale_date) = ?";
                $param = $date;
        }

        $sql = "SELECT COUNT(*) as total_sales, COALESCE(SUM(s.total_amount), 0) as total_revenue, GROUP_CONCAT(DISTINCT s.payment_method) as payment_methods FROM sales s WHERE {$where}";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($param ? [$param] : []);
        $summary = $stmt->fetch();

        // Get sales by payment method
        $sql2 = "SELECT s.payment_method, COUNT(*) as count, COALESCE(SUM(s.total_amount), 0) as total FROM sales s WHERE {$where} GROUP BY s.payment_method";
        $stmt = $pdo->prepare($sql2);
        $stmt->execute($param ? [$param] : []);
        $summary['payment_breakdown'] = $stmt->fetchAll();

        echo json_encode($summary);
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
