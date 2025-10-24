<?php
// test_db.php - quick DB check (CLI-friendly)
$dbFile = __DIR__ . '/data/appointments.sqlite';
if (!file_exists($dbFile)) {
    echo "DB not found: $dbFile\n";
    exit(1);
}
try {
    $pdo = new PDO('sqlite:' . $dbFile);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "Users:\n";
    $rows = $pdo->query('SELECT id,name,email,user_type,department FROM users')->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) {
        echo json_encode($r) . "\n";
    }

    echo "Appointments:\n";
    $rows = $pdo->query('SELECT * FROM appointments')->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) {
        echo json_encode($r) . "\n";
    }
} catch (Exception $e) {
    echo 'ERROR: ' . $e->getMessage() . "\n";
    exit(1);
}
