<?php
/**
 * Time Shop Save - Forgot Password
 * 
 * Allows users to request a password reset link.
 * 
 * @package TimeShopSave
 */

require_once __DIR__ . '/config/config.php';

if (isLoggedIn()) {
    redirect('/index.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST[CSRF_TOKEN_NAME] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $email = sanitize($_POST['email'] ?? '');
        
        if (empty($email) || !validateEmail($email)) {
            $error = 'Please enter a valid email address.';
        } else {
            $result = auth()->forgotPassword($email);
            if ($result['success']) {
                $success = $result['message'];
            } else {
                $error = $result['message'];
            }
        }
    }
}

define('PAGE_TITLE', 'Forgot Password');
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5 col-lg-4">
            <div class="card shadow-lg border-0 rounded-4">
                <div class="card-body p-4 p-md-5">
                    <div class="text-center mb-4">
                        <i class="bi bi-key display-4 text-success"></i>
                        <h3 class="fw-bold mt-2">Forgot Password?</h3>
                        <p class="text-muted">Enter your email to receive a reset link</p>
                    </div>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?= sanitize($error) ?></div>
                    <?php endif; ?>
                    <?php if ($success): ?>
                        <div class="alert alert-success"><?= sanitize($success) ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" action="/forgot_password.php">
                        <?= csrfField() ?>
                        <div class="mb-4">
                            <label for="email" class="form-label fw-medium">Email Address</label>
                            <input type="email" class="form-control form-control-lg" id="email" name="email"
                                   placeholder="you@example.com" required>
                        </div>
                        <button type="submit" class="btn btn-success btn-lg w-100 rounded-pill">
                            <i class="bi bi-send me-2"></i>Send Reset Link
                        </button>
                    </form>
                    
                    <div class="text-center mt-4">
                        <a href="/login.php" class="text-decoration-none">Back to Login</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>