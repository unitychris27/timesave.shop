<?php
/**
 * Time Shop Save - Admin Products Management
 * 
 * View all products, enable/disable, manage stock.
 * 
 * @package TimeShopSave
 */

require_once __DIR__ . '/../config/config.php';
requireRole(['admin', 'super_admin'], '/login.php');

$db = Database::getInstance();
$action = $_GET['action'] ?? '';
$productId = (int)($_GET['id'] ?? 0);

// Handle actions
if ($action && $productId > 0) {
    if ($action === 'enable') {
        $stmt = $db->prepare('UPDATE products SET status = "active" WHERE id = ?');
        $stmt->execute([$productId]);
        setFlash('success', 'Product enabled.');
    } elseif ($action === 'disable') {
        $stmt = $db->prepare('UPDATE products SET status = "inactive" WHERE id = ?');
        $stmt->execute([$productId]);
        setFlash('warning', 'Product disabled.');
    } elseif ($action === 'feature') {
        $stmt = $db->prepare('UPDATE products SET featured = 1 WHERE id = ?');
        $stmt->execute([$productId]);
        setFlash('success', 'Product featured.');
    } elseif ($action === 'unfeature') {
        $stmt = $db->prepare('UPDATE products SET featured = 0 WHERE id = ?');
        $stmt->execute([$productId]);
        setFlash('info', 'Product unfeatured.');
    }
    redirect('/admin/products.php');
}

// Get products
$page = (int)($_GET['page'] ?? 1);
$perPage = ADMIN_ITEMS_PER_PAGE;
$offset = ($page - 1) * $perPage;
$search = sanitize($_GET['search'] ?? '');

$where = 'WHERE 1=1';
$params = [];

if ($search) {
    $where .= ' AND (p.name LIKE ? OR s.name LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$stmt = $db->prepare("SELECT COUNT(*) as total FROM products p JOIN shops s ON p.shop_id = s.id $where");
$stmt->execute($params);
$totalProducts = $stmt->fetch()['total'];

$stmt = $db->prepare("
    SELECT p.*, s.name as shop_name, s.owner_id
    FROM products p
    JOIN shops s ON p.shop_id = s.id
    $where
    ORDER BY p.created_at DESC
    LIMIT ? OFFSET ?
");
$params[] = $perPage;
$params[] = $offset;
$stmt->execute($params);
$products = $stmt->fetchAll();

define('PAGE_TITLE', 'Products');
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4" style="margin-left: 250px;">
            <div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-4 border-bottom">
                <h1 class="h2"><i class="bi bi-box-seam me-2"></i>Products</h1>
                <span class="badge bg-primary fs-6"><?= $totalProducts ?> Total</span>
            </div>
            
            <!-- Search -->
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-body p-3">
                    <form method="GET" class="row g-2">
                        <div class="col-md-10">
                            <input type="text" class="form-control form-control-lg" name="search"
                                   placeholder="Search products or shops..." value="<?= sanitize($search) ?>">
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary btn-lg w-100">
                                <i class="bi bi-search"></i> Search
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <?php if (empty($products)): ?>
                <div class="text-center py-5">
                    <i class="bi bi-box display-1 text-muted"></i>
                    <h3 class="mt-3 text-muted">No products found</h3>
                </div>
            <?php else: ?>
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Product</th>
                                        <th>Shop</th>
                                        <th>Price</th>
                                        <th>Stock</th>
                                        <th>Status</th>
                                        <th>Featured</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($products as $p): ?>
                                    <tr>
                                        <td>
                                            <strong><?= sanitize($p['name']) ?></strong>
                                            <br><small class="text-muted"><?= sanitize($p['sku'] ?? 'No SKU') ?></small>
                                        </td>
                                        <td><?= sanitize($p['shop_name']) ?></td>
                                        <td><?= formatMoney($p['price']) ?></td>
                                        <td>
                                            <span class="badge bg-<?= $p['stock'] > 10 ? 'success' : ($p['stock'] > 0 ? 'warning' : 'danger') ?>">
                                                <?= $p['stock'] ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?= $p['status'] === 'active' ? 'success' : 'secondary' ?>">
                                                <?= ucfirst($p['status']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($p['featured']): ?>
                                                <span class="badge bg-warning"><i class="bi bi-star-fill"></i></span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <?php if ($p['status'] === 'active'): ?>
                                                    <a href="/admin/products.php?action=disable&id=<?= $p['id'] ?>"
                                                       class="btn btn-warning" onclick="return confirm('Disable this product?')">
                                                        Disable
                                                    </a>
                                                <?php else: ?>
                                                    <a href="/admin/products.php?action=enable&id=<?= $p['id'] ?>"
                                                       class="btn btn-success" onclick="return confirm('Enable this product?')">
                                                        Enable
                                                    </a>
                                                <?php endif; ?>
                                                <?php if ($p['featured']): ?>
                                                    <a href="/admin/products.php?action=unfeature&id=<?= $p['id'] ?>"
                                                       class="btn btn-secondary">Unfeature</a>
                                                <?php else: ?>
                                                    <a href="/admin/products.php?action=feature&id=<?= $p['id'] ?>"
                                                       class="btn btn-warning">Feature</a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <?= paginate($totalProducts, $page, $perPage, '/admin/products.php' . ($search ? '?search=' . urlencode($search) : '')) ?>
            <?php endif; ?>
        </main>
    </div>
</div>

<style>
@media (max-width: 767px) {
    main { margin-left: 0 !important; }
}
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>