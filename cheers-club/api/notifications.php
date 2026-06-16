<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$pdo = getDB();
$userId = $_SESSION['user_id'];
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'list':
        $stmt = $pdo->prepare("SELECT * FROM notifications WHERE (user_id = ? OR user_id IS NULL) ORDER BY created_at DESC LIMIT 20");
        $stmt->execute([$userId]);
        echo json_encode($stmt->fetchAll());
        break;

    case 'unread_count':
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE (user_id = ? OR user_id IS NULL) AND is_read = 0");
        $stmt->execute([$userId]);
        echo json_encode(['count' => $stmt->fetchColumn()]);
        break;

    case 'mark_read':
        $id = $_GET['id'] ?? 0;
        markNotificationRead($id);
        echo json_encode(['success' => true]);
        break;

    case 'mark_all_read':
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE (user_id = ? OR user_id IS NULL)");
        $stmt->execute([$userId]);
        echo json_encode(['success' => true]);
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
