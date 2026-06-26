<?php
/**
 * Time Shop Save - Merchant Shop Management
 * 
 * Create and manage shops, upload logo/banner, manage categories.
 * 
 * @package TimeShopSave
 */

require_once __DIR__ . '/../config/config.php';
requireRole(['merchant', 'shop_owner'], '/login.php');

$user = currentUser();
$db = Database::getInstance();
$error = '';
$success = '';

// Get existing shop
$stmt = $db->prepare('SELECT * FROM shops WHERE owner_id = ?');
$stmt->execute([$user['id']]);
$shop = $stmt->fetch();

// Get categories for dropdown
$stmt = $db->prepare('SELECT * FROM shop_categories WHERE status = "active" ORDER BY sort_order');
$stmt->execute();
$categories = $stmt->fetchAll();

// Handle shop create/update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST[CSRF_TOKEN_NAME] ?? '')) {
        $error = 'Invalid request.';
    } else {
        $name = sanitize($_POST['name'] ?? '');
        $description = sanitize($_POST['description'] ?? '');
        $category_id = (int)($_POST['category_id'] ?? 0);
        $phone = sanitize($_POST['phone'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $address = sanitize($_POST['address'] ?? '');
        $city = sanitize($_POST['city'] ?? '');
        $opening_time = $_POST['opening_time'] ?? '08:00';
        $closing_time = $_POST['closing_time'] ?? '20:00';
        $pickup_notes = sanitize($_POST['pickup_notes'] ?? '');
        $minimum_order = (float)($_POST['minimum_order'] ?? 0);
        
        if (empty($name)) {
            $error = 'Shop name is required.';
        } else {
            $slug = slugify($name);
            
            if ($shop) {
                // Update existing shop
                $stmt = $db->prepare('
                    UPDATE shops SET name = ?, slug = ?, description = ?, category_id = ?,
                    phone = ?, email = ?, address = ?, city = ?,
                    opening_time = ?, closing_time = ?, pickup_notes = ?,
                    minimum_order = ?, updated_at = NOW()
                    WHERE id = ? AND owner_id = ?
                ');
                $stmt->execute([$name, $slug, $description, $category_id, $phone, $email,
                    $address, $city, $opening_time, $closing_time, $pickup_notes,
                    $minimum_order, $shop['id'], $user['id']]);
                
                // Handle logo upload
                if (!empty($_FILES['logo']['name'])) {
                    $logo = uploadFile($_FILES['logo'], 'shops');
                    if ($logo) {
                        $stmt = $db->prepare('UPDATE shops SET logo = ? WHERE id = ?');
                        $stmt->execute([$logo, $shop['id']]);
                    }
                }
                
                // Handle banner upload
                if (!empty($_FILES['banner']['name'])) {
                    $banner = uploadFile($_FILES['banner'], 'shops');
                    if ($banner) {
                        $stmt = $db->prepare('UPDATE shops SET banner = ? WHERE id = ?');
                        $stmt->execute([$banner, $shop['id']]);
                    }
                }
                
                $success = 'Shop updated successfully!';
            } else {
                // Create new shop
                $stmt = $db->prepare('
                    INSERT INTO shops (owner_id, name, slug, description, category_id,
                        phone, email, address, city, opening_time, closing_time,
                        pickup_notes, minimum_order, status, created_at, updated_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "pending", NOW(), NOW())
                ');
                $stmt->execute([$user['id'], $name, $slug, $description, $category_id,
                    $phone, $email, $address, $city, $opening_time, $closing_time,
                    $pickup_notes, $minimum_order]);
                
                $shopId = (int)$db->lastInsertId();
                
                // Handle logo upload
                if (!empty($_FILES['logo']['name'])) {
                    $logo = uploadFile($_FILES['logo'], 'shops');
                    if ($logo) {
                        $stmt = $db->prepare('UPDATE shops SET logo = ? WHERE id = ?');
                        $stmt->execute([$logo, $shopId]);
                    }
                }
                
                $success = 'Shop created successfully! It will be reviewed by admin.';
            }
            
            // Refresh shop data
            $stmt = $db->prepare('SELECT * FROM shops WHERE owner_id = ?');
            $stmt->execute([$user['id']]);
            $shop = $stmt->fetch();
        }
    }
}

define('PAGE_TITLE', $shop ? 'Manage Shop' : 'Create Shop');
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4" style="margin-left: 250px;">
            <div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-4 border-bottom">
                <h1 class="h2">
                    <i class="bi bi-shop me-2"></i>
                    <?= $shop ? 'Manage Shop' : 'Create Shop' ?>
                </h1>
                <?php if ($shop): ?>
                    <span class="badge bg-<?= $shop['status'] === 'active' ? 'success' : ($shop['status'] === 'pending' ? 'warning' : 'secondary') ?> fs-6">
                        <?= ucfirst($shop['status']) ?>
                    </span>
                <?php endif; ?>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-danger"><?= sanitize($error) ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success"><?= sanitize($success) ?></div>
            <?php endif; ?>
            
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4">
                    <form method="POST" action="/merchant/shop_manage.php" enctype="multipart/form-data">
                        <?= csrfField() ?>
                        
                        <div class="row g-4">
                            <div class="col-md-6">
                                <label class="form-label fw-medium">Shop Name *</label>
                                <input type="text" class="form-control form-control-lg" name="name"
                                       value="<?= sanitize($shop['name'] ?? '') ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-medium">Category</label>
                                <select class="form-select form-control-lg" name="category_id">
                                    <option value="">Select Category</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?= $cat['id'] ?>"
                                            <?= ($shop['category_id'] ?? 0) === $cat['id'] ? 'selected' : '' ?>>
                                            <?= sanitize($cat['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-medium">Description</label>
                                <textarea class="form-control" name="description" rows="3"><?= sanitize($shop['description'] ?? '') ?></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-medium">Phone</label>
                                <input type="tel" class="form-control form-control-lg" name="phone"
                                       value="<?= sanitize($shop['phone'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-medium">Email</label>
                                <input type="email" class="form-control form-control-lg" name="email"
                                       value="<?= sanitize($shop['email'] ?? '') ?>">
                            </div>
                            <div class="col-md-8">
                                <label class="form-label fw-medium">Address</label>
                                <input type="text" class="form-control form-control-lg" name="address"
                                       value="<?= sanitize($shop['address'] ?? '') ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-medium">City</label>
                                <input type="text" class="form-control form-control-lg" name="city"
                                       value="<?= sanitize($shop['city'] ?? '') ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-medium">Opening Time</label>
                                <input type="time" class="form-control form-control-lg" name="opening_time"
                                       value="<?= $shop['opening_time'] ?? '08:00' ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-medium">Closing Time</label>
                                <input type="time" class="form-control form-control-lg" name="closing_time"
                                       value="<?= $shop['closing_time'] ?? '20:00' ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-medium">Minimum Order (<?= APP_CURRENCY_SYMBOL ?>)</label>
                                <input type="number" step="0.01" class="form-control form-control-lg" name="minimum_order"
                                       value="<?= $shop['minimum_order'] ?? 0 ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-medium">Pickup Notes</label>
                                <textarea class="form-control" name="pickup_notes" rows="2"><?= sanitize($shop['pickup_notes'] ?? '') ?></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-medium">Shop Logo</label>
                                <input type="file" class="form-control form-control-lg" name="logo" accept="image/*">
                                <?php if (!empty($shop['logo'])): ?>
                                    <small class="text-muted">Current: <?= $shop['logo'] ?></small>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-medium">Shop Banner</label>
                                <input type="file" class="form-control form-control-lg" name="banner" accept="image/*">
                                <?php if (!empty($shop['banner'])): ?>
                                    <small class="text-muted">Current: <?= $shop['banner'] ?></small>
                                <?php endif; ?>
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-success btn-lg rounded-pill px-5">
                                    <i class="bi bi-check-lg me-2"></i>
                                    <?= $shop ? 'Update Shop' : 'Create Shop' ?>
                                </button>
                            </div>
                        </div>
                    </form>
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