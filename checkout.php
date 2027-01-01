<?php
require_once 'includes/config.php';
requireLogin();

if (empty($_SESSION['cart'])) {
    header("Location: cart.php");
    exit;
}

$stmtUser = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmtUser->execute([$_SESSION['user_id']]);
$user = $stmtUser->fetch();

$ids = array_keys($_SESSION['cart']);
$placeholders = implode(',', array_fill(0, count($ids), '?'));
$stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
$stmt->execute($ids);
$products = $stmt->fetchAll();

$cart_items = [];
$total = 0.0;
foreach ($products as $p) {
    $qty = min($_SESSION['cart'][$p['id']], (int)$p['stock']);
    if ($qty <= 0) continue;
    $line = $qty * (float)$p['price'];
    $total += $line;
    $cart_items[] = ['product' => $p, 'qty' => $qty, 'line' => $line];
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $shipping_address = trim($_POST['shipping_address'] ?? '');
    $payment_method = $_POST['payment_method'] ?? 'COD';
    $notes = trim($_POST['notes'] ?? '');

    $allowed_methods = ['COD', 'UPI', 'Credit/Debit Card', 'Net Banking', 'Wallet'];
    if (!in_array($payment_method, $allowed_methods, true)) {
        $payment_method = 'COD';
    }

    // Validate payment-specific fields
    $transaction_id = null;
    $payment_status = 'Pending';

    if ($payment_method === 'UPI') {
        $upi_id = trim($_POST['upi_id'] ?? '');
        if (!preg_match('/^[a-zA-Z0-9.\-_]{2,}@[a-zA-Z]{2,}$/', $upi_id)) {
            $error = "Please enter a valid UPI ID (e.g., name@upi).";
        } else {
            $transaction_id = 'UPI-' . strtoupper(bin2hex(random_bytes(5)));
            $payment_status = 'Paid';
        }
    } elseif ($payment_method === 'Credit/Debit Card') {
        $card_num = preg_replace('/\s+/', '', $_POST['card_number'] ?? '');
        $card_exp = trim($_POST['card_expiry'] ?? '');
        $card_cvv = trim($_POST['card_cvv'] ?? '');
        if (strlen($card_num) < 12 || $card_exp === '' || strlen($card_cvv) < 3) {
            $error = "Please enter valid Credit/Debit Card details.";
        } else {
            $transaction_id = 'CARD-' . strtoupper(bin2hex(random_bytes(5)));
            $payment_status = 'Paid';
        }
    } elseif ($payment_method === 'Net Banking') {
        $bank_name = trim($_POST['bank_name'] ?? '');
        if ($bank_name === '') {
            $error = "Please select your bank for Net Banking.";
        } else {
            $transaction_id = 'NB-' . strtoupper(bin2hex(random_bytes(5)));
            $payment_status = 'Paid';
        }
    } elseif ($payment_method === 'Wallet') {
        $wallet_provider = trim($_POST['wallet_provider'] ?? '');
        if ($wallet_provider === '') {
            $error = "Please select a digital wallet provider.";
        } else {
            $transaction_id = 'WLT-' . strtoupper(bin2hex(random_bytes(5)));
            $payment_status = 'Paid';
        }
    } else {
        // Cash on Delivery
        $transaction_id = 'COD-' . strtoupper(bin2hex(random_bytes(4)));
        $payment_status = 'Pending';
    }

    if ($shipping_address === '') {
        $error = "Shipping address is required.";
    }

    if ($error === '') {
        try {
            $pdo->beginTransaction();

            $order_number = 'ORD-' . date('Ymd') . '-' . rand(1000, 9999);
            $stmtOrder = $pdo->prepare("
                INSERT INTO orders (user_id, order_number, total_amount, payment_method, payment_status, transaction_id, order_status, shipping_address, notes)
                VALUES (?, ?, ?, ?, ?, ?, 'Pending', ?, ?)
            ");
            $stmtOrder->execute([
                $_SESSION['user_id'],
                $order_number,
                $total,
                $payment_method,
                $payment_status,
                $transaction_id,
                $shipping_address,
                $notes
            ]);
            $order_id = $pdo->lastInsertId();

            $stmtItem = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
            $stmtStock = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?");

            foreach ($cart_items as $item) {
                $p = $item['product'];
                $stmtItem->execute([$order_id, $p['id'], $item['qty'], $p['price']]);
                $stmtStock->execute([$item['qty'], $p['id'], $item['qty']]);
            }

            $remark = ($payment_status === 'Paid')
                ? "Order placed and payment confirmed via {$payment_method} (Ref: {$transaction_id})."
                : "Order placed via Cash on Delivery. Payment due upon delivery.";

            $stmtTrack = $pdo->prepare("INSERT INTO order_tracking (order_id, status, remarks) VALUES (?, 'Pending', ?)");
            $stmtTrack->execute([$order_id, $remark]);

            $pdo->commit();
            $_SESSION['cart'] = [];

            header("Location: orders.php?success=" . urlencode($order_number));
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Checkout failed: " . $e->getMessage();
        }
    }
}

include 'includes/header.php';
?>
<div class="container py-4">
    <h2 class="fw-bold mb-4"><i class="bi bi-shield-lock"></i> Secure Checkout</h2>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" class="row g-4">
        <div class="col-lg-7">
            <!-- Shipping Information -->
            <div class="card border-0 shadow-sm p-4 mb-4">
                <h5 class="fw-bold mb-3">1. Delivery Address</h5>
                <div class="mb-3">
                    <label class="form-label">Recipient Name</label>
                    <input type="text" class="form-control" value="<?= e($user['name']) ?>" disabled>
                </div>
                <div class="mb-3">
                    <label class="form-label">Full Shipping Address</label>
                    <textarea name="shipping_address" class="form-control" rows="3" required><?= e($user['address']) ?></textarea>
                </div>
                <div class="mb-0">
                    <label class="form-label">Delivery Instructions (Optional)</label>
                    <input type="text" name="notes" class="form-control" placeholder="e.g., Leave at front desk">
                </div>
            </div>

            <!-- Multiple Payment Methods -->
            <div class="card border-0 shadow-sm p-4">
                <h5 class="fw-bold mb-3">2. Select Payment Method</h5>
                <div class="list-group mb-3" id="paymentMethods">
                    <label class="list-group-item d-flex gap-3 align-items-center">
                        <input class="form-check-input flex-shrink-0" type="radio" name="payment_method" value="UPI" checked onchange="togglePaymentFields()">
                        <div>
                            <strong><i class="bi bi-qr-code-scan text-success"></i> UPI Instant Pay</strong>
                            <small class="d-block text-muted">Google Pay, PhonePe, Paytm, BHIM UPI</small>
                        </div>
                    </label>
                    <label class="list-group-item d-flex gap-3 align-items-center">
                        <input class="form-check-input flex-shrink-0" type="radio" name="payment_method" value="Credit/Debit Card" onchange="togglePaymentFields()">
                        <div>
                            <strong><i class="bi bi-credit-card text-primary"></i> Credit / Debit Card</strong>
                            <small class="d-block text-muted">Visa, Mastercard, RuPay, Amex</small>
                        </div>
                    </label>
                    <label class="list-group-item d-flex gap-3 align-items-center">
                        <input class="form-check-input flex-shrink-0" type="radio" name="payment_method" value="Net Banking" onchange="togglePaymentFields()">
                        <div>
                            <strong><i class="bi bi-bank text-info"></i> Net Banking</strong>
                            <small class="d-block text-muted">All major Indian &amp; international banks</small>
                        </div>
                    </label>
                    <label class="list-group-item d-flex gap-3 align-items-center">
                        <input class="form-check-input flex-shrink-0" type="radio" name="payment_method" value="Wallet" onchange="togglePaymentFields()">
                        <div>
                            <strong><i class="bi bi-wallet2 text-warning"></i> Digital Wallets</strong>
                            <small class="d-block text-muted">PayPal, Amazon Pay, Paytm Wallet</small>
                        </div>
                    </label>
                    <label class="list-group-item d-flex gap-3 align-items-center">
                        <input class="form-check-input flex-shrink-0" type="radio" name="payment_method" value="COD" onchange="togglePaymentFields()">
                        <div>
                            <strong><i class="bi bi-cash-stack text-secondary"></i> Cash on Delivery (COD)</strong>
                            <small class="d-block text-muted">Pay with cash or QR when your package arrives</small>
                        </div>
                    </label>
                </div>

                <!-- Dynamic Payment Input Panels -->
                <div id="panel-UPI" class="payment-panel p-3 bg-light rounded border">
                    <label class="form-label fw-semibold">Enter UPI ID</label>
                    <input type="text" name="upi_id" class="form-control" placeholder="username@okaxis" value="customer@upi">
                </div>

                <div id="panel-Card" class="payment-panel p-3 bg-light rounded border d-none">
                    <div class="mb-2">
                        <label class="form-label fw-semibold">Card Number</label>
                        <input type="text" name="card_number" class="form-control" placeholder="4532 0151 1283 0366" maxlength="19">
                    </div>
                    <div class="row">
                        <div class="col-6">
                            <label class="form-label fw-semibold">Expiry (MM/YY)</label>
                            <input type="text" name="card_expiry" class="form-control" placeholder="08/29" maxlength="5">
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold">CVV</label>
                            <input type="password" name="card_cvv" class="form-control" placeholder="123" maxlength="4">
                        </div>
                    </div>
                </div>

                <div id="panel-NetBanking" class="payment-panel p-3 bg-light rounded border d-none">
                    <label class="form-label fw-semibold">Choose Bank</label>
                    <select name="bank_name" class="form-select">
                        <option value="HDFC Bank">HDFC Bank</option>
                        <option value="ICICI Bank">ICICI Bank</option>
                        <option value="State Bank of India">State Bank of India (SBI)</option>
                        <option value="Axis Bank">Axis Bank</option>
                    </select>
                </div>

                <div id="panel-Wallet" class="payment-panel p-3 bg-light rounded border d-none">
                    <label class="form-label fw-semibold">Select Wallet</label>
                    <select name="wallet_provider" class="form-select">
                        <option value="Amazon Pay">Amazon Pay</option>
                        <option value="PayPal">PayPal</option>
                        <option value="Paytm Wallet">Paytm Wallet</option>
                    </select>
                </div>

                <div id="panel-COD" class="payment-panel p-3 bg-light rounded border d-none">
                    <p class="mb-0 small text-muted"><i class="bi bi-info-circle"></i> No advance payment needed. Pay <?= CURRENCY . number_format($total, 2) ?> upon delivery.</p>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card border-0 shadow-sm p-4">
                <h5 class="fw-bold mb-3">Order Items (<?= count($cart_items) ?>)</h5>
                <ul class="list-group list-group-flush mb-3">
                    <?php foreach ($cart_items as $item): ?>
                        <li class="list-group-item d-flex justify-content-between px-0">
                            <div>
                                <span class="fw-semibold"><?= e($item['product']['name']) ?></span>
                                <small class="d-block text-muted">Qty: <?= $item['qty'] ?></small>
                            </div>
                            <span><?= CURRENCY . number_format($item['line'], 2) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <div class="d-flex justify-content-between fw-bold fs-5 border-top pt-3 mb-4">
                    <span>Amount Payable</span>
                    <span class="text-primary"><?= CURRENCY . number_format($total, 2) ?></span>
                </div>
                <button type="submit" class="btn btn-success btn-lg w-100">
                    <i class="bi bi-check2-circle"></i> Confirm &amp; Place Order
                </button>
            </div>
        </div>
    </form>
</div>
<?php include 'includes/footer.php'; ?>
