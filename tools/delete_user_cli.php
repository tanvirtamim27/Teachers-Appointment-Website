<?php
// tools/delete_user_cli.php
// Usage: php delete_user_cli.php <user_id>
// Runs locally and deletes the user and cascades appointments. Use with caution.

if ($argc < 2) {
    echo "Usage: php delete_user_cli.php <user_id>\n";
    exit(1);
}

$id = (int)$argv[1];
if ($id <= 0) {
    echo "Invalid user id\n"; exit(1);
}

$dbFile = __DIR__ . '/../data/appointments.sqlite';
if (!file_exists($dbFile)) { echo "Database file not found: $dbFile\n"; exit(1); }

$pdo = new PDO('sqlite:' . $dbFile);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('PRAGMA foreign_keys = ON;');

try {
    // show user info first
    $stmt = $pdo->prepare('SELECT id,name,email,user_type FROM users WHERE id = ?');
    $stmt->execute([$id]);
    $u = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$u) { echo "User not found\n"; exit(1); }
    echo "About to delete user: {$u['id']} - {$u['name']} ({$u['user_type']}) - {$u['email']}\n";
    echo "This will also remove related appointments (ON DELETE CASCADE). Continue? (yes/no): ";
    $handle = fopen('php://stdin','r'); $line = trim(fgets($handle));
    if (strtolower($line) !== 'yes') { echo "Aborted\n"; exit(0); }
    $del = $pdo->prepare('DELETE FROM users WHERE id = ?'); $del->execute([$id]);
    echo "Deleted user and cascaded appointments.\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n"; exit(1);
}
