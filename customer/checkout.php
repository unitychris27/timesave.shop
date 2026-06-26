<?php
/**
 * Time Shop Save - Customer Checkout
 * 
 * Cart summary, pickup time selection, payment method, wallet balance, confirm order.
 * 
 * @package TimeShopSave
 */

require_once __DIR__ . '/../config/config.php';

if (!isLoggedIn() || user()->role !== 'customer') {
    redirectWithFlash('/login.php', 'danger', 'Please login as a customer to continue.');
}

$db = db();
$userId = user('id');

// Get cart from session
$cart = $_SESSION['cart'] ?? [];

if (empty($cart)) {
    redirectWithFlash('/customer/explore.php', 'warning', 'Your cart is empty.');
}

// Calculate totals
$subtotal = 0;
$taxRate = 0.16; // 16% VAT
$items = [];

foreach ($cart as $productId => $item) {
    $product = $db->query("SELECT * FROM products WHERE id = ? AND status = 'active'", [$productId])->fetch();
    if ($product && $product['stock'] >= $item['quantity']) {
        $total = $product['price'] * $item['quantity'];
        $subtotal += $total;
        $items[] = [
            'product' => $product,
            'quantity' => $item['quantity'],
            'total' => $total
        ];
    }
}

$tax = $subtotal * $taxRate;
$grandTotal = $subtotal + $tax;

// Get wallet balance
$wallet = $db->query("SELECT * FROM wallets WHERE user_id = ?", [$userId])->fetch();
$balance = $wallet ? $wallet['balance'] : 0;

// Get pickup times
$pickupTimes = $db->query("SELECT * FROM pickup_times WHERE available = 1 ORDER BY time_slot")->fetchAll();

// Handle order submission
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST[CSRF_TOKEN_NAME] ?? '')) {
        $error = 'Invalid request.';
    } else {
        $pickupTime = sanitize($_POST['pickup_time'] ?? '');
        $paymentMethod = sanitize($_POST['payment_method'] ?? 'wallet');
        $notes = sanitize($_POST['notes'] ?? '');
        
        if (empty($pickupTime)) {
            $error = 'Please select a pickup time.';
        } elseif ($paymentMethod === 'wallet' && $balance < $grandTotal) {
            $error = 'Insufficient wallet balance. Please add funds.';
        } else {
            $db->beginTransaction();
            try {
                // Create order
                $orderRef = 'ORD-' . strtoupper(uniqid());
                $db->query(
                    "INSERT INTO orders (order_number, user_id, shop_id, subtotal, tax, total, pickup_time, notes, status, payment_status, payment_method, created_at) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', 'pending', ?, NOW())",
                    [$orderRef, $userId, $items[0]['product']['shop_id'], $subtotal, $tax, $grandTotal, $pickupTime, $notes, $paymentMethod]
                );
                $orderId = $db->lastInsertId();
                
                // Create order items
                foreach ($items as $item) {
                    $db->query(
                        "INSERT INTO order_items (order_id, product_id, quantity, price, total) VALUES (?, ?, ?, ?, ?)",
                        [$orderId, $item['product']['id'], $item['quantity'], $item['product']['price'], $item['total']]
                    );
                    
                    // Update stock
                    $db->query("UPDATE products SET stock = stock - ? WHERE id = ?", [$item['quantity'], $item['product']['id']]);
                }
                
                // Process wallet payment
                if ($paymentMethod === 'wallet') {
                    $newBalance = $balance - $grandTotal;
                    $db->query("UPDATE wallets SET balance = ? WHERE user_id = ?", [$newBalance, $userId]);
                    $db->query(
                        "INSERT INTO wallet_transactions (wallet_id, user_id, type, amount, balance_before, balance_after, reference, description, created_at) 
                         VALUES (?, ?, 'debit', ?, ?, ?, ?, 'Order payment: ' . ?, NOW())",
                        [$wallet['id'], $userId, $grandTotal, $balance, $newBalance, $orderRef, $orderRef]
                    );
                    $db->query("UPDATE orders SET payment_status = 'paid' WHERE id = ?", [$orderId]);
                }
                
                // Create notification
                $db->query(
                    "INSERT INTO notifications (user_id, type, title, message, reference, created_at) VALUES (?, 'order', 'Order Placed', 'Your order #' . ? . ' has been placed successfully.', ?, NOW())",
                    [$userId, $orderRef, $orderRef]
                );
                
                $db->commit();
                
                // Clear cart
                unset($_SESSION['cart']);
                
                setFlash('success', 'Order placed successfully! Order #' . $orderRef);
                redirect('/customer/orders.php');
            } catch (Exception $e) {
                $db->rollBack();
                $error = 'Failed to place order. Please try again.';
            }
        }
    }
}

