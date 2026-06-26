<?php
/**
 * Time Shop Save - Admin Dashboard
 * 
 * Admin overview with statistics, charts, and management links.
 * 
 * @package TimeShopSave
 */

require_once __DIR__ . '/../config/config.php';
requireRole(['admin', 'super_admin'], '/login.php');

$user = currentUser();
$db = Database::getInstance();

// Get statistics
$stats = [];

$stmt = $db->query('SELECT COUNT(*) as total FROM users WHERE role = "customer"');
$stats['customers'] = $stmt->fetch()['total'];

$stmt = $db->query('SELECT COUNT(*) as total FROM users WHERE role IN ("merchant", "shop_owner")');
$stats['merchants'] = $stmt->fetch()['total'];

$stmt = $db->query('SELECT COUNT(*) as total FROM shops');
$stats['shops'] = $stmt->fetch()['total'];

$stmt = $db->query('SELECT COUNT(*) as total FROM shops WHERE status = "pending"');
$stats['pending_shops'] = $stmt->fetch()['total'];

$stmt = $db->query('SELECT COUNT(*) as total FROM products');
$stats['products'] = $stmt->fetch()['total'];

$stmt = $db->query('SELECT COUNT(*) as total FROM orders');
$stats['orders'] = $stmt->fetch()['total'];

$stmt = $db->query('SELECT COUNT(*) as total FROM orders WHERE status = "pending"');
$stats['pending_orders'] = $stmt->fetch()['total'];

$stmt = $db->query('SELECT COALESCE(SUM(total), 0) as total FROM orders WHERE payment_status = "paid"');
$stats['revenue'] = $stmt->fetch()['total'];

$stmt = $db->query('SELECT COALESCE(SUM(balance), 0) as total FROM wallets');
$stats['wallet_balance'] = $stmt->fetch()['total'];

