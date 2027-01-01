<?php
require_once '../includes/config.php';
header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    if (isset($_GET['id'])) {
        $stmt = $pdo->prepare("SELECT p.*, c.name AS category FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.id = ?");
        $stmt->execute([(int)$_GET['id']]);
        $product = $stmt->fetch();
        echo json_encode(['status' => 'success', 'data' => $product ?: null]);
    } else {
        $stmt = $pdo->query("SELECT p.*, c.name AS category FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.id DESC");
        echo json_encode(['status' => 'success', 'data' => $stmt->fetchAll()]);
    }
    exit;
}

if ($method === 'POST') {
    if (!isAdmin()) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'Admin authorization required']);
        exit;
    }
    $data = json_decode(file_get_contents('php://input'), true);
    $stmt = $pdo->prepare("INSERT INTO products (category_id, name, description, price, stock, image_url) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $data['category_id'] ?? null,
        $data['name'] ?? 'Untitled Product',
        $data['description'] ?? '',
        (float)($data['price'] ?? 0),
        (int)($data['stock'] ?? 0),
        $data['image_url'] ?? 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=600&q=80'
    ]);
    http_response_code(201);
    echo json_encode(['status' => 'success', 'product_id' => $pdo->lastInsertId()]);
    exit;
}

http_response_code(405);
echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
?>
