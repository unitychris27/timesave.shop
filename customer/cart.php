<?php
/**
 * Time Shop Save - Cart Page
 * 
 * Shopping cart with add/remove items, quantity controls,
 * live totals, taxes, and checkout button.
 * 
 * @package TimeShopSave
 */

require_once __DIR__ . '/../config/config.php';
requireRole('customer', '/login.php');

$user = currentUser();
$db = Database::getInstance();

// Handle cart actions
$action = $_GET['action'] ?? '';
$productId = (int)($_GET['product_id'] ?? 0);
$shopId = (int)($_GET['shop_id'] ?? 0);
$quantity = (int)($_GET['qty'] ?? 1);

if ($action === 'add' && $productId > 0) {
    // Get product details
    $stmt = $db->prepare('SELECT * FROM products WHERE id = ? AND status = "active"');
    $stmt->execute([$productId]);
    $product = $stmt->fetch();
    
    if ($product) {
        // Initialize cart if needed
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
        
        // Check if product already in cart
        if (isset($_SESSION['cart'][$productId])) {
            $_SESSION['cart'][$productId]['quantity'] += $quantity;
        } else {
            $_SESSION['cart'][$productId] = [
                'product_id' => $product['id'],
                'shop_id' => $product['shop_id'],
                'name' => $product['name'],
                'price' => $product['price'],
                'image' => $product['image'],
                'quantity' => $quantity,
                'stock' => $product['stock'],
            ];
        }
        
        setFlash('success', 'Item added to cart!');
    }
    redirect('/customer/cart.php');
}

if ($action === 'remove' && $productId > 0) {
    unset($_SESSION['cart'][$productId]);
    setFlash('info', 'Item removed from cart.');
    redirect('/customer/cart.php');
}

if ($action === 'update' && $productId > 0 && $quantity > 0) {
    if (isset($_SESSION['cart'][$productId])) {
        $_SESSION['cart'][$productId]['quantity'] = min($quantity, $_SESSION['cart'][$productId]['stock']);
    }
    redirect('/customer/cart.php');
}

if ($action === 'clear') {
    $_SESSION['cart'] = [];
    setFlash('info', 'Cart cleared.');
    redirect('/customer/cart.php');
}

// Get cart items
$cartItems = $_SESSION['cart'] ?? [];
$subtotal = 0;
$shopIds = [];

foreach ($cartItems as $item) {
    $subtotal += $item['price'] * $item['quantity'];
    $shopIds[$item['shop_id']] = $item['shop_id'];
}

$tax = calculateTax($subtotal);
$total = calculateTotal($subtotal);

define('PAGE_TITLE', 'Cart');
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4" style="margin-left: 250px;">
            <div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-4 border-bottom">
                <h1 class="h2"><i class="bi bi-cart3 me-2"></i>Shopping Cart</h1>
                <?php if (!empty($cartItems)): ?>
                    <a href="/customer/cart.php?action=clear" class="btn btn-outline-danger"
                       onclick="return confirm('Clear all items from cart?')">
                        <i class="bi bi-trash"></i> Clear Cart
                    </a>
                <?php endif; ?>
            </div>
            
            <?php if (empty($cartItems)): ?>
                <div class="text-center py-5">
                    <i class="bi bi-cart-x display-1 text-muted"></i>
                    <h3 class="mt-3 text-muted">Your cart is empty</h3>
                    <p class="text-muted">Browse shops and add items to get started.</p>
                    <a href="/customer/explore.php" class="btn btn-success btn-lg rounded-pill">
                        <i class="bi bi-compass me-2"></i>Explore Shops
                    </a>
                </div>
            <?php else: ?>
                <div class="row g-4">
                    <div class="col-lg-8">
                        <div class="card border-0 shadow-sm rounded-4">
                            <div class="card-body p-4">
                                <?php foreach ($cartItems as $id => $item): ?>
                                <div class="row align-items-center mb-3 pb-3 border-bottom">
                                    <div class="col-md-2 col-4">
                                        <div class="bg-light rounded-3 p-3 text-center">
                                            <i class="bi bi-box-seam display-6 text-success"></i>
                                        </div>
                                    </div>
                                    <div class="col-md-4 col-8">
                                        <h6 class="fw-bold mb-1"><?= sanitize($item['name']) ?></h6>
                                        <small class="text-muted"><?= formatMoney($item['price']) ?> each</small>
                                        <?php if ($item['stock'] <= 5): ?>
                                            <br><small class="text-danger">Only <?= $item['stock'] ?> left</small>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-md-3 col-6 mt-2 mt-md-0">
                                        <div class="input-group input-group-sm">
                                            <a href="/customer/cart.php?action=update&product_id=<?= $id ?>&qty=<?= max(1, $item['quantity'] - 1) ?>"
                                               class="btn btn-outline-secondary">-</a>
                                            <input type="number" class="form-control text-center" value="<?= $item['quantity'] ?>"
                                                   min="1" max="<?= $item['stock'] ?>" readonly>
                                            <a href="/customer/cart.php?action=update&product_id=<?= $id ?>&qty=<?= min($item['stock'], $item['quantity'] + 1) ?>"
                                               class="btn btn-outline-secondary">+</a>
                                        </div>
                                    </div>
                                    <div class="col-md-2 col-4 mt-2 mt-md-0 text-end">
                                        <strong><?= formatMoney($item['price'] * $item['quantity']) ?></strong>
                                    </div>
                                    <div class="col-md-1 col-2 mt-2 mt-md-0 text-end">
                                        <a href="/customer/cart.php?action=remove&product_id=<?= $id ?>"
                                           class="btn btn-sm btn-outline-danger"
                                           onclick="return confirm('Remove this item?')">
                                            <i class="bi bi-x-lg"></i>
                                        </a>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-4">
                        <div class="card border-0 shadow-sm rounded-4">
                            <div class="card-body p-4">
                                <h5 class="fw-bold mb-4">Order Summary</h5>
                                
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-muted">Subtotal (<?= count($cartItems) ?> items)</span>
                                    <span><?= formatMoney($subtotal) ?></span>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-muted">Tax (<?= TAX_NAME ?> <?= TAX_RATE * 100 ?>%)</span>
                                    <span><?= formatMoney($tax) ?></span>
                                </div>
                                <hr>
                                <div class="d-flex justify-content-between mb-4">
                                    <strong>Total</strong>
                                    <strong class="text-success fs-5"><?= formatMoney($total) ?></strong>
                                </div>
                                
                                <a href="/customer/checkout.php" class="btn btn-success btn-lg w-100 rounded-pill mb-2">
                                    <i class="bi bi-credit-card me-2"></i>Proceed to Checkout
                                </a>
                                <a href="/customer/explore.php" class="btn btn-outline-primary w-100 rounded-pill">
                                    <i class="bi bi-arrow-left me-2"></i>Continue Shopping
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </main>
    </div>
</div>

<style>
@media (max-width: 767px) {
    main {
        margin-left: 0 !important;
    }
}
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>