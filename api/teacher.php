<?php
// api/teacher.php?id=NN - returns public teacher profile
header('Content-Type: application/json');
require_once __DIR__ . '/db.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id) { echo json_encode(['ok'=>false,'error'=>'Missing id']); exit; }

try {
    // select extended profile fields if they exist
    $cols = $pdo->query("PRAGMA table_info('users')")->fetchAll(PDO::FETCH_ASSOC);
    $existing = []; foreach ($cols as $c) { if (isset($c['name'])) $existing[$c['name']] = true; }
    $selectFields = ['id','name','email','department','university','designation','avatar'];
    $extras = ['about_me','research_interest','experiences','education','publications'];
    foreach ($extras as $e) { if (isset($existing[$e])) $selectFields[] = $e; }

    $select = 'SELECT ' . implode(',', array_unique($selectFields)) . ' FROM users WHERE id = ? AND user_type = ?';
    $stmt = $pdo->prepare($select);
    $stmt->execute([$id, 'teacher']);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) { echo json_encode(['ok'=>false,'error'=>'Teacher not found']); exit; }
    echo json_encode(['ok'=>true,'teacher'=>$row]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['ok'=>false,'error'=>$e->getMessage()]);
}
