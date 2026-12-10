<?php
declare(strict_types=1);
session_start();

define('DB_HOST', 'localhost');
define('DB_NAME', 'sam_zee_events');
define('DB_USER', 'root');
define('DB_PASS', '');
define('SITE_NAME', 'Sam Zee Wedding & Events');
define('SITE_URL', rtrim(getenv('SAM_ZEE_SITE_URL') ?: 'http://localhost/sam_zee_wedding_events', '/'));
define('MAIL_FROM_ADDRESS', getenv('SAM_ZEE_MAIL_FROM') ?: '');

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4', DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
    return $pdo;
}
function e($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function is_admin(): bool { return !empty($_SESSION['admin_id']); }
function require_admin(): void { if (!is_admin()) { header('Location: login.php'); exit; } }
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function verify_csrf(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(403); exit('Invalid request token. Please go back and try again.');
    }
}
function setting(string $key, string $fallback=''): string {
    try { $q=db()->prepare('SELECT setting_value FROM settings WHERE setting_key=?'); $q->execute([$key]); return (string)($q->fetchColumn() ?: $fallback); }
    catch (Throwable $t) { return $fallback; }
}

function track_website_visit(): void {
    $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
    $public_pages = ['index.php', 'about.php', 'dj-services.php', 'event-services.php', 'portfolio.php', 'booking.php', 'contact.php'];

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET'
        || !in_array(basename($script), $public_pages, true)
        || strtolower(basename(dirname($script))) === 'admin'
        || !empty($_SESSION['website_visit_counted'])) {
        return;
    }

    $_SESSION['website_visit_counted'] = true;

    try {
        $q = db()->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('website_visits', '1') ON DUPLICATE KEY UPDATE setting_value = CAST(setting_value AS UNSIGNED) + 1");
        $q->execute();
    } catch (PDOException $error) {
        error_log('Unable to record website visit: ' . $error->getMessage());
    }
}

track_website_visit();
