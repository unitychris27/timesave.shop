<?php
/**
 * Time Shop Save - Authentication System
 * 
 * Handles user registration, login, logout, session management,
 * role-based access control, and password reset.
 * 
 * @package TimeShopSave
 * @author Time Shop Save Team
 * @version 1.0.0
 */

// ─── User Roles ───
define('ROLE_CUSTOMER', 'customer');
define('ROLE_MERCHANT', 'merchant');
define('ROLE_SHOP_OWNER', 'shop_owner');
define('ROLE_ADMIN', 'admin');
define('ROLE_SUPER_ADMIN', 'super_admin');

/**
 * Auth class - handles all authentication operations
 */
class Auth {
    private static ?Auth $instance = null;
    private ?PDO $db;
    
    private function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Get singleton instance
     */
    public static function getInstance(): Auth {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Register a new user
     * 
     * @param array $data ['name', 'email', 'phone', 'password', 'role']
     * @return array ['success' => bool, 'message' => string, 'user_id' => int|null]
     */
    public function register(array $data): array {
        try {
            // Validate email uniqueness
            $stmt = $this->db->prepare('SELECT id FROM users WHERE email = ?');
            $stmt->execute([$data['email']]);
            if ($stmt->fetch()) {
                return ['success' => false, 'message' => 'Email already registered'];
            }
            
            // Validate phone uniqueness
            $stmt = $this->db->prepare('SELECT id FROM users WHERE phone = ?');
            $stmt->execute([$data['phone']]);
            if ($stmt->fetch()) {
                return ['success' => false, 'message' => 'Phone number already registered'];
            }
            
            // Hash password
            $hashedPassword = password_hash($data['password'], PASSWORD_ALGO, ['cost' => PASSWORD_COST]);
            
            // Generate verification token
            $verificationToken = generateToken();
            
            // Insert user
            $stmt = $this->db->prepare('
                INSERT INTO users (name, email, phone, password, role, verification_token, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())
            ');
            
            $stmt->execute([
                $data['name'],
                $data['email'],
                $data['phone'],
                $hashedPassword,
                $data['role'] ?? ROLE_CUSTOMER,
                $verificationToken
            ]);
            
            $userId = (int) $this->db->lastInsertId();
            
            // Create wallet for user
            $this->createWallet($userId);
            
            // Create role-specific profile
            $this->createProfile($userId, $data['role'] ?? ROLE_CUSTOMER);
            
            // Log registration
            appLog("New user registered: {$data['email']} (ID: $userId)", 'info');
            
            return [
                'success' => true,
                'message' => 'Registration successful! Please check your email to verify your account.',
                'user_id' => $userId
            ];
            
        } catch (PDOException $e) {
            errorLog('Registration error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Registration failed. Please try again.'];
        }
    }
    
    /**
     * Login a user
     * 
     * @param string $email
     * @param string $password
     * @param bool $remember
     * @return array ['success' => bool, 'message' => string, 'user' => array|null]
     */
    public function login(string $email, string $password, bool $remember = false): array {
        try {
            // Check rate limit
            if (!checkRateLimit('login_' . $email)) {
                return ['success' => false, 'message' => 'Too many login attempts. Please try again in 15 minutes.'];
            }
            
            // Get user
            $stmt = $this->db->prepare('SELECT * FROM users WHERE email = ?');
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if (!$user) {
                return ['success' => false, 'message' => 'Invalid email or password'];
            }
            
            // Check if account is active
            if ($user['status'] !== 'active') {
                return ['success' => false, 'message' => 'Account is inactive. Please contact support.'];
            }
            
            // Verify password
            if (!password_verify($password, $user['password'])) {
                return ['success' => false, 'message' => 'Invalid email or password'];
            }
            
            // Check if password needs rehash
            if (password_needs_rehash($user['password'], PASSWORD_ALGO, ['cost' => PASSWORD_COST])) {
                $newHash = password_hash($password, PASSWORD_ALGO, ['cost' => PASSWORD_COST]);
                $stmt = $this->db->prepare('UPDATE users SET password = ? WHERE id = ?');
                $stmt->execute([$newHash, $user['id']]);
            }
            
            // Set session
            $this->setSession($user, $remember);
            
            // Update last login
            $stmt = $this->db->prepare('UPDATE users SET last_login = NOW() WHERE id = ?');
            $stmt->execute([$user['id']]);
            
            // Log login
            appLog("User logged in: {$user['email']} (ID: {$user['id']})", 'info');
            
            return [
                'success' => true,
                'message' => 'Login successful!',
                'user' => $this->sanitizeUser($user)
            ];
            
        } catch (PDOException $e) {
            errorLog('Login error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Login failed. Please try again.'];
        }
    }
    
    /**
     * Logout the current user
     */
    public function logout(): void {
        // Clear remember me cookie
        if (isset($_COOKIE['remember_token'])) {
            setcookie('remember_token', '', time() - 3600, '/', '', SESSION_SECURE, true);
        }
        
        // Clear session
        $_SESSION = [];
        
        // Destroy session cookie
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params['path'], $params['domain'],
                $params['secure'], $params['httponly']
            );
        }
        
        session_destroy();
    }
    
