<?php
$pageTitle = 'Orders';
require_once __DIR__ . '/../includes/auth.php';
requireRole('waiter');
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
                        <p>View and manage your orders</p>
                    </div>
                </div>
            </div>

            <ul class="nav nav-pills mb-3 gap-2" style="--bs-nav-pills-link-active-bg: var(--primary); --bs-nav-pills-link-active-color: var(--bg-dark);">
                <li class="nav-item"><button class="nav-link active" style="color: var(--text-secondary); background: var(--bg-card); border: 1px solid var(--border-color);" onclick="loadTab('available')" id="tabAvailable">Available</button></li>
                <li class="nav-item"><button class="nav-link" style="color: var(--text-secondary); background: var(--bg-card); border: 1px solid var(--border-color);" onclick="loadTab('assigned')" id="tabAssigned">My Orders</button></li>
                <li class="nav-item"><button class="nav-link" style="color: var(--text-secondary); background: var(--bg-card); border: 1px solid var(--border-color);" onclick="loadTab('ready')" id="tabReady">Ready for Pickup</button></li>
            </ul>

            <div class="card">
                <div class="card-body" id="ordersContainer">
                    <div class="loading-spinner"><div class="spinner"></div></div>
                </div>
            </div>
        </div>
    </div>

    <div id="toastContainer" class="toast-container"></div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => loadTab('available'));

        async function loadTab(tab) {
            document.querySelectorAll('.nav-pills .nav-link').forEach(b => b.classList.remove('active'));
            document.getElementById('tab' + tab.charAt(0).toUpperCase() + tab.slice(1)).classList.add('active');

            const container = document.getElementById('ordersContainer');

            if (tab === 'available') {
                const data = await apiFetch('../api/orders.php?action=get_available');
                if (!data || data.length === 0) {
                    container.innerHTML = '<div class="empty-state"><i class="fas fa-check-circle" style="color: var(--accent-green); font-size: 48px;"></i><h5>No Orders Available</h5><p>All orders have been claimed.</p></div>';
                    return;
                }
                container.innerHTML = data.map(o => `
                    <div class="d-flex justify-content-between align-items-center p-3 fade-in" style="border-bottom: 1px solid var(--border-color);">
                        <div>
                            <h6 class="mb-1">${o.order_number} <span class="status-badge status-pending">${o.status}</span></h6>
                            <p class="text-muted mb-0" style="font-size: 13px;">${o.customer_name} &middot; KES ${parseFloat(o.total_amount).toLocaleString('en-KE', {minimumFractionDigits: 2})} &middot; ${formatDate(o.created_at)}</p>
                        </div>
                        <button class="btn-action btn-gold" onclick="claimOrder(${o.id})"><i class="fas fa-hand-paper me-1"></i>Claim</button>
                    </div>
                `).join('');
            } else if (tab === 'assigned') {
                const data = await apiFetch('../api/orders.php?action=get_assigned');
                if (!data || data.length === 0) {
                    container.innerHTML = '<div class="empty-state"><i class="fas fa-clipboard-list"></i><h5>No Active Orders</h5><p>You have no assigned orders.</p></div>';
                    return;
                }
                container.innerHTML = data.map(o => {
                    const statusClass = o.status === 'Claimed by Waiter' ? 'status-claimed' : o.status === 'Preparing' ? 'status-preparing' : o.status === 'Ready for Pickup' ? 'status-ready' : 'status-picked';
                    return `
                        <div class="d-flex justify-content-between align-items-center p-3 fade-in" style="border-bottom: 1px solid var(--border-color);">
                            <div style="flex:1;">
                                <h6 class="mb-1">${o.order_number} <span class="status-badge ${statusClass}">${o.status}</span></h6>
                                <p class="text-muted mb-0" style="font-size: 13px;">${o.customer_name} &middot; KES ${parseFloat(o.total_amount).toLocaleString('en-KE', {minimumFractionDigits: 2})}</p>
                            </div>
                            <div class="d-flex gap-1">
                                <button class="btn-action btn-outline-gold btn-sm" onclick="viewOrder(${o.id})"><i class="fas fa-eye"></i></button>
                                ${o.status === 'Ready for Pickup' ? `<button class="btn-action btn-gold btn-sm" onclick="pickupOrder(${o.id})"><i class="fas fa-box me-1"></i>Pick Up</button>` : ''}
                            </div>
                        </div>
                    `;
                }).join('');
            } else if (tab === 'ready') {
                const data = await apiFetch('../api/orders.php?action=list&status=Ready for Pickup');
                if (!data || data.length === 0) {
                    container.innerHTML = '<div class="empty-state"><i class="fas fa-box-open"></i><h5>No Orders Ready</h5><p>No orders are ready for pickup yet.</p></div>';
                    return;
                }
                container.innerHTML = data.map(o => `
                    <div class="d-flex justify-content-between align-items-center p-3 fade-in" style="border-bottom: 1px solid var(--border-color);">
                        <div>
                            <h6 class="mb-1">${o.order_number} <span class="status-badge status-ready">${o.status}</span></h6>
                            <p class="text-muted mb-0" style="font-size: 13px;">${o.customer_name} &middot; KES ${parseFloat(o.total_amount).toLocaleString('en-KE', {minimumFractionDigits: 2})}</p>
                        </div>
                        <button class="btn-action btn-gold" onclick="pickupOrder(${o.id})"><i class="fas fa-box me-1"></i>Pick Up</button>
                    </div>
                `).join('');
            }
        }

        async function claimOrder(orderId) {
            const result = await apiFetch('../api/orders.php?action=claim', { order_id: orderId });
            if (result.success) { showToast('Success', 'Order claimed!', 'success'); loadTab('available'); loadTab('assigned'); }
            else { showToast('Error', result.message, 'error'); }
        }

        async function pickupOrder(orderId) {
            const result = await apiFetch('../api/orders.php?action=update_status', { order_id: orderId, status: 'Picked Up' });
            if (result.success) { showToast('Success', 'Marked as Picked Up. Deliver to the customer.', 'success'); loadTab('assigned'); }
            else { showToast('Error', result.message, 'error'); }
        }

        async function viewOrder(orderId) {
            const data = await apiFetch(`../api/orders.php?action=get&id=${orderId}`);
            if (!data) return;

            const items = data.items ? data.items.map(i => `
                <tr><td>${i.product_name}</td><td>${i.quantity}</td><td>KES ${parseFloat(i.unit_price).toLocaleString('en-KE', {minimumFractionDigits: 2})}</td><td>KES ${(i.quantity * i.unit_price).toLocaleString('en-KE', {minimumFractionDigits: 2})}</td></tr>
            `).join('') : '';

            showToast('Order #' + data.order_number, `Customer: ${data.customer_name}\nTotal: KES ${parseFloat(data.total_amount).toLocaleString('en-KE', {minimumFractionDigits: 2})}`, 'info');
        }
    </script>
</body>
</html>
