<?php
require_once '../includes/config.php';
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
$action = $input['action'] ?? 'get';
$product_id = (int)($input['product_id'] ?? 0);
$qty = max(1, (int)($input['quantity'] ?? 1));

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if ($action === 'add' && $product_id > 0) {
    $stmt = $pdo->prepare("SELECT id, name, stock FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();

    if (!$product) {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'Product not found']);
        exit;
    }

    $current = $_SESSION['cart'][$product_id] ?? 0;
    if ($current + $qty > (int)$product['stock']) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Requested quantity exceeds available stock']);
        exit;
    }

    $_SESSION['cart'][$product_id] = $current + $qty;
    echo json_encode([
        'status' => 'success',
        'message' => "{$product['name']} added to cart",
        'cart_count' => getCartCount()
    ]);
    exit;
}

echo json_encode([
    'status' => 'success',
    'cart' => $_SESSION['cart'],
    'cart_count' => getCartCount()
]);
?>
