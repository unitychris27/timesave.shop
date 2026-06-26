<?php
/**
 * Time Shop Save - Admin Currency Management
 * 
 * Manage currencies, exchange rates, and default currency.
 * 
 * @package TimeShopSave
 */

require_once __DIR__ . '/../config/config.php';
requireRole(['admin', 'super_admin'], '/login.php');

$db = Database::getInstance();
$error = '';
$success = '';

// Handle add/edit currency
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST[CSRF_TOKEN_NAME] ?? '')) {
        $error = 'Invalid request.';
    } else {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'add' || $action === 'edit') {
            $code = strtoupper(sanitize($_POST['code'] ?? ''));
            $name = sanitize($_POST['name'] ?? '');
            $symbol = sanitize($_POST['symbol'] ?? '');
            $rate = (float)($_POST['exchange_rate'] ?? 1);
            $currencyId = (int)($_POST['id'] ?? 0);
            
            if (empty($code) || empty($name) || empty($symbol)) {
                $error = 'All fields are required.';
            } elseif ($rate <= 0) {
                $error = 'Exchange rate must be greater than 0.';
            } else {
                if ($action === 'add') {
                    $stmt = $db->prepare('INSERT INTO currencies (code, name, symbol, exchange_rate, created_at, updated_at) VALUES (?, ?, ?, ?, NOW(), NOW())');
                    $stmt->execute([$code, $name, $symbol, $rate]);
                    $success = 'Currency added successfully!';
                } else {
                    $stmt = $db->prepare('UPDATE currencies SET code = ?, name = ?, symbol = ?, exchange_rate = ?, updated_at = NOW() WHERE id = ?');
                    $stmt->execute([$code, $name, $symbol, $rate, $currencyId]);
                    $success = 'Currency updated successfully!';
                }
            }
        } elseif ($action === 'set_default') {
            $currencyId = (int)($_POST['id'] ?? 0);
            $db->query('UPDATE currencies SET is_default = 0');
            $stmt = $db->prepare('UPDATE currencies SET is_default = 1 WHERE id = ?');
            $stmt->execute([$currencyId]);
            $success = 'Default currency updated!';
        }
    }
}

// Handle delete
$deleteId = (int)($_GET['delete'] ?? 0);
if ($deleteId > 0) {
    $stmt = $db->prepare('DELETE FROM currencies WHERE id = ? AND is_default = 0');
    $stmt->execute([$deleteId]);
    if ($stmt->rowCount() > 0) {
        setFlash('info', 'Currency deleted.');
    }
    redirect('/admin/currencies.php');
}

// Get currencies
$stmt = $db->query('SELECT * FROM currencies ORDER BY is_default DESC, code ASC');
$currencies = $stmt->fetchAll();

define('PAGE_TITLE', 'Currencies');
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4" style="margin-left: 250px;">
            <div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-4 border-bottom">
                <h1 class="h2"><i class="bi bi-currency-exchange me-2"></i>Currencies</h1>
                <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addCurrencyModal">
                    <i class="bi bi-plus-lg"></i> Add Currency
                </button>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-danger"><?= sanitize($error) ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success"><?= sanitize($success) ?></div>
            <?php endif; ?>
            
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Code</th>
                                    <th>Name</th>
                                    <th>Symbol</th>
                                    <th>Exchange Rate</th>
                                    <th>Default</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($currencies as $c): ?>
                                <tr>
                                    <td><strong><?= sanitize($c['code']) ?></strong></td>
                                    <td><?= sanitize($c['name']) ?></td>
                                    <td><?= sanitize($c['symbol']) ?></td>
                                    <td><?= number_format($c['exchange_rate'], 4) ?></td>
                                    <td>
                                        <?php if ($c['is_default']): ?>
                                            <span class="badge bg-success">Default</span>
                                        <?php else: ?>
                                            <form method="POST" class="d-inline">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="action" value="set_default">
                                                <input type="hidden" name="id" value="<?= $c['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-primary">
                                                    Set Default
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?= $c['status'] === 'active' ? 'success' : 'secondary' ?>">
                                            <?= ucfirst($c['status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-outline-primary"
                                                    data-bs-toggle="modal" data-bs-target="#editCurrencyModal"
                                                    data-id="<?= $c['id'] ?>"
                                                    data-code="<?= sanitize($c['code']) ?>"
                                                    data-name="<?= sanitize($c['name']) ?>"
                                                    data-symbol="<?= sanitize($c['symbol']) ?>"
                                                    data-rate="<?= $c['exchange_rate'] ?>">
                                                Edit
                                            </button>
                                            <?php if (!$c['is_default']): ?>
                                                <a href="/admin/currencies.php?delete=<?= $c['id'] ?>"
                                                   class="btn btn-outline-danger"
                                                   onclick="return confirm('Delete this currency?')">
                                                    Delete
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
        </main>
    </div>
</div>

<!-- Add Currency Modal -->
<div class="modal fade" id="addCurrencyModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Currency</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-medium">Currency Code</label>
                        <input type="text" class="form-control form-control-lg" name="code"
                               placeholder="e.g. USD" maxlength="10" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-medium">Currency Name</label>
                        <input type="text" class="form-control form-control-lg" name="name"
                               placeholder="e.g. US Dollar" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-medium">Symbol</label>
                        <input type="text" class="form-control form-control-lg" name="symbol"
                               placeholder="e.g. $" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-medium">Exchange Rate (1 unit = ? KES)</label>
                        <input type="number" step="0.0001" class="form-control form-control-lg" name="exchange_rate"
                               placeholder="1.0000" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-check-lg"></i> Add Currency
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Currency Modal -->
<div class="modal fade" id="editCurrencyModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Currency</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="editId">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-medium">Currency Code</label>
                        <input type="text" class="form-control form-control-lg" name="code" id="editCode" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-medium">Currency Name</label>
                        <input type="text" class="form-control form-control-lg" name="name" id="editName" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-medium">Symbol</label>
                        <input type="text" class="form-control form-control-lg" name="symbol" id="editSymbol" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-medium">Exchange Rate</label>
                        <input type="number" step="0.0001" class="form-control form-control-lg" name="exchange_rate" id="editRate" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg"></i> Update Currency
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.getElementById('editCurrencyModal')?.addEventListener('show.bs.modal', function(event) {
    const button = event.relatedTarget;
    document.getElementById('editId').value = button.dataset.id;
    document.getElementById('editCode').value = button.dataset.code;
    document.getElementById('editName').value = button.dataset.name;
    document.getElementById('editSymbol').value = button.dataset.symbol;
    document.getElementById('editRate').value = button.dataset.rate;
});
</script>

<style>
@media (max-width: 767px) {
    main { margin-left: 0 !important; }
}
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>