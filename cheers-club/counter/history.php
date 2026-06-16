<?php
$pageTitle = 'History';
require_once __DIR__ . '/../includes/auth.php';
requireRole('counter');
require_once __DIR__ . '/../includes/functions.php';
$pdo = getDB();

$stmt = $pdo->query("SELECT o.*, r.receipt_number, u.full_name as waiter_name FROM orders o LEFT JOIN receipts r ON o.id = r.order_id LEFT JOIN users u ON o.waiter_id = u.id WHERE o.status IN ('Delivered','Cancelled') ORDER BY o.created_at DESC");
$history = $stmt->fetchAll();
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
                        <h4>Order History</h4>
                        <p>Completed and cancelled orders</p>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <?php if (empty($history)): ?>
                        <div class="empty-state"><i class="fas fa-history"></i><h5>No History</h5><p>Completed orders will appear here.</p></div>
                    <?php else: ?>
                        <div class="table-container">
                            <table class="table">
                                <thead>
                                    <tr><th>Order</th><th>Customer</th><th>Waiter</th><th>Total</th><th>Status</th><th>Receipt</th><th>Date</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($history as $h): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($h['order_number']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($h['customer_name']); ?></td>
                                            <td><?php echo $h['waiter_name'] ? htmlspecialchars($h['waiter_name']) : '<span class="text-muted">N/A</span>'; ?></td>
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
