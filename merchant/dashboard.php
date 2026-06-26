<?php
/**
 * Time Shop Save - Merchant Dashboard
 * 
 * Statistics, orders, products, revenue overview.
 * 
 * @package TimeShopSave
 */

require_once __DIR__ . '/../config/config.php';

if (!isLoggedIn() || !in_array(user()->role, ['merchant', 'shop_owner'])) {
    redirectWithFlash('/login.php', 'danger', 'Please login as a merchant to continue.');
}

$db = db();
$userId = user('id');

// Get merchant's shops
$shops = $db->query("SELECT * FROM shops WHERE user_id = ?", [$userId])->fetchAll();
$shopIds = array_column($shops, 'id');

if (empty($shopIds)) {
    // No shops yet — show create shop prompt
    $stats = [
        'total_orders' => 0,
        'pending_orders' => 0,
        'total_products' => 0,
        'total_revenue' => 0,
        'monthly_revenue' => 0
    ];
    $recentOrders = [];
} else {
    $placeholders = implode(',', array_fill(0, count($shopIds), '?'));
    
    // Stats
    $stats['total_orders'] = $db->query(
        "SELECT COUNT(*) FROM orders WHERE shop_id IN ($placeholders)", $shopIds
    )->fetchColumn();
    
    $stats['pending_orders'] = $db->query(
        "SELECT COUNT(*) FROM orders WHERE shop_id IN ($placeholders) AND status = 'pending'", $shopIds
    )->fetchColumn();
    
    $stats['total_products'] = $db->query(
        "SELECT COUNT(*) FROM products WHERE shop_id IN ($placeholders)", $shopIds
    )->fetchColumn();
    
    $stats['total_revenue'] = $db->query(
        "SELECT COALESCE(SUM(total), 0) FROM orders WHERE shop_id IN ($placeholders) AND payment_status = 'paid'", $shopIds
    )->fetchColumn();
    
    $stats['monthly_revenue'] = $db->query(
        "SELECT COALESCE(SUM(total), 0) FROM orders WHERE shop_id IN ($placeholders) AND payment_status = 'paid' AND MONTH(created_at) = MONTH(NOW()) AND YEAR(created_at) = YEAR(NOW())", $shopIds
    )->fetchColumn();
    
    // Recent orders
    $recentOrders = $db->query(
        "SELECT o.*, u.name as customer_name FROM orders o 
         JOIN users u ON o.user_id = u.id 
         WHERE o.shop_id IN ($placeholders) 
         ORDER BY o.created_at DESC LIMIT 10", $shopIds
    )->fetchAll();
}

