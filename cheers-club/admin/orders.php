<?php
$pageTitle = 'Orders';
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
                        <h4>Orders</h4>
                        <p>View and manage all orders</p>
                    </div>
                </div>
            </div>

            <div class="filter-bar">
                <div class="search-box" style="flex: 1; max-width: 300px;">
                    <i class="fas fa-search"></i>
                    <input type="text" class="form-control" id="searchInput" placeholder="Search orders..." onkeyup="loadOrders()">
                </div>
                <select class="form-select" id="statusFilter" onchange="loadOrders()" style="width: auto;">
                    <option value="">All Statuses</option>
                    <option value="Pending">Pending</option>
                    <option value="Claimed by Waiter">Claimed</option>
                    <option value="Preparing">Preparing</option>
                    <option value="Ready for Pickup">Ready for Pickup</option>
                    <option value="Picked Up">Picked Up</option>
                    <option value="Delivered">Delivered</option>
                    <option value="Cancelled">Cancelled</option>
                </select>
            </div>

            <div class="card">
                <div class="card-body">
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Order #</th>
                                    <th>Customer</th>
                                    <th>Waiter</th>
                                    <th>Items</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="ordersBody">
                                <tr><td colspan="8" class="text-center">Loading...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Order Detail Modal -->
    <div class="modal fade" id="orderModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Order Details</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="orderDetailBody">Loading...</div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-gold" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <div id="toastContainer" class="toast-container"></div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', loadOrders);

        async function loadOrders() {
            const search = document.getElementById('searchInput').value;
            const status = document.getElementById('statusFilter').value;
            let url = '../api/orders.php?action=list';
            if (status) url += `&status=${encodeURIComponent(status)}`;

            const data = await apiFetch(url);
            const tbody = document.getElementById('ordersBody');

            if (!data || data.length === 0) {
                tbody.innerHTML = '<tr><td colspan="8" class="text-center">No orders found</td></tr>';
                return;
            }

            tbody.innerHTML = data.map(o => {
                const statusClass = o.status === 'Pending' ? 'status-pending' :
                    o.status === 'Claimed by Waiter' ? 'status-claimed' :
                    o.status === 'Preparing' ? 'status-preparing' :
                    o.status === 'Ready for Pickup' ? 'status-ready' :
                    o.status === 'Picked Up' ? 'status-picked' :
                    o.status === 'Delivered' ? 'status-delivered' :
                    'status-cancelled';

                return `
                    <tr>
                        <td><strong>${o.order_number}</strong></td>
                        <td>${o.customer_name}</td>
                        <td>${o.waiter_name || '<span class="text-muted">Not assigned</span>'}</td>
                        <td><button class="btn-action btn-outline-gold btn-sm" onclick="viewOrderItems(${o.id})"><i class="fas fa-eye me-1"></i>View</button></td>
                        <td>KES ${parseFloat(o.total_amount).toLocaleString('en-KE', {minimumFractionDigits: 2})}</td>
                        <td><span class="status-badge ${statusClass}">${o.status}</span></td>
                        <td>${formatDate(o.created_at)}</td>
                        <td>
                            <button class="btn-action btn-gold btn-sm" onclick="viewOrder(${o.id})"><i class="fas fa-info-circle"></i></button>
                        </td>
                    </tr>
                `;
            }).join('');
        }

        async function viewOrder(id) {
            const data = await apiFetch(`../api/orders.php?action=get&id=${id}`);
            if (!data) return;

            const body = document.getElementById('orderDetailBody');
            const itemsHtml = data.items ? data.items.map(item => `
                <tr>
                    <td>${item.product_name}</td>
                    <td>${item.category}</td>
                    <td>${item.quantity}</td>
                    <td>KES ${parseFloat(item.unit_price).toLocaleString('en-KE', {minimumFractionDigits: 2})}</td>
                    <td>KES ${(item.quantity * item.unit_price).toLocaleString('en-KE', {minimumFractionDigits: 2})}</td>
                </tr>
            `).join('') : '';

            body.innerHTML = `
                <div class="row mb-3">
                    <div class="col-md-6">
                        <p><strong>Order:</strong> ${data.order_number}</p>
                        <p><strong>Customer:</strong> ${data.customer_name}</p>
                        <p><strong>Waiter:</strong> ${data.waiter_name || 'Not assigned'}</p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Status:</strong> <span class="status-badge status-${data.status === 'Pending' ? 'pending' : 'claimed'}">${data.status}</span></p>
                        <p><strong>Total:</strong> KES ${parseFloat(data.total_amount).toLocaleString('en-KE', {minimumFractionDigits: 2})}</p>
                        <p><strong>Date:</strong> ${formatDate(data.created_at)}</p>
                    </div>
                </div>
                <h6>Order Items</h6>
                <table class="table">
                    <thead>
                        <tr><th>Product</th><th>Category</th><th>Qty</th><th>Price</th><th>Subtotal</th></tr>
                    </thead>
                    <tbody>${itemsHtml}</tbody>
                </table>
            `;

            new bootstrap.Modal(document.getElementById('orderModal')).show();
        }

        async function viewOrderItems(orderId) {
            viewOrder(orderId);
        }
    </script>
</body>
</html>
