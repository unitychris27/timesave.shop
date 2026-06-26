<?php
/**
 * Time Shop Save - Customer Wallet (CashDrop)
 * 
 * View balance, transaction history, add funds, payment history.
 * 
 * @package TimeShopSave
 */

require_once __DIR__ . '/../config/config.php';

if (!isLoggedIn() || user()->role !== 'customer') {
    redirectWithFlash('/login.php', 'danger', 'Please login as a customer to continue.');
}

$db = db();
$userId = user('id');

// Get or create wallet
$wallet = $db->query("SELECT * FROM wallets WHERE user_id = ?", [$userId])->fetch();
if (!$wallet) {
    $db->query("INSERT INTO wallets (user_id, balance, currency, created_at) VALUES (?, 0, 'KES', NOW())", [$userId]);
    $wallet = $db->query("SELECT * FROM wallets WHERE user_id = ?", [$userId])->fetch();
}

// Handle add funds
$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_funds'])) {
    if (!validateCSRFToken($_POST[CSRF_TOKEN_NAME] ?? '')) {
        $error = 'Invalid request.';
    } else {
        $amount = (float)($_POST['amount'] ?? 0);
        if ($amount < 10) {
            $error = 'Minimum deposit is 10 KES.';
        } elseif ($amount > 100000) {
            $error = 'Maximum deposit is 100,000 KES.';
        } else {
            $ref = 'DEP-' . strtoupper(uniqid());
            $newBalance = $wallet['balance'] + $amount;
            
            $db->beginTransaction();
            try {
                $db->query("UPDATE wallets SET balance = ? WHERE user_id = ?", [$newBalance, $userId]);
                $db->query(
                    "INSERT INTO wallet_transactions (wallet_id, user_id, type, amount, balance_before, balance_after, reference, description, status, created_at) 
                     VALUES (?, ?, 'credit', ?, ?, ?, ?, 'Wallet deposit', 'completed', NOW())",
                    [$wallet['id'], $userId, $amount, $wallet['balance'], $newBalance, $ref]
                );
                $db->commit();
                
                $wallet['balance'] = $newBalance;
                $success = 'Funds added successfully! Reference: ' . $ref;
            } catch (Exception $e) {
                $db->rollBack();
                $error = 'Failed to add funds. Please try again.';
            }
        }
    }
}

// Get transactions
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$totalTx = $db->query("SELECT COUNT(*) FROM wallet_transactions WHERE user_id = ?", [$userId])->fetchColumn();
$totalPages = ceil($totalTx / $limit);

$transactions = $db->query(
    "SELECT * FROM wallet_transactions WHERE user_id = ? ORDER BY created_at DESC LIMIT ? OFFSET ?",
    [$userId, $limit, $offset]
)->fetchAll();

define('PAGE_TITLE', 'My Wallet');
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container py-4">
    <div class="row g-4">
        <!-- Wallet Balance Card -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 bg-success text-white">
                <div class="card-body p-4 text-center">
                    <i class="bi bi-wallet2 display-4 mb-3 d-block"></i>
                    <h6 class="fw-medium opacity-75">Wallet Balance</h6>
                    <h2 class="display-5 fw-bold mb-3"><?= number_format($wallet['balance'], 2) ?> KES</h2>
                    <p class="small opacity-75 mb-0">CashDrop Wallet</p>
                </div>
            </div>
            
            <!-- Add Funds Form -->
            <div class="card border-0 shadow-sm rounded-4 mt-4">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3"><i class="bi bi-plus-circle me-2"></i>Add Funds</h5>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger py-2 small"><?= sanitize($error) ?></div>
                    <?php endif; ?>
                    <?php if ($success): ?>
                        <div class="alert alert-success py-2 small"><?= sanitize($success) ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" action="/customer/wallet.php">
                        <?= csrfField() ?>
                        <div class="mb-3">
                            <label class="form-label small fw-medium">Amount (KES)</label>
                            <input type="number" class="form-control form-control-lg" name="amount" 
                                   min="10" max="100000" step="0.01" placeholder="Enter amount" required>
                        </div>
                        <button type="submit" name="add_funds" class="btn btn-success w-100 rounded-pill">
                            <i class="bi bi-wallet2 me-1"></i>Add Funds
                        </button>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Transaction History -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-transparent border-0 pt-4 px-4">
                    <h5 class="fw-bold mb-0"><i class="bi bi-clock-history me-2"></i>Transaction History</h5>
                </div>
                <div class="card-body p-4">
                    <?php if (empty($transactions)): ?>
                        <div class="text-center py-4">
                            <i class="bi bi-inbox display-4 text-muted"></i>
                            <p class="text-muted mt-2 mb-0">No transactions yet.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead class="text-muted small">
                                    <tr>
                                        <th>Reference</th>
                                        <th>Type</th>
                                        <th class="text-end">Amount</th>
                                        <th class="text-end">Balance</th>
                                        <th>Description</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($transactions as $tx): ?>
                                        <tr>
                                            <td><small class="text-muted"><?= sanitize($tx['reference']) ?></small></td>
                                            <td>
                                                <span class="badge <?= $tx['type'] === 'credit' ? 'bg-success' : 'bg-danger' ?> rounded-pill">
                                                    <?= $tx['type'] === 'credit' ? 'Credit' : 'Debit' ?>
                                                </span>
                                            </td>
                                            <td class="text-end fw-medium <?= $tx['type'] === 'credit' ? 'text-success' : 'text-danger' ?>">
                                                <?= $tx['type'] === 'credit' ? '+' : '-' ?><?= number_format($tx['amount'], 2) ?>
                                            </td>
                                            <td class="text-end"><?= number_format($tx['balance_after'], 2) ?></td>
                                            <td><small><?= sanitize($tx['description'] ?? '') ?></small></td>
                                            <td><small class="text-muted"><?= date('d M Y H:i', strtotime($tx['created_at'])) ?></small></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <?php if ($totalPages > 1): ?>
                            <nav>
                                <ul class="pagination justify-content-center mb-0">
                                    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                        <a class="page-link" href="?page=<?= $page - 1 ?>">
                                            <i class="bi bi-chevron-left"></i>
                                        </a>
                                    </li>
                                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                        <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                            <a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a>
                                        </li>
                                    <?php endfor; ?>
                                    <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                                        <a class="page-link" href="?page=<?= $page + 1 ?>">
                                            <i class="bi bi-chevron-right"></i>
                                        </a>
                                    </li>
                                </ul>
                            </nav>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>