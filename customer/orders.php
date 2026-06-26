<?php
/**
 * Time Shop Save - Customer Orders
 * 
 * View all orders with status tracking, order details, and invoice.
 * 
 * @package TimeShopSave
 */

require_once __DIR__ . '/../config/config.php';
requireRole('customer', '/login.php');

$user = currentUser();
$db = Database::getInstance();

$orderId = (int)($_GET['id'] ?? 0);
$page = (int)($_GET['page'] ?? 1);
$perPage = ITEMS_PER_PAGE;
$offset = ($page - 1) * $perPage;

// View single order
if ($orderId > 0) {
    $stmt = $db->prepare('
        SELECT o.*, s.name as shop_name, s.logo as shop_logo, s.phone as shop_phone,
               s.address as shop_address
        FROM orders o
        JOIN shops s ON o.shop_id = s.id
        WHERE o.id = ? AND o.customer_id = ?
    ');
    $stmt->execute([$orderId, $user['id']]);
    $order = $stmt->fetch();
    
    if (!$order) {
        redirectWithFlash('/customer/orders.php', 'danger', 'Order not found.');
    }
    
    // Get order items
    $stmt = $db->prepare('SELECT * FROM order_items WHERE order_id = ?');
    $stmt->execute([$orderId]);
    $orderItems = $stmt->fetchAll();
    
    define('PAGE_TITLE', 'Order #' . $order['order_number']);
    require_once __DIR__ . '/../includes/header.php';
    require_once __DIR__ . '/../includes/navbar.php';
    ?>
    
    <div class="container-fluid">
        <div class="row">
            <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>
            
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4" style="margin-left: 250px;">
                <div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-4 border-bottom">
                    <h1 class="h2"><i class="bi bi-box me-2"></i>Order #<?= sanitize($order['order_number']) ?></h1>
                    <a href="/customer/orders.php" class="btn btn-outline-primary">
                        <i class="bi bi-arrow-left"></i> Back to Orders
                    </a>
                </div>
                
                <!-- Status Timeline -->
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between mb-4">
                            <?php
                            $statuses = ['pending', 'preparing', 'ready', 'collected', 'completed'];
                            $currentStatus = $order['status'];
                            $currentIdx = array_search($currentStatus, $statuses);
                            ?>
                            <?php foreach ($statuses as $idx => $status): ?>
                                <div class="text-center <?= $idx <= $currentIdx ? 'text-success' : 'text-muted' ?>">
                                    <div class="rounded-circle bg-<?= $idx <= $currentIdx ? 'success' : 'light' ?> d-inline-flex align-items-center justify-content-center mb-2"
                                         style="width: 40px; height: 40px;">
                                        <i class="bi bi-<?= $idx === 0 ? 'clock' : ($idx === 1 ? 'gear' : ($idx === 2 ? 'check-circle' : ($idx === 3 ? 'truck' : 'star'))) ?> text-white"></i>
                                    </div>
                                    <small class="d-block"><?= ucfirst($status) ?></small>
                                </div>
                                <?php if ($idx < count($statuses) - 1): ?>
                                    <div class="flex-grow-1 align-self-center mx-2"
                                         style="height: 2px; background: <?= $idx < $currentIdx ? '#198754' : '#dee2e6' ?>;"></div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                
                <div class="row g-4">
                    <div class="col-lg-8">
                        <div class="card border-0 shadow-sm rounded-4">
                            <div class="card-header bg-transparent border-0 pt-4 px-4">
                                <h5 class="fw-bold mb-0">Order Items</h5>
                            </div>
                            <div class="card-body p-4">
                                <div class="table-responsive">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>Product</th>
                                                <th>Price</th>
                                                <th>Qty</th>
                                                <th>Total</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($orderItems as $item): ?>
                                            <tr>
                                                <td><?= sanitize($item['product_name']) ?></td>
                                                <td><?= formatMoney($item['unit_price']) ?></td>
                                                <td><?= $item['quantity'] ?></td>
                                                <td><strong><?= formatMoney($item['total_price']) ?></strong></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                        <tfoot>
                                            <tr>
                                                <td colspan="3" class="text-end">Subtotal</td>
                                                <td><?= formatMoney($order['subtotal']) ?></td>
                                            </tr>
                                            <tr>
                                                <td colspan="3" class="text-end">Tax</td>
                                                <td><?= formatMoney($order['tax']) ?></td>
                                            </tr>
                                            <tr>
                                                <td colspan="3" class="text-end fw-bold">Total</td>
                                                <td class="fw-bold text-success"><?= formatMoney($order['total']) ?></td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-4">
                        <div class="card border-0 shadow-sm rounded-4 mb-4">
                            <div class="card-body p-4">
                                <h5 class="fw-bold mb-3">Order Details</h5>
                                <div class="mb-2">
                                    <small class="text-muted">Order Number</small>
                                    <p class="fw-bold mb-0"><?= sanitize($order['order_number']) ?></p>
                                </div>
                                <div class="mb-2">
                                    <small class="text-muted">Status</small>
                                    <p><span class="badge bg-<?= $order['status'] === 'completed' ? 'success' : ($order['status'] === 'cancelled' ? 'danger' : 'warning') ?>">
                                        <?= ucfirst($order['status']) ?>
                                    </span></p>
                                </div>
                                <div class="mb-2">
                                    <small class="text-muted">Payment</small>
                                    <p><span class="badge bg-<?= $order['payment_status'] === 'paid' ? 'success' : 'warning' ?>">
                                        <?= ucfirst($order['payment_status']) ?>
                                    </span></p>
                                </div>
                                <div class="mb-2">
                                    <small class="text-muted">Shop</small>
                                    <p class="fw-bold mb-0"><?= sanitize($order['shop_name']) ?></p>
                                </div>
                                <?php if ($order['pickup_date']): ?>
                                <div class="mb-2">
                                    <small class="text-muted">Pickup Date</small>
                                    <p class="mb-0"><?= date('d M Y', strtotime($order['pickup_date'])) ?></p>
                                </div>
                                <?php endif; ?>
                                <?php if ($order['pickup_time']): ?>
                                <div class="mb-2">
                                    <small class="text-muted">Pickup Time</small>
                                    <p class="mb-0"><?= date('H:i', strtotime($order['pickup_time'])) ?></p>
                                </div>
                                <?php endif; ?>
                                <div class="mb-2">
                                    <small class="text-muted">Order Date</small>
                                    <p class="mb-0"><?= formatDate($order['created_at']) ?></p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="card border-0 shadow-sm rounded-4">
                            <div class="card-body p-4">
                                <h5 class="fw-bold mb-3">Shop Info</h5>
                                <p class="mb-1"><i class="bi bi-shop me-2"></i><?= sanitize($order['shop_name']) ?></p>
                                <?php if ($order['shop_phone']): ?>
                                    <p class="mb-1"><i class="bi bi-telephone me-2"></i><?= sanitize($order['shop_phone']) ?></p>
                                <?php endif; ?>
                                <?php if ($order['shop_address']): ?>
                                    <p class="mb-0"><i class="bi bi-geo-alt me-2"></i><?= sanitize($order['shop_address']) ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
    <?php exit; ?>
<?php } ?>

// ─── List all orders ───
$stmt = $db->prepare('SELECT COUNT(*) as total FROM orders WHERE customer_id = ?');
$stmt->execute([$user['id']]);
$totalOrders = $stmt->fetch()['total'];

$stmt = $db->prepare('
    SELECT o.*, s.name as shop_name
    FROM orders o
    JOIN shops s ON o.shop_id = s.id
    WHERE o.customer_id = ?
    ORDER BY o.created_at DESC
    LIMIT ? OFFSET ?
');
$stmt->execute([$user['id'], $perPage, $offset]);
$orders = $stmt->fetchAll();

define('PAGE_TITLE', 'My Orders');
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4" style="margin-left: 250px;">
            <div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-4 border-bottom">
                <h1 class="h2"><i class="bi bi-box me-2"></i>My Orders</h1>
            </div>
            
            <?php if (empty($orders)): ?>
                <div class="text-center py-5">
                    <i class="bi bi-inbox display-1 text-muted"></i>
                    <h3 class="mt-3 text-muted">No orders yet</h3>
                    <p class="text-muted">Start shopping to see your orders here.</p>
                    <a href="/customer/explore.php" class="btn btn-success btn-lg rounded-pill">
                        <i class="bi bi-compass me-2"></i>Explore Shops
                    </a>
                </div>
            <?php else: ?>
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Order #</th>
                                        <th>Shop</th>
                                        <th>Items</th>
                                        <th>Total</th>
                                        <th>Status</th>
                                        <th>Payment</th>
                                        <th>Date</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($orders as $order): ?>
                                    <tr>
                                        <td><strong><?= sanitize($order['order_number']) ?></strong></td>
                                        <td><?= sanitize($order['shop_name']) ?></td>
                                        <td><?= $order['item_count'] ?? '-' ?></td>
                                        <td><?= formatMoney($order['total']) ?></td>
                                        <td>
                                            <span class="badge bg-<?= $order['status'] === 'completed' ? 'success' : ($order['status'] === 'cancelled' ? 'danger' : ($order['status'] === 'ready' ? 'info' : 'warning')) ?>">
                                                <?= ucfirst($order['status']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?= $order['payment_status'] === 'paid' ? 'success' : 'secondary' ?>">
                                                <?= ucfirst($order['payment_status']) ?>
                                            </span>
                                        </td>
                                        <td><?= formatDate($order['created_at'], 'd M Y') ?></td>
                                        <td>
                                            <a href="/customer/orders.php?id=<?= $order['id'] ?>" class="btn btn-sm btn-outline-primary">
                                                <i class="bi bi-eye"></i> View
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <?= paginate($totalOrders, $page, $perPage, '/customer/orders.php') ?>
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