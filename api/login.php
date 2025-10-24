<?php
// api/login.php
header('Content-Type: application/json');
require_once __DIR__ . '/db.php';

$email = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';

if (!$email || !$password) {
    echo json_encode(['ok'=>false,'error'=>'Email & password required']);
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user || !password_verify($password, $user['password'])) {
    echo json_encode(['ok'=>false,'error'=>'Invalid credentials']);
    exit;
}

// In this demo we won't create server sessions — we'll return user info to frontend.
// In real app use PHP sessions or JWT.
session_start();

// start a fresh session identifier to mitigate session fixation
session_regenerate_id(true);

// Set session user_id for server-side sessions
$_SESSION['user_id'] = $user['id'];

// generate csrf token for this session
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
}

echo json_encode(['ok'=>true,'user'=>[
    'id'=>$user['id'],
    'name'=>$user['name'],
    'email'=>$user['email'],
    'user_type'=>$user['user_type'],
    'department'=>$user['department'],
    'designation'=>$user['designation'] ?? null,
    'university'=>$user['university'] ?? null,
    'avatar'=>$user['avatar'] ?? null,
    'about_me'=>$user['about_me'] ?? null,
    'research_interest'=>$user['research_interest'] ?? null,
    'experiences'=>$user['experiences'] ?? null,
    'education'=>$user['education'] ?? null,
    'publications'=>$user['publications'] ?? null
],'csrf_token'=>$_SESSION['csrf_token']]);
