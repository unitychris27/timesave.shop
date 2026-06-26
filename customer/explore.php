<?php
/**
 * Time Shop Save - Customer Explore (Marketplace)
 * 
 * Browse shops, search, filter by category, view shop cards.
 * 
 * @package TimeShopSave
 */

require_once __DIR__ . '/../config/config.php';

if (!isLoggedIn() || user()->role !== 'customer') {
    redirectWithFlash('/login.php', 'danger', 'Please login as a customer to continue.');
}

$search = sanitize($_GET['search'] ?? '');
$category = sanitize($_GET['category'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 12;
$offset = ($page - 1) * $limit;

$db = db();

// Build query
$where = 'WHERE s.status = \'active\'';
$params = [];

if ($search) {
    $where .= ' AND (s.name LIKE ? OR s.description LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($category) {
    $where .= ' AND s.category_id = ?';
    $params[] = (int)$category;
}

// Get total count
$countSql = "SELECT COUNT(*) FROM shops s $where";
$total = $db->query($countSql, $params)->fetchColumn();
$totalPages = ceil($total / $limit);

// Get shops
$sql = "SELECT s.*, sc.name as category_name, 
        (SELECT COUNT(*) FROM products WHERE shop_id = s.id AND status = 'active') as product_count
        FROM shops s 
        LEFT JOIN shop_categories sc ON s.category_id = sc.id 
        $where 
        ORDER BY s.created_at DESC 
        LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$shops = $db->query($sql, $params)->fetchAll();

// Get categories for filter
$categories = $db->query("SELECT * FROM shop_categories ORDER BY name")->fetchAll();

define('PAGE_TITLE', 'Explore Shops');
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container py-4">
    <!-- Search & Filter -->
    <div class="row mb-4">
        <div class="col-md-8 mx-auto">
            <form method="GET" action="/customer/explore.php" class="d-flex gap-2">
                <div class="input-group input-group-lg">
                    <span class="input-group-text bg-white border-end-0"><i class="bi bi-search"></i></span>
                    <input type="text" class="form-control border-start-0" name="search" 
                           placeholder="Search shops or products..." value="<?= sanitize($search) ?>">
                </div>
                <select name="category" class="form-select form-select-lg" style="max-width:200px;">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= $category == $cat['id'] ? 'selected' : '' ?>>
                            <?= sanitize($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-success btn-lg px-4">Search</button>
            </form>
        </div>
    </div>

    <!-- Category Pills -->
    <div class="mb-4 overflow-auto">
        <div class="d-flex gap-2">
            <a href="/customer/explore.php" class="btn btn-sm <?= !$category ? 'btn-success' : 'btn-outline-success' ?> rounded-pill">
                All
            </a>
            <?php foreach ($categories as $cat): ?>
                <a href="/customer/explore.php?category=<?= $cat['id'] ?>" 
                   class="btn btn-sm <?= $category == $cat['id'] ? 'btn-success' : 'btn-outline-success' ?> rounded-pill">
                    <?= sanitize($cat['name']) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Results -->
    <?php if (empty($shops)): ?>
        <div class="text-center py-5">
            <i class="bi bi-shop display-1 text-muted"></i>
            <h4 class="mt-3">No shops found</h4>
            <p class="text-muted">Try adjusting your search or filter.</p>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($shops as $shop): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card border-0 shadow-sm h-100 rounded-4 overflow-hidden shop-card">
                        <div class="shop-banner" style="background: linear-gradient(135deg, #198754, #0d6efd); height:120px;">
                            <?php if ($shop['banner']): ?>
                                <img src="/uploads/shops/<?= sanitize($shop['banner']) ?>" class="w-100 h-100 object-fit-cover" alt="">
                            <?php endif; ?>
                        </div>
                        <div class="card-body text-center position-relative" style="margin-top:-40px;">
                            <div class="shop-logo mx-auto mb-3" style="width:80px;height:80px;border-radius:50%;overflow:hidden;border:3px solid #fff;box-shadow:0 4px 12px rgba(0,0,0,0.1);">
                                <?php if ($shop['logo']): ?>
                                    <img src="/uploads/shops/<?= sanitize($shop['logo']) ?>" class="w-100 h-100 object-fit-cover" alt="">
                                <?php else: ?>
                                    <div class="bg-success text-white d-flex align-items-center justify-content-center h-100 fs-2 fw-bold">
                                        <?= strtoupper(substr($shop['name'], 0, 1)) ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <h5 class="fw-bold mb-1"><?= sanitize($shop['name']) ?></h5>
                            <p class="text-muted small mb-2"><?= sanitize($shop['category_name'] ?? 'General') ?></p>
                            <p class="small text-muted mb-3"><?= substr(sanitize($shop['description'] ?? ''), 0, 100) ?></p>
                            <div class="d-flex justify-content-center gap-3 mb-3">
                                <span class="badge bg-success bg-opacity-10 text-success">
                                    <i class="bi bi-box me-1"></i><?= $shop['product_count'] ?> Products
                                </span>
                            </div>
                            <a href="/customer/shop.php?id=<?= $shop['id'] ?>" class="btn btn-success rounded-pill w-100">
                                <i class="bi bi-eye me-1"></i>View Shop
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <nav class="mt-4">
                <ul class="pagination justify-content-center">
                    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                        <a class="page-link" href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>&category=<?= $category ?>">
                            <i class="bi bi-chevron-left"></i>
                        </a>
                    </li>
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                            <a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&category=<?= $category ?>">
                                <?= $i ?>
                            </a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                        <a class="page-link" href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>&category=<?= $category ?>">
                            <i class="bi bi-chevron-right"></i>
                        </a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>