<?php
$db = new PDO('sqlite:'.__DIR__.'/../data/appointments.sqlite');
$stmt = $db->prepare('SELECT id, name, email, avatar FROM users WHERE id = ?');
$stmt->execute([13]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);
header('Content-Type: application/json');
echo json_encode($row);
