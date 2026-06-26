<?php
/**
 * Time Shop Save - Navigation Bar
 * 
 * Responsive sticky navigation with role-based menu items.
 * 
 * @package TimeShopSave
 */

$currentPage = basename($_SERVER['SCRIPT_NAME']);
$user = isLoggedIn() ? currentUser() : null;
$role = $user['role'] ?? null;
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top shadow-sm">
    <div class="container">
        <!-- Logo -->
        <a class="navbar-brand fw-bold" href="/index.php">
            <i class="bi bi-shop-window me-2"></i><?= APP_NAME ?>
        </a>
        
        <!-- Mobile Toggle -->
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse" id="mainNav">
            <!-- Left Side Nav -->
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'index.php' ? 'active' : '' ?>" href="/index.php">
                        <i class="bi bi-house-door"></i> Home
                    </a>
                </li>
                
                <?php if (isLoggedIn()): ?>
                    <?php if (hasRole(['customer'])): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $currentPage === 'explore.php' ? 'active' : '' ?>" href="/customer/explore.php">
                                <i class="bi bi-compass"></i> Explore
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= strpos($currentPage, 'orders') !== false ? 'active' : '' ?>" href="/customer/orders.php">
                                <i class="bi bi-box"></i> Orders
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= strpos($currentPage, 'wallet') !== false ? 'active' : '' ?>" href="/customer/wallet.php">
                                <i class="bi bi-wallet2"></i> Wallet
                            </a>
                        </li>
                    <?php endif; ?>
                    
                    <?php if (hasRole(['merchant', 'shop_owner'])): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= strpos($currentPage, 'dashboard') !== false ? 'active' : '' ?>" href="/merchant/dashboard.php">
                                <i class="bi bi-speedometer2"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= strpos($currentPage, 'products') !== false ? 'active' : '' ?>" href="/merchant/products.php">
                                <i class="bi bi-box-seam"></i> Products
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= strpos($currentPage, 'orders') !== false ? 'active' : '' ?>" href="/merchant/orders.php">
                                <i class="bi bi-truck"></i> Orders
                            </a>
                        </li>
                    <?php endif; ?>
                    
                    <?php if (hasRole(['admin', 'super_admin'])): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                                <i class="bi bi-gear"></i> Admin
                            </a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="/admin/dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
                                <li><a class="dropdown-item" href="/admin/customers.php"><i class="bi bi-people"></i> Customers</a></li>
                                <li><a class="dropdown-item" href="/admin/merchants.php"><i class="bi bi-shop"></i> Merchants</a></li>
                                <li><a class="dropdown-item" href="/admin/shops.php"><i class="bi bi-building"></i> Shops</a></li>
                                <li><a class="dropdown-item" href="/admin/products.php"><i class="bi bi-box-seam"></i> Products</a></li>
                                <li><a class="dropdown-item" href="/admin/orders.php"><i class="bi bi-truck"></i> Orders</a></li>
                                <li><a class="dropdown-item" href="/admin/wallets.php"><i class="bi bi-wallet2"></i> Wallets</a></li>
                                <li><a class="dropdown-item" href="/admin/currencies.php"><i class="bi bi-currency-exchange"></i> Currencies</a></li>
                                <li><a class="dropdown-item" href="/admin/categories.php"><i class="bi bi-tags"></i> Categories</a></li>
                                <li><a class="dropdown-item" href="/admin/settings.php"><i class="bi bi-gear"></i> Settings</a></li>
                                <li><a class="dropdown-item" href="/admin/reports.php"><i class="bi bi-graph-up"></i> Reports</a></li>
                            </ul>
                        </li>
                    <?php endif; ?>
                <?php endif; ?>
            </ul>
            
            <!-- Right Side Nav -->
            <ul class="navbar-nav ms-auto">
                <?php if (isLoggedIn()): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle"></i>
                            <span class="d-none d-md-inline"><?= sanitize($user['name'] ?? 'User') ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><span class="dropdown-item-text text-muted small"><?= sanitize($user['email'] ?? '') ?></span></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="/customer/profile.php"><i class="bi bi-person"></i> Profile</a></li>
                            <?php if (hasRole(['customer'])): ?>
                                <li><a class="dropdown-item" href="/customer/wallet.php"><i class="bi bi-wallet2"></i> Wallet</a></li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="/logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $currentPage === 'login.php' ? 'active' : '' ?>" href="/login.php">
                            <i class="bi bi-box-arrow-in-right"></i> Login
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $currentPage === 'signup.php' ? 'active' : '' ?>" href="/signup.php">
                            <i class="bi bi-person-plus"></i> Sign Up
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
