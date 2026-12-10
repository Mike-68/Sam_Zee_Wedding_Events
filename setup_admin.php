<?php
require 'config.php';

$setupToken = (string)(getenv('SAM_ZEE_SETUP_TOKEN') ?: '');
$providedToken = (string)($_GET['token'] ?? '');
if ($setupToken === '' || $providedToken === '' || !hash_equals($setupToken, $providedToken)) {
    http_response_code(404);
    exit;
}

$username = trim((string)(getenv('SAM_ZEE_ADMIN_USERNAME') ?: 'admin'));
$password = (string)(getenv('SAM_ZEE_ADMIN_PASSWORD') ?: '');
if ($username === '' || strlen($username) > 80 || strlen($password) < 12) {
    http_response_code(500);
    exit('Setup credentials are missing or invalid.');
}

try {
    if ((int)db()->query('SELECT COUNT(*) FROM admins')->fetchColumn() > 0) {
        exit('An administrator already exists.');
    }
    $q = db()->prepare('INSERT INTO admins(username,password_hash) VALUES(?,?)');
    $q->execute([$username, password_hash($password, PASSWORD_DEFAULT)]);
    echo 'Administrator created. Remove SAM_ZEE_SETUP_TOKEN and SAM_ZEE_ADMIN_PASSWORD after setup.';
} catch (Throwable $e) {
    error_log('Administrator setup failed: ' . $e->getMessage());
    http_response_code(500);
    exit('Administrator setup failed.');
}
