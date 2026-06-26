<?php
/**
 * Time Shop Save - Merchant Reports
 * 
 * Sales reports with daily, weekly, monthly, yearly views.
 * 
 * @package TimeShopSave
 */

require_once __DIR__ . '/../config/config.php';

if (!isLoggedIn() || !in_array(user()->role, ['merchant', 'shop_owner'])) {
    redirectWithFlash('/login.php', 'danger', 'Please login as a merchant to continue.');
}

$db = db();
$userId = user('id');
$shopIds = array_column($db->query("SELECT id FROM shops WHERE user_id = ?", [$userId])->fetchAll(), 'id');

$period = sanitize($_GET['period'] ?? 'monthly');
$shopFilter = (int)($_GET['shop_id'] ?? 0);

$where = '';
$params = [];

if (!empty($shopIds)) {
    if ($shopFilter && in_array($shopFilter, $shopIds)) {
        $where = 'WHERE o.shop_id = ?';
        $params[] = $shopFilter;
    } else {
        $where = 'WHERE o.shop_id IN (' . implode(',', $shopIds) . ')';
    }
}

// Date range based on period
switch ($period) {
    case 'daily':
        $dateFilter = 'AND DATE(o.created_at) = CURDATE()';
        $groupBy = "DATE_FORMAT(o.created_at, '%Y-%m-%d %H:00')";
        $label = 'Today';
        break;
    case 'weekly':
        $dateFilter = 'AND YEARWEEK(o.created_at) = YEARWEEK(CURDATE())';
        $groupBy = "DATE(o.created_at)";
        $label = 'This Week';
        break;
    case 'yearly':
        $dateFilter = 'AND YEAR(o.created_at) = YEAR(CURDATE())';
        $groupBy = "DATE_FORMAT(o.created_at, '%Y-%m')";
        $label = 'This Year';
        break;
    default: // monthly
        $dateFilter = 'AND MONTH(o.created_at) = MONTH(CURDATE()) AND YEAR(o.created_at) = YEAR(CURDATE())';
        $groupBy = "DATE(o.created_at)";
        $label = 'This Month';
}

// Summary stats
$summary = $db->query(
    "SELECT COUNT(*) as total_orders, COALESCE(SUM(total), 0) as total_revenue, 
     COALESCE(AVG(total), 0) as avg_order, COUNT(DISTINCT o.user_id) as unique_customers
     FROM orders o $where $dateFilter", $params
)->fetch();

// Chart data
$chartData = $db->query(
    "SELECT $groupBy as date_label, COUNT(*) as orders, COALESCE(SUM(total), 0) as revenue
     FROM orders o $where $dateFilter
     GROUP BY date_label ORDER BY date_label", $params
)->fetchAll();

// Top products
$topProducts = $db->query(
    "SELECT p.name, SUM(oi.quantity) as qty, SUM(oi.total) as revenue
     FROM order_items oi
     JOIN orders o ON oi.order_id = o.id
     JOIN products p ON oi.product_id = p.id
     $where $dateFilter
     GROUP BY p.id, p.name
     ORDER BY revenue DESC LIMIT 10", $params
)->fetchAll();

$shops = $db->query("SELECT id, name FROM shops WHERE user_id = ?", [$userId])->fetchAll();

define('PAGE_TITLE', 'Reports');
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-lg-10 ms-auto">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="fw-bold mb-0">Sales Reports</h4>
            </div>
            
            <!-- Filters -->
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-body p-3">
                    <form method="GET" class="d-flex gap-3 align-items-center flex-wrap">
                        <div class="btn-group" role="group">
                            <?php foreach (['daily' => 'Daily', 'weekly' => 'Weekly', 'monthly' => 'Monthly', 'yearly' => 'Yearly'] as $key => $val): ?>
                                <a href="?period=<?= $key ?>&shop_id=<?= $shopFilter ?>" 
                                   class="btn btn-sm <?= $period === $key ? 'btn-success' : 'btn-outline-success' ?> rounded-pill">
                                    <?= $val ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                        <select name="shop_id" class="form-select form-select-sm" style="max-width:200px;" onchange="this.form.submit()">
                            <option value="0">All Shops</option>
                            <?php foreach ($shops as $shop): ?>
                                <option value="<?= $shop['id'] ?>" <?= $shopFilter === $shop['id'] ? 'selected' : '' ?>>
                                    <?= sanitize($shop['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </div>
            </div>
            
            <!-- Summary Cards -->
            <div class="row g-3 mb-4">
                <div class="col-md-3">
                    <div class="card border-0 shadow-sm rounded-4 p-3">
                        <small class="text-muted"><?= $label ?> Orders</small>
                        <h3 class="fw-bold mb-0"><?= $summary['total_orders'] ?></h3>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card border-0 shadow-sm rounded-4 p-3">
                        <small class="text-muted"><?= $label ?> Revenue</small>
                        <h3 class="fw-bold text-success mb-0"><?= number_format($summary['total_revenue'], 2) ?> KES</h3>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card border-0 shadow-sm rounded-4 p-3">
                        <small class="text-muted">Avg Order Value</small>
                        <h3 class="fw-bold mb-0"><?= number_format($summary['avg_order'], 2) ?> KES</h3>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card border-0 shadow-sm rounded-4 p-3">
                        <small class="text-muted">Unique Customers</small>
                        <h3 class="fw-bold mb-0"><?= $summary['unique_customers'] ?></h3>
                    </div>
                </div>
            </div>
            
            <div class="row g-4">
                <!-- Chart Data Table -->
                <div class="col-lg-7">
                    <div class="card border-0 shadow-sm rounded-4">
                        <div class="card-header bg-transparent border-0 pt-4 px-4">
                            <h5 class="fw-bold mb-0"><i class="bi bi-bar-chart me-2"></i>Revenue Breakdown</h5>
                        </div>
                        <div class="card-body p-4">
                            <?php if (empty($chartData)): ?>
                                <p class="text-muted text-center mb-0">No data for this period.</p>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead class="text-muted small">
                                            <tr>
                                                <th>Period</th>
                                                <th class="text-center">Orders</th>
                                                <th class="text-end">Revenue</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($chartData as $row): ?>
                                                <tr>
                                                    <td><?= sanitize($row['date_label']) ?></td>
                                                    <td class="text-center"><?= $row['orders'] ?></td>
                                                    <td class="text-end fw-medium"><?= number_format($row['revenue'], 2) ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Top Products -->
                <div class="col-lg-5">
                    <div class="card border-0 shadow-sm rounded-4">
                        <div class="card-header bg-transparent border-0 pt-4 px-4">
                            <h5 class="fw-bold mb-0"><i class="bi bi-trophy me-2"></i>Top Products</h5>
                        </div>
                        <div class="card-body p-4">
                            <?php if (empty($topProducts)): ?>
                                <p class="text-muted text-center mb-0">No product sales data.</p>
                            <?php else: ?>
                                <?php foreach ($topProducts as $i => $p): ?>
                                    <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                                        <div>
                                            <span class="badge bg-success rounded-pill me-2"><?= $i + 1 ?></span>
                                            <span class="fw-medium"><?= sanitize($p['name']) ?></span>
                                            <small class="text-muted d-block">Sold: <?= $p['qty'] ?></small>
                                        </div>
                                        <span class="fw-bold text-success"><?= number_format($p['revenue'], 2) ?></span>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>