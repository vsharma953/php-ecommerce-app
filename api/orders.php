<?php
require_once '../includes/config.php';
header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Authentication required']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    if (isAdmin()) {
        $stmt = $pdo->query("SELECT * FROM orders ORDER BY created_at DESC");
    } else {
        $stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
        $stmt->execute([$_SESSION['user_id']]);
    }
    $orders = $stmt->fetchAll();

    foreach ($orders as &$o) {
        $tStmt = $pdo->prepare("SELECT status, remarks, created_at FROM order_tracking WHERE order_id = ? ORDER BY created_at ASC");
        $tStmt->execute([$o['id']]);
        $o['tracking_history'] = $tStmt->fetchAll();
    }

    echo json_encode(['status' => 'success', 'data' => $orders]);
    exit;
}

if ($method === 'PUT' || $method === 'PATCH') {
    if (!isAdmin()) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'Admin authorization required']);
        exit;
    }
    $data = json_decode(file_get_contents('php://input'), true);
    $order_id = (int)($data['order_id'] ?? 0);
    $status = $data['order_status'] ?? 'Processing';
    $remarks = $data['remarks'] ?? "Status updated via API to {$status}";

    $stmt = $pdo->prepare("UPDATE orders SET order_status = ? WHERE id = ?");
    $stmt->execute([$status, $order_id]);

    $tStmt = $pdo->prepare("INSERT INTO order_tracking (order_id, status, remarks) VALUES (?, ?, ?)");
    $tStmt->execute([$order_id, $status, $remarks]);

    echo json_encode(['status' => 'success', 'message' => 'Order tracking updated']);
    exit;
}
?>
