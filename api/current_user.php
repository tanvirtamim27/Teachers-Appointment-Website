<?php
// api/current_user.php
header('Content-Type: application/json');
require_once __DIR__ . '/db.php';
session_start();

if (empty($_SESSION['user_id'])) {
    echo json_encode(['ok'=>false,'user'=>null]);
    exit;
}

$cols = $pdo->query("PRAGMA table_info('users')")->fetchAll(PDO::FETCH_ASSOC);
$existing = [];
foreach ($cols as $c) { if (isset($c['name'])) $existing[$c['name']] = true; }
$selectFields = ['id','name','email','user_type','department','university','avatar'];
$extra = ['designation','about_me','research_interest','experiences','education','publications'];
foreach ($extra as $e) { if (isset($existing[$e])) $selectFields[] = $e; }
$select = 'SELECT ' . implode(',', $selectFields);
$stmt = $pdo->prepare($select . ' FROM users WHERE id = ?');
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    echo json_encode(['ok'=>false,'user'=>null]);
    exit;
}

// ensure csrf token exists
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
}

echo json_encode(['ok'=>true,'user'=>$user,'csrf_token'=>$_SESSION['csrf_token']]);
