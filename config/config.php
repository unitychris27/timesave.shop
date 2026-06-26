<?php
/**
 * Time Shop Save - Main Configuration
 * 
 * Application-wide constants and settings.
 * 
 * @package TimeShopSave
 * @author Time Shop Save Team
 * @version 1.0.0
 */

// ─── Application Settings ───
define('APP_NAME', 'Time Shop Save');
define('APP_TAGLINE', 'Shop Smarter. Save Time.');
define('APP_URL', 'https://timeshopsave.com');
define('APP_EMAIL', 'info@timeshopsave.com');
define('APP_PHONE', '+254700000000');
define('APP_ADDRESS', 'Nairobi, Kenya');
define('APP_VERSION', '1.0.0');
define('APP_TIMEZONE', 'Africa/Nairobi');
define('APP_CURRENCY', 'KES');
define('APP_CURRENCY_SYMBOL', 'KSh');
define('APP_DEBUG', false);
define('APP_MAINTENANCE', false);

// ─── Session Settings ───
define('SESSION_LIFETIME', 3600); // 1 hour
define('SESSION_NAME', 'TSS_SESSION');
define('SESSION_SECURE', false); // Set true on HTTPS
define('SESSION_HTTPONLY', true);

// ─── Security Settings ───
define('CSRF_TOKEN_NAME', 'tss_csrf');
define('PASSWORD_ALGO', PASSWORD_BCRYPT);
define('PASSWORD_COST', 10);
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_TIMEOUT', 900); // 15 minutes

// ─── Pagination ───
define('ITEMS_PER_PAGE', 20);
define('ADMIN_ITEMS_PER_PAGE', 50);

// ─── File Uploads ───
define('MAX_FILE_SIZE', 5242880); // 5MB
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif', 'webp']);
define('UPLOAD_PATH', __DIR__ . '/../uploads/');

// ─── Wallet Settings ───
define('MIN_DEPOSIT', 50);
define('MAX_DEPOSIT', 500000);
define('WALLET_CURRENCIES', ['KES', 'USD', 'EUR', 'GBP']);

// ─── Order Settings ───
define('ORDER_PREFIX', 'TSS');
define('PICKUP_INTERVAL', 30); // minutes
define('MAX_PICKUP_DAYS', 7);
define('AUTO_CANCEL_HOURS', 48);

// ─── Tax Settings ───
define('TAX_RATE', 0.16); // 16% VAT
define('TAX_NAME', 'VAT');

// ─── Date/Time ───
date_default_timezone_set(APP_TIMEZONE);

// ─── Error Reporting ───
if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// ─── Session Start ───
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path' => '/',
        'domain' => '',
        'secure' => SESSION_SECURE,
        'httponly' => SESSION_HTTPONLY,
        'samesite' => 'Strict'
    ]);
    session_start();
}

// ─── Load Database ───
require_once __DIR__ . '/database.php';

// ─── Load Functions ───
require_once __DIR__ . '/../includes/functions.php';

// ─── Load Auth ───
require_once __DIR__ . '/../includes/auth.php';
