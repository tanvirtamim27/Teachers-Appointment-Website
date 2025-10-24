<?php
// test registering with avatar upload
$post = [
  'userType' => 'teacher',
  'name' => 'Upload Test Teacher',
  'email' => 'upload_test_teacher@example.com',
  'department' => 'Testing',
  'password' => 'password',
  'university' => 'Test Uni'
];
$file = __DIR__ . '/../data/avatars/av_68f2580cd2440.jpeg';
if (!is_file($file)) { echo "file missing: $file\n"; exit; }
$ch = curl_init('http://localhost/Web%20Programming/api/register.php');
$cfile = new CURLFile($file);
$post['avatar'] = $cfile;
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, $post);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
$out = curl_exec($ch);
$err = curl_error($ch);
curl_close($ch);
if ($err) echo "Curl error: $err\n";
else echo $out . "\n";
