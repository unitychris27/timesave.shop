<?php
/**
 * Time Shop Save - Admin Shops Management
 * 
 * View, approve, disable, and manage all shops on the platform.
 * 
 * @package TimeShopSave
 */

require_once __DIR__ . '/../config/config.php';

if (!isLoggedIn() || !in_array(user()->role, ['admin', 'super_admin'])) {
    redirectWithFlash('/login.php', 'danger', 'Access denied.');
}

$db = db();

$search = sanitize($_GET['search'] ?? '');
$status = sanitize($_GET['status'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$where = 'WHERE 1=1';
$params = [];

if ($search) {
    $where .= ' AND (s.name LIKE ? OR s.description LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($status) {
    $where .= ' AND s.status = ?';
    $params[] = $status;
}

$total = $db->query("SELECT COUNT(*) FROM shops s $where", $params)->fetchColumn();
$totalPages = ceil($total / $limit);

$shops = $db->query(
    "SELECT s.*, u.name as owner_name, u.email as owner_email, sc.name as category_name,
     (SELECT COUNT(*) FROM products WHERE shop_id = s.id) as product_count,
     (SELECT COUNT(*) FROM orders WHERE shop_id = s.id) as order_count
     FROM shops s
     JOIN users u ON s.user_id = u.id
     LEFT JOIN shop_categories sc ON s.category_id = sc.id
     $where
     ORDER BY s.created_at DESC
     LIMIT ? OFFSET ?",
    array_merge($params, [$limit, $offset])
)->fetchAll();

// Handle status toggle
if (isset($_GET['toggle']) && isset($_GET['id'])) {
    $sid = (int)$_GET['id'];
    $shop = $db->query("SELECT status FROM shops WHERE id = ?", [$sid])->fetch();
    if ($shop) {
        $newStatus = $shop['status'] === 'active' ? 'inactive' : 'active';
        $db->query("UPDATE shops SET status = ? WHERE id = ?", [$newStatus, $sid]);
        setFlash('success', 'Shop status updated.');
    }
    redirect('/admin/shops.php');
}

define('PAGE_TITLE', 'Manage Shops');
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-lg-10 ms-auto">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="fw-bold mb-0">Shops</h4>
                <span class="badge bg-success rounded-pill fs-6"><?= $total ?> Total</span>
            </div>
            
            <!-- Search & Filter -->
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-body p-3">
                    <form method="GET" class="d-flex gap-3">
                        <div class="input-group flex-grow-1">
                            <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                            <input type="text" class="form-control" name="search" placeholder="Search shops..." value="<?= sanitize($search) ?>">
                        </div>
                        <select name="status" class="form-select" style="max-width:160px;">
                            <option value="">All Status</option>
                            <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                            <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                            <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>Pending</option>
                        </select>
                        <button type="submit" class="btn btn-success">Filter</button>
                    </form>
                </div>
            </div>
            
            <!-- Shops Table -->
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-0">
                    <?php if (empty($shops)): ?>
                        <div class="text-center py-5">
                            <i class="bi bi-shop display-1 text-muted"></i>
                            <p class="text-muted mt-3 mb-0">No shops found.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="text-muted small">
                                    <tr>
                                        <th>Shop</th>
                                        <th>Owner</th>
                                        <th>Category</th>
                                        <th class="text-center">Products</th>
                                        <th class="text-center">Orders</th>
                                        <th>Status</th>
                                        <th>Created</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($shops as $shop): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <div style="width:40px;height:40px;border-radius:8px;overflow:hidden;flex-shrink:0;">
                                                        <?php if ($shop['logo']): ?>
                                                            <img src="/uploads/shops/<?= sanitize($shop['logo']) ?>" style="width:100%;height:100%;object-fit:cover;" alt="">
                                                        <?php else: ?>
                                                            <div style="width:100%;height:100%;background:#198754;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:bold;">
                                                                <?= strtoupper(substr($shop['name'], 0, 1)) ?>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div>
                                                        <span class="fw-medium"><?= sanitize($shop['name']) ?></span>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <small><?= sanitize($shop['owner_name']) ?></small>
                                                <small class="d-block text-muted"><?= sanitize($shop['owner_email']) ?></small>
                                            </td>
                                            <td><small><?= sanitize($shop['category_name'] ?? '-') ?></small></td>
                                            <td class="text-center fw-medium"><?= $shop['product_count'] ?></td>
                                            <td class="text-center fw-medium"><?= $shop['order_count'] ?></td>
                                            <td>
                                                <span class="badge bg-<?= $shop['status'] === 'active' ? 'success' : ($shop['status'] === 'pending' ? 'warning' : 'secondary') ?> rounded-pill">
                                                    <?= ucfirst($shop['status']) ?>
                                                </span>
                                            </td>
                                            <td><small class="text-muted"><?= date('d M Y', strtotime($shop['created_at'])) ?></small></td>
                                            <td class="text-end">
                                                <a href="/admin/shops.php?toggle=1&id=<?= $shop['id'] ?>" 
                                                   class="btn btn-sm btn-outline-<?= $shop['status'] === 'active' ? 'warning' : 'success' ?> rounded-pill">
                                                    <i class="bi bi-<?= $shop['status'] === 'active' ? 'pause' : 'play' ?>"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <?php if ($totalPages > 1): ?>
                            <div class="p-3">
                                <nav>
                                    <ul class="pagination justify-content-center mb-0">
                                        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                            <a class="page-link" href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>&status=<?= $status ?>">
                                                <i class="bi bi-chevron-left"></i>
                                            </a>
                                        </li>
                                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                                <a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&status=<?= $status ?>"><?= $i ?></a>
                                            </li>
                                        <?php endfor; ?>
                                        <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                                            <a class="page-link" href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>&status=<?= $status ?>">
                                                <i class="bi bi-chevron-right"></i>
                                            </a>
                                        </li>
                                    </ul>
                                </nav>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>