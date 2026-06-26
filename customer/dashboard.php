<?php
/**
 * Time Shop Save - Customer Dashboard
 * 
 * Main dashboard for customers showing wallet balance,
 * featured shops, current orders, and quick actions.
 * 
 * @package TimeShopSave
 */

require_once __DIR__ . '/../config/config.php';
requireRole('customer', '/login.php');

$user = currentUser();
$db = Database::getInstance();

// Get wallet balance
$stmt = $db->prepare('SELECT balance, currency FROM wallets WHERE user_id = ?');
$stmt->execute([$user['id']]);
$wallet = $stmt->fetch() ?: ['balance' => 0, 'currency' => 'KES'];

// Get current orders (pending, preparing, ready)
$stmt = $db->prepare('
    SELECT o.*, s.name as shop_name, s.logo as shop_logo
    FROM orders o
    JOIN shops s ON o.shop_id = s.id
    WHERE o.customer_id = ? AND o.status IN ("pending", "preparing", "ready")
    ORDER BY o.created_at DESC
    LIMIT 5
');
$stmt->execute([$user['id']]);
$currentOrders = $stmt->fetchAll();

// Get recent orders
$stmt = $db->prepare('
    SELECT o.*, s.name as shop_name
    FROM orders o
    JOIN shops s ON o.shop_id = s.id
    WHERE o.customer_id = ?
    ORDER BY o.created_at DESC
    LIMIT 5
');
$stmt->execute([$user['id']]);
$recentOrders = $stmt->fetchAll();

// Get featured shops
$stmt = $db->prepare('
    SELECT s.*, sc.name as category_name
    FROM shops s
    LEFT JOIN shop_categories sc ON s.category_id = sc.id
    WHERE s.status = "active" AND s.featured = 1
    ORDER BY s.rating DESC
    LIMIT 6
');
$stmt->execute();
$featuredShops = $stmt->fetchAll();

// Get unread notifications count
$stmt = $db->prepare('SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0');
$stmt->execute([$user['id']]);
$unreadNotif = $stmt->fetch()['count'];

define('PAGE_TITLE', 'Dashboard');
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4" style="margin-left: 250px;">
            <!-- Greeting & Stats -->
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-4 border-bottom">
                <h1 class="h2">
                    <i class="bi bi-speedometer2 me-2"></i>Welcome, <?= sanitize($user['name']) ?>!
                    <?php if ($unreadNotif > 0): ?>
                        <span class="badge bg-danger rounded-pill ms-2"><?= $unreadNotif ?> new</span>
                    <?php endif; ?>
                </h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="/customer/explore.php" class="btn btn-success me-2">
                        <i class="bi bi-compass"></i> Explore Shops
                    </a>
                    <a href="/customer/wallet.php" class="btn btn-outline-success">
                        <i class="bi bi-wallet2"></i> Wallet
                    </a>
                </div>
            </div>
            
            <!-- Wallet Balance Card -->
            <div class="row g-4 mb-4">
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm rounded-4 bg-success text-white">
                        <div class="card-body p-4">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <small class="opacity-75">Wallet Balance</small>
                                    <h2 class="fw-bold mb-0"><?= formatMoney($wallet['balance'], $wallet['currency']) ?></h2>
                                </div>
                                <i class="bi bi-wallet2 display-4 opacity-50"></i>
                            </div>
                            <a href="/customer/wallet.php" class="text-white text-decoration-none small">
                                Add Funds <i class="bi bi-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm rounded-4 bg-primary text-white">
                        <div class="card-body p-4">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <small class="opacity-75">Active Orders</small>
                                    <h2 class="fw-bold mb-0"><?= count($currentOrders) ?></h2>
                                </div>
                                <i class="bi bi-box-seam display-4 opacity-50"></i>
                            </div>
                            <a href="/customer/orders.php" class="text-white text-decoration-none small">
                                View Orders <i class="bi bi-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm rounded-4 bg-warning text-dark">
                        <div class="card-body p-4">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <small class="opacity-75">Notifications</small>
                                    <h2 class="fw-bold mb-0"><?= $unreadNotif ?></h2>
                                </div>
                                <i class="bi bi-bell display-4 opacity-50"></i>
                            </div>
                            <a href="#" class="text-dark text-decoration-none small">
                                View All <i class="bi bi-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Quick Search -->
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-body p-4">
                    <form action="/customer/explore.php" method="GET" class="row g-2 align-items-center">
                        <div class="col-md-8">
                            <div class="input-group">
                                <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                                <input type="text" class="form-control form-control-lg" name="search"
                                       placeholder="Search for products, shops, or categories...">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <select class="form-select form-control-lg" name="category">
                                <option value="">All Categories</option>
                                <option value="Groceries">Groceries</option>
                                <option value="Electronics">Electronics</option>
                                <option value="Cosmetics">Cosmetics</option>
                                <option value="Household">Household</option>
                                <option value="Fashion">Fashion</option>
                                <option value="Snacks">Snacks</option>
                                <option value="Fruits">Fruits</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-success btn-lg w-100">
                                <i class="bi bi-search"></i> Search
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Current Orders -->
            <?php if (!empty($currentOrders)): ?>
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-header bg-transparent border-0 pt-4 px-4">
                    <h5 class="fw-bold mb-0"><i class="bi bi-truck me-2"></i>Current Orders</h5>
                </div>
                <div class="card-body p-4">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Order #</th>
                                    <th>Shop</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Pickup</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($currentOrders as $order): ?>
                                <tr>
                                    <td><strong><?= sanitize($order['order_number']) ?></strong></td>
                                    <td><?= sanitize($order['shop_name']) ?></td>
                                    <td><?= formatMoney($order['total']) ?></td>
                                    <td>
                                        <span class="badge bg-<?= $order['status'] === 'pending' ? 'warning' : ($order['status'] === 'preparing' ? 'info' : 'success') ?>">
                                            <?= ucfirst($order['status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($order['pickup_date']): ?>
                                            <?= date('d M', strtotime($order['pickup_date'])) ?> at <?= date('H:i', strtotime($order['pickup_time'])) ?>
                                        <?php else: ?>
                                            <span class="text-muted">Not set</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="/customer/orders.php?id=<?= $order['id'] ?>" class="btn btn-sm btn-outline-primary">
                                            View
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Featured Shops -->
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-header bg-transparent border-0 pt-4 px-4 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0"><i class="bi bi-star me-2 text-warning"></i>Featured Shops</h5>
                    <a href="/customer/explore.php" class="btn btn-sm btn-outline-success">View All</a>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <?php if (empty($featuredShops)): ?>
                            <div class="col-12 text-center py-4">
                                <i class="bi bi-shop display-4 text-muted"></i>
                                <p class="text-muted mt-2">No featured shops yet. Check back soon!</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($featuredShops as $shop): ?>
                            <div class="col-md-4 col-lg-3">
                                <div class="card border-0 shadow-sm rounded-4 h-100 hover-lift">
                                    <div class="card-body text-center p-3">
                                        <div class="shop-avatar bg-light rounded-circle mx-auto mb-2"
                                             style="width: 60px; height: 60px; display: flex; align-items: center; justify-content: center;">
                                            <i class="bi bi-shop display-6 text-success"></i>
                                        </div>
                                        <h6 class="fw-bold mb-1"><?= sanitize($shop['name']) ?></h6>
                                        <small class="text-muted"><?= sanitize($shop['category_name'] ?? 'General') ?></small>
                                        <div class="mt-2">
                                            <span class="badge bg-success">
                                                <i class="bi bi-star-fill"></i> <?= number_format($shop['rating'], 1) ?>
                                            </span>
                                        </div>
                                        <a href="/customer/shop.php?id=<?= $shop['id'] ?>" class="stretched-link"></a>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Recent Orders -->
            <?php if (!empty($recentOrders)): ?>
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-transparent border-0 pt-4 px-4 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0"><i class="bi bi-clock-history me-2"></i>Recent Orders</h5>
                    <a href="/customer/orders.php" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="card-body p-4">
                    <div class="list-group list-group-flush">
                        <?php foreach ($recentOrders as $order): ?>
                        <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <div>
                                <strong><?= sanitize($order['order_number']) ?></strong>
                                <small class="text-muted ms-2"><?= sanitize($order['shop_name']) ?></small>
                            </div>
                            <div class="text-end">
                                <span class="fw-bold me-2"><?= formatMoney($order['total']) ?></span>
                                <span class="badge bg-<?= $order['status'] === 'completed' ? 'success' : ($order['status'] === 'cancelled' ? 'danger' : 'secondary') ?>">
                                    <?= ucfirst($order['status']) ?>
                                </span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </main>
    </div>
</div>

<style>
.hover-lift {
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}
.hover-lift:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.1) !important;
}
@media (max-width: 767px) {
    main {
        margin-left: 0 !important;
    }
}
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>