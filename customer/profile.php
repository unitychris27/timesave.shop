<?php
/**
 * Time Shop Save - Customer Profile
 * 
 * View and edit profile, change password, manage preferences.
 * 
 * @package TimeShopSave
 */

require_once __DIR__ . '/../config/config.php';
requireRole('customer', '/login.php');

$user = currentUser();
$db = Database::getInstance();
$error = '';
$success = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    if (!validateCSRFToken($_POST[CSRF_TOKEN_NAME] ?? '')) {
        $error = 'Invalid request.';
    } else {
        $name = sanitize($_POST['name'] ?? '');
        $phone = sanitize($_POST['phone'] ?? '');
        $currency = sanitize($_POST['currency'] ?? 'KES');
        
        if (empty($name)) {
            $error = 'Name is required.';
        } elseif (!validatePhone($phone)) {
            $error = 'Invalid phone number.';
        } else {
            $result = auth()->updateProfile($user['id'], [
                'name' => $name,
                'phone' => $phone,
                'currency' => $currency,
            ]);
            
            if ($result['success']) {
                $success = $result['message'];
                $_SESSION['user_name'] = $name;
                $user['name'] = $name;
                $user['phone'] = $phone;
                $user['currency'] = $currency;
            } else {
                $error = $result['message'];
            }
        }
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    if (!validateCSRFToken($_POST[CSRF_TOKEN_NAME] ?? '')) {
        $error = 'Invalid request.';
    } else {
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        
        if (empty($current) || empty($new)) {
            $error = 'Please fill in all password fields.';
        } elseif (strlen($new) < 8) {
            $error = 'New password must be at least 8 characters.';
        } elseif ($new !== $confirm) {
            $error = 'Passwords do not match.';
        } else {
            $result = auth()->changePassword($user['id'], $current, $new);
            if ($result['success']) {
                $success = $result['message'];
            } else {
                $error = $result['message'];
            }
        }
    }
}

define('PAGE_TITLE', 'Profile');
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4" style="margin-left: 250px;">
            <div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-4 border-bottom">
                <h1 class="h2"><i class="bi bi-person me-2"></i>My Profile</h1>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <i class="bi bi-exclamation-triangle me-2"></i><?= sanitize($error) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="bi bi-check-circle me-2"></i><?= sanitize($success) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <div class="row g-4">
                <div class="col-lg-4">
                    <div class="card border-0 shadow-sm rounded-4">
                        <div class="card-body text-center p-4">
                            <div class="avatar-circle bg-success text-white mx-auto mb-3"
                                 style="width: 100px; height: 100px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 40px; font-weight: bold;">
                                <?= strtoupper(substr($user['name'] ?? 'U', 0, 1)) ?>
                            </div>
                            <h4 class="fw-bold"><?= sanitize($user['name']) ?></h4>
                            <p class="text-muted mb-1"><?= sanitize($user['email']) ?></p>
                            <p class="text-muted mb-0">
                                <span class="badge bg-success"><?= ucfirst($user['role']) ?></span>
                            </p>
                            <hr>
                            <small class="text-muted">Member since <?= formatDate($user['created_at'], 'M Y') ?></small>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-8">
                    <div class="card border-0 shadow-sm rounded-4 mb-4">
                        <div class="card-body p-4">
                            <h5 class="fw-bold mb-4"><i class="bi bi-pencil-square me-2"></i>Edit Profile</h5>
                            <form method="POST" action="/customer/profile.php">
                                <?= csrfField() ?>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label fw-medium">Full Name</label>
                                        <input type="text" class="form-control form-control-lg" name="name"
                                               value="<?= sanitize($user['name']) ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-medium">Email</label>
                                        <input type="email" class="form-control form-control-lg"
                                               value="<?= sanitize($user['email']) ?>" disabled>
                                        <small class="text-muted">Email cannot be changed</small>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-medium">Phone Number</label>
                                        <input type="tel" class="form-control form-control-lg" name="phone"
                                               value="<?= sanitize($user['phone']) ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-medium">Preferred Currency</label>
                                        <select class="form-select form-control-lg" name="currency">
                                            <?php foreach (WALLET_CURRENCIES as $cur): ?>
                                                <option value="<?= $cur ?>" <?= ($user['currency'] ?? 'KES') === $cur ? 'selected' : '' ?>>
                                                    <?= $cur ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-12">
                                        <button type="submit" name="update_profile" class="btn btn-success btn-lg rounded-pill">
                                            <i class="bi bi-check-lg me-2"></i>Save Changes
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                    
                    <div class="card border-0 shadow-sm rounded-4">
                        <div class="card-body p-4">
                            <h5 class="fw-bold mb-4"><i class="bi bi-shield-lock me-2"></i>Change Password</h5>
                            <form method="POST" action="/customer/profile.php">
                                <?= csrfField() ?>
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label fw-medium">Current Password</label>
                                        <input type="password" class="form-control form-control-lg"
                                               name="current_password" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fw-medium">New Password</label>
                                        <input type="password" class="form-control form-control-lg"
                                               name="new_password" placeholder="Min 8 chars" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fw-medium">Confirm Password</label>
                                        <input type="password" class="form-control form-control-lg"
                                               name="confirm_password" required>
                                    </div>
                                    <div class="col-12">
                                        <button type="submit" name="change_password" class="btn btn-warning btn-lg rounded-pill">
                                            <i class="bi bi-key me-2"></i>Change Password
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<style>
@media (max-width: 767px) {
    main { margin-left: 0 !important; }
}
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>