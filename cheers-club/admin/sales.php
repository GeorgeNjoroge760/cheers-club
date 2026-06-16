<?php
$pageTitle = 'Sales';
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');
require_once __DIR__ . '/../includes/functions.php';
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
                        <h4>Sales Records</h4>
                        <p>View all completed sales and summaries</p>
                    </div>
                </div>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: rgba(78,204,163,0.15); color: var(--accent-green);"><i class="fas fa-chart-bar"></i></div>
                        <div class="stat-value" id="totalSales">0</div>
                        <div class="stat-label">Total Sales</div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: rgba(200,169,126,0.15); color: var(--primary);"><i class="fas fa-money-bill"></i></div>
                        <div class="stat-value" id="totalRevenue">KES 0</div>
                        <div class="stat-label">Total Revenue</div>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header">
                    <span>Sales Summary</span>
                    <div class="btn-group btn-group-sm">
                        <button class="btn btn-outline-gold btn-sm active" onclick="loadSummary('daily')" id="sumDaily">Today</button>
                        <button class="btn btn-outline-gold btn-sm" onclick="loadSummary('weekly')" id="sumWeekly">Week</button>
                        <button class="btn btn-outline-gold btn-sm" onclick="loadSummary('monthly')" id="sumMonthly">Month</button>
                        <button class="btn btn-outline-gold btn-sm" onclick="loadSummary('yearly')" id="sumYearly">Year</button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row g-3" id="summaryContent">
                        <div class="col-md-6">
                            <div class="chart-container-sm">
                                <canvas id="paymentChart"></canvas>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div id="paymentBreakdown"></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <span>All Sales</span>
                    <div class="search-box" style="max-width: 250px;">
                        <i class="fas fa-search"></i>
                        <input type="text" class="form-control" id="searchInput" placeholder="Search sales..." onkeyup="loadSales()">
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Sale #</th>
                                    <th>Order #</th>
                                    <th>Customer</th>
                                    <th>Waiter</th>
                                    <th>Total</th>
                                    <th>Payment</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody id="salesBody">
                                <tr><td colspan="7" class="text-center">Loading...</td></tr>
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
        let paymentChartInstance = null;

        document.addEventListener('DOMContentLoaded', function() {
            loadSales();
            loadSummary('daily');
        });

        async function loadSales() {
            const search = document.getElementById('searchInput').value;
            let url = '../api/sales.php?action=list';
            if (search) url += `&search=${encodeURIComponent(search)}`;

            const data = await apiFetch(url);
            const tbody = document.getElementById('salesBody');

            if (!data || data.length === 0) {
                tbody.innerHTML = '<tr><td colspan="7" class="text-center">No sales records found</td></tr>';
                return;
            }

            tbody.innerHTML = data.map(s => `
                <tr>
                    <td><strong>${s.sale_number}</strong></td>
                    <td>${s.order_number}</td>
                    <td>${s.customer_name}</td>
                    <td>${s.waiter_name || 'N/A'}</td>
                    <td>KES ${parseFloat(s.total_amount).toLocaleString('en-KE', {minimumFractionDigits: 2})}</td>
                    <td><span class="status-badge status-claimed">${s.payment_method}</span></td>
                    <td>${formatDate(s.sale_date)}</td>
                </tr>
            `).join('');
        }

        async function loadSummary(period) {
            document.querySelectorAll('.btn-group .btn').forEach(b => b.classList.remove('active'));
            document.getElementById('sum' + period.charAt(0).toUpperCase() + period.slice(1)).classList.add('active');

            const data = await apiFetch(`../api/sales.php?action=summary&period=${period}`);

            document.getElementById('totalSales').textContent = data.total_sales || 0;
            document.getElementById('totalRevenue').textContent = 'KES ' + parseFloat(data.total_revenue || 0).toLocaleString('en-KE', {minimumFractionDigits: 2});

            const breakdown = document.getElementById('paymentBreakdown');
            if (data.payment_breakdown && data.payment_breakdown.length > 0) {
                breakdown.innerHTML = '<h6 class="mb-3">Payment Method Breakdown</h6>' +
                    data.payment_breakdown.map(p => `
                        <div class="d-flex justify-content-between align-items-center mb-2 p-2" style="border-bottom: 1px solid var(--border-color);">
                            <span><strong>${p.payment_method}</strong></span>
                            <span>${p.count} sales</span>
                            <span>KES ${parseFloat(p.total).toLocaleString('en-KE', {minimumFractionDigits: 2})}</span>
                        </div>
                    `).join('');
            } else {
                breakdown.innerHTML = '<p class="text-muted">No data for this period</p>';
            }

            // Payment chart
            if (data.payment_breakdown && data.payment_breakdown.length > 0) {
                if (paymentChartInstance) paymentChartInstance.destroy();

                const ctx = document.getElementById('paymentChart').getContext('2d');
                const labels = data.payment_breakdown.map(p => p.payment_method);
                const values = data.payment_breakdown.map(p => parseFloat(p.total));
                const colors = ['#c8a97e', '#4ecca3', '#4361ee', '#e94560'];

                paymentChartInstance = new Chart(ctx, {
                    type: 'pie',
                    data: {
                        labels: labels,
                        datasets: [{
                            data: values,
                            backgroundColor: colors.slice(0, labels.length),
                            borderWidth: 0
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'bottom', labels: { color: '#a0a0b8', padding: 15 } }
                        }
                    }
                });
            }
        }
    </script>
</body>
</html>
