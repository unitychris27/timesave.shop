<?php
/**
 * Time Shop Save - Customer Shop Page
 * 
 * View individual shop details, products, add to cart.
 * 
 * @package TimeShopSave
 */

require_once __DIR__ . '/../config/config.php';

if (!isLoggedIn() || user()->role !== 'customer') {
    redirectWithFlash('/login.php', 'danger', 'Please login as a customer to continue.');
}

$shopId = (int)($_GET['id'] ?? 0);
if (!$shopId) {
    redirectWithFlash('/customer/explore.php', 'danger', 'Invalid shop.');
}

$db = db();
$shop = $db->query("SELECT s.*, sc.name as category_name FROM shops s LEFT JOIN shop_categories sc ON s.category_id = sc.id WHERE s.id = ?", [$shopId])->fetch();

if (!$shop) {
    redirectWithFlash('/customer/explore.php', 'danger', 'Shop not found.');
}

$category = sanitize($_GET['category'] ?? '');
$search = sanitize($_GET['search'] ?? '');

$where = 'WHERE p.shop_id = ? AND p.status = \'active\'';
$params = [$shopId];

if ($category) {
    $where .= ' AND p.category = ?';
    $params[] = $category;
}

if ($search) {
    $where .= ' AND (p.name LIKE ? OR p.description LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$products = $db->query("SELECT * FROM products p $where ORDER BY p.name", $params)->fetchAll();

// Get unique product categories for this shop
$categories = $db->query("SELECT DISTINCT category FROM products WHERE shop_id = ? AND status = 'active' AND category IS NOT NULL ORDER BY category", [$shopId])->fetchAll();

define('PAGE_TITLE', sanitize($shop['name']));
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container py-4">
    <!-- Shop Header -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
        <div class="shop-banner" style="background: linear-gradient(135deg, #198754, #0d6efd); height:200px;">
            <?php if ($shop['banner']): ?>
                <img src="/uploads/shops/<?= sanitize($shop['banner']) ?>" class="w-100 h-100 object-fit-cover" alt="">
            <?php endif; ?>
        </div>
        <div class="card-body">
            <div class="d-flex align-items-start gap-4" style="margin-top:-80px;">
                <div class="shop-logo" style="width:120px;height:120px;border-radius:50%;overflow:hidden;border:4px solid #fff;box-shadow:0 4px 12px rgba(0,0,0,0.1);flex-shrink:0;">
                    <?php if ($shop['logo']): ?>
                        <img src="/uploads/shops/<?= sanitize($shop['logo']) ?>" class="w-100 h-100 object-fit-cover" alt="">
                    <?php else: ?>
                        <div class="bg-success text-white d-flex align-items-center justify-content-center h-100 fs-1 fw-bold">
                            <?= strtoupper(substr($shop['name'], 0, 1)) ?>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="flex-grow-1 pt-4">
                    <h3 class="fw-bold mb-1"><?= sanitize($shop['name']) ?></h3>
                    <p class="text-muted mb-2"><?= sanitize($shop['category_name'] ?? 'General Store') ?></p>
                    <p class="mb-2"><?= nl2br(sanitize($shop['description'] ?? '')) ?></p>
                    <?php if ($shop['opening_hours']): ?>
                        <p class="small text-muted mb-0">
                            <i class="bi bi-clock me-1"></i><?= sanitize($shop['opening_hours']) ?>
                        </p>
                    <?php endif; ?>
                    <?php if ($shop['pickup_notes']): ?>
                        <p class="small text-muted mb-0">
                            <i class="bi bi-info-circle me-1"></i><?= sanitize($shop['pickup_notes']) ?>
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Search & Filter -->
    <div class="row mb-4">
        <div class="col-md-6">
            <form method="GET" action="/customer/shop.php" class="d-flex gap-2">
                <input type="hidden" name="id" value="<?= $shopId ?>">
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                    <input type="text" class="form-control" name="search" placeholder="Search products..." value="<?= sanitize($search) ?>">
                </div>
                <select name="category" class="form-select" style="max-width:160px;">
                    <option value="">All</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= sanitize($cat['category']) ?>" <?= $category === $cat['category'] ? 'selected' : '' ?>>
                            <?= sanitize($cat['category']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-success">Filter</button>
            </form>
        </div>
    </div>

    <!-- Products Grid -->
    <?php if (empty($products)): ?>
        <div class="text-center py-5">
            <i class="bi bi-box display-1 text-muted"></i>
            <h4 class="mt-3">No products available</h4>
            <p class="text-muted">This shop hasn't added any products yet.</p>
        </div>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($products as $product): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card border-0 shadow-sm h-100 rounded-4 product-card">
                        <div class="product-image" style="height:180px;overflow:hidden;border-radius:16px 16px 0 0;">
                            <?php if ($product['image']): ?>
                                <img src="/uploads/products/<?= sanitize($product['image']) ?>" class="w-100 h-100 object-fit-cover" alt="">
                            <?php else: ?>
                                <div class="bg-light d-flex align-items-center justify-content-center h-100">
                                    <i class="bi bi-image text-muted display-4"></i>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="card-body d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h6 class="fw-bold mb-0"><?= sanitize($product['name']) ?></h6>
                                <span class="badge bg-success rounded-pill"><?= number_format($product['price'], 2) ?> KES</span>
                            </div>
                            <p class="small text-muted mb-2 flex-grow-1"><?= substr(sanitize($product['description'] ?? ''), 0, 80) ?></p>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="small <?= $product['stock'] > 0 ? 'text-success' : 'text-danger' ?>">
                                    <?php if ($product['stock'] > 10): ?>
                                        <i class="bi bi-check-circle"></i> In Stock
                                    <?php elseif ($product['stock'] > 0): ?>
                                        <i class="bi bi-exclamation-triangle"></i> Only <?= $product['stock'] ?> left
                                    <?php else: ?>
                                        <i class="bi bi-x-circle"></i> Sold Out
                                    <?php endif; ?>
                                </span>
                                <?php if ($product['stock'] > 0): ?>
                                    <button class="btn btn-sm btn-outline-success rounded-pill add-to-cart" 
                                            data-product-id="<?= $product['id'] ?>"
                                            data-name="<?= sanitize($product['name']) ?>"
                                            data-price="<?= $product['price'] ?>"
                                            data-stock="<?= $product['stock'] ?>">
                                        <i class="bi bi-cart-plus"></i> Add
                                    </button>
                                <?php else: ?>
                                    <span class="badge bg-danger">Sold Out</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>