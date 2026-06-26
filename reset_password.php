<?php
/**
 * Time Shop Save - Reset Password
 * 
 * Allows users to reset their password using a token.
 * 
 * @package TimeShopSave
 */

require_once __DIR__ . '/config/config.php';

if (isLoggedIn()) {
    redirect('/index.php');
}

$error = '';
$success = '';
$token = $_GET['token'] ?? '';

if (empty($token)) {
    redirectWithFlash('/forgot_password.php', 'danger', 'Invalid password reset link.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST[CSRF_TOKEN_NAME] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        
        if (empty($password) || strlen($password) < 8) {
            $error = 'Password must be at least 8 characters.';
        } elseif ($password !== $confirm) {
            $error = 'Passwords do not match.';
        } else {
            $result = auth()->resetPassword($token, $password);
            if ($result['success']) {
                setFlash('success', $result['message']);
                redirect('/login.php');
            } else {
                $error = $result['message'];
            }
        }
    }
}

define('PAGE_TITLE', 'Reset Password');
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5 col-lg-4">
            <div class="card shadow-lg border-0 rounded-4">
                <div class="card-body p-4 p-md-5">
                    <div class="text-center mb-4">
                        <i class="bi bi-shield-lock display-4 text-success"></i>
                        <h3 class="fw-bold mt-2">Reset Password</h3>
                        <p class="text-muted">Enter your new password</p>
                    </div>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?= sanitize($error) ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" action="/reset_password.php?token=<?= urlencode($token) ?>">
                        <?= csrfField() ?>
                        <div class="mb-3">
                            <label for="password" class="form-label fw-medium">New Password</label>
                            <input type="password" class="form-control form-control-lg" id="password"
                                   name="password" placeholder="Min 8 characters" required>
                        </div>
                        <div class="mb-4">
                            <label for="confirm_password" class="form-label fw-medium">Confirm Password</label>
                            <input type="password" class="form-control form-control-lg" id="confirm_password"
                                   name="confirm_password" placeholder="Repeat password" required>
                        </div>
                        <button type="submit" class="btn btn-success btn-lg w-100 rounded-pill">
                            <i class="bi bi-check-circle me-2"></i>Reset Password
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>