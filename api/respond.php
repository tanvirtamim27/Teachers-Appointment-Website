<?php
// api/respond.php
header('Content-Type: application/json');
require_once __DIR__ . '/db.php';
session_start();

// require logged-in teacher
if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['ok'=>false,'error'=>'Not authenticated']);
    exit;
}
$currentUserId = $_SESSION['user_id'];
$stmtCheck = $pdo->prepare('SELECT user_type FROM users WHERE id = ?');
$stmtCheck->execute([$currentUserId]);
$type = $stmtCheck->fetchColumn();
if ($type !== 'teacher') {
    http_response_code(403);
    echo json_encode(['ok'=>false,'error'=>'Only teachers can respond']);
    exit;
}

// CSRF check
$headers = getallheaders();
$csrf = $headers['X-CSRF-Token'] ?? $headers['x-csrf-token'] ?? null;
if (empty($csrf) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf)) {
    http_response_code(403);
    echo json_encode(['ok'=>false,'error'=>'Invalid CSRF token']);
    exit;
}

$id = $_POST['id'] ?? null;
$action = $_POST['action'] ?? null; // accept, reject, delete
$feedback = isset($_POST['feedback']) ? trim($_POST['feedback']) : null;

if (!$id || !in_array($action, ['accept','reject','delete'])) {
    echo json_encode(['ok'=>false,'error'=>'Invalid request']);
    exit;
}

// Ensure the teacher owns this appointment before modifying/deleting
$stmtOwner = $pdo->prepare('SELECT teacher_id FROM appointments WHERE id = ?');
$stmtOwner->execute([$id]);
$ownerTeacher = $stmtOwner->fetchColumn();
if (!$ownerTeacher || (int)$ownerTeacher !== (int)$currentUserId) {
    http_response_code(403);
    echo json_encode(['ok'=>false,'error'=>'Not authorized for this appointment']);
    exit;
}

if ($action === 'delete') {
    // permanently remove the appointment row
    $stmtDel = $pdo->prepare('DELETE FROM appointments WHERE id = ? AND teacher_id = ?');
    $stmtDel->execute([$id, $currentUserId]);
    echo json_encode(['ok'=>true,'status'=>'deleted']);
    exit;
}

$status = $action === 'accept' ? 'accepted' : 'rejected';

if ($action === 'accept') {
    $stmt = $pdo->prepare("UPDATE appointments SET status = ?, feedback = NULL WHERE id = ?");
    $stmt->execute([$status, $id]);
} else {
    // store feedback when rejecting
    $stmt = $pdo->prepare("UPDATE appointments SET status = ?, feedback = ? WHERE id = ?");
    $stmt->execute([$status, $feedback, $id]);
}

// return appointment student_id so frontend may notify student UI or push a message
$stmt2 = $pdo->prepare('SELECT student_id FROM appointments WHERE id = ?');
$stmt2->execute([$id]);
$studentId = $stmt2->fetchColumn();

echo json_encode(['ok'=>true,'status'=>$status,'student_id'=>$studentId,'feedback'=>$feedback]);