// Get recent orders
$stmt = $db->query('
    SELECT o.*, u.name as customer_name, s.name as shop_name
    FROM orders o
    JOIN users u ON o.customer_id = u.id
    JOIN shops s ON o.shop_id = s.id
    ORDER BY o.created_at DESC
    LIMIT 10
');
$recentOrders = $stmt->fetchAll();

// Get pending shops
$stmt = $db->query('
    SELECT s.*, u.name as owner_name, u.email as owner_email
    FROM shops s
    JOIN users u ON s.owner_id = u.id
    WHERE s.status = "pending"
    ORDER BY s.created_at DESC
    LIMIT 5
');
$pendingShops = $stmt->fetchAll();

define('PAGE_TITLE', 'Admin Dashboard');
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4" style="margin-left: 250px;">
            <div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-4 border-bottom">
                <h1 class="h2"><i class="bi bi-speedometer2 me-2"></i>Admin Dashboard</h1>
                <span class="badge bg-primary fs-6"><?= ucfirst($user['role']) ?></span>
            </div>
            
            <!-- Stats Cards -->
            <div class="row g-3 mb-4">
                <div class="col-md-3 col-6">
                    <div class="card border-0 shadow-sm rounded-4 bg-primary text-white h-100">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <small>Customers</small>
                                    <h3 class="fw-bold mb-0"><?= number_format($stats['customers']) ?></h3>
                                </div>
                                <i class="bi bi-people display-5 opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="card border-0 shadow-sm rounded-4 bg-success text-white h-100">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <small>Merchants</small>
                                    <h3 class="fw-bold mb-0"><?= number_format($stats['merchants']) ?></h3>
                                </div>
                                <i class="bi bi-shop display-5 opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="card border-0 shadow-sm rounded-4 bg-warning text-dark h-100">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <small>Shops</small>
                                    <h3 class="fw-bold mb-0"><?= number_format($stats['shops']) ?></h3>
                                    <?php if ($stats['pending_shops'] > 0): ?>
                                        <small class="text-danger"><?= $stats['pending_shops'] ?> pending</small>
                                    <?php endif; ?>
                                </div>
                                <i class="bi bi-building display-5 opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="card border-0 shadow-sm rounded-4 bg-info text-white h-100">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <small>Products</small>
                                    <h3 class="fw-bold mb-0"><?= number_format($stats['products']) ?></h3>
                                </div>
                                <i class="bi bi-box-seam display-5 opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="card border-0 shadow-sm rounded-4 bg-danger text-white h-100">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <small>Orders</small>
                                    <h3 class="fw-bold mb-0"><?= number_format($stats['orders']) ?></h3>
                                    <?php if ($stats['pending_orders'] > 0): ?>
                                        <small class="text-warning"><?= $stats['pending_orders'] ?> pending</small>
                                    <?php endif; ?>
                                </div>
                                <i class="bi bi-truck display-5 opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="card border-0 shadow-sm rounded-4 bg-success text-white h-100">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <small>Revenue</small>
                                    <h3 class="fw-bold mb-0"><?= formatMoney($stats['revenue']) ?></h3>
                                </div>
                                <i class="bi bi-currency-exchange display-5 opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="card border-0 shadow-sm rounded-4 bg-primary text-white h-100">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <small>Wallet Balance</small>
                                    <h3 class="fw-bold mb-0"><?= formatMoney($stats['wallet_balance']) ?></h3>
                                </div>
                                <i class="bi bi-wallet2 display-5 opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="card border-0 shadow-sm rounded-4 bg-secondary text-white h-100">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <small>Quick Actions</small>
                                </div>
                                <i class="bi bi-lightning display-5 opacity-50"></i>
                            </div>
                            <a href="/admin/settings.php" class="text-white small">Settings <i class="bi bi-arrow-right"></i></a>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row g-4">
                <!-- Pending Shops -->
                <div class="col-lg-6">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-header bg-transparent border-0 pt-4 px-4 d-flex justify-content-between">
                            <h5 class="fw-bold mb-0"><i class="bi bi-shop me-2 text-warning"></i>Pending Shops</h5>
                            <a href="/admin/shops.php?status=pending" class="btn btn-sm btn-outline-warning">View All</a>
                        </div>
                        <div class="card-body p-4">
                            <?php if (empty($pendingShops)): ?>
                                <p class="text-muted text-center py-3">No pending shops</p>
                            <?php else: ?>
                                <div class="list-group list-group-flush">
                                    <?php foreach ($pendingShops as $shop): ?>
                                    <div class="list-group-item px-0">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <strong><?= sanitize($shop['name']) ?></strong>
                                                <br><small class="text-muted"><?= sanitize($shop['owner_name']) ?></small>
                                            </div>
                                            <div class="btn-group btn-group-sm">
                                                <a href="/admin/shops.php?action=approve&id=<?= $shop['id'] ?>"
                                                   class="btn btn-success" onclick="return confirm('Approve this shop?')">
                                                    Approve
                                                </a>
                                                <a href="/admin/shops.php?action=reject&id=<?= $shop['id'] ?>"
                                                   class="btn btn-danger" onclick="return confirm('Reject this shop?')">
                                                    Reject
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Orders -->
                <div class="col-lg-6">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-header bg-transparent border-0 pt-4 px-4 d-flex justify-content-between">
                            <h5 class="fw-bold mb-0"><i class="bi bi-clock-history me-2"></i>Recent Orders</h5>
                            <a href="/admin/orders.php" class="btn btn-sm btn-outline-primary">View All</a>
                        </div>
                        <div class="card-body p-4">
                            <?php if (empty($recentOrders)): ?>
                                <p class="text-muted text-center py-3">No orders yet</p>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>Order</th>
                                                <th>Customer</th>
                                                <th>Shop</th>
                                                <th>Total</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recentOrders as $order): ?>
                                            <tr>
                                                <td><small><?= sanitize($order['order_number']) ?></small></td>
                                                <td><small><?= sanitize($order['customer_name']) ?></small></td>
                                                <td><small><?= sanitize($order['shop_name']) ?></small></td>
                                                <td><small><?= formatMoney($order['total']) ?></small></td>
                                                <td>
                                                    <span class="badge bg-<?= $order['status'] === 'completed' ? 'success' : ($order['status'] === 'cancelled' ? 'danger' : 'warning') ?>">
                                                        <?= ucfirst($order['status']) ?>
                                                    </span>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<style>
@media (max-width: 767px) {
    main { margin-left: 0 !important; }
}
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>