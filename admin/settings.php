<?php
/**
 * Time Shop Save - Admin Settings
 * 
 * Platform configuration: currencies, maintenance mode, site settings.
 * 
 * @package TimeShopSave
 */

require_once __DIR__ . '/../config/config.php';

if (!isLoggedIn() || !in_array(user()->role, ['admin', 'super_admin'])) {
    redirectWithFlash('/login.php', 'danger', 'Access denied.');
}

$db = db();
$error = '';
$success = '';

// Handle settings update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST[CSRF_TOKEN_NAME] ?? '')) {
        $error = 'Invalid request.';
    } else {
        $section = $_POST['section'] ?? '';
        
        if ($section === 'general') {
            $siteName = sanitize($_POST['site_name'] ?? 'Time Shop Save');
            $siteDescription = sanitize($_POST['site_description'] ?? '');
            $maintenance = (int)($_POST['maintenance_mode'] ?? 0);
            $currency = sanitize($_POST['default_currency'] ?? 'KES');
            $taxRate = (float)($_POST['tax_rate'] ?? 16);
            
            // Save to settings table (upsert)
            $settings = [
                'site_name' => $siteName,
                'site_description' => $siteDescription,
                'maintenance_mode' => $maintenance,
                'default_currency' => $currency,
                'tax_rate' => $taxRate
            ];
            
            foreach ($settings as $key => $value) {
                $existing = $db->query("SELECT id FROM settings WHERE setting_key = ?", [$key])->fetch();
                if ($existing) {
                    $db->query("UPDATE settings SET setting_value = ? WHERE setting_key = ?", [$value, $key]);
                } else {
                    $db->query("INSERT INTO settings (setting_key, setting_value, created_at) VALUES (?, ?, NOW())", [$key, $value]);
                }
            }
            $success = 'Settings updated successfully.';
            
        } elseif ($section === 'currency') {
            $code = strtoupper(sanitize($_POST['currency_code'] ?? ''));
            $name = sanitize($_POST['currency_name'] ?? '');
            $symbol = sanitize($_POST['currency_symbol'] ?? '');
            $rate = (float)($_POST['exchange_rate'] ?? 1);
            
            if ($code && $name && $rate > 0) {
                $existing = $db->query("SELECT id FROM currencies WHERE code = ?", [$code])->fetch();
                if ($existing) {
                    $db->query("UPDATE currencies SET name=?, symbol=?, exchange_rate=? WHERE code=?", [$name, $symbol, $rate, $code]);
                } else {
                    $db->query("INSERT INTO currencies (code, name, symbol, exchange_rate, created_at) VALUES (?, ?, ?, ?, NOW())", [$code, $name, $symbol, $rate]);
                }
                $success = 'Currency added/updated.';
            } else {
                $error = 'Invalid currency data.';
            }
        }
    }
}

// Handle delete currency
if (isset($_GET['delete_currency'])) {
    $code = sanitize($_GET['delete_currency']);
    if ($code !== 'KES') { // Prevent deleting base currency
        $db->query("DELETE FROM currencies WHERE code = ?", [$code]);
        setFlash('success', 'Currency deleted.');
    }
    redirect('/admin/settings.php');
}

// Load settings
$settings = [];
$rows = $db->query("SELECT setting_key, setting_value FROM settings")->fetchAll();
foreach ($rows as $row) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

$currencies = $db->query("SELECT * FROM currencies ORDER BY code")->fetchAll();