define('PAGE_TITLE', 'Merchant Dashboard');
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-lg-10 ms-auto">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="fw-bold mb-0">Dashboard</h4>
                <a href="/merchant/shop_manage.php" class="btn btn-success rounded-pill">
                    <i class="bi bi-plus-lg me-1"></i>Manage Shops
                </a>
            </div>
            
            <?php if (empty($shops)): ?>
                <div class="text-center py-5">
                    <i class="bi bi-shop display-1 text-muted"></i>
                    <h4 class="mt-3">No Shops Yet</h4>
                    <p class="text-muted">Create your first shop to start receiving orders.</p>
                    <a href="/merchant/shop_manage.php" class="btn btn-success btn-lg rounded-pill">
                        <i class="bi bi-plus-circle me-2"></i>Create Shop
                    </a>
                </div>
            <?php else: ?>
                <!-- Stats Cards -->
                <div class="row g-3 mb-4">
                    <div class="col-md-3">
                        <div class="card border-0 shadow-sm rounded-4 p-3">
                            <div class="d-flex align-items-center">
                                <div class="rounded-circle bg-success bg-opacity-10 p-3 me-3">
                                    <i class="bi bi-cart text-success fs-4"></i>
                                </div>
                                <div>
                                    <h3 class="fw-bold mb-0"><?= $stats['total_orders'] ?></h3>
                                    <small class="text-muted">Total Orders</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card border-0 shadow-sm rounded-4 p-3">
                            <div class="d-flex align-items-center">
                                <div class="rounded-circle bg-warning bg-opacity-10 p-3 me-3">
                                    <i class="bi bi-clock text-warning fs-4"></i>
                                </div>
                                <div>
                                    <h3 class="fw-bold mb-0"><?= $stats['pending_orders'] ?></h3>
                                    <small class="text-muted">Pending</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card border-0 shadow-sm rounded-4 p-3">
                            <div class="d-flex align-items-center">
                                <div class="rounded-circle bg-info bg-opacity-10 p-3 me-3">
                                    <i class="bi bi-box text-info fs-4"></i>
                                </div>
                                <div>
                                    <h3 class="fw-bold mb-0"><?= $stats['total_products'] ?></h3>
                                    <small class="text-muted">Products</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card border-0 shadow-sm rounded-4 p-3">
                            <div class="d-flex align-items-center">
                                <div class="rounded-circle bg-success bg-opacity-10 p-3 me-3">
                                    <i class="bi bi-currency-dollar text-success fs-4"></i>
                                </div>
                                <div>
                                    <h3 class="fw-bold mb-0"><?= number_format($stats['total_revenue'], 2) ?></h3>
                                    <small class="text-muted">Revenue</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Revenue & Orders -->
                <div class="row g-4">
                    <div class="col-lg-8">
                        <div class="card border-0 shadow-sm rounded-4">
                            <div class="card-header bg-transparent border-0 pt-4 px-4">
                                <h5 class="fw-bold mb-0"><i class="bi bi-clock-history me-2"></i>Recent Orders</h5>
                            </div>
                            <div class="card-body p-4">
                                <?php if (empty($recentOrders)): ?>
                                    <p class="text-muted text-center mb-0">No orders yet.</p>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover align-middle">
                                            <thead class="text-muted small">
                                                <tr>
                                                    <th>Order #</th>
                                                    <th>Customer</th>
                                                    <th class="text-end">Total</th>
                                                    <th>Status</th>
                                                    <th>Payment</th>
                                                    <th>Date</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($recentOrders as $order): ?>
                                                    <tr>
                                                        <td><small class="fw-medium"><?= sanitize($order['order_number']) ?></small></td>
                                                        <td><?= sanitize($order['customer_name']) ?></td>
                                                        <td class="text-end fw-medium"><?= number_format($order['total'], 2) ?></td>
                                                        <td>
                                                            <span class="badge bg-<?= $order['status'] === 'completed' ? 'success' : ($order['status'] === 'pending' ? 'warning' : 'info') ?> rounded-pill">
                                                                <?= ucfirst($order['status']) ?>
                                                            </span>
                                                        </td>
                                                        <td>
                                                            <span class="badge bg-<?= $order['payment_status'] === 'paid' ? 'success' : 'secondary' ?> rounded-pill">
                                                                <?= ucfirst($order['payment_status']) ?>
                                                            </span>
                                                        </td>
                                                        <td><small class="text-muted"><?= date('d M Y', strtotime($order['created_at'])) ?></small></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="card border-0 shadow-sm rounded-4">
                            <div class="card-header bg-transparent border-0 pt-4 px-4">
                                <h5 class="fw-bold mb-0"><i class="bi bi-graph-up me-2"></i>Revenue</h5>
                            </div>
                            <div class="card-body p-4 text-center">
                                <h6 class="text-muted mb-2">This Month</h6>
                                <h2 class="fw-bold text-success"><?= number_format($stats['monthly_revenue'], 2) ?> KES</h2>
                                <hr>
                                <h6 class="text-muted mb-2">All Time</h6>
                                <h4 class="fw-bold"><?= number_format($stats['total_revenue'], 2) ?> KES</h4>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>