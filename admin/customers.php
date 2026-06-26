<?php
/**
 * Time Shop Save - Admin Customers Management
 * 
 * View, search, filter, and manage customer accounts.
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

$where = "WHERE u.role = 'customer'";
$params = [];

if ($search) {
    $where .= ' AND (u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($status === 'active') {
    $where .= ' AND u.status = \'active\'';
} elseif ($status === 'inactive') {
    $where .= ' AND u.status = \'inactive\'';
} elseif ($status === 'suspended') {
    $where .= ' AND u.status = \'suspended\'';
}

$total = $db->query("SELECT COUNT(*) FROM users u $where", $params)->fetchColumn();
$totalPages = ceil($total / $limit);

$customers = $db->query(
    "SELECT u.*, 
     (SELECT COUNT(*) FROM orders WHERE user_id = u.id) as total_orders,
     (SELECT COALESCE(SUM(total), 0) FROM orders WHERE user_id = u.id AND payment_status = 'paid') as total_spent,
     (SELECT COALESCE(balance, 0) FROM wallets WHERE user_id = u.id) as wallet_balance
     FROM users u $where 
     ORDER BY u.created_at DESC 
     LIMIT ? OFFSET ?",
    array_merge($params, [$limit, $offset])
)->fetchAll();

// Handle status toggle
if (isset($_GET['toggle']) && isset($_GET['id'])) {
    $uid = (int)$_GET['id'];
    $user = $db->query("SELECT status FROM users WHERE id = ? AND role = 'customer'", [$uid])->fetch();
    if ($user) {
        $newStatus = $user['status'] === 'active' ? 'suspended' : 'active';
        $db->query("UPDATE users SET status = ? WHERE id = ?", [$newStatus, $uid]);
        setFlash('success', 'Customer status updated.');
    }
    redirect('/admin/customers.php');
}

define('PAGE_TITLE', 'Manage Customers');
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-lg-10 ms-auto">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="fw-bold mb-0">Customers</h4>
                <span class="badge bg-success rounded-pill fs-6"><?= $total ?> Total</span>
            </div>
            
            <!-- Search & Filter -->
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-body p-3">
                    <form method="GET" class="d-flex gap-3">
                        <div class="input-group flex-grow-1">
                            <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                            <input type="text" class="form-control" name="search" placeholder="Search by name, email, or phone..." value="<?= sanitize($search) ?>">
                        </div>
                        <select name="status" class="form-select" style="max-width:160px;">
                            <option value="">All Status</option>
                            <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                            <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                            <option value="suspended" <?= $status === 'suspended' ? 'selected' : '' ?>>Suspended</option>
                        </select>
                        <button type="submit" class="btn btn-success">Filter</button>
                    </form>
                </div>
            </div>
            
            <!-- Customers Table -->
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-0">
                    <?php if (empty($customers)): ?>
                        <div class="text-center py-5">
                            <i class="bi bi-people display-1 text-muted"></i>
                            <p class="text-muted mt-3 mb-0">No customers found.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="text-muted small">
                                    <tr>
                                        <th>Customer</th>
                                        <th>Contact</th>
                                        <th class="text-center">Orders</th>
                                        <th class="text-end">Total Spent</th>
                                        <th class="text-end">Wallet</th>
                                        <th>Status</th>
                                        <th>Joined</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($customers as $c): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <div style="width:40px;height:40px;border-radius:50%;background:#198754;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:bold;">
                                                        <?= strtoupper(substr($c['name'], 0, 1)) ?>
                                                    </div>
                                                    <div>
                                                        <span class="fw-medium"><?= sanitize($c['name']) ?></span>
                                                        <small class="d-block text-muted">@<?= sanitize($c['username'] ?? '') ?></small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <small><?= sanitize($c['email']) ?></small>
                                                <small class="d-block text-muted"><?= sanitize($c['phone'] ?? '') ?></small>
                                            </td>
                                            <td class="text-center fw-medium"><?= $c['total_orders'] ?></td>
                                            <td class="text-end fw-medium"><?= number_format($c['total_spent'], 2) ?></td>
                                            <td class="text-end"><?= number_format($c['wallet_balance'], 2) ?></td>
                                            <td>
                                                <span class="badge bg-<?= $c['status'] === 'active' ? 'success' : ($c['status'] === 'suspended' ? 'danger' : 'secondary') ?> rounded-pill">
                                                    <?= ucfirst($c['status']) ?>
                                                </span>
                                            </td>
                                            <td><small class="text-muted"><?= date('d M Y', strtotime($c['created_at'])) ?></small></td>
                                            <td class="text-end">
                                                <a href="/admin/customers.php?toggle=1&id=<?= $c['id'] ?>" 
                                                   class="btn btn-sm btn-outline-<?= $c['status'] === 'active' ? 'danger' : 'success' ?> rounded-pill">
                                                    <i class="bi bi-<?= $c['status'] === 'active' ? 'lock' : 'unlock' ?>"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Pagination -->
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