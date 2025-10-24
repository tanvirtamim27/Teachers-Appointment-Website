<?php
// tools/smoke_test.php
// Quick CLI smoke test: register a teacher, login, update profile, and fetch current_user
chdir(__DIR__ . '/..'); // project root
session_start();

function runInclude($path) {
    ob_start();
    try {
        include $path;
    } catch (Throwable $e) {
        echo "THROW: " . $e->getMessage() . "\n";
    }
    $out = ob_get_clean();
    return $out;
}

$email = 'smoke_teacher_' . rand(1000,9999) . '@example.com';
echo "Using email: $email\n";

// Register (teacher)
$_POST = [
    'userType' => 'teacher',
    'name' => 'Smoke Test Teacher',
    'email' => $email,
    'password' => 'password',
    'department' => 'Testing',
    'designation' => 'Assistant Professor',
    'university' => 'Smoke University'
];
$_FILES = [];
$out = runInclude(__DIR__ . '/../api/register.php');
echo "REGISTER RESPONSE: \n" . $out . "\n";

// Login
$_POST = [ 'email' => $email, 'password' => 'password' ];
$out = runInclude(__DIR__ . '/../api/login.php');
echo "LOGIN RESPONSE: \n" . $out . "\n";

// Parse returned CSRF from session if set
$csrf = $_SESSION['csrf_token'] ?? null;
echo "SESSION CSRF: " . ($csrf ?: 'NULL') . "\n";

// Update profile (change department, about_me)
$_SERVER['HTTP_X_CSRF_TOKEN'] = $csrf;
$_POST = [ 'department' => 'QA Dept', 'university' => 'Updated University', 'about_me' => 'This is a test about me.' ];
$_FILES = [];
$out = runInclude(__DIR__ . '/../api/update_profile.php');
echo "UPDATE_PROFILE RESPONSE: \n" . $out . "\n";

// Fetch current_user
$_POST = [];
$out = runInclude(__DIR__ . '/../api/current_user.php');
echo "CURRENT_USER RESPONSE: \n" . $out . "\n";

echo "SMOKE TEST DONE\n";
