<?php
$role = $_SESSION['user_role'];
$userName = $_SESSION['user_name'];
$initials = '';
$nameParts = explode(' ', $userName);
foreach ($nameParts as $part) {
    $initials .= strtoupper(substr($part, 0, 1));
}
?>
<nav class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <div>
            <h3><i class="fas fa-glass-cheers me-2"></i>Cheers</h3>
            <small>Club Management System</small>
        </div>
    </div>

    <div class="sidebar-user">
        <div class="sidebar-user-avatar"><?php echo $initials; ?></div>
        <div class="sidebar-user-info">
            <h6><?php echo htmlspecialchars($userName); ?></h6>
            <small><span class="status-badge status-<?php echo $role === 'admin' ? 'delivered' : ($role === 'waiter' ? 'claimed' : 'preparing'); ?>" style="padding: 1px 8px; font-size: 10px;"><?php echo ucfirst($role); ?></span></small>
        </div>
    </div>

    <div class="sidebar-nav">
        <?php if ($role === 'admin'): ?>
            <div class="nav-section">Main</div>
            <a href="<?php echo BASE_URL; ?>admin/index.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : ''; ?>">
                <i class="fas fa-th-large"></i> Dashboard
            </a>

            <div class="nav-section">Management</div>
            <a href="<?php echo BASE_URL; ?>admin/products.php" class="nav-item">
                <i class="fas fa-wine-bottle"></i> Products
            </a>
            <a href="<?php echo BASE_URL; ?>admin/orders.php" class="nav-item">
                <i class="fas fa-clipboard-list"></i> Orders
            </a>
            <a href="<?php echo BASE_URL; ?>admin/inventory.php" class="nav-item">
                <i class="fas fa-warehouse"></i> Inventory
            </a>

            <div class="nav-section">Sales & Finance</div>
            <a href="<?php echo BASE_URL; ?>admin/receipts.php" class="nav-item">
                <i class="fas fa-receipt"></i> Receipts
            </a>
            <a href="<?php echo BASE_URL; ?>admin/sales.php" class="nav-item">
                <i class="fas fa-chart-line"></i> Sales
            </a>
            <a href="<?php echo BASE_URL; ?>admin/reports.php" class="nav-item">
                <i class="fas fa-file-alt"></i> Reports
            </a>

            <div class="nav-section">Staff</div>
            <a href="<?php echo BASE_URL; ?>admin/waiters.php" class="nav-item">
                <i class="fas fa-user-tie"></i> Waiters
            </a>
            <a href="<?php echo BASE_URL; ?>admin/counters.php" class="nav-item">
                <i class="fas fa-user-cog"></i> Counters
            </a>

        <?php elseif ($role === 'waiter'): ?>
            <div class="nav-section">Main</div>
            <a href="<?php echo BASE_URL; ?>waiter/index.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : ''; ?>">
                <i class="fas fa-th-large"></i> Dashboard
            </a>
            <a href="<?php echo BASE_URL; ?>waiter/orders.php" class="nav-item">
                <i class="fas fa-clipboard-list"></i> Orders
            </a>
            <a href="<?php echo BASE_URL; ?>waiter/history.php" class="nav-item">
                <i class="fas fa-history"></i> History
            </a>

        <?php elseif ($role === 'counter'): ?>
            <div class="nav-section">Main</div>
            <a href="<?php echo BASE_URL; ?>counter/index.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : ''; ?>">
                <i class="fas fa-th-large"></i> Dashboard
            </a>
            <a href="<?php echo BASE_URL; ?>counter/orders.php" class="nav-item">
                <i class="fas fa-clipboard-list"></i> Orders
            </a>
            <a href="<?php echo BASE_URL; ?>counter/history.php" class="nav-item">
                <i class="fas fa-history"></i> History
            </a>
        <?php endif; ?>

        <?php if ($role === 'admin'): ?>
        <div class="nav-section" style="margin-top: 10px;">System</div>
        <a href="<?php echo BASE_URL; ?>admin/settings.php" class="nav-item">
            <i class="fas fa-cog"></i> Settings
        </a>
        <?php endif; ?>

        <div class="nav-section" style="margin-top: 10px;">Account</div>
        <a href="<?php echo BASE_URL; ?>logout.php" class="nav-item" style="color: var(--accent);">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>
</nav>

<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>
