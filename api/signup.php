<?php
/**
 * Time Shop Save - API Signup
 * 
 * REST API endpoint for user registration.
 * POST /api/signup.php
 * 
 * @package TimeShopSave
 */

require_once __DIR__ . '/../config/config.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonError('Method not allowed', 405);
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    jsonError('Invalid JSON input', 400);
}

// Validate required fields
$required = ['name', 'email', 'phone', 'password'];
foreach ($required as $field) {
    if (empty($input[$field])) {
        jsonError("Field '$field' is required", 400);
    }
}

// Validate email
if (!validateEmail($input['email'])) {
    jsonError('Invalid email address', 400);
}

// Validate phone
if (!validatePhone($input['phone'])) {
    jsonError('Invalid phone number', 400);
}

// Validate password length
if (strlen($input['password']) < 8) {
    jsonError('Password must be at least 8 characters', 400);
}

// Validate role if provided
$role = $input['role'] ?? 'customer';
if (!in_array($role, ['customer', 'merchant', 'shop_owner'])) {
    jsonError('Invalid role', 400);
}

// Attempt registration
$result = auth()->register([
    'name' => $input['name'],
    'email' => $input['email'],
    'phone' => $input['phone'],
    'password' => $input['password'],
    'role' => $role,
]);

if ($result['success']) {
    jsonSuccess([
        'user_id' => $result['user_id'],
        'message' => $result['message']
    ], 'Registration successful');
} else {
    jsonError($result['message'], 400);
}
