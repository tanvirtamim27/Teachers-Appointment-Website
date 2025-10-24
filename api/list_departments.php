<?php
// api/list_departments.php
header('Content-Type: application/json');
require_once __DIR__ . '/db.php';

$univ = $_GET['university'] ?? null;
if (!$univ) { echo json_encode(['ok'=>false,'error'=>'university required']); exit; }
try {
    $stmt = $pdo->prepare('SELECT DISTINCT department FROM users WHERE user_type = ? AND university = ? AND department IS NOT NULL AND department != "" ORDER BY department ASC');
    $stmt->execute(['teacher', $univ]);
    $rows = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
    echo json_encode(['ok'=>true,'departments'=>$rows]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['ok'=>false,'error'=>$e->getMessage()]);
}
