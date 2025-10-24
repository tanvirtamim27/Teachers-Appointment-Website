<?php
// api/update_profile.php
header('Content-Type: application/json');
require_once __DIR__ . '/db.php';
session_start();

if (empty($_SESSION['user_id'])) {
  http_response_code(401);
  echo json_encode(['ok'=>false,'error'=>'Not authenticated']);
  exit;
}
$userId = $_SESSION['user_id'];

// Validate CSRF token sent in header (X-CSRF-Token)
$headers = [];
if (function_exists('getallheaders')) {
  $headers = getallheaders();
} else {
  // Fallback for environments without getallheaders()
  foreach ($_SERVER as $key => $value) {
    if (strpos($key, 'HTTP_') === 0) {
      $h = str_replace(' ', '-', ucwords(str_replace('_', ' ', strtolower(substr($key,5)))));
      $headers[$h] = $value;
    }
  }
}
// Accept CSRF token either via header or as a POST field for better compatibility with some clients
$csrf = $headers['X-CSRF-Token'] ?? $headers['x-csrf-token'] ?? null;
if (empty($csrf) && isset($_POST['csrf_token'])) $csrf = $_POST['csrf_token'];
if (empty($csrf) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf)) {
  http_response_code(403);
  echo json_encode(['ok'=>false,'error'=>'Invalid CSRF token (expected header X-CSRF-Token or form field csrf_token)']);
  exit;
}

// fetch existing avatar so we can remove it later if replaced
$stmtOld = $pdo->prepare('SELECT avatar FROM users WHERE id = ?');
$stmtOld->execute([$userId]);
$oldAvatar = $stmtOld->fetchColumn();

try {
  $pdo->beginTransaction();

  // Do not allow changing email via this endpoint
  $department = isset($_POST['department']) ? trim($_POST['department']) : null;
  $university = isset($_POST['university']) ? trim($_POST['university']) : null;
  $designation = isset($_POST['designation']) ? trim($_POST['designation']) : null;
  $about_me = isset($_POST['about_me']) ? trim($_POST['about_me']) : null;
  $research_interest = isset($_POST['research_interest']) ? trim($_POST['research_interest']) : null;
  $experiences = isset($_POST['experiences']) ? trim($_POST['experiences']) : null;
  $education = isset($_POST['education']) ? trim($_POST['education']) : null;
  $publications = isset($_POST['publications']) ? trim($_POST['publications']) : null;

  $avatarFilename = null;
  $maxBytes = 2 * 1024 * 1024; // 2MB
  $allowedTypes = ['image/jpeg','image/png','image/gif'];
  if (!empty($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
    if ($_FILES['avatar']['size'] > $maxBytes) throw new Exception('Avatar too large (max 2MB)');
    $info = getimagesize($_FILES['avatar']['tmp_name']);
    if ($info === false || !in_array($info['mime'], $allowedTypes)) throw new Exception('Invalid image type');
    $uploaddir = __DIR__ . '/../data/avatars';
    if (!is_dir($uploaddir)) mkdir($uploaddir, 0755, true);
    $ext = image_type_to_extension($info[2], false);
    $avatarFilename = uniqid('av_') . '.' . $ext;
    $dest = $uploaddir . '/' . $avatarFilename;
    if (!move_uploaded_file($_FILES['avatar']['tmp_name'], $dest)) throw new Exception('Failed to save avatar');
    // create thumbnail if GD is available; otherwise keep file as-is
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
  }

  // Build update query dynamically
  $fields = [];
  $params = [];
  if ($department !== null) { $fields[] = 'department = ?'; $params[] = $department; }
  if ($university !== null) { $fields[] = 'university = ?'; $params[] = $university; }
  if ($avatarFilename !== null) { $fields[] = 'avatar = ?'; $params[] = $avatarFilename; }
  // optional teacher profile fields
  if ($designation !== null) { $fields[] = 'designation = ?'; $params[] = $designation; }
  if ($about_me !== null) { $fields[] = 'about_me = ?'; $params[] = $about_me; }
  if ($research_interest !== null) { $fields[] = 'research_interest = ?'; $params[] = $research_interest; }
  if ($experiences !== null) { $fields[] = 'experiences = ?'; $params[] = $experiences; }
  if ($education !== null) { $fields[] = 'education = ?'; $params[] = $education; }
  if ($publications !== null) { $fields[] = 'publications = ?'; $params[] = $publications; }

  if (count($fields) > 0) {
    $params[] = $userId;
    $sql = 'UPDATE users SET ' . implode(', ', $fields) . ' WHERE id = ?';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
  }

  // return updated user
  $stmt = $pdo->prepare('SELECT id,name,email,user_type,department,university,avatar FROM users WHERE id = ?');
  $stmt->execute([$userId]);
  $user = $stmt->fetch(PDO::FETCH_ASSOC);

  $pdo->commit();

  // if a new avatar was uploaded and there was a previous avatar, remove the old file
  if ($avatarFilename !== null && !empty($oldAvatar) && $oldAvatar !== $avatarFilename) {
    $oldPath = __DIR__ . '/../data/avatars/' . $oldAvatar;
    if (is_file($oldPath)) {
      @unlink($oldPath);
    }
  }

  echo json_encode(['ok'=>true,'user'=>$user]);
} catch (Exception $e) {
  $pdo->rollBack();
  http_response_code(500);
  echo json_encode(['ok'=>false,'error'=>$e->getMessage()]);
}
