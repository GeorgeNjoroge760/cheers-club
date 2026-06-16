<?php
$pageTitle = 'Receipts';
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
    <style>
        @media print { .no-print { display: none !important; } }
    </style>
</head>
<body>
    <div class="wrapper">
        <?php include __DIR__ . '/../includes/sidebar.php'; ?>
        <div class="main-content">
            <div class="topbar">
                <div class="d-flex align-items-center gap-3">
                    <button class="mobile-toggle" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
                    <div class="topbar-left">
                        <h4>Receipts</h4>
                        <p>View and manage all receipts</p>
                    </div>
                </div>
            </div>

            <div class="filter-bar">
                <div class="search-box" style="flex: 1; max-width: 300px;">
                    <i class="fas fa-search"></i>
                    <input type="text" class="form-control" id="searchInput" placeholder="Search receipts..." onkeyup="loadReceipts()">
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Receipt #</th>
                                    <th>Order #</th>
                                    <th>Customer</th>
                                    <th>Total</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="receiptsBody">
                                <tr><td colspan="6" class="text-center">Loading...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Receipt Modal -->
    <div class="modal fade" id="receiptModal" tabindex="-1">
        <div class="modal-dialog modal-sm">
            <div class="modal-content">
                <div class="modal-body p-0" id="receiptContent"></div>
                <div class="modal-footer no-print justify-content-center">
                    <button class="btn btn-primary-custom" onclick="printReceipt()"><i class="fas fa-print me-2"></i>Print</button>
                    <button class="btn btn-outline-gold" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <div id="toastContainer" class="toast-container"></div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
    <script>
        let currentReceiptId = 0;

        document.addEventListener('DOMContentLoaded', loadReceipts);

        async function loadReceipts() {
            const search = document.getElementById('searchInput').value;
            let url = '../api/receipts.php?action=list';
            if (search) url += `&search=${encodeURIComponent(search)}`;

            const data = await apiFetch(url);
            const tbody = document.getElementById('receiptsBody');

            if (!data || data.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" class="text-center">No receipts found</td></tr>';
                return;
            }

            tbody.innerHTML = data.map(r => `
                <tr>
                    <td><strong>${r.receipt_number}</strong></td>
                    <td>${r.order_number}</td>
                    <td>${r.customer_name}</td>
                    <td>KES ${parseFloat(r.total_amount).toLocaleString('en-KE', {minimumFractionDigits: 2})}</td>
                    <td>${formatDate(r.generated_at)}</td>
                    <td>
                        <button class="btn-action btn-gold btn-sm" onclick="viewReceipt(${r.id})"><i class="fas fa-eye me-1"></i>View</button>
                    </td>
                </tr>
            `).join('');
        }

        async function viewReceipt(id) {
            currentReceiptId = id;
            const data = await apiFetch(`../api/receipts.php?action=get&id=${id}`);
            if (!data) return;

            const itemsHtml = data.items ? data.items.map(item => `
                <div class="receipt-item">
                    <span>${item.product_name} x${item.quantity}</span>
                    <span>KES ${(item.quantity * item.unit_price).toLocaleString('en-KE', {minimumFractionDigits: 2})}</span>
                </div>
            `).join('') : '';

            const content = document.getElementById('receiptContent');
            content.innerHTML = `
                <div class="receipt-box" id="receiptPrint">
                    <div class="receipt-header">
                        <h4>Cheers Club</h4>
                        <p style="margin:0; font-size:12px;">Bar & Lounge</p>
                        <p style="margin:0; font-size:11px;">${new Date().toLocaleDateString('en-KE', {year:'numeric',month:'long',day:'numeric'})}</p>
                    </div>
                    <div style="font-size:12px; margin-bottom:10px;">
                        <div><strong>Receipt:</strong> ${data.receipt_number}</div>
                        <div><strong>Order:</strong> ${data.order_number}</div>
                        <div><strong>Customer:</strong> ${data.customer_name}</div>
                        <div><strong>Waiter:</strong> ${data.waiter_name || 'N/A'}</div>
                        <div><strong>Payment:</strong> ${data.payment_method || 'Cash'}</div>
                    </div>
                    <div class="receipt-items">
                        ${itemsHtml}
                    </div>
                    <div class="receipt-total d-flex justify-content-between">
                        <span>TOTAL</span>
                        <span>KES ${parseFloat(data.total_amount).toLocaleString('en-KE', {minimumFractionDigits: 2})}</span>
                    </div>
                    <div style="text-align:center; margin-top:15px; font-size:11px; color:#999;">
                        <p>Thank you for your patronage!</p>
                    </div>
                </div>
            `;

            new bootstrap.Modal(document.getElementById('receiptModal')).show();
        }

        function printReceipt() {
            const content = document.getElementById('receiptPrint');
            if (!content) return;

            const printWin = window.open('', '_blank');
            printWin.document.write(`
                <html><head><title>Receipt</title>
                <style>
                    body { font-family: 'Courier New', monospace; padding: 20px; color: #333; max-width: 350px; margin: 0 auto; }
                    .text-center { text-align: center; }
                    .d-flex { display: flex; }
                    .justify-content-between { justify-content: space-between; }
                    .receipt-header { text-align: center; border-bottom: 1px dashed #ccc; padding-bottom: 15px; margin-bottom: 15px; }
                    .receipt-item { display: flex; justify-content: space-between; font-size: 13px; padding: 3px 0; }
                    .receipt-total { border-top: 1px dashed #ccc; padding-top: 10px; font-weight: 700; font-size: 16px; display: flex; justify-content: space-between; }
                </style></head>
                <body>${content.innerHTML}</body></html>
            `);
            printWin.document.close();
            printWin.focus();
            setTimeout(() => printWin.print(), 500);
        }
    </script>
</body>
</html>
