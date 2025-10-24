<?php
// api/book.php
header('Content-Type: application/json');
require_once __DIR__ . '/db.php';
session_start();

// require logged-in student
if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['ok'=>false,'error'=>'Not authenticated']);
    exit;
}
$currentUserId = $_SESSION['user_id'];
$stmtCheck = $pdo->prepare('SELECT user_type FROM users WHERE id = ?');
$stmtCheck->execute([$currentUserId]);
$type = $stmtCheck->fetchColumn();
if ($type !== 'student') {
    http_response_code(403);
    echo json_encode(['ok'=>false,'error'=>'Only students can book']);
    exit;
}

// CSRF check: require X-CSRF-Token header
$headers = getallheaders();
$csrf = $headers['X-CSRF-Token'] ?? $headers['x-csrf-token'] ?? null;
if (empty($csrf) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf)) {
    http_response_code(403);
    echo json_encode(['ok'=>false,'error'=>'Invalid CSRF token']);
    exit;
}

// Expecting student_id, teacher_id, time, topic (from JS)
$student_id = $_POST['student_id'] ?? null;
$teacher_id = $_POST['teacher_id'] ?? null;
$time = $_POST['time'] ?? null;
$topic = $_POST['topic'] ?? null;

// don't allow spoofing student_id; use session user id
$student_id = $currentUserId;
if (!$teacher_id || !$time) {
    echo json_encode(['ok'=>false,'error'=>'Missing fields']);
    exit;
}

try {
    $stmt = $pdo->prepare("INSERT INTO appointments (student_id,teacher_id,time,topic) VALUES (?,?,?,?)");
    $stmt->execute([$student_id,$teacher_id,$time,$topic]);
    echo json_encode(['ok'=>true,'message'=>'Appointment booked']);
} catch (Exception $e) {
    echo json_encode(['ok'=>false,'error'=>$e->getMessage()]);
}
