<?php
// tmp_test_post.php - helper for CLI testing
$_POST['email'] = 'teacher@example.com';
$_POST['password'] = 'password';
include __DIR__ . '/api/login.php';
