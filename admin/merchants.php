<?php
/**
 * Time Shop Save - Admin Merchants Management
 * 
 * View, approve, reject, and manage merchant accounts.
 * 
 * @package TimeShopSave
 */

require_once __DIR__ . '/../config/config.php';
requireRole(['admin', 'super_admin'], '/login.php');

$db = Database::getInstance();
$action = $_GET['action'] ?? '';
$userId = (int)($_GET['id'] ?? 0);

// Handle actions
if ($action && $userId > 0) {
    if ($action === 'approve') {
        $stmt = $db->prepare('UPDATE merchant_profiles SET verified = 1 WHERE user_id = ?');
        $stmt->execute([$userId]);
        setFlash('success', 'Merchant verified successfully!');
    } elseif ($action === 'suspend') {
        $stmt = $db->prepare('UPDATE users SET status = "suspended" WHERE id = ?');
        $stmt->execute([$userId]);
        setFlash('warning', 'Merchant suspended.');
    } elseif ($action === 'activate') {
        $stmt = $db->prepare('UPDATE users SET status = "active" WHERE id = ?');
        $stmt->execute([$userId]);
        setFlash('success', 'Merchant activated.');
    }
    redirect('/admin/merchants.php');
}

// Get merchants
$page = (int)($_GET['page'] ?? 1);
$perPage = ADMIN_ITEMS_PER_PAGE;
$offset = ($page - 1) * $perPage;

$stmt = $db->query('SELECT COUNT(*) as total FROM users WHERE role IN ("merchant", "shop_owner")');
$totalMerchants = $stmt->fetch()['total'];

$stmt = $db->prepare('
    SELECT u.*, mp.business_name, mp.business_registration, mp.verified,
           mp.business_phone, mp.business_email, mp.id_number, mp.kra_pin,
           (SELECT COUNT(*) FROM shops WHERE owner_id = u.id) as shop_count
    FROM users u
    LEFT JOIN merchant_profiles mp ON u.id = mp.user_id
    WHERE u.role IN ("merchant", "shop_owner")
    ORDER BY u.created_at DESC
    LIMIT ? OFFSET ?
');
$stmt->execute([$perPage, $offset]);
$merchants = $stmt->fetchAll();

define('PAGE_TITLE', 'Merchants');
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4" style="margin-left: 250px;">
            <div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-4 border-bottom">
                <h1 class="h2"><i class="bi bi-shop me-2"></i>Merchants</h1>
                <span class="badge bg-primary fs-6"><?= $totalMerchants ?> Total</span>
            </div>
            
            <?php if (empty($merchants)): ?>
                <div class="text-center py-5">
                    <i class="bi bi-people display-1 text-muted"></i>
                    <h3 class="mt-3 text-muted">No merchants yet</h3>
                </div>
            <?php else: ?>
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Name</th>
                                        <th>Business</th>
                                        <th>Email</th>
                                        <th>Phone</th>
                                        <th>Shops</th>
                                        <th>Verified</th>
                                        <th>Status</th>
                                        <th>Joined</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($merchants as $m): ?>
                                    <tr>
                                        <td>
                                            <strong><?= sanitize($m['name']) ?></strong>
                                            <br><small class="text-muted"><?= ucfirst($m['role']) ?></small>
                                        </td>
                                        <td><?= sanitize($m['business_name'] ?? '-') ?></td>
                                        <td><?= sanitize($m['email']) ?></td>
                                        <td><?= sanitize($m['phone']) ?></td>
                                        <td><span class="badge bg-info"><?= $m['shop_count'] ?></span></td>
                                        <td>
                                            <?php if ($m['verified']): ?>
                                                <span class="badge bg-success">Verified</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning">Pending</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?= $m['status'] === 'active' ? 'success' : ($m['status'] === 'suspended' ? 'danger' : 'secondary') ?>">
                                                <?= ucfirst($m['status']) ?>
                                            </span>
                                        </td>
                                        <td><?= formatDate($m['created_at'], 'd M Y') ?></td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <?php if (!$m['verified']): ?>
                                                    <a href="/admin/merchants.php?action=approve&id=<?= $m['id'] ?>"
                                                       class="btn btn-success" onclick="return confirm('Verify this merchant?')">
                                                        Verify
                                                    </a>
                                                <?php endif; ?>
                                                <?php if ($m['status'] === 'active'): ?>
                                                    <a href="/admin/merchants.php?action=suspend&id=<?= $m['id'] ?>"
                                                       class="btn btn-warning" onclick="return confirm('Suspend this merchant?')">
                                                        Suspend
                                                    </a>
                                                <?php elseif ($m['status'] === 'suspended'): ?>
                                                    <a href="/admin/merchants.php?action=activate&id=<?= $m['id'] ?>"
                                                       class="btn btn-success" onclick="return confirm('Activate this merchant?')">
                                                        Activate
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
                
                <?= paginate($totalMerchants, $page, $perPage, '/admin/merchants.php') ?>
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