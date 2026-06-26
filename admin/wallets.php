<?php
/**
 * Time Shop Save - Admin Wallet Management
 * 
 * View all wallets, transactions, and manage balances.
 * 
 * @package TimeShopSave
 */

require_once __DIR__ . '/../config/config.php';
requireRole(['admin', 'super_admin'], '/login.php');

$db = Database::getInstance();
$action = $_GET['action'] ?? '';
$walletId = (int)($_GET['id'] ?? 0);

// Handle manual adjustment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['adjust_wallet'])) {
    if (!validateCSRFToken($_POST[CSRF_TOKEN_NAME] ?? '')) {
        setFlash('danger', 'Invalid request.');
    } else {
        $walletId = (int)($_POST['wallet_id'] ?? 0);
        $amount = (float)($_POST['amount'] ?? 0);
        $type = $_POST['type'] ?? 'credit';
        $description = sanitize($_POST['description'] ?? '');
        
        if ($walletId > 0 && $amount > 0) {
            $stmt = $db->prepare('SELECT * FROM wallets WHERE id = ?');
            $stmt->execute([$walletId]);
            $wallet = $stmt->fetch();
            
            if ($wallet) {
                $balanceBefore = $wallet['balance'];
                $balanceAfter = $type === 'credit' ? $balanceBefore + $amount : $balanceBefore - $amount;
                
                if ($balanceAfter >= 0) {
                    $db->beginTransaction();
                    
                    $stmt = $db->prepare('UPDATE wallets SET balance = ?, updated_at = NOW() WHERE id = ?');
                    $stmt->execute([$balanceAfter, $walletId]);
                    
                    $stmt = $db->prepare('
                        INSERT INTO wallet_transactions (wallet_id, user_id, type, amount,
                            balance_before, balance_after, description, status, created_at)
                        VALUES (?, ?, ?, ?, ?, ?, ?, "completed", NOW())
                    ');
                    $stmt->execute([$walletId, $wallet['user_id'], $type === 'credit' ? 'credit' : 'debit',
                        $amount, $balanceBefore, $balanceAfter, $description]);
                    
                    $db->commit();
                    setFlash('success', 'Wallet adjusted successfully!');
                } else {
                    setFlash('danger', 'Insufficient balance for debit.');
                }
            }
        }
    }
    redirect('/admin/wallets.php');
}

// Get wallets
$page = (int)($_GET['page'] ?? 1);
$perPage = ADMIN_ITEMS_PER_PAGE;
$offset = ($page - 1) * $perPage;
$search = sanitize($_GET['search'] ?? '');

$where = 'WHERE 1=1';
$params = [];

if ($search) {
    $where .= ' AND (u.name LIKE ? OR u.email LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$stmt = $db->prepare("SELECT COUNT(*) as total FROM wallets w JOIN users u ON w.user_id = u.id $where");
$stmt->execute($params);
$totalWallets = $stmt->fetch()['total'];

$stmt = $db->prepare("
    SELECT w.*, u.name as user_name, u.email as user_email, u.role
    FROM wallets w
    JOIN users u ON w.user_id = u.id
    $where
    ORDER BY w.balance DESC
    LIMIT ? OFFSET ?
");
$params[] = $perPage;
$params[] = $offset;
$stmt->execute($params);
$wallets = $stmt->fetchAll();

// Get total wallet balance
$stmt = $db->query('SELECT COALESCE(SUM(balance), 0) as total FROM wallets');
$totalBalance = $stmt->fetch()['total'];

define('PAGE_TITLE', 'Wallets');
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4" style="margin-left: 250px;">
            <div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-4 border-bottom">
                <h1 class="h2"><i class="bi bi-wallet2 me-2"></i>Wallet Management</h1>
                <span class="badge bg-success fs-6">Total: <?= formatMoney($totalBalance) ?></span>
            </div>
            
            <!-- Search -->
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-body p-3">
                    <form method="GET" class="row g-2">
                        <div class="col-md-10">
                            <input type="text" class="form-control form-control-lg" name="search"
                                   placeholder="Search by name or email..." value="<?= sanitize($search) ?>">
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary btn-lg w-100">
                                <i class="bi bi-search"></i> Search
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <?php if (empty($wallets)): ?>
                <div class="text-center py-5">
                    <i class="bi bi-wallet display-1 text-muted"></i>
                    <h3 class="mt-3 text-muted">No wallets found</h3>
                </div>
            <?php else: ?>
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>User</th>
                                        <th>Role</th>
                                        <th>Balance</th>
                                        <th>Currency</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($wallets as $w): ?>
                                    <tr>
                                        <td>
                                            <strong><?= sanitize($w['user_name']) ?></strong>
                                            <br><small class="text-muted"><?= sanitize($w['user_email']) ?></small>
                                        </td>
                                        <td><span class="badge bg-info"><?= ucfirst($w['role']) ?></span></td>
                                        <td><strong class="text-success"><?= formatMoney($w['balance'], $w['currency']) ?></strong></td>
                                        <td><?= $w['currency'] ?></td>
                                        <td>
                                            <span class="badge bg-<?= $w['status'] === 'active' ? 'success' : 'secondary' ?>">
                                                <?= ucfirst($w['status']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-primary"
                                                    data-bs-toggle="modal" data-bs-target="#adjustModal"
                                                    data-wallet-id="<?= $w['id'] ?>"
                                                    data-user-name="<?= sanitize($w['user_name']) ?>"
                                                    data-balance="<?= $w['balance'] ?>">
                                                Adjust
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <?= paginate($totalWallets, $page, $perPage, '/admin/wallets.php' . ($search ? '?search=' . urlencode($search) : '')) ?>
            <?php endif; ?>
        </main>
    </div>
</div>

<!-- Adjust Wallet Modal -->
<div class="modal fade" id="adjustModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-pencil-square me-2"></i>Adjust Wallet</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="/admin/wallets.php">
                <?= csrfField() ?>
                <div class="modal-body">
                    <input type="hidden" name="wallet_id" id="modalWalletId">
                    <p>Adjusting wallet for: <strong id="modalUserName"></strong></p>
                    <p>Current balance: <strong id="modalBalance" class="text-success"></strong></p>
                    
                    <div class="mb-3">
                        <label class="form-label fw-medium">Type</label>
                        <select class="form-select" name="type">
                            <option value="credit">Credit (Add Funds)</option>
                            <option value="debit">Debit (Deduct Funds)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-medium">Amount</label>
                        <input type="number" step="0.01" class="form-control form-control-lg" name="amount"
                               placeholder="0.00" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-medium">Description</label>
                        <textarea class="form-control" name="description" rows="2"
                                  placeholder="Reason for adjustment"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="adjust_wallet" class="btn btn-primary">
                        <i class="bi bi-check-lg"></i> Apply Adjustment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.getElementById('adjustModal')?.addEventListener('show.bs.modal', function(event) {
    const button = event.relatedTarget;
    document.getElementById('modalWalletId').value = button.dataset.walletId;
    document.getElementById('modalUserName').textContent = button.dataset.userName;
    document.getElementById('modalBalance').textContent = 'KSh ' + parseFloat(button.dataset.balance).toLocaleString('en-KE', {minimumFractionDigits: 2});
});
</script>

<style>
@media (max-width: 767px) {
    main { margin-left: 0 !important; }
}
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>