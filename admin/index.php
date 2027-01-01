<?php
require_once '../includes/config.php';
requireAdmin();

$tab = $_GET['tab'] ?? 'dashboard';
$msg = '';

// Handle Admin Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // 1. Add Product
    if ($action === 'add_product') {
        $stmt = $pdo->prepare("INSERT INTO products (category_id, name, description, price, stock, image_url, featured) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $_POST['category_id'] ?: null,
            trim($_POST['name']),
            trim($_POST['description']),
            (float)$_POST['price'],
            (int)$_POST['stock'],
            trim($_POST['image_url']) ?: 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=600&q=80',
            isset($_POST['featured']) ? 1 : 0
        ]);
        $msg = "Product added successfully.";
        $tab = 'products';
    }

    // 2. Edit Product
    if ($action === 'edit_product') {
        $stmt = $pdo->prepare("UPDATE products SET category_id=?, name=?, description=?, price=?, stock=?, image_url=?, featured=? WHERE id=?");
        $stmt->execute([
            $_POST['category_id'] ?: null,
            trim($_POST['name']),
            trim($_POST['description']),
            (float)$_POST['price'],
            (int)$_POST['stock'],
            trim($_POST['image_url']),
            isset($_POST['featured']) ? 1 : 0,
            (int)$_POST['id']
        ]);
        $msg = "Product updated successfully.";
        $tab = 'products';
    }

    // 3. Delete Product
    if ($action === 'delete_product') {
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([(int)$_POST['id']]);
        $msg = "Product deleted.";
        $tab = 'products';
    }

    // 4. Add Category
    if ($action === 'add_category') {
        $stmt = $pdo->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
        $stmt->execute([trim($_POST['name']), trim($_POST['description'])]);
        $msg = "Category created.";
        $tab = 'categories';
    }

    // 5. Update Order Status, Payment Status & Tracking Note
    if ($action === 'update_order') {
        $oid = (int)$_POST['order_id'];
        $ostatus = $_POST['order_status'];
        $pstatus = $_POST['payment_status'];
        $remark = trim($_POST['remarks']) ?: "Order status updated to {$ostatus} (Payment: {$pstatus}).";

        $stmt = $pdo->prepare("UPDATE orders SET order_status = ?, payment_status = ? WHERE id = ?");
        $stmt->execute([$ostatus, $pstatus, $oid]);

        $stmtTrack = $pdo->prepare("INSERT INTO order_tracking (order_id, status, remarks) VALUES (?, ?, ?)");
        $stmtTrack->execute([$oid, $ostatus, $remark]);

        $msg = "Order #{$oid} updated and customer tracking timeline logged.";
        $tab = 'orders';
    }

    // 6. Toggle User Role (Admin / User)
    if ($action === 'toggle_role') {
        $uid = (int)$_POST['user_id'];
        $new_role = $_POST['role'] === 'admin' ? 'admin' : 'user';
        if ($uid !== (int)$_SESSION['user_id']) {
            $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
            $stmt->execute([$new_role, $uid]);
            $msg = "User role updated.";
        }
        $tab = 'users';
    }
}

// Fetch Metrics
$total_revenue = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE order_status != 'Cancelled'")->fetchColumn();
$total_orders = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$total_products = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$total_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();

$categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();
$products = $pdo->query("SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.id DESC")->fetchAll();
$orders = $pdo->query("SELECT o.*, u.name AS customer_name, u.email AS customer_email FROM orders o JOIN users u ON o.user_id = u.id ORDER BY o.created_at DESC")->fetchAll();
$users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll();

include '../includes/header.php';
?>

