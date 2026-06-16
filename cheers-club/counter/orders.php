<?php
$pageTitle = 'Orders';
require_once __DIR__ . '/../includes/auth.php';
requireRole('counter');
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
                        <h4>Order Management</h4>
                        <p>Process incoming orders</p>
                    </div>
                </div>
            </div>

            <ul class="nav nav-pills mb-3 gap-2" style="--bs-nav-pills-link-active-bg: var(--primary); --bs-nav-pills-link-active-color: var(--bg-dark);">
                <li class="nav-item"><button class="nav-link active" style="color: var(--text-secondary); background: var(--bg-card); border: 1px solid var(--border-color);" onclick="loadTab('new')" id="tabNew">New Orders</button></li>
                <li class="nav-item"><button class="nav-link" style="color: var(--text-secondary); background: var(--bg-card); border: 1px solid var(--border-color);" onclick="loadTab('preparing')" id="tabPreparing">Preparing</button></li>
                <li class="nav-item"><button class="nav-link" style="color: var(--text-secondary); background: var(--bg-card); border: 1px solid var(--border-color);" onclick="loadTab('ready')" id="tabReady">Ready for Pickup</button></li>
            </ul>

            <div class="card">
                <div class="card-body" id="ordersContainer">
                    <div class="loading-spinner"><div class="spinner"></div></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Delivery Confirmation Modal -->
    <div class="modal fade" id="deliveryModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title">Confirm Delivery</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="deliveryForm">
                        <input type="hidden" id="deliveryOrderId">
                        <div class="form-group">
                            <label class="form-label">Payment Method</label>
                            <select class="form-select" id="paymentMethod" required>
                                <option value="Cash">Cash</option>
                                <option value="M-Pesa">M-Pesa</option>
                                <option value="Card">Card</option>
                                <option value="Bank Transfer">Bank Transfer</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Transaction Reference (Optional)</label>
                            <input type="text" class="form-control" id="transactionRef" placeholder="e.g., M-Pesa ref number">
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-gold" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary-custom" onclick="confirmDelivery()"><i class="fas fa-check me-2"></i>Confirm Delivery</button>
                </div>
            </div>
        </div>
    </div>

    <div id="toastContainer" class="toast-container"></div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
    <script>
        let deliveryModal = null;

        document.addEventListener('DOMContentLoaded', function() {
            deliveryModal = new bootstrap.Modal(document.getElementById('deliveryModal'));
            loadTab('new');
        });

        async function loadTab(tab) {
            document.querySelectorAll('.nav-pills .nav-link').forEach(b => b.classList.remove('active'));
            document.getElementById('tab' + tab.charAt(0).toUpperCase() + tab.slice(1)).classList.add('active');

            const container = document.getElementById('ordersContainer');
            let url;

            switch(tab) {
                case 'new': url = '../api/orders.php?action=list&status=Claimed by Waiter'; break;
                case 'preparing': url = '../api/orders.php?action=list&status=Preparing'; break;
                case 'ready': url = '../api/orders.php?action=list&status=Ready for Pickup'; break;
                default: url = '../api/orders.php?action=list';
            }

            const data = await apiFetch(url);
            if (!data || data.length === 0) {
                container.innerHTML = '<div class="empty-state"><i class="fas fa-inbox"></i><h5>No Orders</h5><p>No orders in this category.</p></div>';
                return;
            }

            container.innerHTML = data.map(o => {
                const statusClass = o.status === 'Claimed by Waiter' ? 'status-claimed' :
                    o.status === 'Preparing' ? 'status-preparing' : 'status-ready';

                const actionBtn = tab === 'new' ?
                    `<button class="btn-action btn-gold btn-sm" onclick="markPreparing(${o.id})"><i class="fas fa-fire me-1"></i>Start Preparing</button>` :
                    tab === 'preparing' ?
                    `<button class="btn-action btn-success-custom btn-sm" onclick="markReady(${o.id})"><i class="fas fa-check me-1"></i>Ready for Pickup</button>` :
                    `<button class="btn-action btn-primary-custom btn-sm" onclick="openDelivery(${o.id})"><i class="fas fa-check-double me-1"></i>Confirm Delivery</button>`;

                return `
                    <div class="d-flex justify-content-between align-items-center p-3 fade-in" style="border-bottom: 1px solid var(--border-color);">
                        <div style="flex:1;">
                            <h6 class="mb-1">${o.order_number} <span class="status-badge ${statusClass}">${o.status}</span></h6>
                            <p class="text-muted mb-0" style="font-size: 13px;">
                                <i class="fas fa-user me-1"></i>${o.customer_name}
                                ${o.waiter_name ? `<span class="ms-2"><i class="fas fa-user-tie me-1"></i>${o.waiter_name}</span>` : ''}
                                <span class="ms-2">KES ${parseFloat(o.total_amount).toLocaleString('en-KE', {minimumFractionDigits: 2})}</span>
                            </p>
                            <small class="text-muted">${formatDate(o.created_at)}</small>
                        </div>
                        <div class="d-flex gap-1">
                            <button class="btn-action btn-outline-gold btn-sm" onclick="viewOrderItems(${o.id})"><i class="fas fa-eye"></i></button>
                            ${actionBtn}
                        </div>
                    </div>
                `;
            }).join('');
        }

        async function markPreparing(orderId) {
            const result = await apiFetch('../api/orders.php?action=update_status', { order_id: orderId, status: 'Preparing' });
            if (result.success) { showToast('Success', 'Order is now being prepared', 'success'); loadTab('new'); }
            else { showToast('Error', result.message, 'error'); }
        }

        async function markReady(orderId) {
            const result = await apiFetch('../api/orders.php?action=update_status', { order_id: orderId, status: 'Ready for Pickup' });
            if (result.success) { showToast('Success', 'Order is ready for pickup!', 'success'); loadTab('preparing'); }
            else { showToast('Error', result.message, 'error'); }
        }

        function openDelivery(orderId) {
            document.getElementById('deliveryOrderId').value = orderId;
            document.getElementById('deliveryForm').reset();
            deliveryModal.show();
        }

        async function confirmDelivery() {
            const orderId = document.getElementById('deliveryOrderId').value;
            const paymentMethod = document.getElementById('paymentMethod').value;
            const transactionRef = document.getElementById('transactionRef').value;

            const result = await apiFetch('../api/delivery.php?action=confirm', {
                order_id: orderId,
                payment_method: paymentMethod,
                transaction_ref: transactionRef
            });

            if (result.success) {
                showToast('Success', `Order delivered! Receipt: ${result.receipt_number}`, 'success');
                deliveryModal.hide();
                loadTab('ready');
            } else {
                showToast('Error', result.message, 'error');
            }
        }

        async function viewOrderItems(orderId) {
            const data = await apiFetch(`../api/orders.php?action=get&id=${orderId}`);
            if (!data || !data.items) return;

            const items = data.items.map(i => `${i.product_name} x${i.quantity}`).join(', ');
            showToast('Order #' + data.order_number, `Items: ${items}\nTotal: KES ${parseFloat(data.total_amount).toLocaleString('en-KE', {minimumFractionDigits: 2})}`, 'info');
        }
    </script>
</body>
</html>
