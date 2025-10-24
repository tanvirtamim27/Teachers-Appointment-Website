<?php
// Simple curl-based upload test. Adjust $file and $email/pw as needed.
$email = 'ps_smoke_7105@example.com';
$pw = 'password';
$file = __DIR__ . '/../data/avatars/av_68f2580cd2440.jpeg';
$login = curl_init('http://localhost/Web%20Programming/api/login.php');
curl_setopt($login, CURLOPT_POST, 1);
curl_setopt($login, CURLOPT_POSTFIELDS, ['email'=>$email, 'password'=>$pw]);
curl_setopt($login, CURLOPT_RETURNTRANSFER, 1);
curl_setopt($login, CURLOPT_COOKIEJAR, __DIR__.'/cookie.txt');
curl_setopt($login, CURLOPT_COOKIEFILE, __DIR__.'/cookie.txt');
$res = curl_exec($login); curl_close($login);
$j = json_decode($res,true);
if (!$j || empty($j['ok'])) { echo "Login failed: $res\n"; exit; }
$token = $j['csrf_token'] ?? '';

$ch = curl_init('http://localhost/Web%20Programming/api/update_profile.php');
$filec = new CURLFile($file);
$post = ['avatar'=>$filec];
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, $post);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['X-CSRF-Token: ' . $token]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
curl_setopt($ch, CURLOPT_COOKIEJAR, __DIR__.'/cookie.txt');
curl_setopt($ch, CURLOPT_COOKIEFILE, __DIR__.'/cookie.txt');
$out = curl_exec($ch);
$err = curl_error($ch);
curl_close($ch);
if ($err) echo "Curl error: $err\n";
else echo $out . "\n";
