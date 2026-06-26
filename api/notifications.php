<?php
/**
 * Time Shop Save - API Notifications Endpoint
 * 
 * Returns user notifications with read/unread status.
 * 
 * @package TimeShopSave
 */

require_once __DIR__ . '/../config/config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$userId = (int)($_GET['user_id'] ?? 0);
$token = $_SERVER['HTTP_AUTHORIZATION'] ?? '';

if (!$userId) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Authentication required']);
    exit;
}

$db = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $action = $input['action'] ?? '';
    $notifId = (int)($input['notification_id'] ?? 0);
    
    if ($action === 'mark_read' && $notifId) {
        $db->query("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?", [$notifId, $userId]);
        echo json_encode(['success' => true, 'message' => 'Marked as read']);
    } elseif ($action === 'mark_all_read') {
        $db->query("UPDATE notifications SET is_read = 1 WHERE user_id = ?", [$userId]);
        echo json_encode(['success' => true, 'message' => 'All marked as read']);
    } else {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
    exit;
}

$page = max(1, (int)($_GET['page'] ?? 1));
$limit = min(50, max(1, (int)($_GET['limit'] ?? 20)));
$offset = ($page - 1) * $limit;

$count = $db->query("SELECT COUNT(*) FROM notifications WHERE user_id = ?", [$userId])->fetchColumn();
$unread = $db->query("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0", [$userId])->fetchColumn();

$notifications = $db->query(
    "SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT $limit OFFSET $offset",
    [$userId]
)->fetchAll();

echo json_encode([
    'success' => true,
    'data' => $notifications,
    'unread_count' => (int)$unread,
    'pagination' => [
        'page' => $page,
        'limit' => $limit,
        'total' => (int)$count,
        'pages' => ceil($count / $limit)
    ]
]);
