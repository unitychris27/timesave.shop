<?php
/**
 * Time Shop Save - Merchant Products Management
 * 
 * Add, edit, disable products, manage stock and prices.
 * 
 * @package TimeShopSave
 */

require_once __DIR__ . '/../config/config.php';

if (!isLoggedIn() || !in_array(user()->role, ['merchant', 'shop_owner'])) {
    redirectWithFlash('/login.php', 'danger', 'Please login as a merchant to continue.');
}

$db = db();
$userId = user('id');
$shops = $db->query("SELECT id, name FROM shops WHERE user_id = ?", [$userId])->fetchAll();
$shopIds = array_column($shops, 'id');

$error = '';
$success = '';

// Handle add/edit product
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST[CSRF_TOKEN_NAME] ?? '')) {
        $error = 'Invalid request.';
    } else {
        $action = $_POST['action'] ?? '';
        $productId = (int)($_POST['product_id'] ?? 0);
        $shopId = (int)($_POST['shop_id'] ?? 0);
        $name = sanitize($_POST['name'] ?? '');
        $price = (float)($_POST['price'] ?? 0);
        $stock = (int)($_POST['stock'] ?? 0);
        $category = sanitize($_POST['category'] ?? '');
        $description = sanitize($_POST['description'] ?? '');
        $status = sanitize($_POST['status'] ?? 'active');
        
        if (empty($name) || $price <= 0) {
            $error = 'Product name and price are required.';
        } elseif (!in_array($shopId, $shopIds)) {
            $error = 'Invalid shop.';
        } else {
            // Handle image upload
            $image = '';
            if (!empty($_FILES['image']['name'])) {
                $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
                if (!in_array($ext, $allowed)) {
                    $error = 'Invalid image type. Allowed: jpg, jpeg, png, gif, webp';
                } else {
                    $uploadDir = __DIR__ . '/../uploads/products/';
                    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                    $image = uniqid() . '.' . $ext;
                    move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $image);
                }
            }
            
            if (empty($error)) {
                if ($action === 'add') {
                    $db->query(
                        "INSERT INTO products (shop_id, name, price, stock, category, description, image, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, 'active', NOW())",
                        [$shopId, $name, $price, $stock, $category, $description, $image]
                    );
                    $success = 'Product added successfully.';
                } elseif ($action === 'edit' && $productId) {
                    if ($image) {
                        $db->query(
                            "UPDATE products SET shop_id=?, name=?, price=?, stock=?, category=?, description=?, image=?, status=? WHERE id=? AND shop_id IN (" . implode(',', $shopIds) . ")",
                            [$shopId, $name, $price, $stock, $category, $description, $image, $status, $productId]
                        );
                    } else {
                        $db->query(
                            "UPDATE products SET shop_id=?, name=?, price=?, stock=?, category=?, description=?, status=? WHERE id=? AND shop_id IN (" . implode(',', $shopIds) . ")",
                            [$shopId, $name, $price, $stock, $category, $description, $status, $productId]
                        );
                    }
                    $success = 'Product updated successfully.';
                }
            }
        }
    }
}

// Handle toggle status
if (isset($_GET['toggle']) && isset($_GET['id'])) {
    $pid = (int)$_GET['id'];
    $product = $db->query("SELECT status FROM products WHERE id = ? AND shop_id IN (" . implode(',', $shopIds) . ")", [$pid])->fetch();
    if ($product) {
        $newStatus = $product['status'] === 'active' ? 'inactive' : 'active';
        $db->query("UPDATE products SET status = ? WHERE id = ?", [$newStatus, $pid]);
        setFlash('success', 'Product status updated.');
    }
    redirect('/merchant/products.php');
}

// Get products
$selectedShop = (int)($_GET['shop_id'] ?? 0);
$where = '';
$params = [];
if ($selectedShop && in_array($selectedShop, $shopIds)) {
    $where = 'WHERE p.shop_id = ?';
    $params[] = $selectedShop;
} elseif (!empty($shopIds)) {
    $where = 'WHERE p.shop_id IN (' . implode(',', $shopIds) . ')';
}

$products = $db->query(
    "SELECT p.*, s.name as shop_name FROM products p JOIN shops s ON p.shop_id = s.id $where ORDER BY p.created_at DESC",
    $params
)->fetchAll();

$editProduct = null;
if (isset($_GET['edit'])) {
    $editProduct = $db->query("SELECT * FROM products WHERE id = ? AND shop_id IN (" . implode(',', $shopIds) . ")", [(int)$_GET['edit']])->fetch();
}

