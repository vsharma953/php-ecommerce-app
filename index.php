<?php
require_once 'includes/config.php';

$search = trim($_GET['q'] ?? '');
$cat_id = isset($_GET['category']) && is_numeric($_GET['category']) ? (int)$_GET['category'] : 0;

$categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();

$sql = "SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE 1=1";
$params = [];

if ($search !== '') {
    $sql .= " AND (p.name LIKE ? OR p.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($cat_id > 0) {
    $sql .= " AND p.category_id = ?";
    $params[] = $cat_id;
}
$sql .= " ORDER BY p.featured DESC, p.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="bg-primary text-white py-5 mb-4">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-8">
                <h1 class="display-5 fw-bold">Modern E-Commerce Storefront</h1>
                <p class="lead mb-0">Browse curated tech &amp; lifestyle gear with real-time cart, multi-gateway checkout, and live order tracking.</p>
            </div>
            <div class="col-lg-4 mt-3 mt-lg-0">
                <form method="GET" action="index.php" class="d-flex gap-2">
                    <input type="text" name="q" class="form-control" placeholder="Search products..." value="<?= e($search) ?>">
                    <button type="submit" class="btn btn-dark"><i class="bi bi-search"></i></button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="container">
    <!-- Category Filter Pills -->
    <div class="d-flex flex-wrap gap-2 mb-4 align-items-center">
        <span class="fw-semibold text-muted me-1">Filter:</span>
        <a href="index.php" class="btn btn-sm <?= $cat_id === 0 ? 'btn-dark' : 'btn-outline-dark' ?>">All Products</a>
        <?php foreach ($categories as $cat): ?>
            <a href="index.php?category=<?= $cat['id'] ?>" class="btn btn-sm <?= $cat_id === (int)$cat['id'] ? 'btn-dark' : 'btn-outline-dark' ?>">
                <?= e($cat['name']) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <div id="toast-alert" class="alert alert-success d-none position-fixed bottom-0 end-0 m-3 shadow" style="z-index:1055;"></div>

    <?php if (empty($products)): ?>
        <div class="alert alert-info">No products matched your search criteria. <a href="index.php">Reset filters</a>.</div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($products as $p): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 shadow-sm border-0 product-card">
                        <div class="position-relative">
                            <img src="<?= e($p['image_url']) ?>" class="card-img-top product-img" alt="<?= e($p['name']) ?>">
                            <?php if ($p['featured']): ?>
                                <span class="badge bg-warning text-dark position-absolute top-0 start-0 m-2">Featured</span>
                            <?php endif; ?>
                            <span class="badge bg-dark position-absolute bottom-0 end-0 m-2"><?= e($p['category_name'] ?? 'General') ?></span>
                        </div>
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title fw-bold"><?= e($p['name']) ?></h5>
                            <p class="card-text text-muted small flex-grow-1"><?= e($p['description']) ?></p>
                            <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top">
                                <div>
                                    <span class="fs-5 fw-bold text-primary"><?= CURRENCY . number_format((float)$p['price'], 2) ?></span>
                                    <div class="small <?= $p['stock'] > 0 ? 'text-success' : 'text-danger' ?>">
                                        <?= $p['stock'] > 0 ? "In Stock ({$p['stock']})" : "Out of Stock" ?>
                                    </div>
                                </div>
                                <button
                                    class="btn btn-primary btn-sm add-to-cart-btn"
                                    data-id="<?= $p['id'] ?>"
                                    <?= $p['stock'] <= 0 ? 'disabled' : '' ?>>
                                    <i class="bi bi-cart-plus"></i> Add to Cart
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
