<?php
$pageTitle = 'Waiters';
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
                        <h4>Waiters</h4>
                        <p>Manage waiter accounts</p>
                    </div>
                </div>
                <div class="topbar-right">
                    <button class="btn btn-primary-custom" onclick="openUserModal('waiter')"><i class="fas fa-plus me-2"></i>Add Waiter</button>
                </div>
            </div>

            <!-- Waiter Performance -->
            <div class="card mb-4">
                <div class="card-header">Waiter Performance</div>
                <div class="card-body">
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr><th>Waiter</th><th>Orders Delivered</th><th>Total Sales</th><th>Avg Time</th></tr>
                            </thead>
                            <tbody id="performanceBody">
                                <tr><td colspan="4" class="text-center">Loading...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <span>Waiter Accounts</span>
                </div>
                <div class="card-body">
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr><th>Name</th><th>Username</th><th>Email</th><th>Created</th><th>Actions</th></tr>
                            </thead>
                            <tbody id="usersBody">
                                <tr><td colspan="5" class="text-center">Loading...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- User Modal -->
    <div class="modal fade" id="userModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="userModalTitle">Add Waiter</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="userForm">
                        <input type="hidden" id="userId" value="0">
                        <input type="hidden" id="userRole" value="waiter">
                        <div class="form-group">
                            <label class="form-label">Full Name</label>
                            <input type="text" class="form-control" id="userFullName" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Username</label>
                            <input type="text" class="form-control" id="userUsername" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" id="userEmail" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Password</label>
                            <input type="password" class="form-control" id="userPassword" placeholder="Leave empty to keep current">
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-gold" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary-custom" onclick="saveUser()">Save</button>
                </div>
            </div>
        </div>
    </div>

    <div id="toastContainer" class="toast-container"></div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
    <script>
        let userModal = null;

        document.addEventListener('DOMContentLoaded', function() {
            userModal = new bootstrap.Modal(document.getElementById('userModal'));
            loadUsers();
            loadPerformance();
        });

        async function loadUsers() {
            const data = await apiFetch('../api/users.php?action=list_waiters');
            const tbody = document.getElementById('usersBody');
            if (!data || data.length === 0) {
                tbody.innerHTML = '<tr><td colspan="5" class="text-center">No waiters found</td></tr>';
                return;
            }
            tbody.innerHTML = data.map(u => `
                <tr>
                    <td><strong>${u.full_name}</strong></td>
                    <td>${u.username}</td>
                    <td>${u.email}</td>
                    <td>${formatDate(u.created_at)}</td>
                    <td>
                        <button class="btn-action btn-gold btn-sm" onclick="editUser(${u.id},'${u.full_name}','${u.email}')"><i class="fas fa-edit"></i></button>
                        <button class="btn-action btn-danger-custom btn-sm" onclick="deleteUser(${u.id})"><i class="fas fa-trash"></i></button>
                    </td>
                </tr>
            `).join('');
        }

        async function loadPerformance() {
            const data = await apiFetch('../api/dashboard.php?action=waiter_performance');
            const tbody = document.getElementById('performanceBody');
            if (!data || data.length === 0) {
                tbody.innerHTML = '<tr><td colspan="4" class="text-center">No data</td></tr>';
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

        function openUserModal(role) {
            document.getElementById('userModalTitle').textContent = 'Add ' + role.charAt(0).toUpperCase() + role.slice(1);
            document.getElementById('userId').value = '0';
            document.getElementById('userRole').value = role;
            document.getElementById('userForm').reset();
            document.getElementById('userPassword').required = true;
            userModal.show();
        }

        function editUser(id, name, email) {
            document.getElementById('userModalTitle').textContent = 'Edit User';
            document.getElementById('userId').value = id;
            document.getElementById('userFullName').value = name;
            document.getElementById('userEmail').value = email;
            document.getElementById('userPassword').required = false;
            userModal.show();
        }

        async function saveUser() {
            const id = document.getElementById('userId').value;
            const data = {
                full_name: document.getElementById('userFullName').value,
                email: document.getElementById('userEmail').value,
                role: document.getElementById('userRole').value
            };

            if (id === '0') {
                data.username = document.getElementById('userUsername').value;
                data.password = document.getElementById('userPassword').value;
                if (!data.username || !data.password) {
                    showToast('Error', 'Username and password required', 'error');
                    return;
                }
                const result = await apiFetch('../api/users.php?action=create', data);
                if (result.success) { showToast('Success', 'User created', 'success'); userModal.hide(); loadUsers(); }
                else { showToast('Error', result.message, 'error'); }
            } else {
                data.id = id;
                const pwd = document.getElementById('userPassword').value;
                if (pwd) data.password = pwd;
                const result = await apiFetch('../api/users.php?action=update', data);
                if (result.success) { showToast('Success', 'User updated', 'success'); userModal.hide(); loadUsers(); }
                else { showToast('Error', result.message, 'error'); }
            }
        }

        async function deleteUser(id) {
            if (!await confirmAction('Delete this user?')) return;
            const result = await apiFetch('../api/users.php?action=delete', { id });
            if (result.success) { showToast('Success', 'User deleted', 'success'); loadUsers(); }
        }
    </script>
</body>
</html>