define('PAGE_TITLE', 'Manage Products');
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-lg-10 ms-auto">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="fw-bold mb-0">Products</h4>
                <button class="btn btn-success rounded-pill" data-bs-toggle="modal" data-bs-target="#productModal">
                    <i class="bi bi-plus-lg me-1"></i>Add Product
                </button>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-danger"><?= sanitize($error) ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success"><?= sanitize($success) ?></div>
            <?php endif; ?>
            
            <!-- Shop Filter -->
            <div class="mb-3">
                <form method="GET" class="d-flex gap-2">
                    <select name="shop_id" class="form-select" style="max-width:250px;">
                        <option value="0">All Shops</option>
                        <?php foreach ($shops as $shop): ?>
                            <option value="<?= $shop['id'] ?>" <?= $selectedShop === $shop['id'] ? 'selected' : '' ?>>
                                <?= sanitize($shop['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-outline-success">Filter</button>
                </form>
            </div>
            
            <!-- Products Table -->
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4">
                    <?php if (empty($products)): ?>
                        <p class="text-muted text-center mb-0">No products yet. Click "Add Product" to get started.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead class="text-muted small">
                                    <tr>
                                        <th>Image</th>
                                        <th>Name</th>
                                        <th>Shop</th>
                                        <th class="text-end">Price</th>
                                        <th class="text-center">Stock</th>
                                        <th>Category</th>
                                        <th>Status</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($products as $p): ?>
                                        <tr>
                                            <td>
                                                <?php if ($p['image']): ?>
                                                    <img src="/uploads/products/<?= sanitize($p['image']) ?>" style="width:50px;height:50px;object-fit:cover;border-radius:8px;" alt="">
                                                <?php else: ?>
                                                    <div style="width:50px;height:50px;background:#f0f0f0;border-radius:8px;display:flex;align-items:center;justify-content:center;">
                                                        <i class="bi bi-image text-muted"></i>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="fw-medium"><?= sanitize($p['name']) ?></td>
                                            <td><small><?= sanitize($p['shop_name']) ?></small></td>
                                            <td class="text-end"><?= number_format($p['price'], 2) ?></td>
                                            <td class="text-center">
                                                <span class="badge bg-<?= $p['stock'] > 10 ? 'success' : ($p['stock'] > 0 ? 'warning' : 'danger') ?> rounded-pill">
                                                    <?= $p['stock'] ?>
                                                </span>
                                            </td>
                                            <td><small><?= sanitize($p['category'] ?? '-') ?></small></td>
                                            <td>
                                                <span class="badge bg-<?= $p['status'] === 'active' ? 'success' : 'secondary' ?> rounded-pill">
                                                    <?= ucfirst($p['status']) ?>
                                                </span>
                                            </td>
                                            <td class="text-end">
                                                <a href="/merchant/products.php?edit=<?= $p['id'] ?>" class="btn btn-sm btn-outline-primary rounded-pill">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <a href="/merchant/products.php?toggle=1&id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-<?= $p['status'] === 'active' ? 'warning' : 'success' ?> rounded-pill">
                                                    <i class="bi bi-<?= $p['status'] === 'active' ? 'pause' : 'play' ?>"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add/Edit Product Modal -->
<div class="modal fade" id="productModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 rounded-4">
            <div class="modal-header border-0">
                <h5 class="fw-bold"><?= $editProduct ? 'Edit Product' : 'Add Product' ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="<?= $editProduct ? 'edit' : 'add' ?>">
                <input type="hidden" name="product_id" value="<?= $editProduct['id'] ?? 0 ?>">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-medium">Shop</label>
                            <select name="shop_id" class="form-select" required>
                                <option value="">Select shop...</option>
                                <?php foreach ($shops as $shop): ?>
                                    <option value="<?= $shop['id'] ?>" <?= ($editProduct['shop_id'] ?? '') == $shop['id'] ? 'selected' : '' ?>>
                                        <?= sanitize($shop['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-medium">Product Name</label>
                            <input type="text" name="name" class="form-control" value="<?= sanitize($editProduct['name'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-medium">Price (KES)</label>
                            <input type="number" name="price" class="form-control" step="0.01" min="0.01" value="<?= $editProduct['price'] ?? '' ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-medium">Stock</label>
                            <input type="number" name="stock" class="form-control" min="0" value="<?= $editProduct['stock'] ?? 0 ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-medium">Category</label>
                            <select name="category" class="form-select">
                                <option value="">Select...</option>
                                <?php foreach (['Groceries','Electronics','Cosmetics','Household','Fashion','Snacks','Fruits','Others'] as $cat): ?>
                                    <option value="<?= $cat ?>" <?= ($editProduct['category'] ?? '') === $cat ? 'selected' : '' ?>><?= $cat ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-medium">Image</label>
                            <input type="file" name="image" class="form-control" accept="image/*">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-medium">Status</label>
                            <select name="status" class="form-select">
                                <option value="active" <?= ($editProduct['status'] ?? '') === 'active' ? 'selected' : '' ?>>Active</option>
                                <option value="inactive" <?= ($editProduct['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-medium">Description</label>
                            <textarea name="description" class="form-control" rows="3"><?= sanitize($editProduct['description'] ?? '') ?></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success rounded-pill px-4">
                        <i class="bi bi-check me-1"></i><?= $editProduct ? 'Update' : 'Add' ?> Product
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php if ($editProduct): ?>
    <script>document.addEventListener('DOMContentLoaded', function() { new bootstrap.Modal(document.getElementById('productModal')).show(); });</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>