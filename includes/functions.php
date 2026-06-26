<?php
/**
 * Time Shop Save - Core Functions
 * 
 * Helper functions used across the entire application.
 * 
 * @package TimeShopSave
 * @author Time Shop Save Team
 * @version 1.0.0
 */

// ─── CSRF Protection ───

/**
 * Generate a CSRF token and store in session
 * 
 * @return string
 */
function generateCSRFToken(): string {
    if (empty($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

/**
 * Validate CSRF token
 * 
 * @param string $token
 * @return bool
 */
function validateCSRFToken(string $token): bool {
    if (empty($_SESSION[CSRF_TOKEN_NAME]) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
}

/**
 * Output CSRF hidden field
 */
function csrfField(): void {
    echo '<input type="hidden" name="' . CSRF_TOKEN_NAME . '" value="' . generateCSRFToken() . '">';
}

// ─── Input Sanitization ───

/**
 * Sanitize string input
 * 
 * @param string $input
 * @return string
 */
function sanitize(string $input): string {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Sanitize array of inputs
 * 
 * @param array $inputs
 * @return array
 */
function sanitizeArray(array $inputs): array {
    return array_map('sanitize', $inputs);
}

/**
 * Validate email
 * 
 * @param string $email
 * @return bool
 */
function validateEmail(string $email): bool {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate phone number (basic)
 * 
 * @param string $phone
 * @return bool
 */
function validatePhone(string $phone): bool {
    return preg_match('/^[+]?[0-9]{10,15}$/', $phone) === 1;
}

/**
 * Generate a secure random string
 * 
 * @param int $length
 * @return string
 */
function generateToken(int $length = 32): string {
    return bin2hex(random_bytes($length));
}

/**
 * Generate a unique reference code
 * 
 * @param string $prefix
 * @param int $length
 * @return string
 */
function generateReference(string $prefix = 'TSS', int $length = 8): string {
    $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $code = '';
    for ($i = 0; $i < $length; $i++) {
        $code .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $prefix . '-' . $code;
}

// ─── Flash Messages ───

/**
 * Set a flash message
 * 
 * @param string $type success|danger|warning|info
 * @param string $message
 */
function setFlash(string $type, string $message): void {
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/**
 * Display and clear flash messages
 */
function displayFlash(): void {
    if (!empty($_SESSION['flash'])) {
        foreach ($_SESSION['flash'] as $flash) {
            printf(
                '<div class="alert alert-%s alert-dismissible fade show" role="alert">%s<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>',
                sanitize($flash['type']),
                sanitize($flash['message'])
            );
        }
        unset($_SESSION['flash']);
    }
}

// ─── Redirect ───

/**
 * Redirect to a URL
 * 
 * @param string $url
 */
function redirect(string $url): void {
    header('Location: ' . $url);
    exit;
}

/**
 * Redirect with flash message
 * 
 * @param string $url
 * @param string $type
 * @param string $message
 */
function redirectWithFlash(string $url, string $type, string $message): void {
    setFlash($type, $message);
    redirect($url);
}

// ─── Money & Currency ───

/**
 * Format money amount
 * 
 * @param float $amount
 * @param string $currency
 * @return string
 */
function formatMoney(float $amount, string $currency = 'KES'): string {
    $symbols = ['KES' => 'KSh', 'USD' => '$', 'EUR' => '€', 'GBP' => '£'];
    $symbol = $symbols[$currency] ?? 'KSh';
    return $symbol . ' ' . number_format($amount, 2);
}

/**
 * Calculate tax amount
 * 
 * @param float $amount
 * @return float
 */
function calculateTax(float $amount): float {
    return round($amount * TAX_RATE, 2);
}

/**
 * Calculate grand total (amount + tax)
 * 
 * @param float $amount
 * @return float
 */
function calculateTotal(float $amount): float {
    return round($amount + calculateTax($amount), 2);
}

// ─── Date/Time ───

/**
 * Format a date for display
 * 
 * @param string $date
 * @param string $format
 * @return string
 */
function formatDate(string $date, string $format = 'd M Y, h:i A'): string {
    return date($format, strtotime($date));
}

/**
 * Get time ago string
 * 
 * @param string $datetime
 * @return string
 */
function timeAgo(string $datetime): string {
    $time = strtotime($datetime);
    $diff = time() - $time;
    
    $intervals = [
        31536000 => 'year',
        2592000  => 'month',
        604800   => 'week',
        86400    => 'day',
        3600     => 'hour',
        60       => 'minute',
        1        => 'second'
    ];
    
    foreach ($intervals as $seconds => $label) {
        $count = floor($diff / $seconds);
        if ($count >= 1) {
            return $count . ' ' . $label . ($count > 1 ? 's' : '') . ' ago';
        }
    }
    return 'just now';
}

// ─── Pagination ───

/**
 * Generate pagination links
 * 
 * @param int $totalItems
 * @param int $currentPage
 * @param int $perPage
 * @param string $url
 * @return string
 */
function paginate(int $totalItems, int $currentPage, int $perPage = 20, string $url = ''): string {
    $totalPages = ceil($totalItems / $perPage);
    if ($totalPages <= 1) return '';
    
    $html = '<nav><ul class="pagination justify-content-center">';
    
    // Previous
    $prevDisabled = $currentPage <= 1 ? ' disabled' : '';
    $html .= sprintf(
        '<li class="page-item%s"><a class="page-link" href="%s?page=%d">Previous</a></li>',
        $prevDisabled,
        $url,
        $currentPage - 1
    );
    
    // Pages
    for ($i = 1; $i <= $totalPages; $i++) {
        $active = $i === $currentPage ? ' active' : '';
        $html .= sprintf(
            '<li class="page-item%s"><a class="page-link" href="%s?page=%d">%d</a></li>',
            $active,
            $url,
            $i,
            $i
        );
    }
    
    // Next
    $nextDisabled = $currentPage >= $totalPages ? ' disabled' : '';
    $html .= sprintf(
        '<li class="page-item%s"><a class="page-link" href="%s?page=%d">Next</a></li>',
        $nextDisabled,
        $url,
        $currentPage + 1
    );
    
    $html .= '</ul></nav>';
    return $html;
}

// ─── File Upload ───

/**
 * Upload a file with validation
 * 
 * @param array $file $_FILES array element
 * @param string $subdirectory
 * @return string|false Filename on success, false on failure
 */
function uploadFile(array $file, string $subdirectory = ''): string|false {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return false;
    }
    
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_EXTENSIONS)) {
        return false;
    }
    
    if ($file['size'] > MAX_FILE_SIZE) {
        return false;
    }
    
    $filename = uniqid() . '_' . time() . '.' . $ext;
    $uploadDir = UPLOAD_PATH . ($subdirectory ? $subdirectory . '/' : '');
    
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    if (move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) {
        return $filename;
    }
    
    return false;
}

/**
 * Delete an uploaded file
 * 
 * @param string $filename
 * @param string $subdirectory
 * @return bool
 */
function deleteFile(string $filename, string $subdirectory = ''): bool {
    $path = UPLOAD_PATH . ($subdirectory ? $subdirectory . '/' : '') . $filename;
    if (file_exists($path)) {
        return unlink($path);
    }
    return false;
}

// ─── Logging ───

/**
 * Log a message to the application log
 * 
 * @param string $message
 * @param string $type info|error|warning
 */
function appLog(string $message, string $type = 'info'): void {
    $logFile = __DIR__ . '/../logs/app.log';
    $timestamp = date('Y-m-d H:i:s');
    $entry = "[$timestamp] [$type] $message" . PHP_EOL;
    file_put_contents($logFile, $entry, FILE_APPEND | LOCK_EX);
}

/**
 * Log an error
 * 
 * @param string $message
 */
function errorLog(string $message): void {
    appLog($message, 'error');
}

// ─── Response Helpers ───

/**
 * Send JSON response
 * 
 * @param mixed $data
 * @param int $statusCode
 */
function jsonResponse(mixed $data, int $statusCode = 200): void {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

/**
 * Send success JSON response
 * 
 * @param mixed $data
 * @param string $message
 */
function jsonSuccess(mixed $data = [], string $message = 'Success'): void {
    jsonResponse(['success' => true, 'message' => $message, 'data' => $data]);
}

/**
 * Send error JSON response
 * 
 * @param string $message
 * @param int $statusCode
 */
function jsonError(string $message = 'Error', int $statusCode = 400): void {
    jsonResponse(['success' => false, 'message' => $message], $statusCode);
}

// ─── Rate Limiting ───

/**
 * Check rate limit for an action
 * 
 * @param string $action
 * @param int $maxAttempts
 * @param int $timeout
 * @return bool
 */
function checkRateLimit(string $action, int $maxAttempts = 5, int $timeout = 900): bool {
    $key = 'rate_limit_' . $action;
    $attempts = $_SESSION[$key]['attempts'] ?? 0;
    $lastAttempt = $_SESSION[$key]['time'] ?? 0;
    
    if ($attempts >= $maxAttempts && (time() - $lastAttempt) < $timeout) {
        return false;
    }
    
    if ((time() - $lastAttempt) > $timeout) {
        $_SESSION[$key] = ['attempts' => 1, 'time' => time()];
    } else {
        $_SESSION[$key]['attempts']++;
        $_SESSION[$key]['time'] = time();
    }
    
    return true;
}

// ─── Miscellaneous ───

/**
 * Truncate text to a specified length
 * 
 * @param string $text
 * @param int $length
 * @return string
 */
function truncateText(string $text, int $length = 100): string {
    if (strlen($text) <= $length) return $text;
    return substr($text, 0, $length) . '...';
}

/**
 * Generate a slug from a string
 * 
 * @param string $string
 * @return string
 */
function slugify(string $string): string {
    $string = strtolower(trim($string));
    $string = preg_replace('/[^a-z0-9-]/', '-', $string);
    $string = preg_replace('/-+/', '-', $string);
    return trim($string, '-');
}

/**
 * Get the base URL of the application
 * 
 * @return string
 */
function baseUrl(): string {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $protocol . '://' . $host;
}

/**
 * Check if request is AJAX
 * 
 * @return bool
 */
function isAjax(): bool {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

/**
 * Get current URL
 * 
 * @return string
 */
function currentUrl(): string {
    return (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') .
           "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";
}