define('PAGE_TITLE', 'Checkout');
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container py-4">
    <div class="row g-4">
        <!-- Cart Summary -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-transparent border-0 pt-4 px-4">
                    <h5 class="fw-bold mb-0"><i class="bi bi-cart me-2"></i>Order Summary</h5>
                </div>
                <div class="card-body p-4">
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?= sanitize($error) ?></div>
                    <?php endif; ?>
                    
                    <div class="table-responsive">
                        <table class="table table-borderless">
                            <thead class="text-muted small">
                                <tr>
                                    <th>Product</th>
                                    <th class="text-center">Qty</th>
                                    <th class="text-end">Price</th>
                                    <th class="text-end">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $item): ?>
                                    <tr>
                                        <td>
                                            <span class="fw-medium"><?= sanitize($item['product']['name']) ?></span>
                                            <small class="d-block text-muted"><?= sanitize($item['product']['category'] ?? '') ?></small>
                                        </td>
                                        <td class="text-center"><?= $item['quantity'] ?></td>
                                        <td class="text-end"><?= number_format($item['product']['price'], 2) ?></td>
                                        <td class="text-end fw-medium"><?= number_format($item['total'], 2) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot class="border-top">
                                <tr>
                                    <td colspan="3" class="text-end text-muted">Subtotal</td>
                                    <td class="text-end"><?= number_format($subtotal, 2) ?></td>
                                </tr>
                                <tr>
                                    <td colspan="3" class="text-end text-muted">VAT (16%)</td>
                                    <td class="text-end"><?= number_format($tax, 2) ?></td>
                                </tr>
                                <tr class="fw-bold fs-5">
                                    <td colspan="3" class="text-end">Grand Total</td>
                                    <td class="text-end text-success"><?= number_format($grandTotal, 2) ?> KES</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Checkout Form -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-transparent border-0 pt-4 px-4">
                    <h5 class="fw-bold mb-0"><i class="bi bi-credit-card me-2"></i>Checkout Details</h5>
                </div>
                <div class="card-body p-4">
                    <form method="POST" action="/customer/checkout.php">
                        <?= csrfField() ?>
                        
                        <!-- Pickup Time -->
                        <div class="mb-4">
                            <label class="form-label fw-medium">Pickup Time</label>
                            <select name="pickup_time" class="form-select form-select-lg" required>
                                <option value="">Select pickup time...</option>
                                <?php foreach ($pickupTimes as $pt): ?>
                                    <option value="<?= sanitize($pt['time_slot']) ?>">
                                        <?= sanitize($pt['time_slot']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <!-- Payment Method -->
                        <div class="mb-4">
                            <label class="form-label fw-medium">Payment Method</label>
                            <div class="d-flex gap-3">
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="payment_method" 
                                           id="payWallet" value="wallet" checked>
                                    <label class="form-check-label" for="payWallet">
                                        <i class="bi bi-wallet2"></i> Wallet
                                    </label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="payment_method" 
                                           id="payCash" value="cash">
                                    <label class="form-check-label" for="payCash">
                                        <i class="bi bi-cash"></i> Cash on Pickup
                                    </label>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Wallet Balance -->
                        <div class="alert <?= $balance >= $grandTotal ? 'alert-success' : 'alert-warning' ?> rounded-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-medium"><i class="bi bi-wallet2 me-1"></i> Wallet Balance</span>
                                <span class="fw-bold fs-5"><?= number_format($balance, 2) ?> KES</span>
                            </div>
                            <?php if ($balance < $grandTotal): ?>
                                <small class="d-block mt-2">
                                    <i class="bi bi-exclamation-triangle me-1"></i>
                                    Insufficient balance. <a href="/customer/wallet.php" class="text-decoration-none">Add funds</a>
                                </small>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Notes -->
                        <div class="mb-4">
                            <label class="form-label fw-medium">Order Notes (Optional)</label>
                            <textarea name="notes" class="form-control" rows="2" placeholder="Any special instructions?"></textarea>
                        </div>
                        
                        <button type="submit" class="btn btn-success btn-lg w-100 rounded-pill" 
                                <?= $balance < $grandTotal && !isset($_POST['payment_method']) ? 'disabled' : '' ?>>
                            <i class="bi bi-check-circle me-2"></i>Confirm Order
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>