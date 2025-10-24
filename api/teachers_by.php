<?php
// api/teachers_by.php
header('Content-Type: application/json');
require_once __DIR__ . '/db.php';

$univ = $_GET['university'] ?? null;
$dept = $_GET['department'] ?? null;
if (!$univ || !$dept) { echo json_encode(['ok'=>false,'error'=>'university and department required']); exit; }
try {
    $stmt = $pdo->prepare('SELECT id, name, department, email FROM users WHERE user_type = ? AND university = ? AND department = ? ORDER BY name ASC');
    $stmt->execute(['teacher', $univ, $dept]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['ok'=>true,'teachers'=>$rows]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['ok'=>false,'error'=>$e->getMessage()]);
}
