<?php
// api/delete_user.php - allow a logged-in user to delete their own account
header('Content-Type: application/json');
require_once __DIR__ . '/db.php';
session_start();

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['ok'=>false,'error'=>'Not authenticated']);
    exit;
}

$current = (int)$_SESSION['user_id'];

// CSRF check
$headers = getallheaders();
$csrf = $headers['X-CSRF-Token'] ?? $headers['x-csrf-token'] ?? null;
if (empty($csrf) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf)) {
    http_response_code(403);
    echo json_encode(['ok'=>false,'error'=>'Invalid CSRF token']);
    exit;
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
if (!$id) { echo json_encode(['ok'=>false,'error'=>'Missing id']); exit; }

// only allow self-delete for safety
if ($id !== $current) {
    http_response_code(403);
    echo json_encode(['ok'=>false,'error'=>'Forbidden: can only delete your own account']);
    exit;
}

try {
    // remove the user; appointments will be cascaded (PRAGMA foreign_keys = ON in db.php)
    $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
    $stmt->execute([$id]);
    // clear session
    session_destroy();
    echo json_encode(['ok'=>true,'message'=>'Account deleted']);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['ok'=>false,'error'=>$e->getMessage()]);
}
