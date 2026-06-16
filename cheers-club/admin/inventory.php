<?php
$pageTitle = 'Inventory';
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');
require_once __DIR__ . '/../includes/functions.php';
$pdo = getDB();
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
                        <h4>Inventory Logs</h4>
                        <p>Track all stock changes and movements</p>
                    </div>
                </div>
                <div class="topbar-right">
                    <a href="../api/inventory.php?action=export" class="btn btn-outline-gold"><i class="fas fa-download me-2"></i>Export CSV</a>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <span>Stock Change History</span>
                    <select class="form-select" id="productFilter" onchange="loadLogs()" style="width: auto;">
                        <option value="">All Products</option>
                        <?php
                        $products = $pdo->query("SELECT id, name FROM products ORDER BY name")->fetchAll();
                        foreach ($products as $p): ?>
                            <option value="<?php echo $p['id']; ?>"><?php echo htmlspecialchars($p['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="card-body">
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Date/Time</th>
                                    <th>Product</th>
                                    <th>Previous Stock</th>
                                    <th>New Stock</th>
                                    <th>Change</th>
                                    <th>Type</th>
                                    <th>User</th>
                                    <th>Notes</th>
                                </tr>
                            </thead>
                            <tbody id="logsBody">
                                <tr><td colspan="8" class="text-center">Loading...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="toastContainer" class="toast-container"></div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', loadLogs);

        async function loadLogs() {
            const productId = document.getElementById('productFilter').value;
            let url = '../api/inventory.php?action=logs';
            if (productId) url += `&product_id=${productId}`;

            const data = await apiFetch(url);
            const tbody = document.getElementById('logsBody');

            if (!data || data.length === 0) {
                tbody.innerHTML = '<tr><td colspan="8" class="text-center">No inventory logs found</td></tr>';
                return;
            }

            tbody.innerHTML = data.map(log => {
                const changeClass = log.change_type === 'incoming' ? 'text-success' : 'text-danger';
                const changeIcon = log.change_type === 'incoming' ? 'arrow-up' : 'arrow-down';
                return `
                    <tr>
                        <td>${formatDate(log.created_at)}</td>
                        <td><strong>${log.product_name}</strong></td>
                        <td>${log.previous_stock}</td>
                        <td>${log.new_stock}</td>
                        <td class="${changeClass} fw-bold"><i class="fas fa-${changeIcon} me-1"></i>${log.quantity_changed}</td>
                        <td><span class="status-badge ${log.change_type === 'incoming' ? 'status-delivered' : 'status-pending'}">${log.change_type}</span></td>
                        <td>${log.user_name || 'System'}</td>
                        <td><small class="text-muted">${log.notes || '-'}</small></td>
                    </tr>
                `;
            }).join('');
        }
    </script>
</body>
</html>