    /**
     * Check if user is logged in
     * 
     * @return bool
     */
    public function isLoggedIn(): bool {
        if (isset($_SESSION['user_id'])) {
            return true;
        }
        
        // Check remember me cookie
        if (isset($_COOKIE['remember_token'])) {
            return $this->loginWithToken($_COOKIE['remember_token']);
        }
        
        return false;
    }
    
    /**
     * Get current user data
     * 
     * @return array|null
     */
    public function getUser(): ?array {
        if (!$this->isLoggedIn()) {
            return null;
        }
        
        try {
            $stmt = $this->db->prepare('SELECT * FROM users WHERE id = ?');
            $stmt->execute([$_SESSION['user_id']]);
            $user = $stmt->fetch();
            
            return $user ? $this->sanitizeUser($user) : null;
            
        } catch (PDOException $e) {
            errorLog('Get user error: ' . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Check if user has a specific role
     * 
     * @param string|array $roles
     * @return bool
     */
    public function hasRole(string|array $roles): bool {
        if (!$this->isLoggedIn()) {
            return false;
        }
        
        $roles = is_array($roles) ? $roles : [$roles];
        return in_array($_SESSION['user_role'], $roles);
    }
    
    /**
     * Require authentication - redirect if not logged in
     * 
     * @param string $redirect
     */
    public function requireAuth(string $redirect = '/login.php'): void {
        if (!$this->isLoggedIn()) {
            redirectWithFlash($redirect, 'warning', 'Please login to access this page.');
        }
    }
    
    /**
     * Require specific role - redirect if unauthorized
     * 
     * @param string|array $roles
     * @param string $redirect
     */
    public function requireRole(string|array $roles, string $redirect = '/index.php'): void {
        $this->requireAuth();
        if (!$this->hasRole($roles)) {
            redirectWithFlash($redirect, 'danger', 'You do not have permission to access this page.');
        }
    }
    
    /**
     * Initiate password reset
     * 
     * @param string $email
     * @return array
     */
    public function forgotPassword(string $email): array {
        try {
            $stmt = $this->db->prepare('SELECT id FROM users WHERE email = ?');
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if (!$user) {
                // Don't reveal if email exists
                return ['success' => true, 'message' => 'If the email exists, a reset link has been sent.'];
            }
            
            $token = generateToken();
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            $stmt = $this->db->prepare('
                INSERT INTO password_resets (user_id, token, expires_at, created_at)
                VALUES (?, ?, ?, NOW())
                ON DUPLICATE KEY UPDATE token = ?, expires_at = ?, created_at = NOW()
            ');
            $stmt->execute([$user['id'], $token, $expires, $token, $expires]);
            
            // In production, send email here
            appLog("Password reset requested for: $email", 'info');
            
            return ['success' => true, 'message' => 'If the email exists, a reset link has been sent.'];
            
        } catch (PDOException $e) {
            errorLog('Forgot password error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'An error occurred. Please try again.'];
        }
    }
    
    /**
     * Reset password using token
     * 
     * @param string $token
     * @param string $password
     * @return array
     */
    public function resetPassword(string $token, string $password): array {
        try {
            $stmt = $this->db->prepare('
                SELECT user_id FROM password_resets
                WHERE token = ? AND expires_at > NOW() AND used = 0
            ');
            $stmt->execute([$token]);
            $reset = $stmt->fetch();
            
            if (!$reset) {
                return ['success' => false, 'message' => 'Invalid or expired reset token.'];
            }
            
            $hashedPassword = password_hash($password, PASSWORD_ALGO, ['cost' => PASSWORD_COST]);
            
            $this->db->beginTransaction();
            
            // Update password
            $stmt = $this->db->prepare('UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?');
            $stmt->execute([$hashedPassword, $reset['user_id']]);
            
            // Mark token as used
            $stmt = $this->db->prepare('UPDATE password_resets SET used = 1 WHERE token = ?');
            $stmt->execute([$token]);
            
            $this->db->commit();
            
            appLog("Password reset completed for user ID: {$reset['user_id']}", 'info');
            
            return ['success' => true, 'message' => 'Password reset successful! You can now login.'];
            
        } catch (PDOException $e) {
            $this->db->rollBack();
            errorLog('Reset password error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'An error occurred. Please try again.'];
        }
    }
    
    /**
     * Verify email with token
     * 
     * @param string $token
     * @return array
     */
    public function verifyEmail(string $token): array {
        try {
            $stmt = $this->db->prepare('
                UPDATE users SET email_verified_at = NOW(), verification_token = NULL
                WHERE verification_token = ? AND email_verified_at IS NULL
            ');
            $stmt->execute([$token]);
            
            if ($stmt->rowCount() > 0) {
                return ['success' => true, 'message' => 'Email verified successfully!'];
            }
            
            return ['success' => false, 'message' => 'Invalid or expired verification token.'];
            
        } catch (PDOException $e) {
            errorLog('Email verification error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Verification failed. Please try again.'];
        }
    }
    
    /**
     * Update user profile
     * 
     * @param int $userId
     * @param array $data
     * @return array
     */
    public function updateProfile(int $userId, array $data): array {
        try {
            $fields = [];
            $values = [];
            
            $allowedFields = ['name', 'phone', 'avatar', 'currency'];
            foreach ($allowedFields as $field) {
                if (isset($data[$field])) {
                    $fields[] = "$field = ?";
                    $values[] = $data[$field];
                }
            }
            
            if (empty($fields)) {
                return ['success' => false, 'message' => 'No fields to update.'];
            }
            
            $fields[] = 'updated_at = NOW()';
            $values[] = $userId;
            
            $sql = 'UPDATE users SET ' . implode(', ', $fields) . ' WHERE id = ?';
            $stmt = $this->db->prepare($sql);
            $stmt->execute($values);
            
            return ['success' => true, 'message' => 'Profile updated successfully!'];
            
        } catch (PDOException $e) {
            errorLog('Update profile error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Update failed. Please try again.'];
        }
    }
    
    /**
     * Change user password
     * 
     * @param int $userId
     * @param string $currentPassword
     * @param string $newPassword
     * @return array
     */
    public function changePassword(int $userId, string $currentPassword, string $newPassword): array {
        try {
            $stmt = $this->db->prepare('SELECT password FROM users WHERE id = ?');
            $stmt->execute([$userId]);
            $user = $stmt->fetch();
            
            if (!password_verify($currentPassword, $user['password'])) {
                return ['success' => false, 'message' => 'Current password is incorrect.'];
            }
            
            $hashedPassword = password_hash($newPassword, PASSWORD_ALGO, ['cost' => PASSWORD_COST]);
            $stmt = $this->db->prepare('UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?');
            $stmt->execute([$hashedPassword, $userId]);
            
            return ['success' => true, 'message' => 'Password changed successfully!'];
            
        } catch (PDOException $e) {
            errorLog('Change password error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Password change failed. Please try again.'];
        }
    }
    
    // ─── Private Methods ───
    
    /**
     * Set user session
     */
    private function setSession(array $user, bool $remember = false): void {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['logged_in'] = true;
        $_SESSION['login_time'] = time();
        
        if ($remember) {
            $this->setRememberToken($user['id']);
        }
    }
    
    /**
     * Set remember me token
     */
    private function setRememberToken(int $userId): void {
        $token = generateToken();
        $hashedToken = hash('sha256', $token);
        
        try {
            $stmt = $this->db->prepare('UPDATE users SET remember_token = ? WHERE id = ?');
            $stmt->execute([$hashedToken, $userId]);
            
            setcookie('remember_token', $token, time() + 86400 * 30, '/', '', SESSION_SECURE, true);
            
        } catch (PDOException $e) {
            errorLog('Remember token error: ' . $e->getMessage());
        }
    }
    
    /**
     * Login with remember token
     */
    private function loginWithToken(string $token): bool {
        $hashedToken = hash('sha256', $token);
        
        try {
            $stmt = $this->db->prepare('SELECT * FROM users WHERE remember_token = ? AND status = ?');
            $stmt->execute([$hashedToken, 'active']);
            $user = $stmt->fetch();
            
            if ($user) {
                $this->setSession($user);
                return true;
            }
            
        } catch (PDOException $e) {
            errorLog('Remember token login error: ' . $e->getMessage());
        }
        
        return false;
    }
    
    /**
     * Create wallet for new user
     */
    private function createWallet(int $userId): void {
        try {
            $stmt = $this->db->prepare('
                INSERT INTO wallets (user_id, balance, currency, created_at, updated_at)
                VALUES (?, 0.00, ?, NOW(), NOW())
            ');
            $stmt->execute([$userId, APP_CURRENCY]);
        } catch (PDOException $e) {
            errorLog('Create wallet error: ' . $e->getMessage());
        }
    }
    
    /**
     * Create role-specific profile
     */
    private function createProfile(int $userId, string $role): void {
        try {
            switch ($role) {
                case ROLE_CUSTOMER:
                    $stmt = $this->db->prepare('
                        INSERT INTO customer_profiles (user_id, created_at, updated_at)
                        VALUES (?, NOW(), NOW())
                    ');
                    $stmt->execute([$userId]);
                    break;
                    
                case ROLE_MERCHANT:
                case ROLE_SHOP_OWNER:
                    $stmt = $this->db->prepare('
                        INSERT INTO merchant_profiles (user_id, created_at, updated_at)
                        VALUES (?, NOW(), NOW())
                    ');
                    $stmt->execute([$userId]);
                    break;
            }
        } catch (PDOException $e) {
            errorLog('Create profile error: ' . $e->getMessage());
        }
    }
    
    /**
     * Remove sensitive fields from user data
     */
    private function sanitizeUser(array $user): array {
        unset($user['password']);
        unset($user['remember_token']);
        unset($user['verification_token']);
        return $user;
    }
}

// ─── Global Helper Functions ───

/**
 * Get Auth instance
 */
function auth(): Auth {
    return Auth::getInstance();
}

/**
 * Check if user is logged in (global helper)
 */
function isLoggedIn(): bool {
    return auth()->isLoggedIn();
}

/**
 * Get current user (global helper)
 */
function currentUser(): ?array {
    return auth()->getUser();
}

/**
 * Check if user has role (global helper)
 */
function hasRole(string|array $roles): bool {
    return auth()->hasRole($roles);
}

/**
 * Require authentication (global helper)
 */
function requireAuth(string $redirect = '/login.php'): void {
    auth()->requireAuth($redirect);
}

/**
 * Require role (global helper)
 */
function requireRole(string|array $roles, string $redirect = '/index.php'): void {
    auth()->requireRole($roles, $redirect);
}
