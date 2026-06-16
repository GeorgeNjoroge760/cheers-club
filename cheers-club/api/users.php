<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/auth.php';

$action = $_GET['action'] ?? '';
$input = json_decode(file_get_contents('php://input'), true);
$pdo = getDB();

switch ($action) {
    case 'list_waiters':
        requireRole('admin');
        $stmt = $pdo->query("SELECT id, full_name, username, email, created_at FROM users WHERE role = 'waiter' ORDER BY full_name");
        echo json_encode($stmt->fetchAll());
        break;

    case 'list_counters':
        requireRole('admin');
        $stmt = $pdo->query("SELECT id, full_name, username, email, created_at FROM users WHERE role = 'counter' ORDER BY full_name");
        echo json_encode($stmt->fetchAll());
        break;

    case 'create':
        requireRole('admin');
        $fullName = $input['full_name'] ?? '';
        $username = $input['username'] ?? '';
        $email = $input['email'] ?? '';
        $password = $input['password'] ?? '';
        $role = $input['role'] ?? '';

        if (!$fullName || !$username || !$email || !$password || !$role) {
            echo json_encode(['success' => false, 'message' => 'All fields required']);
            exit;
        }

        // Check if username exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        if ($stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Username or email already exists']);
            exit;
        }

        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (full_name, username, email, password, role) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$fullName, $username, $email, $hashed, $role]);

        echo json_encode(['success' => true, 'message' => 'User created successfully']);
        break;

    case 'update':
        requireRole('admin');
        $id = $input['id'] ?? 0;
        $fullName = $input['full_name'] ?? '';
        $email = $input['email'] ?? '';
        $password = $input['password'] ?? '';

        if ($password) {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET full_name=?, email=?, password=? WHERE id=?");
            $stmt->execute([$fullName, $email, $hashed, $id]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET full_name=?, email=? WHERE id=?");
            $stmt->execute([$fullName, $email, $id]);
        }

        echo json_encode(['success' => true, 'message' => 'User updated']);
        break;

    case 'delete':
        requireRole('admin');
        $id = $input['id'] ?? 0;
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role != 'admin'");
        $stmt->execute([$id]);
        echo json_encode(['success' => true, 'message' => 'User deleted']);
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
