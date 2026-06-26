<?php
/**
 * Time Shop Save - Admin Reports
 * 
 * Generate and view sales, merchant, customer, and wallet reports.
 * 
 * @package TimeShopSave
 */

require_once __DIR__ . '/../config/config.php';
requireRole(['admin', 'super_admin'], '/login.php');

$db = Database::getInstance();
$reportType = $_GET['type'] ?? 'sales';
$period = $_GET['period'] ?? 'monthly';
$dateFrom = $_GET['from'] ?? date('Y-m-d', strtotime('-30 days'));
$dateTo = $_GET['to'] ?? date('Y-m-d');

$reportData = [];
$reportTitle = '';

switch ($reportType) {
    case 'sales':
        $reportTitle = 'Sales Report';
        $stmt = $db->prepare('
            SELECT DATE(created_at) as date, COUNT(*) as order_count,
                   COALESCE(SUM(total), 0) as revenue,
                   COALESCE(SUM(CASE WHEN payment_status = "paid" THEN total ELSE 0 END), 0) as collected
            FROM orders
            WHERE DATE(created_at) BETWEEN ? AND ?
            GROUP BY DATE(created_at)
            ORDER BY date DESC
        ');
        $stmt->execute([$dateFrom, $dateTo]);
        $reportData = $stmt->fetchAll();
        break;
        
    case 'merchant':
        $reportTitle = 'Merchant Report';
        $stmt = $db->prepare('
            SELECT u.name, u.email, u.phone, u.created_at as joined,
                   mp.business_name, mp.verified,
                   (SELECT COUNT(*) FROM shops WHERE owner_id = u.id) as shop_count,
                   (SELECT COUNT(*) FROM orders o JOIN shops s ON o.shop_id = s.id WHERE s.owner_id = u.id) as order_count,
                   (SELECT COALESCE(SUM(o.total), 0) FROM orders o JOIN shops s ON o.shop_id = s.id WHERE s.owner_id = u.id AND o.payment_status = "paid") as revenue
            FROM users u
            LEFT JOIN merchant_profiles mp ON u.id = mp.user_id
            WHERE u.role IN ("merchant", "shop_owner")
            ORDER BY revenue DESC
        ');
        $stmt->execute();
        $reportData = $stmt->fetchAll();
        break;
        
    case 'customer':
        $reportTitle = 'Customer Report';
        $stmt = $db->prepare('
            SELECT u.name, u.email, u.phone, u.created_at as joined,
                   (SELECT COUNT(*) FROM orders WHERE customer_id = u.id) as order_count,
                   (SELECT COALESCE(SUM(total), 0) FROM orders WHERE customer_id = u.id AND payment_status = "paid") as total_spent,
                   (SELECT COALESCE(balance, 0) FROM wallets WHERE user_id = u.id) as wallet_balance
            FROM users u
            WHERE u.role = "customer"
            ORDER BY total_spent DESC
            LIMIT 100
        ');
        $stmt->execute();
        $reportData = $stmt->fetchAll();
        break;
        
    case 'wallet':
        $reportTitle = 'Wallet Report';
        $stmt = $db->prepare('
            SELECT DATE(wt.created_at) as date, wt.type, COUNT(*) as tx_count,
                   COALESCE(SUM(wt.amount), 0) as total_amount
            FROM wallet_transactions wt
            WHERE DATE(wt.created_at) BETWEEN ? AND ?
            GROUP BY DATE(wt.created_at), wt.type
            ORDER BY date DESC
        ');
        $stmt->execute([$dateFrom, $dateTo]);
        $reportData = $stmt->fetchAll();
        break;
}

define('PAGE_TITLE', 'Reports');
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4" style="margin-left: 250px;">
            <div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-4 border-bottom">
                <h1 class="h2"><i class="bi bi-graph-up me-2"></i><?= sanitize($reportTitle) ?></h1>
            </div>
            
            <!-- Report Filters -->
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-body p-3">
                    <form method="GET" class="row g-2 align-items-end">
                        <div class="col-md-2">
                            <label class="form-label small">Report Type</label>
                            <select class="form-select" name="type" onchange="this.form.submit()">
                                <option value="sales" <?= $reportType === 'sales' ? 'selected' : '' ?>>Sales</option>
                                <option value="merchant" <?= $reportType === 'merchant' ? 'selected' : '' ?>>Merchant</option>
                                <option value="customer" <?= $reportType === 'customer' ? 'selected' : '' ?>>Customer</option>
                                <option value="wallet" <?= $reportType === 'wallet' ? 'selected' : '' ?>>Wallet</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small">Period</label>
                            <select class="form-select" name="period">
                                <option value="daily" <?= $period === 'daily' ? 'selected' : '' ?>>Daily</option>
                                <option value="weekly" <?= $period === 'weekly' ? 'selected' : '' ?>>Weekly</option>
                                <option value="monthly" <?= $period === 'monthly' ? 'selected' : '' ?>>Monthly</option>
                                <option value="yearly" <?= $period === 'yearly' ? 'selected' : '' ?>>Yearly</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small">From</label>
                            <input type="date" class="form-control" name="from" value="<?= $dateFrom ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small">To</label>
                            <input type="date" class="form-control" name="to" value="<?= $dateTo ?>">
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-filter"></i> Filter
                            </button>
                        </div>
                        <div class="col-md-2">
                            <a href="/admin/reports.php?type=<?= $reportType ?>&from=<?= $dateFrom ?>&to=<?= $dateTo ?>&export=csv"
                               class="btn btn-success w-100">
                                <i class="bi bi-download"></i> Export CSV
                            </a>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Summary Cards -->
            <?php if (!empty($reportData)): ?>
                <?php
                $totalCount = 0;
                $totalAmount = 0;
                foreach ($reportData as $row) {
                    $totalCount += $row['order_count'] ?? $row['tx_count'] ?? 1;
                    $totalAmount += $row['revenue'] ?? $row['total_amount'] ?? $row['total_spent'] ?? 0;
                }
                ?>
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <div class="card border-0 shadow-sm rounded-4 bg-primary text-white">
                            <div class="card-body p-3">
                                <small>Total Records</small>
                                <h3 class="fw-bold mb-0"><?= number_format($totalCount) ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card border-0 shadow-sm rounded-4 bg-success text-white">
                            <div class="card-body p-3">
                                <small>Total Amount</small>
                                <h3 class="fw-bold mb-0"><?= formatMoney($totalAmount) ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card border-0 shadow-sm rounded-4 bg-info text-white">
                            <div class="card-body p-3">
                                <small>Period</small>
                                <h3 class="fw-bold mb-0"><?= date('d M', strtotime($dateFrom)) ?> - <?= date('d M', strtotime($dateTo)) ?></h3>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Report Table -->
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <?php if ($reportType === 'sales'): ?>
                                        <th>Date</th>
                                        <th>Orders</th>
                                        <th>Revenue</th>
                                        <th>Collected</th>
                                    <?php elseif ($reportType === 'merchant'): ?>
                                        <th>Name</th>
                                        <th>Business</th>
                                        <th>Shops</th>
                                        <th>Orders</th>
                                        <th>Revenue</th>
                                        <th>Verified</th>
                                    <?php elseif ($reportType === 'customer'): ?>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Orders</th>
                                        <th>Total Spent</th>
                                        <th>Wallet</th>
                                        <th>Joined</th>
                                    <?php elseif ($reportType === 'wallet'): ?>
                                        <th>Date</th>
                                        <th>Type</th>
                                        <th>Transactions</th>
                                        <th>Total Amount</th>
                                    <?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($reportData)): ?>
                                    <tr>
                                        <td colspan="10" class="text-center py-4 text-muted">
                                            <i class="bi bi-inbox display-6"></i>
                                            <p class="mt-2">No data available for this period</p>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($reportData as $row): ?>
                                    <tr>
                                        <?php if ($reportType === 'sales'): ?>
                                            <td><?= formatDate($row['date'], 'd M Y') ?></td>
                                            <td><span class="badge bg-info"><?= $row['order_count'] ?></span></td>
                                            <td><?= formatMoney($row['revenue']) ?></td>
                                            <td><?= formatMoney($row['collected']) ?></td>
                                        <?php elseif ($reportType === 'merchant'): ?>
                                            <td><strong><?= sanitize($row['name']) ?></strong></td>
                                            <td><?= sanitize($row['business_name'] ?? '-') ?></td>
                                            <td><span class="badge bg-info"><?= $row['shop_count'] ?></span></td>
                                            <td><span class="badge bg-primary"><?= $row['order_count'] ?></span></td>
                                            <td><?= formatMoney($row['revenue'] ?? 0) ?></td>
                                            <td>
                                                <span class="badge bg-<?= $row['verified'] ? 'success' : 'warning' ?>">
                                                    <?= $row['verified'] ? 'Yes' : 'No' ?>
                                                </span>
                                            </td>
                                        <?php elseif ($reportType === 'customer'): ?>
                                            <td><strong><?= sanitize($row['name']) ?></strong></td>
                                            <td><?= sanitize($row['email']) ?></td>
                                            <td><span class="badge bg-info"><?= $row['order_count'] ?></span></td>
                                            <td><?= formatMoney($row['total_spent'] ?? 0) ?></td>
                                            <td><?= formatMoney($row['wallet_balance'] ?? 0) ?></td>
                                            <td><?= formatDate($row['joined'], 'd M Y') ?></td>
                                        <?php elseif ($reportType === 'wallet'): ?>
                                            <td><?= formatDate($row['date'], 'd M Y') ?></td>
                                            <td><span class="badge bg-<?= $row['type'] === 'credit' ? 'success' : 'danger' ?>"><?= ucfirst($row['type']) ?></span></td>
                                            <td><span class="badge bg-info"><?= $row['tx_count'] ?></span></td>
                                            <td><?= formatMoney($row['total_amount']) ?></td>
                                        <?php endif; ?>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<style>
@media (max-width: 767px) {
    main { margin-left: 0 !important; }
}
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>