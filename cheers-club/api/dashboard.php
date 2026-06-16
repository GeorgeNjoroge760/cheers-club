<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$pdo = getDB();
$role = $_SESSION['user_role'];
$userId = $_SESSION['user_id'];

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'stats':
        echo json_encode(getDashboardStats($role, $userId));
        break;

    case 'sales_chart':
        $period = $_GET['period'] ?? 'daily';
        echo json_encode(getSalesChartData($period));
        break;

    case 'best_sellers':
        echo json_encode(getBestSellingProducts());
        break;

    case 'waiter_performance':
        requireRole('admin');
        echo json_encode(getWaiterPerformance());
        break;

    case 'low_stock':
        echo json_encode(getLowStockAlerts());
        break;

    case 'revenue_summary':
        $pdo = getDB();
        $stmt = $pdo->query("SELECT 
            DATE_FORMAT(created_at, '%Y-%m-%d') as date,
            COUNT(*) as orders,
            COALESCE(SUM(total_amount), 0) as revenue
            FROM orders WHERE status = 'Delivered'
            AND created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
            GROUP BY DATE_FORMAT(created_at, '%Y-%m-%d')
            ORDER BY date");
        echo json_encode($stmt->fetchAll());
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
