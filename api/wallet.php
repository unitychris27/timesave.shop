<?php
/**
 * Time Shop Save - API Wallet
 * 
 * REST API endpoint for wallet operations.
 * GET /api/wallet.php - Get balance & transactions
 * POST /api/wallet.php - Add funds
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

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Authentication required']);
    exit;
}

$db = db();
$userId = user('id');

// Get or create wallet
$wallet = $db->query("SELECT * FROM wallets WHERE user_id = ?", [$userId])->fetch();
if (!$wallet) {
    $db->query("INSERT INTO wallets (user_id, balance, currency, created_at) VALUES (?, 0, 'KES', NOW())", [$userId]);
    $wallet = $db->query("SELECT * FROM wallets WHERE user_id = ?", [$userId])->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = min(50, max(1, (int)($_GET['limit'] ?? 20)));
    $offset = ($page - 1) * $limit;
    
    $total = $db->query("SELECT COUNT(*) FROM wallet_transactions WHERE user_id = ?", [$userId])->fetchColumn();
    $transactions = $db->query(
        "SELECT * FROM wallet_transactions WHERE user_id = ? ORDER BY created_at DESC LIMIT ? OFFSET ?",
        [$userId, $limit, $offset]
    )->fetchAll();
    
    echo json_encode([
        'success' => true,
        'data' => [
            'balance' => (float)$wallet['balance'],
            'currency' => $wallet['currency'] ?? 'KES',
            'transactions' => $transactions
        ],
        'pagination' => [
            'page' => $page,
            'limit' => $limit,
            'total' => (int)$total,
            'pages' => ceil($total / $limit)
        ]
    ]);
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $amount = (float)($input['amount'] ?? 0);
    
    if ($amount < 10) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Minimum deposit is 10 KES']);
        exit;
    }
    
    if ($amount > 100000) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Maximum deposit is 100,000 KES']);
        exit;
    }
    
    $ref = 'DEP-' . strtoupper(uniqid());
    $newBalance = $wallet['balance'] + $amount;
    
    $db->beginTransaction();
    try {
        $db->query("UPDATE wallets SET balance = ? WHERE user_id = ?", [$newBalance, $userId]);
        $db->query(
            "INSERT INTO wallet_transactions (wallet_id, user_id, type, amount, balance_before, balance_after, reference, description, status, created_at) 
             VALUES (?, ?, 'credit', ?, ?, ?, ?, 'API deposit', 'completed', NOW())",
            [$wallet['id'], $userId, $amount, $wallet['balance'], $newBalance, $ref]
        );
        $db->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Funds added successfully',
            'data' => [
                'reference' => $ref,
                'amount' => $amount,
                'new_balance' => $newBalance
            ]
        ]);
    } catch (Exception $e) {
        $db->rollBack();
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to add funds']);
    }
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
