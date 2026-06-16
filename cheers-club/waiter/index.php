<?php
$pageTitle = 'Waiter Dashboard';
require_once __DIR__ . '/../includes/auth.php';
requireRole('waiter');
require_once __DIR__ . '/../includes/functions.php';
$pdo = getDB();
$stats = getDashboardStats('waiter', $_SESSION['user_id']);
$userId = $_SESSION['user_id'];

// Get unread notifications count
$stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE (user_id = ? OR user_id IS NULL) AND is_read = 0");
$stmt->execute([$userId]);
$notifCount = $stmt->fetchColumn();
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
                        <h4>Waiter Dashboard</h4>
                        <p>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</p>
                    </div>
                </div>
                <div class="topbar-right">
                    <div style="position: relative;">
                        <button class="notification-btn" onclick="toggleNotifications()">
                            <i class="fas fa-bell"></i>
                            <span class="badge bg-danger" id="notifBadge"><?php echo $notifCount; ?></span>
                        </button>
                        <div class="notifications-dropdown" id="notifDropdown"></div>
                    </div>
                </div>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: rgba(78,204,163,0.15); color: var(--accent-green);"><i class="fas fa-check-circle"></i></div>
                        <div class="stat-value"><?php echo $stats['total_delivered']; ?></div>
                        <div class="stat-label">Delivered</div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: rgba(247,127,0,0.15); color: var(--accent-orange);"><i class="fas fa-clock"></i></div>
                        <div class="stat-value"><?php echo $stats['available_orders']; ?></div>
                        <div class="stat-label">Available Orders</div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: rgba(67,97,238,0.15); color: var(--accent-blue);"><i class="fas fa-clipboard-check"></i></div>
                        <div class="stat-value"><?php echo $stats['active_orders']; ?></div>
                        <div class="stat-label">Active Orders</div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: rgba(200,169,126,0.15); color: var(--primary);"><i class="fas fa-money-bill"></i></div>
                        <div class="stat-value">KES <?php echo number_format($stats['total_sales'], 2); ?></div>
                        <div class="stat-label">Total Sales</div>
                    </div>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <div class="card h-100">
                        <div class="card-header">
                            <span>Available Orders</span>
                            <a href="orders.php" class="btn btn-outline-gold btn-sm">View All</a>
                        </div>
                        <div class="card-body" id="availableOrders">
                            <div class="loading-spinner"><div class="spinner"></div></div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card h-100">
                        <div class="card-header">
                            <span>My Active Orders</span>
                            <a href="orders.php" class="btn btn-outline-gold btn-sm">View All</a>
                        </div>
                        <div class="card-body" id="myOrders">
                            <div class="loading-spinner"><div class="spinner"></div></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="toastContainer" class="toast-container"></div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
    <script>
        async function loadAvailableOrders() {
            const data = await apiFetch('../api/orders.php?action=get_available');
            const container = document.getElementById('availableOrders');

            if (!data || data.length === 0) {
                container.innerHTML = '<div class="empty-state"><i class="fas fa-check-circle" style="color: var(--accent-green);"></i><h6>No Orders Available</h6><p>All caught up!</p></div>';
                return;
            }

            container.innerHTML = data.slice(0, 5).map(o => `
                <div class="d-flex justify-content-between align-items-center p-3" style="border-bottom: 1px solid var(--border-color);">
                    <div>
                        <strong>${o.order_number}</strong>
                        <div class="text-muted" style="font-size: 12px;">${o.customer_name} - KES ${parseFloat(o.total_amount).toLocaleString('en-KE', {minimumFractionDigits: 2})}</div>
                    </div>
                    <button class="btn-action btn-gold btn-sm" onclick="claimOrder(${o.id})"><i class="fas fa-hand-paper me-1"></i>Claim</button>
                </div>
            `).join('');

            if (data.length > 5) {
                container.innerHTML += '<div class="text-center p-2"><small class="text-muted">+' + (data.length - 5) + ' more orders</small></div>';
            }
        }

        async function loadMyOrders() {
            const data = await apiFetch('../api/orders.php?action=get_assigned');
            const container = document.getElementById('myOrders');

            if (!data || data.length === 0) {
                container.innerHTML = '<div class="empty-state"><i class="fas fa-inbox"></i><h6>No Active Orders</h6><p>Claim an order to get started!</p></div>';
                return;
            }

            container.innerHTML = data.map(o => {
                const statusClass = o.status === 'Claimed by Waiter' ? 'status-claimed' :
                    o.status === 'Preparing' ? 'status-preparing' :
                    o.status === 'Ready for Pickup' ? 'status-ready' : 'status-picked';

                return `
                    <div class="d-flex justify-content-between align-items-center p-3" style="border-bottom: 1px solid var(--border-color);">
                        <div>
                            <strong>${o.order_number}</strong>
                            <span class="status-badge ${statusClass} ms-2">${o.status}</span>
                            <div class="text-muted" style="font-size: 12px;">${o.customer_name}</div>
                        </div>
                        <small class="text-muted">${formatDate(o.created_at)}</small>
                    </div>
                `;
            }).join('');
        }

        async function claimOrder(orderId) {
            const result = await apiFetch('../api/orders.php?action=claim', { order_id: orderId });
            if (result.success) {
                showToast('Success', 'Order claimed! Proceed to the counter.', 'success');
                loadAvailableOrders();
                loadMyOrders();
                loadNotifCount();
            } else {
                showToast('Error', result.message, 'error');
            }
        }

        // Notifications
        async function loadNotifications() {
            const data = await apiFetch('../api/notifications.php?action=list');
            const dropdown = document.getElementById('notifDropdown');
            if (!data || data.length === 0) { dropdown.innerHTML = '<div class="p-3 text-center text-muted">No notifications</div>'; return; }
            dropdown.innerHTML = data.map(n => `
                <div class="notification-item ${!n.is_read ? 'fw-bold' : ''}" onclick="markNotifRead(${n.id})">
                    <div class="notif-title">${n.title}</div>
                    <div class="notif-message">${n.message}</div>
                    <div class="notif-time">${formatDate(n.created_at)}</div>
                </div>
            `).join('');
        }

        async function loadNotifCount() {
            const data = await apiFetch('../api/notifications.php?action=unread_count');
            document.getElementById('notifBadge').textContent = data.count;
        }

        async function markNotifRead(id) {
            await apiFetch(`../api/notifications.php?action=mark_read&id=${id}`);
            loadNotifications(); loadNotifCount();
        }

        function toggleNotifications() {
            const dropdown = document.getElementById('notifDropdown');
            dropdown.classList.toggle('show');
            if (dropdown.classList.contains('show')) loadNotifications();
        }

        document.addEventListener('click', function(e) {
            const dropdown = document.getElementById('notifDropdown');
            if (!e.target.closest('.notification-btn') && dropdown.classList.contains('show')) dropdown.classList.remove('show');
        });

        document.addEventListener('DOMContentLoaded', function() {
            loadAvailableOrders();
            loadMyOrders();
            loadNotifCount();
            setInterval(loadNotifCount, 15000);
        });
    </script>
</body>
</html>