<div class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0"><i class="bi bi-speedometer2 text-primary"></i> Admin Control Panel</h2>
        <ul class="nav nav-pills mt-2 mt-md-0">
            <li class="nav-item"><a class="nav-link <?= $tab === 'dashboard' ? 'active' : '' ?>" href="?tab=dashboard">Overview</a></li>
            <li class="nav-item"><a class="nav-link <?= $tab === 'products' ? 'active' : '' ?>" href="?tab=products">Products (<?= count($products) ?>)</a></li>
            <li class="nav-item"><a class="nav-link <?= $tab === 'orders' ? 'active' : '' ?>" href="?tab=orders">Orders &amp; Payments (<?= count($orders) ?>)</a></li>
            <li class="nav-item"><a class="nav-link <?= $tab === 'categories' ? 'active' : '' ?>" href="?tab=categories">Categories</a></li>
            <li class="nav-item"><a class="nav-link <?= $tab === 'users' ? 'active' : '' ?>" href="?tab=users">Users &amp; Roles</a></li>
            
        </ul>
    </div>

    <?php if ($msg): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= e($msg) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <!-- TAB 1: OVERVIEW DASHBOARD -->
    <?php if ($tab === 'dashboard'): ?>
        <div class="row g-4 mb-4">
            <div class="col-md-3">
                <div class="card border-0 shadow-sm p-3 bg-primary text-white">
                    <div class="small text-uppercase">Total Revenue</div>
                    <div class="fs-3 fw-bold"><?= CURRENCY . number_format((float)$total_revenue, 2) ?></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm p-3 bg-success text-white">
                    <div class="small text-uppercase">Total Orders</div>
                    <div class="fs-3 fw-bold"><?= $total_orders ?></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm p-3 bg-dark text-white">
                    <div class="small text-uppercase">Catalog Products</div>
                    <div class="fs-3 fw-bold"><?= $total_products ?></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm p-3 bg-info text-dark">
                    <div class="small text-uppercase">Registered Users</div>
                    <div class="fs-3 fw-bold"><?= $total_users ?></div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm p-4">
            <h5 class="fw-bold mb-3">Recent Orders &amp; Payment Methods</h5>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Order #</th>
                            <th>Customer</th>
                            <th>Amount</th>
                            <th>Payment Method</th>
                            <th>Payment Status</th>
                            <th>Order Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_slice($orders, 0, 8) as $o): ?>
                            <tr>
                                <td class="fw-bold"><?= e($o['order_number']) ?></td>
                                <td><?= e($o['customer_name']) ?></td>
                                <td><?= CURRENCY . number_format((float)$o['total_amount'], 2) ?></td>
                                <td><span class="badge bg-secondary"><?= e($o['payment_method']) ?></span></td>
                                <td><span class="badge <?= $o['payment_status'] === 'Paid' ? 'bg-success' : 'bg-warning text-dark' ?>"><?= e($o['payment_status']) ?></span></td>
                                <td><span class="badge bg-primary"><?= e($o['order_status']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <!-- TAB 2: MANAGE PRODUCTS -->
    <?php if ($tab === 'products'): ?>
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm p-4">
                    <h5 class="fw-bold mb-3">Add New Product</h5>
                    <form method="POST">
                        <input type="hidden" name="action" value="add_product">
                        <div class="mb-2">
                            <label class="form-label">Product Name</label>
                            <input type="text" name="name" class="form-control" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Category</label>
                            <select name="category_id" class="form-select">
                                <?php foreach ($categories as $c): ?>
                                    <option value="<?= $c['id'] ?>"><?= e($c['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="row">
                            <div class="col-6 mb-2">
                                <label class="form-label">Price (<?= CURRENCY ?>)</label>
                                <input type="number" step="0.01" name="price" class="form-control" required>
                            </div>
                            <div class="col-6 mb-2">
                                <label class="form-label">Stock Qty</label>
                                <input type="number" name="stock" class="form-control" value="20" required>
                            </div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Image URL</label>
                            <input type="url" name="image_url" class="form-control" placeholder="https://...">
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="2" required></textarea>
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" name="featured" id="featCheck">
                            <label class="form-check-label" for="featCheck">Mark as Featured</label>
                        </div>
                        <button class="btn btn-primary w-100">Add Product</button>
                    </form>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card border-0 shadow-sm p-3">
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Category</th>
                                    <th>Price</th>
                                    <th>Stock</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($products as $p): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <img src="<?= e($p['image_url']) ?>" width="40" height="40" class="rounded object-fit-cover">
                                                <strong><?= e($p['name']) ?></strong>
                                            </div>
                                        </td>
                                        <td><?= e($p['category_name'] ?? '-') ?></td>
                                        <td><?= CURRENCY . number_format((float)$p['price'], 2) ?></td>
                                        <td><?= $p['stock'] ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editModal<?= $p['id'] ?>">Edit</button>
                                            <form method="POST" class="d-inline" onsubmit="return confirm('Delete this product?');">
                                                <input type="hidden" name="action" value="delete_product">
                                                <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                                <button class="btn btn-sm btn-outline-danger">Delete</button>
                                            </form>
                                        </td>
                                    </tr>

                                    <!-- Edit Product Modal -->
                                    <div class="modal fade" id="editModal<?= $p['id'] ?>" tabindex="-1">
                                        <div class="modal-dialog">
                                            <form method="POST" class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Edit Product</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <input type="hidden" name="action" value="edit_product">
                                                    <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                                    <div class="mb-2">
                                                        <label class="form-label">Name</label>
                                                        <input type="text" name="name" class="form-control" value="<?= e($p['name']) ?>" required>
                                                    </div>
                                                    <div class="mb-2">
                                                        <label class="form-label">Category</label>
                                                        <select name="category_id" class="form-select">
                                                            <?php foreach ($categories as $c): ?>
                                                                <option value="<?= $c['id'] ?>" <?= $p['category_id'] == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>
                                                    <div class="row">
                                                        <div class="col-6 mb-2">
                                                            <label class="form-label">Price</label>
                                                            <input type="number" step="0.01" name="price" class="form-control" value="<?= $p['price'] ?>" required>
                                                        </div>
                                                        <div class="col-6 mb-2">
                                                            <label class="form-label">Stock</label>
                                                            <input type="number" name="stock" class="form-control" value="<?= $p['stock'] ?>" required>
                                                        </div>
                                                    </div>
                                                    <div class="mb-2">
                                                        <label class="form-label">Image URL</label>
                                                        <input type="url" name="image_url" class="form-control" value="<?= e($p['image_url']) ?>">
                                                    </div>
                                                    <div class="mb-2">
                                                        <label class="form-label">Description</label>
                                                        <textarea name="description" class="form-control" rows="2"><?= e($p['description']) ?></textarea>
                                                    </div>
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox" name="featured" <?= $p['featured'] ? 'checked' : '' ?>>
                                                        <label class="form-check-label">Featured</label>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button class="btn btn-primary">Save Changes</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- TAB 3: MANAGE ORDERS, PAYMENTS & TRACKING -->
    <?php if ($tab === 'orders'): ?>
        <div class="card border-0 shadow-sm p-4">
            <h5 class="fw-bold mb-3">Order Fulfillment, Payment Verification &amp; Shipment Tracking</h5>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Order &amp; Customer</th>
                            <th>Payment Details</th>
                            <th>Total</th>
                            <th>Update Status &amp; Tracking Note</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $o): ?>
                            <tr>
                                <td>
                                    <strong><?= e($o['order_number']) ?></strong><br>
                                    <span class="small"><?= e($o['customer_name']) ?> (<?= e($o['customer_email']) ?>)</span><br>
                                    <small class="text-muted"><?= e($o['shipping_address']) ?></small>
                                </td>
                                <td>
                                    <span class="badge bg-dark"><?= e($o['payment_method']) ?></span><br>
                                    <small class="text-muted">Ref: <code><?= e($o['transaction_id']) ?></code></small>
                                </td>
                                <td class="fw-bold"><?= CURRENCY . number_format((float)$o['total_amount'], 2) ?></td>
                                <td>
                                    <form method="POST" class="row g-2 align-items-center">
                                        <input type="hidden" name="action" value="update_order">
                                        <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                        <div class="col-md-3">
                                            <select name="order_status" class="form-select form-select-sm">
                                                <?php foreach (['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'] as $st): ?>
                                                    <option value="<?= $st ?>" <?= $o['order_status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <select name="payment_status" class="form-select form-select-sm">
                                                <?php foreach (['Pending', 'Paid', 'Failed', 'Refunded'] as $pst): ?>
                                                    <option value="<?= $pst ?>" <?= $o['payment_status'] === $pst ? 'selected' : '' ?>>Pay: <?= $pst ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <input type="text" name="remarks" class="form-control form-control-sm" placeholder="Tracking note (e.g. Dispatched via BlueDart)">
                                        </div>
                                        <div class="col-md-2">
                                            <button class="btn btn-sm btn-success w-100">Update</button>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <!-- TAB 4: CATEGORIES -->
    <?php if ($tab === 'categories'): ?>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="card border-0 shadow-sm p-4">
                    <h5 class="fw-bold mb-3">Add Category</h5>
                    <form method="POST">
                        <input type="hidden" name="action" value="add_category">
                        <div class="mb-3">
                            <label class="form-label">Category Name</label>
                            <input type="text" name="name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="2"></textarea>
                        </div>
                        <button class="btn btn-primary w-100">Create Category</button>
                    </form>
                </div>
            </div>
            <div class="col-md-8">
                <div class="card border-0 shadow-sm p-3">
                    <table class="table">
                        <thead><tr><th>ID</th><th>Name</th><th>Description</th></tr></thead>
                        <tbody>
                            <?php foreach ($categories as $c): ?>
                                <tr><td><?= $c['id'] ?></td><td><strong><?= e($c['name']) ?></strong></td><td><?= e($c['description']) ?></td></tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- TAB 5: ROLE-BASED USER MANAGEMENT -->
    <?php if ($tab === 'users'): ?>
        <div class="card border-0 shadow-sm p-4">
            <h5 class="fw-bold mb-3">Registered Users &amp; Role-Based Access Control</h5>
            <table class="table align-middle">
                <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Change Role</th></tr></thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td><?= e($u['name']) ?></td>
                            <td><?= e($u['email']) ?></td>
                            <td><?= e($u['phone']) ?></td>
                            <td><span class="badge <?= $u['role'] === 'admin' ? 'bg-warning text-dark' : 'bg-secondary' ?>"><?= strtoupper(e($u['role'])) ?></span></td>
                            <td>
                                <?php if ((int)$u['id'] !== (int)$_SESSION['user_id']): ?>
                                    <form method="POST" class="d-flex gap-2">
                                        <input type="hidden" name="action" value="toggle_role">
                                        <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                        <select name="role" class="form-select form-select-sm w-auto">
                                            <option value="user" <?= $u['role'] === 'user' ? 'selected' : '' ?>>User</option>
                                            <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                                        </select>
                                        <button class="btn btn-sm btn-outline-dark">Save</button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-muted small">Current Session</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
