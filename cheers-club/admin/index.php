<?php
$pageTitle = 'Admin Dashboard';
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');
require_once __DIR__ . '/../includes/functions.php';
$pdo = getDB();
$stats = getDashboardStats('admin');
$lowStock = getLowStockAlerts();
$bestSellers = getBestSellingProducts(5);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cheers Club - <?php echo $pageTitle; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.min.css">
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
                        <h4>Dashboard</h4>
                        <p>Welcome back, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</p>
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

            <!-- Low Stock Alerts -->
            <?php if (!empty($lowStock)): ?>
                <div class="alert alert-danger-custom mb-4 d-flex align-items-center gap-2">
                    <i class="fas fa-exclamation-triangle"></i>
                    <strong>Low Stock Alerts:</strong>
                    <?php foreach ($lowStock as $alert): ?>
                        <span class="ms-2"><?php echo htmlspecialchars($alert['message']); ?></span>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Stats Cards -->
            <div class="row g-3 mb-4">
                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: rgba(200,169,126,0.15); color: var(--primary);"><i class="fas fa-wine-bottle"></i></div>
                        <div class="stat-value"><?php echo $stats['total_products']; ?></div>
                        <div class="stat-label">Total Products</div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: rgba(67,97,238,0.15); color: var(--accent-blue);"><i class="fas fa-clipboard-list"></i></div>
                        <div class="stat-value"><?php echo $stats['total_orders']; ?></div>
                        <div class="stat-label">Total Orders</div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: rgba(78,204,163,0.15); color: var(--accent-green);"><i class="fas fa-money-bill-wave"></i></div>
                        <div class="stat-value">KES <?php echo number_format($stats['total_revenue'], 2); ?></div>
                        <div class="stat-label">Total Revenue</div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: rgba(247,127,0,0.15); color: var(--accent-orange);"><i class="fas fa-clock"></i></div>
                        <div class="stat-value"><?php echo $stats['pending_orders']; ?></div>
                        <div class="stat-label">Pending Orders</div>
                    </div>
                </div>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: rgba(78,204,163,0.15); color: var(--accent-green);"><i class="fas fa-check-circle"></i></div>
                        <div class="stat-value"><?php echo $stats['delivered_today']; ?></div>
                        <div class="stat-label">Delivered Today</div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: rgba(200,169,126,0.15); color: var(--primary);"><i class="fas fa-coins"></i></div>
                        <div class="stat-value">KES <?php echo number_format($stats['revenue_today'], 2); ?></div>
                        <div class="stat-label">Today's Revenue</div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: rgba(67,97,238,0.15); color: var(--accent-blue);"><i class="fas fa-users"></i></div>
                        <div class="stat-value"><?php echo $stats['total_waiters']; ?></div>
                        <div class="stat-label">Active Waiters</div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: rgba(233,69,96,0.15); color: var(--accent);"><i class="fas fa-exclamation-triangle"></i></div>
                        <div class="stat-value"><?php echo $stats['low_stock_count']; ?></div>
                        <div class="stat-label">Low Stock Items</div>
                    </div>
                </div>
            </div>

            <!-- Charts Row -->
            <div class="row g-3 mb-4">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header">
                            <span>Revenue Trend</span>
                            <div class="btn-group btn-group-sm">
                                <button class="btn btn-outline-gold btn-sm active" onclick="loadChart('daily')" id="chartDaily">7 Days</button>
                                <button class="btn btn-outline-gold btn-sm" onclick="loadChart('monthly')" id="chartMonthly">12 Months</button>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="chart-container">
                                <canvas id="revenueChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card h-100">
                        <div class="card-header">Best Selling Products</div>
                        <div class="card-body">
                            <div class="chart-container" style="height: 250px;">
                                <canvas id="bestSellersChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Waiter Performance -->
            <div class="card">
                <div class="card-header">
                    <span>Waiter Performance</span>
                </div>
                <div class="card-body">
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Waiter</th>
                                    <th>Orders Delivered</th>
                                    <th>Total Sales</th>
                                    <th>Avg Delivery Time</th>
                                </tr>
                            </thead>
                            <tbody id="waiterPerformanceBody">
                                <tr><td colspan="4" class="text-center">Loading...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="toastContainer" class="toast-container"></div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script src="../assets/js/main.js"></script>
    <script>
        let revenueChartInstance = null;
        let bestSellersChartInstance = null;

        // Load chart data
        async function loadChart(period) {
            document.querySelectorAll('.btn-group .btn').forEach(b => b.classList.remove('active'));
            document.getElementById('chart' + period.charAt(0).toUpperCase() + period.slice(1)).classList.add('active');

            const data = await apiFetch(`../api/dashboard.php?action=sales_chart&period=${period}`);

            if (revenueChartInstance) revenueChartInstance.destroy();

            const ctx = document.getElementById('revenueChart').getContext('2d');
            const labels = data.map(d => d.date || d.month);
            const revenues = data.map(d => parseFloat(d.revenue));
            const orders = data.map(d => parseInt(d.orders));

            revenueChartInstance = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Revenue (KES)',
                        data: revenues,
                        borderColor: '#c8a97e',
                        backgroundColor: 'rgba(200,169,126,0.1)',
                        fill: true,
                        tension: 0.4,
                        yAxisID: 'y'
                    }, {
                        label: 'Orders',
                        data: orders,
                        borderColor: '#4ecca3',
                        backgroundColor: 'rgba(78,204,163,0.1)',
                        fill: true,
                        tension: 0.4,
                        yAxisID: 'y1'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { intersect: false, mode: 'index' },
                    plugins: { legend: { labels: { color: '#a0a0b8' } } },
                    scales: {
                        x: { ticks: { color: '#6c6c80' }, grid: { color: 'rgba(42,42,69,0.5)' } },
                        y: { ticks: { color: '#6c6c80' }, grid: { color: 'rgba(42,42,69,0.5)' }, beginAtZero: true },
                        y1: { ticks: { color: '#6c6c80' }, grid: { display: false }, beginAtZero: true, position: 'right' }
                    }
                }
            });
        }

        // Load best sellers
        async function loadBestSellers() {
            const data = await apiFetch('../api/dashboard.php?action=best_sellers');

            if (bestSellersChartInstance) bestSellersChartInstance.destroy();

            const ctx = document.getElementById('bestSellersChart').getContext('2d');
            const labels = data.map(d => d.name);
            const sold = data.map(d => parseInt(d.total_sold));
            const colors = ['#c8a97e', '#e94560', '#4ecca3', '#4361ee', '#f77f00', '#a8885e', '#2ecc71', '#e67e22', '#9b59b6', '#1abc9c'];

            bestSellersChartInstance = new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: labels,
                    datasets: [{
                        data: sold,
                        backgroundColor: colors.slice(0, labels.length),
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: { color: '#a0a0b8', font: { size: 11 }, padding: 10 }
                        }
                    }
                }
            });
        }

        // Load waiter performance
        async function loadWaiterPerformance() {
            const data = await apiFetch('../api/dashboard.php?action=waiter_performance');
            const tbody = document.getElementById('waiterPerformanceBody');

            if (!data || data.length === 0) {
                tbody.innerHTML = '<tr><td colspan="4" class="text-center">No data available</td></tr>';
                return;
            }

            tbody.innerHTML = data.map(w => `
                <tr>
                    <td><strong>${w.full_name}</strong></td>
                    <td>${w.orders_delivered}</td>
                    <td>KES ${parseFloat(w.total_sales).toLocaleString('en-KE', {minimumFractionDigits: 2})}</td>
                    <td>${Math.round(w.avg_delivery_minutes)} min</td>
                </tr>
            `).join('');
        }

        // Load notifications
        async function loadNotifications() {
            const data = await apiFetch('../api/notifications.php?action=list');
            const dropdown = document.getElementById('notifDropdown');

            if (data.length === 0) {
                dropdown.innerHTML = '<div class="p-3 text-center text-muted">No notifications</div>';
                return;
            }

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
            loadNotifications();
            loadNotifCount();
        }

        function toggleNotifications() {
            const dropdown = document.getElementById('notifDropdown');
            dropdown.classList.toggle('show');
            if (dropdown.classList.contains('show')) {
                loadNotifications();
            }
        }

        // Close notifications on click outside
        document.addEventListener('click', function(e) {
            const dropdown = document.getElementById('notifDropdown');
            const btn = e.target.closest('.notification-btn');
            if (!btn && dropdown.classList.contains('show')) {
                dropdown.classList.remove('show');
            }
        });

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            loadChart('daily');
            loadBestSellers();
            loadWaiterPerformance();
            loadNotifCount();

            // Refresh notifications every 30 seconds
            setInterval(loadNotifCount, 30000);
        });
    </script>
</body>
</html>
