<?php
/**
 * Time Shop Save - Sign Up Page
 * 
 * Handles user registration with role selection.
 * 
 * @package TimeShopSave
 */

require_once __DIR__ . '/config/config.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect('/index.php');
}

$error = '';
$success = '';
$formData = ['name' => '', 'email' => '', 'phone' => '', 'role' => 'customer'];

// Process registration form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF
    if (!validateCSRFToken($_POST[CSRF_TOKEN_NAME] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $formData = [
            'name' => sanitize($_POST['name'] ?? ''),
            'email' => sanitize($_POST['email'] ?? ''),
            'phone' => sanitize($_POST['phone'] ?? ''),
            'password' => $_POST['password'] ?? '',
            'confirm_password' => $_POST['confirm_password'] ?? '',
            'role' => sanitize($_POST['role'] ?? 'customer'),
        ];
        
        // Validation
        if (empty($formData['name'])) {
            $error = 'Please enter your full name.';
        } elseif (empty($formData['email'])) {
            $error = 'Please enter your email address.';
        } elseif (!validateEmail($formData['email'])) {
            $error = 'Please enter a valid email address.';
        } elseif (empty($formData['phone'])) {
            $error = 'Please enter your phone number.';
        } elseif (!validatePhone($formData['phone'])) {
            $error = 'Please enter a valid phone number (10-15 digits).';
        } elseif (empty($formData['password'])) {
            $error = 'Please enter a password.';
        } elseif (strlen($formData['password']) < 8) {
            $error = 'Password must be at least 8 characters.';
        } elseif ($formData['password'] !== $formData['confirm_password']) {
            $error = 'Passwords do not match.';
        } elseif (!in_array($formData['role'], ['customer', 'merchant', 'shop_owner'])) {
            $error = 'Invalid role selected.';
        } else {
            $result = auth()->register([
                'name' => $formData['name'],
                'email' => $formData['email'],
                'phone' => $formData['phone'],
                'password' => $formData['password'],
                'role' => $formData['role'],
            ]);
            
            if ($result['success']) {
                $success = $result['message'];
                $formData = ['name' => '', 'email' => '', 'phone' => '', 'role' => 'customer'];
                setFlash('success', $success);
                redirect('/login.php');
            } else {
                $error = $result['message'];
            }
        }
    }
}

define('PAGE_TITLE', 'Sign Up');
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow-lg border-0 rounded-4">
                <div class="card-body p-4 p-md-5">
                    <div class="text-center mb-4">
                        <i class="bi bi-person-plus display-4 text-success"></i>
                        <h3 class="fw-bold mt-2">Create Account</h3>
                        <p class="text-muted">Join Time Shop Save today</p>
                    </div>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="bi bi-exclamation-triangle me-2"></i><?= sanitize($error) ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="/signup.php" novalidate>
                        <?= csrfField() ?>
                        
                        <div class="mb-3">
                            <label for="name" class="form-label fw-medium">Full Name</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-person"></i></span>
                                <input type="text" class="form-control form-control-lg" id="name" name="name"
                                       value="<?= sanitize($formData['name']) ?>" placeholder="John Doe" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="email" class="form-label fw-medium">Email Address</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                <input type="email" class="form-control form-control-lg" id="email" name="email"
                                       value="<?= sanitize($formData['email']) ?>" placeholder="you@example.com" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="phone" class="form-label fw-medium">Phone Number</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-telephone"></i></span>
                                <input type="tel" class="form-control form-control-lg" id="phone" name="phone"
                                       value="<?= sanitize($formData['phone']) ?>" placeholder="+254712345678" required>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6 mb-3 mb-md-0">
                                <label for="password" class="form-label fw-medium">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                    <input type="password" class="form-control form-control-lg" id="password"
                                           name="password" placeholder="Min 8 characters" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="confirm_password" class="form-label fw-medium">Confirm Password</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                                    <input type="password" class="form-control form-control-lg" id="confirm_password"
                                           name="confirm_password" placeholder="Repeat password" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <label class="form-label fw-medium">I want to join as</label>
                            <div class="d-flex gap-3">
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="role" id="roleCustomer"
                                           value="customer" <?= $formData['role'] === 'customer' ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="roleCustomer">
                                        <i class="bi bi-person"></i> Customer
                                    </label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="role" id="roleMerchant"
                                           value="merchant" <?= $formData['role'] === 'merchant' ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="roleMerchant">
                                        <i class="bi bi-shop"></i> Merchant
                                    </label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="role" id="roleShopOwner"
                                           value="shop_owner" <?= $formData['role'] === 'shop_owner' ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="roleShopOwner">
                                        <i class="bi bi-building"></i> Shop Owner
                                    </label>
                                </div>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-success btn-lg w-100 rounded-pill">
                            <i class="bi bi-person-plus me-2"></i>Create Account
                        </button>
                    </form>
                    
                    <div class="text-center mt-4">
                        <p class="mb-0">Already have an account?
                            <a href="/login.php" class="text-success fw-bold text-decoration-none">Sign In</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>