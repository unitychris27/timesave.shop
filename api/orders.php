<?php
/**
 * Time Shop Save - API Orders
 * 
 * REST API endpoint for orders.
 * GET /api/orders.php - List user orders
 * POST /api/orders.php - Create new order
 * 
 * @package TimeShopSave
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../config/config.php';

// Require authentication
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Authentication required']);
    exit;
}

$db = db();
$userId = user('id');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // List orders
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = min(50, max(1, (int)($_GET['limit'] ?? 20)));
    $offset = ($page - 1) * $limit;
    $status = sanitize($_GET['status'] ?? '');
    
    $where = 'WHERE o.user_id = ?';
    $params = [$userId];
    
    if ($status) {
        $where .= ' AND o.status = ?';
        $params[] = $status;
    }
    
    $total = $db->query("SELECT COUNT(*) FROM orders o $where", $params)->fetchColumn();
    
    $orders = $db->query(
        "SELECT o.*, s.name as shop_name 
         FROM orders o 
         JOIN shops s ON o.shop_id = s.id 
         $where 
         ORDER BY o.created_at DESC 
         LIMIT ? OFFSET ?",
        array_merge($params, [$limit, $offset])
    )->fetchAll();
    
    echo json_encode([
        'success' => true,
        'data' => $orders,
        'pagination' => [
            'page' => $page,
            'limit' => $limit,
            'total' => (int)$total,
            'pages' => ceil($total / $limit)
        ]
    ]);
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Create order
    $input = json_decode(file_get_contents('php://input'), true);
    $items = $input['items'] ?? [];
    $pickupTime = sanitize($input['pickup_time'] ?? '');
    $notes = sanitize($input['notes'] ?? '');
    
    if (empty($items)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Cart is empty']);
        exit;
    }
    
    $subtotal = 0;
    $orderItems = [];
    $shopId = 0;
    
    foreach ($items as $item) {
        $product = $db->query("SELECT * FROM products WHERE id = ? AND status = 'active'", [(int)$item['product_id']])->fetch();
        if (!$product || $product['stock'] < ($item['quantity'] ?? 1)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Product unavailable: ' . ($product['name'] ?? 'unknown')]);
            exit;
        }
        $shopId = $product['shop_id'];
        $total = $product['price'] * $item['quantity'];
        $subtotal += $total;
        $orderItems[] = ['product' => $product, 'quantity' => $item['quantity'], 'total' => $total];
    }
    
    $tax = $subtotal * 0.16;
    $grandTotal = $subtotal + $tax;
    $orderRef = 'ORD-' . strtoupper(uniqid());
    
    $db->beginTransaction();
    try {
        $db->query(
            "INSERT INTO orders (order_number, user_id, shop_id, subtotal, tax, total, pickup_time, notes, status, payment_status, created_at) 
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', 'pending', NOW())",
            [$orderRef, $userId, $shopId, $subtotal, $tax, $grandTotal, $pickupTime, $notes]
        );
        $orderId = $db->lastInsertId();
        
        foreach ($orderItems as $oi) {
            $db->query(
                "INSERT INTO order_items (order_id, product_id, quantity, price, total) VALUES (?, ?, ?, ?, ?)",
                [$orderId, $oi['product']['id'], $oi['quantity'], $oi['product']['price'], $oi['total']]
            );
            $db->query("UPDATE products SET stock = stock - ? WHERE id = ?", [$oi['quantity'], $oi['product']['id']]);
        }
        
        $db->commit();
        
        http_response_code(201);
        echo json_encode([
            'success' => true,
            'message' => 'Order placed successfully',
            'data' => ['order_number' => $orderRef, 'order_id' => $orderId, 'total' => $grandTotal]
        ]);
    } catch (Exception $e) {
        $db->rollBack();
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to create order']);
    }
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
