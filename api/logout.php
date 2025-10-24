<?php
// api/logout.php
header('Content-Type: application/json');
require_once __DIR__ . '/db.php';
session_start();
// CSRF check
$headers = getallheaders();
$csrf = $headers['X-CSRF-Token'] ?? $headers['x-csrf-token'] ?? null;
if (empty($csrf) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf)) {
    http_response_code(403);
    echo json_encode(['ok'=>false,'error'=>'Invalid CSRF token']);
    exit;
}
// destroy session
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params['path'], $params['domain'],
        $params['secure'], $params['httponly']
    );
}
session_destroy();
echo json_encode(['ok'=>true,'message'=>'Logged out']);
