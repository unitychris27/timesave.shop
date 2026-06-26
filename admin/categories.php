<?php
/**
 * Time Shop Save - Admin Categories Management
 * 
 * Manage shop categories with add, edit, delete.
 * 
 * @package TimeShopSave
 */

require_once __DIR__ . '/../config/config.php';

if (!isLoggedIn() || !in_array(user()->role, ['admin', 'super_admin'])) {
    redirectWithFlash('/login.php', 'danger', 'Access denied.');
}

$db = db();
$error = '';
$success = '';

// Handle add/edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST[CSRF_TOKEN_NAME] ?? '')) {
        $error = 'Invalid request.';
    } else {
        $action = $_POST['action'] ?? '';
        $catId = (int)($_POST['cat_id'] ?? 0);
        $name = sanitize($_POST['name'] ?? '');
        $description = sanitize($_POST['description'] ?? '');
        $icon = sanitize($_POST['icon'] ?? 'bi-shop');
        
        if (empty($name)) {
            $error = 'Category name is required.';
        } else {
            if ($action === 'add') {
                $db->query("INSERT INTO shop_categories (name, description, icon, created_at) VALUES (?, ?, ?, NOW())", [$name, $description, $icon]);
                $success = 'Category added successfully.';
            } elseif ($action === 'edit' && $catId) {
                $db->query("UPDATE shop_categories SET name = ?, description = ?, icon = ? WHERE id = ?", [$name, $description, $icon, $catId]);
                $success = 'Category updated successfully.';
            }
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $catId = (int)$_GET['delete'];
    $shopCount = $db->query("SELECT COUNT(*) FROM shops WHERE category_id = ?", [$catId])->fetchColumn();
    if ($shopCount > 0) {
        setFlash('danger', 'Cannot delete category with active shops.');
    } else {
        $db->query("DELETE FROM shop_categories WHERE id = ?", [$catId]);
        setFlash('success', 'Category deleted.');
    }
    redirect('/admin/categories.php');
}

$categories = $db->query(
    "SELECT sc.*, (SELECT COUNT(*) FROM shops WHERE category_id = sc.id) as shop_count 
     FROM shop_categories sc ORDER BY sc.name"
)->fetchAll();

$editCat = null;
if (isset($_GET['edit'])) {
    $editCat = $db->query("SELECT * FROM shop_categories WHERE id = ?", [(int)$_GET['edit']])->fetch();
}

define('PAGE_TITLE', 'Manage Categories');
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-lg-10 ms-auto">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="fw-bold mb-0">Shop Categories</h4>
                <button class="btn btn-success rounded-pill" data-bs-toggle="modal" data-bs-target="#catModal">
                    <i class="bi bi-plus-lg me-1"></i>Add Category
                </button>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-danger"><?= sanitize($error) ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success"><?= sanitize($success) ?></div>
            <?php endif; ?>
            
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4">
                    <?php if (empty($categories)): ?>
                        <p class="text-muted text-center mb-0">No categories yet.</p>
                    <?php else: ?>
                        <div class="row g-3">
                            <?php foreach ($categories as $cat): ?>
                                <div class="col-md-4 col-lg-3">
                                    <div class="card border-0 shadow-sm rounded-4 h-100">
                                        <div class="card-body text-center p-4">
                                            <i class="bi <?= sanitize($cat['icon'] ?? 'bi-shop') ?> display-5 text-success mb-3 d-block"></i>
                                            <h5 class="fw-bold mb-1"><?= sanitize($cat['name']) ?></h5>
                                            <p class="small text-muted mb-2"><?= sanitize($cat['description'] ?? '') ?></p>
                                            <span class="badge bg-success bg-opacity-10 text-success rounded-pill">
                                                <?= $cat['shop_count'] ?> Shops
                                            </span>
                                            <div class="mt-3 d-flex justify-content-center gap-2">
                                                <a href="/admin/categories.php?edit=<?= $cat['id'] ?>" class="btn btn-sm btn-outline-primary rounded-pill">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <a href="/admin/categories.php?delete=<?= $cat['id'] ?>" 
                                                   class="btn btn-sm btn-outline-danger rounded-pill"
                                                   onclick="return confirm('Delete this category?')">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add/Edit Modal -->
<div class="modal fade" id="catModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 rounded-4">
            <div class="modal-header border-0">
                <h5 class="fw-bold"><?= $editCat ? 'Edit Category' : 'Add Category' ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="<?= $editCat ? 'edit' : 'add' ?>">
                <input type="hidden" name="cat_id" value="<?= $editCat['id'] ?? 0 ?>">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-medium">Name</label>
                        <input type="text" name="name" class="form-control form-control-lg" 
                               value="<?= sanitize($editCat['name'] ?? '') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-medium">Description</label>
                        <textarea name="description" class="form-control" rows="2"><?= sanitize($editCat['description'] ?? '') ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-medium">Icon (Bootstrap Icons class)</label>
                        <input type="text" name="icon" class="form-control" value="<?= sanitize($editCat['icon'] ?? 'bi-shop') ?>">
                        <small class="text-muted">e.g. bi-shop, bi-basket, bi-cup-hot</small>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success rounded-pill px-4">
                        <i class="bi bi-check me-1"></i><?= $editCat ? 'Update' : 'Add' ?> Category
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php if ($editCat): ?>
    <script>document.addEventListener('DOMContentLoaded', function() { new bootstrap.Modal(document.getElementById('catModal')).show(); });</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>