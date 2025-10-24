<?php
// api/teachers.php
header('Content-Type: application/json');
require_once __DIR__ . '/db.php';

try {
    $stmt = $pdo->prepare('SELECT id, name, department, email FROM users WHERE user_type = ? ORDER BY name ASC');
    $stmt->execute(['teacher']);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['ok'=>true,'teachers'=>$rows]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['ok'=>false,'error'=>$e->getMessage()]);
}
