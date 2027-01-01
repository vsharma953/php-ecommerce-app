<?php
require_once 'includes/config.php';
requireLogin();

$stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$_SESSION['user_id']]);
$orders = $stmt->fetchAll();

include 'includes/header.php';
?>
<div class="container py-4">
    <h2 class="fw-bold mb-4"><i class="bi bi-box-seam"></i> My Orders &amp; Live Tracking</h2>

    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <strong>Order Placed Successfully!</strong> Your tracking ID is <code><?= e($_GET['success']) ?></code>.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (empty($orders)): ?>
        <div class="card border-0 shadow-sm p-5 text-center">
            <h5 class="text-muted">You haven't placed any orders yet.</h5>
            <div class="mt-3"><a href="index.php" class="btn btn-primary">Start Shopping</a></div>
        </div>
    <?php else: ?>
        <?php foreach ($orders as $order): ?>
            <?php
            $stmtItems = $pdo->prepare("
                SELECT oi.*, p.name, p.image_url
                FROM order_items oi
                JOIN products p ON oi.product_id = p.id
                WHERE oi.order_id = ?
            ");
            $stmtItems->execute([$order['id']]);
            $items = $stmtItems->fetchAll();

            $stmtTrack = $pdo->prepare("SELECT * FROM order_tracking WHERE order_id = ? ORDER BY created_at ASC");
            $stmtTrack->execute([$order['id']]);
            $tracks = $stmtTrack->fetchAll();

            $steps = ['Pending', 'Processing', 'Shipped', 'Delivered'];
            $currentIdx = array_search($order['order_status'], $steps);
            ?>
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <span class="fw-bold text-primary"><?= e($order['order_number']) ?></span>
                        <span class="text-muted small ms-2">Placed on <?= date('M d, Y h:i A', strtotime($order['created_at'])) ?></span>
                    </div>
                    <div class="d-flex gap-2 align-items-center">
                        <span class="badge bg-info text-dark">Payment: <?= e($order['payment_method']) ?> (<?= e($order['payment_status']) ?>)</span>
                        <span class="badge <?= $order['order_status'] === 'Cancelled' ? 'bg-danger' : 'bg-success' ?>">
                            <?= e($order['order_status']) ?>
                        </span>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Visual Progress Bar -->
                    <?php if ($order['order_status'] !== 'Cancelled'): ?>
                        <div class="row text-center mb-4">
                            <?php foreach ($steps as $idx => $step): ?>
                                <div class="col-3">
                                    <div class="p-2 rounded <?= ($currentIdx !== false && $idx <= $currentIdx) ? 'bg-primary text-white fw-bold' : 'bg-light text-muted' ?>">
                                        <?= $step ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div class="row">
                        <div class="col-md-7">
                            <h6 class="fw-bold">Items Ordered</h6>
                            <ul class="list-group list-group-flush mb-3">
                                <?php foreach ($items as $it): ?>
                                    <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                                        <div class="d-flex align-items-center gap-2">
                                            <img src="<?= e($it['image_url']) ?>" width="45" height="45" class="rounded object-fit-cover">
                                            <div>
                                                <div><?= e($it['name']) ?></div>
                                                <small class="text-muted">Qty: <?= $it['quantity'] ?> &times; <?= CURRENCY . number_format((float)$it['price'], 2) ?></small>
                                            </div>
                                        </div>
                                        <span class="fw-semibold"><?= CURRENCY . number_format($it['quantity'] * $it['price'], 2) ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                            <div class="small text-muted">
                                <strong>Transaction Ref:</strong> <code><?= e($order['transaction_id']) ?></code><br>
                                <strong>Shipping Address:</strong> <?= e($order['shipping_address']) ?>
                            </div>
                        </div>

                        <div class="col-md-5 border-start">
                            <h6 class="fw-bold">Tracking Timeline</h6>
                            <ul class="list-unstyled timeline-list">
                                <?php foreach ($tracks as $tr): ?>
                                    <li class="mb-3 ps-3 border-start border-2 border-primary">
                                        <div class="fw-semibold small"><?= e($tr['status']) ?> &mdash; <span class="text-muted"><?= date('M d, H:i', strtotime($tr['created_at'])) ?></span></div>
                                        <div class="small text-secondary"><?= e($tr['remarks']) ?></div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                </div>
                <div class="card-footer bg-light d-flex justify-content-between">
                    <span class="text-muted small">Order ID #<?= $order['id'] ?></span>
                    <strong class="fs-6">Total Paid: <?= CURRENCY . number_format((float)$order['total_amount'], 2) ?></strong>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
<?php include 'includes/footer.php'; ?>