define('PAGE_TITLE', 'Settings');
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-lg-10 ms-auto">
            <h4 class="fw-bold mb-4">Platform Settings</h4>
            
            <?php if ($error): ?>
                <div class="alert alert-danger"><?= sanitize($error) ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success"><?= sanitize($success) ?></div>
            <?php endif; ?>
            
            <div class="row g-4">
                <!-- General Settings -->
                <div class="col-lg-6">
                    <div class="card border-0 shadow-sm rounded-4">
                        <div class="card-header bg-transparent border-0 pt-4 px-4">
                            <h5 class="fw-bold mb-0"><i class="bi bi-gear me-2"></i>General Settings</h5>
                        </div>
                        <div class="card-body p-4">
                            <form method="POST">
                                <?= csrfField() ?>
                                <input type="hidden" name="section" value="general">
                                
                                <div class="mb-3">
                                    <label class="form-label fw-medium">Site Name</label>
                                    <input type="text" name="site_name" class="form-control form-control-lg" 
                                           value="<?= sanitize($settings['site_name'] ?? 'Time Shop Save') ?>">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-medium">Site Description</label>
                                    <textarea name="site_description" class="form-control" rows="2"><?= sanitize($settings['site_description'] ?? '') ?></textarea>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-medium">Default Currency</label>
                                    <select name="default_currency" class="form-select form-select-lg">
                                        <?php foreach ($currencies as $c): ?>
                                            <option value="<?= $c['code'] ?>" <?= ($settings['default_currency'] ?? 'KES') === $c['code'] ? 'selected' : '' ?>>
                                                <?= $c['code'] ?> - <?= sanitize($c['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-medium">Tax Rate (%)</label>
                                    <input type="number" name="tax_rate" class="form-control" step="0.01" min="0" max="100"
                                           value="<?= $settings['tax_rate'] ?? 16 ?>">
                                </div>
                                <div class="mb-4">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="maintenance_mode" value="1" 
                                               id="maintenanceMode" <?= ($settings['maintenance_mode'] ?? 0) ? 'checked' : '' ?>>
                                        <label class="form-check-label fw-medium" for="maintenanceMode">
                                            Maintenance Mode
                                        </label>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-success rounded-pill px-4">
                                    <i class="bi bi-check me-1"></i>Save Settings
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- Currencies -->
                <div class="col-lg-6">
                    <div class="card border-0 shadow-sm rounded-4">
                        <div class="card-header bg-transparent border-0 pt-4 px-4 d-flex justify-content-between align-items-center">
                            <h5 class="fw-bold mb-0"><i class="bi bi-currency-exchange me-2"></i>Currencies</h5>
                            <button class="btn btn-sm btn-success rounded-pill" data-bs-toggle="modal" data-bs-target="#currencyModal">
                                <i class="bi bi-plus"></i> Add
                            </button>
                        </div>
                        <div class="card-body p-4">
                            <?php if (empty($currencies)): ?>
                                <p class="text-muted text-center mb-0">No currencies configured.</p>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead class="text-muted small">
                                            <tr>
                                                <th>Code</th>
                                                <th>Name</th>
                                                <th>Symbol</th>
                                                <th class="text-end">Rate (to KES)</th>
                                                <th class="text-end">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($currencies as $c): ?>
                                                <tr>
                                                    <td class="fw-bold"><?= $c['code'] ?></td>
                                                    <td><?= sanitize($c['name']) ?></td>
                                                    <td><?= sanitize($c['symbol']) ?></td>
                                                    <td class="text-end"><?= number_format($c['exchange_rate'], 4) ?></td>
                                                    <td class="text-end">
                                                        <?php if ($c['code'] !== 'KES'): ?>
                                                            <a href="/admin/settings.php?delete_currency=<?= $c['code'] ?>" 
                                                               class="btn btn-sm btn-outline-danger rounded-pill"
                                                               onclick="return confirm('Delete this currency?')">
                                                                <i class="bi bi-trash"></i>
                                                            </a>
                                                        <?php endif; ?>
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
        </div>
    </div>
</div>

<!-- Add Currency Modal -->
<div class="modal fade" id="currencyModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 rounded-4">
            <div class="modal-header border-0">
                <h5 class="fw-bold">Add Currency</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <?= csrfField() ?>
                <input type="hidden" name="section" value="currency">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-medium">Currency Code</label>
                        <input type="text" name="currency_code" class="form-control" placeholder="e.g. USD" maxlength="3" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-medium">Name</label>
                        <input type="text" name="currency_name" class="form-control" placeholder="e.g. US Dollar" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-medium">Symbol</label>
                        <input type="text" name="currency_symbol" class="form-control" placeholder="e.g. $" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-medium">Exchange Rate (1 KES = ?)</label>
                        <input type="number" name="exchange_rate" class="form-control" step="0.0001" min="0.0001" placeholder="e.g. 0.0075" required>
                        <small class="text-muted">How much of this currency equals 1 KES</small>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success rounded-pill px-4">
                        <i class="bi bi-check me-1"></i>Add Currency
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>