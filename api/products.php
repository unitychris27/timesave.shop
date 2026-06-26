<?php
/**
 * Time Shop Save - API Products Endpoint
 * 
 * Returns product listings with search, category filter, and pagination.
 * 
 * @package TimeShopSave
 */

require_once __DIR__ . '/../config/config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$db = db();
$shopId = (int)($_GET['shop_id'] ?? 0);
$category = sanitize($_GET['category'] ?? '');
$search = sanitize($_GET['search'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = min(50, max(1, (int)($_GET['limit'] ?? 20)));
$offset = ($page - 1) * $limit;

$where = ['p.status = ?'];
$params = ['active'];

if ($shopId) {
    $where[] = 'p.shop_id = ?';
    $params[] = $shopId;
}

if ($category) {
    $where[] = 'sc.name = ?';
    $params[] = $category;
}

if ($search) {
    $where[] = '(p.name LIKE ? OR p.description LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$whereClause = implode(' AND ', $where);

$count = $db->query(
    "SELECT COUNT(*) FROM products p 
     LEFT JOIN shops s ON p.shop_id = s.id 
     LEFT JOIN shop_categories sc ON s.category_id = sc.id 
     WHERE $whereClause",
    $params
)->fetchColumn();

$products = $db->query(
    "SELECT p.*, s.name as shop_name, s.logo as shop_logo, sc.name as category_name 
     FROM products p 
     LEFT JOIN shops s ON p.shop_id = s.id 
     LEFT JOIN shop_categories sc ON s.category_id = sc.id 
     WHERE $whereClause 
     ORDER BY p.created_at DESC 
     LIMIT $limit OFFSET $offset",
    $params
)->fetchAll();

$data = array_map(function($p) {
    return [
        'id' => (int)$p['id'],
        'name' => $p['name'],
        'description' => $p['description'],
        'price' => (float)$p['price'],
        'stock' => (int)$p['stock'],
        'status' => $p['status'],
        'image' => $p['image'] ?? '',
        'shop_id' => (int)$p['shop_id'],
        'shop_name' => $p['shop_name'],
        'shop_logo' => $p['shop_logo'] ?? '',
        'category' => $p['category_name'] ?? '',
        'created_at' => $p['created_at']
    ];
}, $products);

echo json_encode([
    'success' => true,
    'data' => $data,
    'pagination' => [
        'page' => $page,
        'limit' => $limit,
        'total' => (int)$count,
        'pages' => ceil($count / $limit)
    ]
]);
