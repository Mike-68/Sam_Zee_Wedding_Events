<?php
declare(strict_types=1);

define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_PORT', (int)(getenv('DB_PORT') ?: 3306));
define('DB_NAME', getenv('DB_NAME') ?: 'sam_zee_events');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('SITE_NAME', 'Sam Zee Wedding & Events');
define('SITE_URL', rtrim(getenv('SAM_ZEE_SITE_URL') ?: 'http://localhost/sam_zee_wedding_events', '/'));
define('MAIL_FROM_ADDRESS', getenv('SAM_ZEE_MAIL_FROM') ?: '');

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ];
        $sslCa = trim((string)(getenv('DB_SSL_CA') ?: ''));
        if ($sslCa !== '') {
            if (str_contains($sslCa, '-----BEGIN')) {
                $sslCaPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sam_zee_db_ca.pem';
                if (file_put_contents($sslCaPath, $sslCa) === false) {
                    throw new RuntimeException('The database CA certificate could not be written.');
                }
                $sslCa = $sslCaPath;
            }
            $options[PDO::MYSQL_ATTR_SSL_CA] = $sslCa;
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
        }
        $pdo = new PDO(
            'mysql:host='.DB_HOST.';port='.DB_PORT.';dbname='.DB_NAME.';charset=utf8mb4',
            DB_USER,
            DB_PASS,
            $options
        );
    }
    return $pdo;
}

final class DatabaseSessionHandler implements SessionHandlerInterface {
    public function open(string $path, string $name): bool { return true; }
    public function close(): bool { return true; }
    public function read(string $id): string|false {
        $statement = db()->prepare('SELECT session_data FROM app_sessions WHERE session_id=?');
        $statement->execute([$id]);
        $data = $statement->fetchColumn();
        return $data === false ? '' : (string)$data;
    }
    public function write(string $id, string $data): bool {
        $statement = db()->prepare(
            'INSERT INTO app_sessions (session_id, session_data, last_activity)
             VALUES (?, ?, CURRENT_TIMESTAMP)
             ON DUPLICATE KEY UPDATE session_data=VALUES(session_data), last_activity=CURRENT_TIMESTAMP'
        );
        return $statement->execute([$id, $data]);
    }
    public function destroy(string $id): bool {
        $statement = db()->prepare('DELETE FROM app_sessions WHERE session_id=?');
        return $statement->execute([$id]);
    }
    public function gc(int $maxLifetime): int|false {
        $statement = db()->prepare('DELETE FROM app_sessions WHERE last_activity < DATE_SUB(NOW(), INTERVAL ? SECOND)');
        $statement->execute([$maxLifetime]);
        return $statement->rowCount();
    }
}

if (PHP_SAPI !== 'cli') {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    ini_set('session.cookie_secure', (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? '1' : '0');
    session_name('sam_zee_session');
    session_set_save_handler(new DatabaseSessionHandler(), true);
    session_start();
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

function blob_storage_enabled(): bool {
    return strtolower((string)(getenv('SAM_ZEE_STORAGE') ?: 'local')) === 'blob';
}

function blob_node_binary(): string {
    return trim((string)(getenv('SAM_ZEE_NODE_BINARY') ?: (PHP_OS_FAMILY === 'Windows' ? 'node' : '/usr/local/bin/node')));
}

function blob_store_file(string $pathname, string $filePath, string $mimeType): string {
    $process = @proc_open(
        [blob_node_binary(), __DIR__ . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'blob.js', 'put', $pathname, $filePath, $mimeType],
        [0 => ['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $pipes,
        __DIR__,
        null,
        ['bypass_shell' => true]
    );
    if (!is_resource($process)) {
        throw new RuntimeException('Vercel Blob storage is unavailable.');
    }

    $stdout = stream_get_contents($pipes[1]);
    $stderr = trim((string)stream_get_contents($pipes[2]));
    fclose($pipes[1]);
    fclose($pipes[2]);
    $exitCode = proc_close($process);
    if ($exitCode !== 0) {
        throw new RuntimeException('The media could not be uploaded to Vercel Blob.' . ($stderr !== '' ? ' ' . $stderr : ''));
    }

    $result = json_decode((string)$stdout, true);
    $url = is_array($result) ? (string)($result['url'] ?? '') : '';
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        throw new RuntimeException('Vercel Blob returned an invalid media URL.');
    }
    return $url;
}

function blob_delete_file(string $url): void {
    $process = @proc_open(
        [blob_node_binary(), __DIR__ . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'blob.js', 'delete', $url],
        [0 => ['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $pipes,
        __DIR__,
        null,
        ['bypass_shell' => true]
    );
    if (!is_resource($process)) {
        throw new RuntimeException('Vercel Blob storage is unavailable.');
    }

    stream_get_contents($pipes[1]);
    $stderr = trim((string)stream_get_contents($pipes[2]));
    fclose($pipes[1]);
    fclose($pipes[2]);
    if (proc_close($process) !== 0) {
        throw new RuntimeException('The media could not be deleted from Vercel Blob.' . ($stderr !== '' ? ' ' . $stderr : ''));
    }
}

function media_url(?string $path, string $prefix = ''): string {
    $path = (string)$path;
    if ($path === '') {
        return '';
    }
    if (preg_match('#^(?:https?:)?//#i', $path)) {
        return $path;
    }
    return $prefix . ltrim($path, '/');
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
