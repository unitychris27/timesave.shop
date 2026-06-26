<?php
/**
 * Time Shop Save - Main Entry Point
 * 
 * Routes authenticated users to their dashboard and
 * unauthenticated visitors to the landing page.
 * 
 * @package TimeShopSave
 */

// ─── Bootstrap ───
require_once __DIR__ . '/config/config.php';

// ─── Page Title ───
define('PAGE_TITLE', 'Home');
define('META_DESC', 'Time Shop Save - Shop Smarter. Save Time. Your one-stop platform for convenient shopping and pickup.');

// ─── Include Header ───
require_once __DIR__ . '/includes/header.php';

// ─── Include Navbar ───
require_once __DIR__ . '/includes/navbar.php';

// ─── Route based on auth status ───
if (isLoggedIn()) {
    $user = currentUser();
    $role = $user['role'] ?? 'customer';
    
    switch ($role) {
        case 'admin':
        case 'super_admin':
            redirect('/admin/dashboard.php');
            break;
        case 'merchant':
        case 'shop_owner':
            redirect('/merchant/dashboard.php');
            break;
        default:
            redirect('/customer/dashboard.php');
            break;
    }
} else {
    // Show landing page for unauthenticated users
    require_once __DIR__ . '/landing/index.php';
}

// ─── Include Footer ───
require_once __DIR__ . '/includes/footer.php';
