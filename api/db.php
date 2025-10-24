<?php
// api/db.php
// Simple PDO SQLite connection helper
$dbFile = __DIR__ . '/../data/appointments.sqlite';
try {
    $pdo = new PDO('sqlite:' . $dbFile);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // foreign keys on
    $pdo->exec('PRAGMA foreign_keys = ON;');
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
    exit;
}
