<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$role = $_SESSION['user_role'];

switch ($role) {
    case 'admin':
        header('Location: admin/index.php');
        break;
    case 'waiter':
        header('Location: waiter/index.php');
        break;
    case 'counter':
        header('Location: counter/index.php');
        break;
    default:
        logout();
}
exit;
