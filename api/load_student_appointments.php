<?php
// api/load_student_appointments.php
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
  echo json_encode(['ok'=>false,'error'=>'Only students can load their appointments']);
  exit;
}

$stmt = $pdo->prepare("SELECT a.id, a.time, a.topic, a.status, a.feedback, u.id as teacher_id, u.name as teacher_name, u.email as teacher_email
  FROM appointments a
  JOIN users u ON u.id = a.teacher_id
  WHERE a.student_id = ?
  ORDER BY a.time ASC");
$stmt->execute([$currentUserId]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo json_encode(['ok'=>true,'appointments'=>$rows]);
