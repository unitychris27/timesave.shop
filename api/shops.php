<?php
/**
 * Time Shop Save - API Shops
 * 
 * REST API endpoint for listing shops.
 * GET /api/shops.php
 * 
 * @package TimeShopSave
 */

require_once __DIR__ . '/../config/config.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonError('Method not allowed', 405);
}

$db = Database::getInstance();
$search = sanitize($_GET['search'] ?? '');
$category = sanitize($_GET['category'] ?? '');
$city = sanitize($_GET['city'] ?? '');
$page = (int)($_GET['page'] ?? 1);
$perPage = (int)($_GET['per_page'] ?? 20);
$offset = ($page - 1) * $perPage;

$where = 'WHERE s.status = "active"';
$params = [];

if ($search) {
    $where .= ' AND (s.name LIKE ? OR s.description LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($category) {
    $where .= ' AND (sc.name = ? OR sc.slug = ?)';
    $params[] = $category;
    $params[] = $category;
}

if ($city) {
    $where .= ' AND s.city = ?';
    $params[] = $city;
}

// Get total count
$stmt = $db->prepare("SELECT COUNT(*) as total FROM shops s LEFT JOIN shop_categories sc ON s.category_id = sc.id $where");
$stmt->execute($params);
$total = $stmt->fetch()['total'];

// Get shops
$stmt = $db->prepare("
    SELECT s.id, s.name, s.slug, s.description, s.logo, s.banner,
           s.phone, s.email, s.address, s.city,
           s.opening_time, s.closing_time, s.pickup_notes,
           s.minimum_order, s.rating, s.total_orders,
           sc.name as category_name, sc.icon as category_icon
    FROM shops s
    LEFT JOIN shop_categories sc ON s.category_id = sc.id
    $where
    ORDER BY s.featured DESC, s.rating DESC
    LIMIT ? OFFSET ?
");
$params[] = $perPage;
$params[] = $offset;
$stmt->execute($params);
$shops = $stmt->fetchAll();

jsonSuccess([
    'shops' => $shops,
    'total' => (int)$total,
    'page' => $page,
    'per_page' => $perPage,
    'total_pages' => ceil($total / $perPage)
]);
