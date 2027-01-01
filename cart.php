<?php
require_once 'includes/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $pid = (int)($_POST['product_id'] ?? 0);

    if ($action === 'update' && $pid > 0) {
        $qty = max(0, (int)($_POST['quantity'] ?? 0));
        if ($qty === 0) {
            unset($_SESSION['cart'][$pid]);
        } else {
            $_SESSION['cart'][$pid] = $qty;
        }
    } elseif ($action === 'remove' && $pid > 0) {
        unset($_SESSION['cart'][$pid]);
    } elseif ($action === 'clear') {
        $_SESSION['cart'] = [];
    }
    header("Location: cart.php");
    exit;
}

$cart_items = [];
$subtotal = 0.0;

if (!empty($_SESSION['cart'])) {
    $ids = array_keys($_SESSION['cart']);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
    $stmt->execute($ids);
    $products = $stmt->fetchAll();

    foreach ($products as $p) {
        $qty = min($_SESSION['cart'][$p['id']], (int)$p['stock']);
        if ($qty <= 0) continue;
        $line_total = $qty * (float)$p['price'];
        $subtotal += $line_total;
        $cart_items[] = [
            'product' => $p,
            'qty' => $qty,
            'line_total' => $line_total
        ];
    }
}

include 'includes/header.php';
?>
<div class="container py-4">
    <h2 class="fw-bold mb-4"><i class="bi bi-cart3"></i> Shopping Cart</h2>

    <?php if (empty($cart_items)): ?>
        <div class="card border-0 shadow-sm p-5 text-center">
            <h4 class="text-muted">Your shopping cart is empty</h4>
            <p class="mb-4">Explore our product catalog and add items to get started.</p>
            <div><a href="index.php" class="btn btn-primary">Browse Catalog</a></div>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Product</th>
                                    <th>Price</th>
                                    <th style="width: 150px;">Quantity</th>
                                    <th>Total</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($cart_items as $item): $p = $item['product']; ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-3">
                                                <img src="<?= e($p['image_url']) ?>" width="60" height="60" class="rounded object-fit-cover">
                                                <div>
                                                    <div class="fw-bold"><?= e($p['name']) ?></div>
                                                    <small class="text-muted">Max stock: <?= $p['stock'] ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td><?= CURRENCY . number_format((float)$p['price'], 2) ?></td>
                                        <td>
                                            <form method="POST" class="d-flex gap-1">
                                                <input type="hidden" name="action" value="update">
                                                <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                                                <input type="number" name="quantity" value="<?= $item['qty'] ?>" min="1" max="<?= $p['stock'] ?>" class="form-control form-control-sm">
                                                <button class="btn btn-sm btn-outline-secondary" title="Update"><i class="bi bi-arrow-repeat"></i></button>
                                            </form>
                                        </td>
                                        <td class="fw-bold"><?= CURRENCY . number_format($item['line_total'], 2) ?></td>
                                        <td>
                                            <form method="POST">
                                                <input type="hidden" name="action" value="remove">
                                                <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                                                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card border-0 shadow-sm p-4">
                    <h5 class="fw-bold mb-3">Order Summary</h5>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Subtotal</span>
                        <span><?= CURRENCY . number_format($subtotal, 2) ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Shipping</span>
                        <span class="text-success">Free</span>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between fw-bold fs-5 mb-4">
                        <span>Total</span>
                        <span class="text-primary"><?= CURRENCY . number_format($subtotal, 2) ?></span>
                    </div>
                    <a href="checkout.php" class="btn btn-primary w-100 btn-lg">Proceed to Checkout &rarr;</a>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
<?php include 'includes/footer.php'; ?>
