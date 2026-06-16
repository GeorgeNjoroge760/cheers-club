<?php
$pageTitle = 'Counter Dashboard';
require_once __DIR__ . '/../includes/auth.php';
requireRole('counter');
require_once __DIR__ . '/../includes/functions.php';
$pdo = getDB();
$stats = getDashboardStats('counter', $_SESSION['user_id']);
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
                        <h4>Counter Dashboard</h4>
                        <p>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</p>
                    </div>
                </div>
                <div class="topbar-right">
                    <div style="position: relative;">
                        <button class="notification-btn" onclick="toggleNotifications()">
                            <i class="fas fa-bell"></i>
                            <span class="badge bg-danger" id="notifBadge">0</span>
                        </button>
                        <div class="notifications-dropdown" id="notifDropdown"></div>
                    </div>
                </div>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: rgba(247,127,0,0.15); color: var(--accent-orange);"><i class="fas fa-clock"></i></div>
                        <div class="stat-value"><?php echo $stats['pending_orders']; ?></div>
                        <div class="stat-label">New Orders</div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: rgba(233,69,96,0.15); color: var(--accent);"><i class="fas fa-fire"></i></div>
                        <div class="stat-value"><?php echo $stats['preparing']; ?></div>
                        <div class="stat-label">Preparing</div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: rgba(78,204,163,0.15); color: var(--accent-green);"><i class="fas fa-box-open"></i></div>
                        <div class="stat-value"><?php echo $stats['ready_pickup']; ?></div>
                        <div class="stat-label">Ready for Pickup</div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: rgba(200,169,126,0.15); color: var(--primary);"><i class="fas fa-check-double"></i></div>
                        <div class="stat-value"><?php echo $stats['delivered_today']; ?></div>
                        <div class="stat-label">Delivered Today</div>
                    </div>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <span>Pending Orders</span>
                            <a href="orders.php" class="btn btn-outline-gold btn-sm">View All</a>
                        </div>
                        <div class="card-body" id="pendingOrders">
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
        async function loadPendingOrders() {
            const data = await apiFetch('../api/orders.php?action=list&status=Claimed by Waiter');
            const container = document.getElementById('pendingOrders');
            if (!data || data.length === 0) {
                container.innerHTML = '<div class="empty-state"><i class="fas fa-check-circle" style="color: var(--accent-green);"></i><h5>No Pending Orders</h5><p>All orders are being handled.</p></div>';
                return;
            }
            container.innerHTML = data.slice(0, 5).map(o => `
                <div class="d-flex justify-content-between align-items-center p-3" style="border-bottom: 1px solid var(--border-color);">
                    <div>
                        <h6 class="mb-1">${o.order_number} <span class="status-badge status-claimed">${o.status}</span></h6>
                        <p class="text-muted mb-0" style="font-size: 13px;">${o.customer_name} &middot; KES ${parseFloat(o.total_amount).toLocaleString('en-KE', {minimumFractionDigits: 2})}</p>
                    </div>
                    <button class="btn-action btn-gold" onclick="startPreparing(${o.id})"><i class="fas fa-fire me-1"></i>Start Preparing</button>
                </div>
            `).join('');
            if (data.length > 5) container.innerHTML += '<div class="text-center p-2"><small class="text-muted">+' + (data.length - 5) + ' more</small></div>';
        }

        async function startPreparing(orderId) {
            const result = await apiFetch('../api/orders.php?action=update_status', { order_id: orderId, status: 'Preparing' });
            if (result.success) { showToast('Success', 'Order is now being prepared', 'success'); loadPendingOrders(); }
            else { showToast('Error', result.message, 'error'); }
        }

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
            loadPendingOrders();
            loadNotifCount();
            setInterval(loadNotifCount, 15000);
        });
    </script>
</body>
</html>
