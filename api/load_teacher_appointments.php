<?php
// api/load_teacher_appointments.php
header('Content-Type: application/json');
require_once __DIR__ . '/db.php';

session_start();
// expects ?teacher_id=123
$teacher_id = $_GET['teacher_id'] ?? null;
if (!$teacher_id) {
  echo json_encode(['ok'=>false,'error'=>'teacher_id required']);
  exit;
}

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
if ($type !== 'teacher' || intval($currentUserId) !== intval($teacher_id)) {
  http_response_code(403);
  echo json_encode(['ok'=>false,'error'=>'Not authorized']);
  exit;
}

$stmt = $pdo->prepare("
  SELECT a.id, a.time, a.topic, a.status, a.feedback, u.id as student_id, u.name as student_name, u.email as student_email, u.university as student_university, u.department as student_department, u.avatar as student_avatar
  FROM appointments a
  JOIN users u ON u.id = a.student_id
  WHERE a.teacher_id = ?
  ORDER BY a.time ASC
");
$stmt->execute([$teacher_id]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo json_encode(['ok'=>true,'appointments'=>$rows]);
