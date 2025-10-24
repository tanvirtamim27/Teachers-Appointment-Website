<?php
// api/list_universities.php
header('Content-Type: application/json');
require_once __DIR__ . '/db.php';
try {
    $stmt = $pdo->prepare('SELECT DISTINCT university FROM users WHERE user_type = ? AND university IS NOT NULL AND university != "" ORDER BY university ASC');
    $stmt->execute(['teacher']);
    $rows = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
    echo json_encode(['ok'=>true,'universities'=>$rows]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['ok'=>false,'error'=>$e->getMessage()]);
}
