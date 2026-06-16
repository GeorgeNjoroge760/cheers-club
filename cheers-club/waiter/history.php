<?php
$pageTitle = 'History';
require_once __DIR__ . '/../includes/auth.php';
requireRole('waiter');
require_once __DIR__ . '/../includes/functions.php';
$pdo = getDB();
$userId = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT o.*, r.receipt_number FROM orders o LEFT JOIN receipts r ON o.id = r.order_id WHERE o.waiter_id = ? AND o.status IN ('Delivered','Cancelled') ORDER BY o.created_at DESC");
$stmt->execute([$userId]);
$history = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT COUNT(*) as delivered, COALESCE(SUM(total_amount), 0) as total_sales, COALESCE(AVG(TIMESTAMPDIFF(MINUTE, o.created_at, o.updated_at)), 0) as avg_time FROM orders o WHERE o.waiter_id = ? AND o.status = 'Delivered'");
$stmt->execute([$userId]);
$stats = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cheers Club - <?php echo $pageTitle; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="wrapper">
        <?php include __DIR__ . '/../includes/sidebar.php'; ?>
        <div class="main-content">
            <div class="topbar">
                <div class="d-flex align-items-center gap-3">
                    <button class="mobile-toggle" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
                    <div class="topbar-left">
                        <h4>History & Performance</h4>
                        <p>Your delivery history and statistics</p>
                    </div>
                </div>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: rgba(78,204,163,0.15); color: var(--accent-green);"><i class="fas fa-check-circle"></i></div>
                        <div class="stat-value"><?php echo $stats['delivered']; ?></div>
                        <div class="stat-label">Orders Delivered</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: rgba(200,169,126,0.15); color: var(--primary);"><i class="fas fa-money-bill"></i></div>
                        <div class="stat-value">KES <?php echo number_format($stats['total_sales'], 2); ?></div>
                        <div class="stat-label">Total Sales Served</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: rgba(67,97,238,0.15); color: var(--accent-blue);"><i class="fas fa-clock"></i></div>
                        <div class="stat-value"><?php echo round($stats['avg_time']); ?> min</div>
                        <div class="stat-label">Avg Delivery Time</div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">Delivery History</div>
                <div class="card-body">
                    <?php if (empty($history)): ?>
                        <div class="empty-state"><i class="fas fa-history"></i><h5>No History Yet</h5><p>Your completed orders will appear here.</p></div>
                    <?php else: ?>
                        <div class="table-container">
                            <table class="table">
                                <thead><tr><th>Order</th><th>Customer</th><th>Total</th><th>Status</th><th>Receipt</th><th>Date</th></tr></thead>
                                <tbody>
                                    <?php foreach ($history as $h): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($h['order_number']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($h['customer_name']); ?></td>
                                            <td>KES <?php echo number_format($h['total_amount'], 2); ?></td>
                                            <td><span class="status-badge <?php echo $h['status'] === 'Delivered' ? 'status-delivered' : 'status-cancelled'; ?>"><?php echo $h['status']; ?></span></td>
                                            <td><?php echo $h['receipt_number'] ? htmlspecialchars($h['receipt_number']) : '-'; ?></td>
                                            <td><?php echo date('M d, Y H:i', strtotime($h['created_at'])); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
</body>
</html>
