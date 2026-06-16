<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/auth.php';

$action = $_GET['action'] ?? '';
$input = json_decode(file_get_contents('php://input'), true);
$pdo = getDB();

switch ($action) {
    case 'list':
        $category = $_GET['category'] ?? '';
        $search = $_GET['search'] ?? '';

        $sql = "SELECT * FROM products WHERE 1=1";
        $params = [];

        if ($category) {
            $sql .= " AND category = ?";
            $params[] = $category;
        }
        if ($search) {
            $sql .= " AND (name LIKE ? OR category LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }
        $sql .= " ORDER BY category, name";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        echo json_encode($stmt->fetchAll());
        break;

    case 'get':
        $id = $_GET['id'] ?? 0;
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$id]);
        $product = $stmt->fetch();
        if ($product) {
            $product['image_url'] = $product['image'] ? BASE_URL . 'uploads/products/' . $product['image'] : '';
        }
        echo json_encode($product);
        break;

    case 'create':
        requireRole('admin');
        $name = $input['name'] ?? '';
        $category = $input['category'] ?? '';
        $description = $input['description'] ?? '';
        $price = $input['price'] ?? 0;
        $stock = $input['stock_quantity'] ?? 0;
        $minStock = $input['minimum_stock'] ?? 10;

        if (!$name || !$category || !$price) {
            echo json_encode(['success' => false, 'message' => 'Required fields missing']);
            exit;
        }

        $stmt = $pdo->prepare("INSERT INTO products (name, category, description, price, stock_quantity, minimum_stock) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $category, $description, $price, $stock, $minStock]);
        echo json_encode(['success' => true, 'message' => 'Product created', 'id' => $pdo->lastInsertId()]);
        break;

    case 'update':
        requireRole('admin');
        $id = $input['id'] ?? 0;
        $name = $input['name'] ?? '';
        $category = $input['category'] ?? '';
        $description = $input['description'] ?? '';
        $price = $input['price'] ?? 0;
        $minStock = $input['minimum_stock'] ?? 10;

        $stmt = $pdo->prepare("UPDATE products SET name=?, category=?, description=?, price=?, minimum_stock=? WHERE id=?");
        $stmt->execute([$name, $category, $description, $price, $minStock, $id]);
        echo json_encode(['success' => true, 'message' => 'Product updated']);
        break;

    case 'update_stock':
        requireLogin();
        $id = $input['id'] ?? 0;
        $quantity = $input['quantity'] ?? 0;
        $changeType = $input['change_type'] ?? 'adjustment';

        $stmt = $pdo->prepare("SELECT stock_quantity FROM products WHERE id = ?");
        $stmt->execute([$id]);
        $product = $stmt->fetch();

        if (!$product) {
            echo json_encode(['success' => false, 'message' => 'Product not found']);
            exit;
        }

        $previousStock = $product['stock_quantity'];
        $newStock = ($changeType === 'incoming') ? $previousStock + $quantity : $previousStock - $quantity;

        if ($newStock < 0) {
            echo json_encode(['success' => false, 'message' => 'Insufficient stock']);
            exit;
        }

        $stmt = $pdo->prepare("UPDATE products SET stock_quantity = ? WHERE id = ?");
        $stmt->execute([$newStock, $id]);

        logInventoryChange($id, $previousStock, $newStock, $changeType, $_SESSION['user_id'], $input['notes'] ?? '');
        echo json_encode(['success' => true, 'message' => 'Stock updated']);
        break;

    case 'upload_image':
        requireRole('admin');
        $productId = $_POST['id'] ?? 0;
        if (!isset($_FILES['image'])) {
            echo json_encode(['success' => false, 'message' => 'No image uploaded']);
            exit;
        }

        $file = $_FILES['image'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

        if (!in_array($ext, $allowed)) {
            echo json_encode(['success' => false, 'message' => 'Invalid file type']);
            exit;
        }

        $filename = 'product_' . $productId . '_' . time() . '.' . $ext;
        $dest = UPLOAD_PATH . $filename;

        if (move_uploaded_file($file['tmp_name'], $dest)) {
            $stmt = $pdo->prepare("UPDATE products SET image = ? WHERE id = ?");
            $stmt->execute([$filename, $productId]);
            echo json_encode(['success' => true, 'message' => 'Image uploaded']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Upload failed']);
        }
        break;

    case 'delete':
        requireRole('admin');
        $id = $input['id'] ?? 0;
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['success' => true, 'message' => 'Product deleted']);
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
