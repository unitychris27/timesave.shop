<?php
/**
 * Time Shop Save - Merchant Orders
 * 
 * View and manage orders: confirm, mark ready, mark collected.
 * 
 * @package TimeShopSave
 */

require_once __DIR__ . '/../config/config.php';
requireRole(['merchant', 'shop_owner'], '/login.php');

$user = currentUser();
$db = Database::getInstance();

// Get merchant's shop
$stmt = $db->prepare('SELECT id FROM shops WHERE owner_id = ?');
$stmt->execute([$user['id']]);
$shop = $stmt->fetch();

if (!$shop) {
    redirectWithFlash('/merchant/shop_manage.php', 'warning', 'Please create a shop first.');
}

$shopId = $shop['id'];
$action = $_GET['action'] ?? '';
$orderId = (int)($_GET['id'] ?? 0);

// Handle order status updates
if ($action && $orderId > 0) {
    $newStatus = '';
    switch ($action) {
        case 'confirm': $newStatus = 'preparing'; break;
        case 'ready': $newStatus = 'ready'; break;
        case 'collected': $newStatus = 'collected'; break;
        case 'complete': $newStatus = 'completed'; break;
        case 'cancel': $newStatus = 'cancelled'; break;
    }
    
    if ($newStatus) {
        $stmt = $db->prepare('
            UPDATE orders SET status = ?, updated_at = NOW()
            WHERE id = ? AND shop_id = ?
        ');
        $stmt->execute([$newStatus, $orderId, $shopId]);
        
        if ($newStatus === 'collected') {
            $stmt = $db->prepare('UPDATE orders SET collected_at = NOW() WHERE id = ?');
            $stmt->execute([$orderId]);
        }
        
        setFlash('success', 'Order status updated to ' . ucfirst($newStatus) . '!');
    }
    redirect('/merchant/orders.php');
}

// Get orders
$statusFilter = $_GET['status'] ?? '';
$page = (int)($_GET['page'] ?? 1);
$perPage = ITEMS_PER_PAGE;
$offset = ($page - 1) * $perPage;

$where = 'WHERE o.shop_id = ?';
$params = [$shopId];

if ($statusFilter && in_array($statusFilter, ['pending', 'preparing', 'ready', 'collected', 'completed', 'cancelled'])) {
    $where .= ' AND o.status = ?';
    $params[] = $statusFilter;
}

$stmt = $db->prepare("SELECT COUNT(*) as total FROM orders o $where");
$stmt->execute($params);
$totalOrders = $stmt->fetch()['total'];

$stmt = $db->prepare("
    SELECT o.*, u.name as customer_name, u.phone as customer_phone
    FROM orders o
    JOIN users u ON o.customer_id = u.id
    $where
    ORDER BY o.created_at DESC
    LIMIT ? OFFSET ?
");
$params[] = $perPage;
$params[] = $offset;
$stmt->execute($params);
$orders = $stmt->fetchAll();

define('PAGE_TITLE', 'Orders');
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4" style="margin-left: 250px;">
            <div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-4 border-bottom">
                <h1 class="h2"><i class="bi bi-truck me-2"></i>Orders</h1>
            </div>
            
            <!-- Status Filter -->
            <div class="mb-4">
                <div class="btn-group flex-wrap">
                    <a href="/merchant/orders.php" class="btn btn-<?= empty($statusFilter) ? 'success' : 'outline-secondary' ?>">
                        All
                    </a>
                    <?php foreach (['pending', 'preparing', 'ready', 'collected', 'completed', 'cancelled'] as $s): ?>
                        <a href="/merchant/orders.php?status=<?= $s ?>"
                           class="btn btn-<?= $statusFilter === $s ? 'success' : 'outline-secondary' ?>">
                            <?= ucfirst($s) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <?php if (empty($orders)): ?>
                <div class="text-center py-5">
                    <i class="bi bi-inbox display-1 text-muted"></i>
                    <h3 class="mt-3 text-muted">No orders found</h3>
                </div>
            <?php else: ?>
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Order #</th>
                                        <th>Customer</th>
                                        <th>Items</th>
                                        <th>Total</th>
                                        <th>Status</th>
                                        <th>Payment</th>
                                        <th>Pickup</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($orders as $order): ?>
                                    <tr>
                                        <td><strong><?= sanitize($order['order_number']) ?></strong></td>
                                        <td>
                                            <?= sanitize($order['customer_name']) ?>
                                            <br><small class="text-muted"><?= sanitize($order['customer_phone']) ?></small>
                                        </td>
                                        <td><?= $order['item_count'] ?? '-' ?></td>
                                        <td><?= formatMoney($order['total']) ?></td>
                                        <td>
                                            <span class="badge bg-<?= $order['status'] === 'completed' ? 'success' : ($order['status'] === 'cancelled' ? 'danger' : ($order['status'] === 'ready' ? 'info' : ($order['status'] === 'preparing' ? 'primary' : 'warning'))) ?>">
                                                <?= ucfirst($order['status']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?= $order['payment_status'] === 'paid' ? 'success' : 'secondary' ?>">
                                                <?= ucfirst($order['payment_status']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($order['pickup_date']): ?>
                                                <small><?= date('d M', strtotime($order['pickup_date'])) ?>
                                                <?= date('H:i', strtotime($order['pickup_time'])) ?></small>
                                            <?php else: ?>
                                                <small class="text-muted">Not set</small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <?php if ($order['status'] === 'pending'): ?>
                                                    <a href="/merchant/orders.php?action=confirm&id=<?= $order['id'] ?>"
                                                       class="btn btn-success" onclick="return confirm('Confirm this order?')">
                                                        Confirm
                                                    </a>
                                                    <a href="/merchant/orders.php?action=cancel&id=<?= $order['id'] ?>"
                                                       class="btn btn-danger" onclick="return confirm('Cancel this order?')">
                                                        Cancel
                                                    </a>
                                                <?php elseif ($order['status'] === 'preparing'): ?>
                                                    <a href="/merchant/orders.php?action=ready&id=<?= $order['id'] ?>"
                                                       class="btn btn-info text-white" onclick="return confirm('Mark as ready for pickup?')">
                                                        Ready
                                                    </a>
                                                <?php elseif ($order['status'] === 'ready'): ?>
                                                    <a href="/merchant/orders.php?action=collected&id=<?= $order['id'] ?>"
                                                       class="btn btn-success" onclick="return confirm('Mark as collected?')">
                                                        Collected
                                                    </a>
                                                <?php elseif ($order['status'] === 'collected'): ?>
                                                    <a href="/merchant/orders.php?action=complete&id=<?= $order['id'] ?>"
                                                       class="btn btn-primary" onclick="return confirm('Complete this order?')">
                                                        Complete
                                                    </a>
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
                
                <?= paginate($totalOrders, $page, $perPage, '/merchant/orders.php' . ($statusFilter ? '?status=' . $statusFilter : '')) ?>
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