<?php
/**
 * Time Shop Save - Sidebar
 * 
 * Dashboard sidebar navigation for authenticated users.
 * 
 * @package TimeShopSave
 */

$currentPage = basename($_SERVER['SCRIPT_NAME']);
$user = currentUser();
$role = $user['role'] ?? null;
?>
<div class="sidebar bg-dark text-white vh-100 p-3 d-none d-md-block" style="width: 250px; position: fixed; top: 56px; left: 0; overflow-y: auto;">
    <!-- User Info -->
    <div class="text-center mb-4 pb-3 border-bottom border-secondary">
        <div class="avatar-circle bg-success text-white mx-auto mb-2" style="width: 60px; height: 60px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 24px; font-weight: bold;">
            <?= strtoupper(substr($user['name'] ?? 'U', 0, 1)) ?>
        </div>
        <h6 class="mb-0"><?= sanitize($user['name'] ?? 'User') ?></h6>
        <small class="text-muted"><?= ucfirst($role ?? '') ?></small>
    </div>
    
    <!-- Navigation -->
    <ul class="nav flex-column">
        <?php if (hasRole(['customer'])): ?>
            <li class="nav-item">
                <a class="nav-link text-white <?= $currentPage === 'dashboard.php' ? 'active bg-success rounded' : '' ?>" href="/customer/dashboard.php">
                    <i class="bi bi-speedometer2 me-2"></i> Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white <?= $currentPage === 'explore.php' ? 'active bg-success rounded' : '' ?>" href="/customer/explore.php">
                    <i class="bi bi-compass me-2"></i> Explore Shops
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white <?= $currentPage === 'cart.php' ? 'active bg-success rounded' : '' ?>" href="/customer/cart.php">
                    <i class="bi bi-cart3 me-2"></i> Cart
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white <?= $currentPage === 'orders.php' ? 'active bg-success rounded' : '' ?>" href="/customer/orders.php">
                    <i class="bi bi-box me-2"></i> My Orders
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white <?= $currentPage === 'wallet.php' ? 'active bg-success rounded' : '' ?>" href="/customer/wallet.php">
                    <i class="bi bi-wallet2 me-2"></i> Wallet
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white <?= $currentPage === 'profile.php' ? 'active bg-success rounded' : '' ?>" href="/customer/profile.php">
                    <i class="bi bi-person me-2"></i> Profile
                </a>
            </li>
        <?php endif; ?>
        
        <?php if (hasRole(['merchant', 'shop_owner'])): ?>
            <li class="nav-item">
                <a class="nav-link text-white <?= $currentPage === 'dashboard.php' ? 'active bg-success rounded' : '' ?>" href="/merchant/dashboard.php">
                    <i class="bi bi-speedometer2 me-2"></i> Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white <?= $currentPage === 'shop_manage.php' ? 'active bg-success rounded' : '' ?>" href="/merchant/shop_manage.php">
                    <i class="bi bi-shop me-2"></i> My Shop
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white <?= $currentPage === 'products.php' ? 'active bg-success rounded' : '' ?>" href="/merchant/products.php">
                    <i class="bi bi-box-seam me-2"></i> Products
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white <?= $currentPage === 'orders.php' ? 'active bg-success rounded' : '' ?>" href="/merchant/orders.php">
                    <i class="bi bi-truck me-2"></i> Orders
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white <?= $currentPage === 'reports.php' ? 'active bg-success rounded' : '' ?>" href="/merchant/reports.php">
                    <i class="bi bi-graph-up me-2"></i> Reports
                </a>
            </li>
        <?php endif; ?>
        
        <?php if (hasRole(['admin', 'super_admin'])): ?>
            <li class="nav-item">
                <a class="nav-link text-white <?= $currentPage === 'dashboard.php' ? 'active bg-success rounded' : '' ?>" href="/admin/dashboard.php">
                    <i class="bi bi-speedometer2 me-2"></i> Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white <?= $currentPage === 'customers.php' ? 'active bg-success rounded' : '' ?>" href="/admin/customers.php">
                    <i class="bi bi-people me-2"></i> Customers
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white <?= $currentPage === 'merchants.php' ? 'active bg-success rounded' : '' ?>" href="/admin/merchants.php">
                    <i class="bi bi-shop me-2"></i> Merchants
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white <?= $currentPage === 'shops.php' ? 'active bg-success rounded' : '' ?>" href="/admin/shops.php">
                    <i class="bi bi-building me-2"></i> Shops
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white <?= $currentPage === 'products.php' ? 'active bg-success rounded' : '' ?>" href="/admin/products.php">
                    <i class="bi bi-box-seam me-2"></i> Products
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white <?= $currentPage === 'orders.php' ? 'active bg-success rounded' : '' ?>" href="/admin/orders.php">
                    <i class="bi bi-truck me-2"></i> Orders
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white <?= $currentPage === 'wallets.php' ? 'active bg-success rounded' : '' ?>" href="/admin/wallets.php">
                    <i class="bi bi-wallet2 me-2"></i> Wallets
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white <?= $currentPage === 'currencies.php' ? 'active bg-success rounded' : '' ?>" href="/admin/currencies.php">
                    <i class="bi bi-currency-exchange me-2"></i> Currencies
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white <?= $currentPage === 'categories.php' ? 'active bg-success rounded' : '' ?>" href="/admin/categories.php">
                    <i class="bi bi-tags me-2"></i> Categories
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white <?= $currentPage === 'settings.php' ? 'active bg-success rounded' : '' ?>" href="/admin/settings.php">
                    <i class="bi bi-gear me-2"></i> Settings
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white <?= $currentPage === 'reports.php' ? 'active bg-success rounded' : '' ?>" href="/admin/reports.php">
                    <i class="bi bi-graph-up me-2"></i> Reports
                </a>
            </li>
        <?php endif; ?>
        
        <li class="nav-item mt-3 pt-3 border-top border-secondary">
            <a class="nav-link text-danger" href="/logout.php">
                <i class="bi bi-box-arrow-right me-2"></i> Logout
            </a>
        </li>
    </ul>
</div>
