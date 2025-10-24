<?php
// api/register.php
header('Content-Type: application/json');
require_once __DIR__ . '/db.php';

$data = $_POST; // form submit from frontend

if (empty($data['userType']) || empty($data['name']) || empty($data['email']) || empty($data['department']) || empty($_POST['password'])) {
    echo json_encode(['ok' => false, 'error' => 'Missing required fields (userType,name,email,department,password).']);
    exit;
}

// capture designation for teachers (optional for students)
$designation = isset($data['designation']) ? trim($data['designation']) : null;

$userType = $data['userType'];
$name = trim($data['name']);
$email = trim($data['email']);
$department = trim($data['department']);
$password = $_POST['password'];
$session = isset($data['session']) ? trim($data['session']) : null;
$studentId = isset($data['studentId']) ? trim($data['studentId']) : null;
$university = isset($data['university']) ? trim($data['university']) : null;

$hash = password_hash($password, PASSWORD_BCRYPT);

// handle avatar upload (required for students, optional for teachers)
$avatarFilename = null;
$maxBytes = 2 * 1024 * 1024; // 2MB
$allowedTypes = ['image/jpeg','image/png','image/gif'];
if (!empty($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
    if ($_FILES['avatar']['size'] > $maxBytes) {
        echo json_encode(['ok' => false, 'error' => 'Avatar too large (max 2MB)']);
        exit;
    }
    $info = getimagesize($_FILES['avatar']['tmp_name']);
    if ($info === false || !in_array($info['mime'], $allowedTypes)) {
        echo json_encode(['ok' => false, 'error' => 'Invalid image type. Use JPG, PNG or GIF.']);
        exit;
    }
    $uploaddir = __DIR__ . '/../data/avatars';
    if (!is_dir($uploaddir)) mkdir($uploaddir, 0755, true);
    $ext = image_type_to_extension($info[2], false);
    $avatarFilename = uniqid('av_') . '.' . $ext;
    $dest = $uploaddir . '/' . $avatarFilename;
    if (!move_uploaded_file($_FILES['avatar']['tmp_name'], $dest)) {
        echo json_encode(['ok' => false, 'error' => 'Failed to save avatar']);
        exit;
    }
    // create thumbnail/resize to max 400x400 if GD is available; otherwise keep uploaded file as-is
    if (function_exists('imagecreatetruecolor')) {
        $maxDim = 400;
        list($w,$h) = [$info[0], $info[1]];
        $ratio = min($maxDim/$w, $maxDim/$h, 1);
        $tw = (int)($w * $ratio);
        $th = (int)($h * $ratio);
        $dst = imagecreatetruecolor($tw, $th);
        switch ($info['mime']) {
            case 'image/jpeg': $src = imagecreatefromjpeg($dest); break;
            case 'image/png': $src = imagecreatefrompng($dest); break;
            case 'image/gif': $src = imagecreatefromgif($dest); break;
            default: $src = null; break;
        }
        if ($src) {
            // preserve PNG transparency
            if ($info['mime'] === 'image/png' || $info['mime'] === 'image/gif') {
                imagecolortransparent($dst, imagecolorallocatealpha($dst, 0, 0, 0, 127));
                imagealphablending($dst, false);
                imagesavealpha($dst, true);
            }
            imagecopyresampled($dst, $src, 0,0,0,0, $tw, $th, $w, $h);
            switch ($info['mime']) {
                case 'image/jpeg': imagejpeg($dst, $dest, 85); break;
                case 'image/png': imagepng($dst, $dest); break;
                case 'image/gif': imagegif($dst, $dest); break;
            }
            imagedestroy($src); imagedestroy($dst);
        }
    }
} else {
    // if user is a student, avatar is required
    if ($userType === 'student') {
        echo json_encode(['ok' => false, 'error' => 'Avatar image is required for students']);
        exit;
    }
}

try {
    // detect if 'designation' column exists in users table (for older DBs)
    $cols = $pdo->query("PRAGMA table_info('users')")->fetchAll(PDO::FETCH_ASSOC);
    $hasDesignation = false;
    foreach ($cols as $c) { if (isset($c['name']) && $c['name'] === 'designation') { $hasDesignation = true; break; } }

    if ($userType === 'teacher' && $hasDesignation) {
        $stmt = $pdo->prepare("INSERT INTO users (name,email,password,user_type,department,designation,session,student_id,university,avatar) VALUES (?,?,?,?,?,?,?,?,?,?)");
        $stmt->execute([$name, $email, $hash, $userType, $department, $designation, $session, $studentId, $university, $avatarFilename]);
    } else {
        // Fall back to inserting without designation column (older DBs)
        $stmt = $pdo->prepare("INSERT INTO users (name,email,password,user_type,department,session,student_id,university,avatar) VALUES (?,?,?,?,?,?,?,?,?)");
        $stmt->execute([$name, $email, $hash, $userType, $department, $session, $studentId, $university, $avatarFilename]);
    }
    echo json_encode(['ok' => true, 'message' => 'Registered']);
} catch (Exception $e) {
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
