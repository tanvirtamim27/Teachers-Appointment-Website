<?php
// init_db.php
// Creates data directory and SQLite database with required schema and sample data.
header('Content-Type: application/json');

$dataDir = __DIR__ . '/data';
$dbFile = $dataDir . '/appointments.sqlite';

try {
    if (!is_dir($dataDir)) {
        if (!mkdir($dataDir, 0755, true)) {
            throw new Exception('Failed to create data directory');
        }
    }

    $pdo = new PDO('sqlite:' . $dbFile);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // enable foreign keys
    $pdo->exec('PRAGMA foreign_keys = ON;');

    // Create users table
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        email TEXT UNIQUE NOT NULL,
        password TEXT NOT NULL,
        user_type TEXT NOT NULL,
        department TEXT,
        designation TEXT,
        about_me TEXT,
        research_interest TEXT,
        experiences TEXT,
        education TEXT,
        publications TEXT,
        session TEXT,
        student_id TEXT,
        university TEXT,
        avatar TEXT
    );");

    // Migration: ensure users table has university and avatar columns for older DBs
    $userCols = $pdo->query("PRAGMA table_info('users')")->fetchAll(PDO::FETCH_ASSOC);
    $hasUniversity = false; $hasAvatar = false;
    foreach ($userCols as $c) {
        if (isset($c['name']) && $c['name'] === 'university') $hasUniversity = true;
        if (isset($c['name']) && $c['name'] === 'avatar') $hasAvatar = true;
    }
    if (!$hasUniversity) {
        $pdo->exec("ALTER TABLE users ADD COLUMN university TEXT;");
    }
    if (!$hasAvatar) {
        $pdo->exec("ALTER TABLE users ADD COLUMN avatar TEXT;");
    }
    // ensure designation column exists for older DBs
    // ensure designation and other profile columns exist for older DBs
    $existing = [];
    foreach ($userCols as $c) { if (isset($c['name'])) $existing[$c['name']] = true; }
    $addCols = ['designation','about_me','research_interest','experiences','education','publications'];
    foreach ($addCols as $col) {
        if (!isset($existing[$col])) {
            $pdo->exec("ALTER TABLE users ADD COLUMN $col TEXT;");
        }
    }

    // Create appointments table
    $pdo->exec("CREATE TABLE IF NOT EXISTS appointments (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        student_id INTEGER NOT NULL,
        teacher_id INTEGER NOT NULL,
        time TEXT NOT NULL,
        topic TEXT,
        status TEXT DEFAULT 'pending',
        feedback TEXT,
        FOREIGN KEY(student_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY(teacher_id) REFERENCES users(id) ON DELETE CASCADE
    );");

    // Migration: ensure feedback column exists for older DBs
    $cols = $pdo->query("PRAGMA table_info('appointments')")->fetchAll(PDO::FETCH_ASSOC);
    $hasFeedback = false;
    foreach ($cols as $c) { if (isset($c['name']) && $c['name'] === 'feedback') { $hasFeedback = true; break; } }
    if (!$hasFeedback) {
        // SQLite allows adding columns
        $pdo->exec("ALTER TABLE appointments ADD COLUMN feedback TEXT;");
    }

    // Insert a sample teacher if not exists
    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
    $stmt->execute(['teacher@example.com']);
    $exists = $stmt->fetchColumn();
    if (!$exists) {
        $hash = password_hash('password', PASSWORD_BCRYPT);
        $insert = $pdo->prepare('INSERT INTO users (name,email,password,user_type,department,designation) VALUES (?,?,?,?,?,?)');
        $insert->execute(['Prof. Smith','teacher@example.com',$hash,'teacher','Computer Science','Professor']);
    }
    // Insert a second sample teacher if not exists
    $stmt2 = $pdo->prepare('SELECT id FROM users WHERE email = ?');
    $stmt2->execute(['teacher2@example.com']);
    $exists2 = $stmt2->fetchColumn();
    if (!$exists2) {
        $hash2 = password_hash('password', PASSWORD_BCRYPT);
        $insert2 = $pdo->prepare('INSERT INTO users (name,email,password,user_type,department,designation) VALUES (?,?,?,?,?,?)');
        $insert2->execute(['Ms. Akter','teacher2@example.com',$hash2,'teacher','Electrical Engineering','Assistant Professor']);
    }

    echo json_encode(['ok' => true, 'message' => 'Database ready', 'path' => $dbFile]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
