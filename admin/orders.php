<?php
/**
 * Time Shop Save - Admin Orders Management
 * 
 * View and manage all orders across the platform.
 * 
 * @package TimeShopSave
 */

require_once __DIR__ . '/../config/config.php';

if (!isLoggedIn() || !in_array(user()->role, ['admin', 'super_admin'])) {
    redirectWithFlash('/login.php', 'danger', 'Access denied.');
}

$db = db();

$status = sanitize($_GET['status'] ?? '');
$search = sanitize($_GET['search'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$where = 'WHERE 1=1';
$params = [];

if ($status) {
    $where .= ' AND o.status = ?';
    $params[] = $status;
}

if ($search) {
    $where .= ' AND (o.order_number LIKE ? OR u.name LIKE ? OR s.name LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$total = $db->query("SELECT COUNT(*) FROM orders o JOIN users u ON o.user_id = u.id JOIN shops s ON o.shop_id = s.id $where", $params)->fetchColumn();
$totalPages = ceil($total / $limit);

$orders = $db->query(
    "SELECT o.*, u.name as customer_name, u.email as customer_email, s.name as shop_name
     FROM orders o
     JOIN users u ON o.user_id = u.id
     JOIN shops s ON o.shop_id = s.id
     $where
     ORDER BY o.created_at DESC
     LIMIT ? OFFSET ?",
    array_merge($params, [$limit, $offset])
)->fetchAll();

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    if (!validateCSRFToken($_POST[CSRF_TOKEN_NAME] ?? '')) {
        setFlash('danger', 'Invalid request.');
    } else {
        $orderId = (int)$_POST['order_id'];
        $newStatus = sanitize($_POST['new_status'] ?? '');
        $allowedStatuses = ['pending', 'preparing', 'ready', 'collected', 'completed', 'cancelled', 'expired'];
        
        if (in_array($newStatus, $allowedStatuses)) {
            $db->query("UPDATE orders SET status = ? WHERE id = ?", [$newStatus, $orderId]);
            
            // Get order details for notification
            $order = $db->query("SELECT * FROM orders WHERE id = ?", [$orderId])->fetch();
            if ($order) {
                $db->query(
                    "INSERT INTO notifications (user_id, type, title, message, reference, created_at) 
                     VALUES (?, 'order', 'Order Updated', 'Your order #' . ? . ' is now: ' . ?, ?, NOW())",
                    [$order['user_id'], $order['order_number'], $newStatus, $order['order_number']]
                );
            }
            
            setFlash('success', 'Order status updated to: ' . ucfirst($newStatus));
        }
    }
    redirect('/admin/orders.php');
}

define('PAGE_TITLE', 'Manage Orders');
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-lg-10 ms-auto">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="fw-bold mb-0">Orders</h4>
                <span class="badge bg-success rounded-pill fs-6"><?= $total ?> Total</span>
            </div>
            
            <!-- Search & Filter -->
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-body p-3">
                    <form method="GET" class="d-flex gap-3 flex-wrap">
                        <div class="input-group flex-grow-1">
                            <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                            <input type="text" class="form-control" name="search" placeholder="Search order #, customer, shop..." value="<?= sanitize($search) ?>">
                        </div>
                        <select name="status" class="form-select" style="max-width:160px;">
                            <option value="">All Status</option>
                            <?php foreach (['pending','preparing','ready','collected','completed','cancelled','expired'] as $st): ?>
                                <option value="<?= $st ?>" <?= $status === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-success">Filter</button>
                    </form>
                </div>
            </div>
            
            <!-- Orders Table -->
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-0">
                    <?php if (empty($orders)): ?>
                        <div class="text-center py-5">
                            <i class="bi bi-inbox display-1 text-muted"></i>
                            <p class="text-muted mt-3 mb-0">No orders found.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="text-muted small">
                                    <tr>
                                        <th>Order #</th>
                                        <th>Customer</th>
                                        <th>Shop</th>
                                        <th class="text-end">Total</th>
                                        <th>Status</th>
                                        <th>Payment</th>
                                        <th>Pickup</th>
                                        <th>Date</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($orders as $order): ?>
                                        <tr>
                                            <td><small class="fw-medium"><?= sanitize($order['order_number']) ?></small></td>
                                            <td>
                                                <span><?= sanitize($order['customer_name']) ?></span>
                                                <small class="d-block text-muted"><?= sanitize($order['customer_email']) ?></small>
                                            </td>
                                            <td><small><?= sanitize($order['shop_name']) ?></small></td>
                                            <td class="text-end fw-medium"><?= number_format($order['total'], 2) ?></td>
                                            <td>
                                                <span class="badge bg-<?= $order['status'] === 'completed' ? 'success' : ($order['status'] === 'pending' ? 'warning' : ($order['status'] === 'cancelled' ? 'danger' : 'info')) ?> rounded-pill">
                                                    <?= ucfirst($order['status']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?= $order['payment_status'] === 'paid' ? 'success' : 'secondary' ?> rounded-pill">
                                                    <?= ucfirst($order['payment_status']) ?>
                                                </span>
                                            </td>
                                            <td><small><?= sanitize($order['pickup_time'] ?? '-') ?></small></td>
                                            <td><small class="text-muted"><?= date('d M Y', strtotime($order['created_at'])) ?></small></td>
                                            <td class="text-end">
                                                <button class="btn btn-sm btn-outline-primary rounded-pill" 
                                                        data-bs-toggle="modal" data-bs-target="#statusModal<?= $order['id'] ?>">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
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

<!-- Status Update Modals -->
<?php foreach ($orders as $order): ?>
    <div class="modal fade" id="statusModal<?= $order['id'] ?>" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content border-0 rounded-4">
                <div class="modal-header border-0">
                    <h5 class="fw-bold">Update Order #<?= sanitize($order['order_number']) ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <?= csrfField() ?>
                    <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label fw-medium">Current Status</label>
                            <p class="fw-bold text-success"><?= ucfirst($order['status']) ?></p>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-medium">New Status</label>
                            <select name="new_status" class="form-select form-select-lg" required>
                                <?php foreach (['pending','preparing','ready','collected','completed','cancelled','expired'] as $st): ?>
                                    <option value="<?= $st ?>" <?= $order['status'] === $st ? 'disabled' : '' ?>><?= ucfirst($st) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="alert alert-info small">
                            <i class="bi bi-info-circle me-1"></i>
                            Customer will be notified of the status change.
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_status" class="btn btn-success rounded-pill px-4">
                            <i class="bi bi-check me-1"></i>Update Status
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>