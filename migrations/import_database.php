<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$host = (string)(getenv('DB_HOST') ?: '');
$port = (int)(getenv('DB_PORT') ?: 3306);
$user = (string)(getenv('DB_USER') ?: '');
$password = (string)(getenv('DB_PASS') ?: '');
$sslCa = trim((string)(getenv('DB_SSL_CA') ?: ''));

if ($host === '' || $user === '') {
    fwrite(STDERR, "DB_HOST and DB_USER are required.\n");
    exit(1);
}

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::MYSQL_ATTR_MULTI_STATEMENTS => true,
];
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
    'mysql:host='.$host.';port='.$port.';charset=utf8mb4',
    $user,
    $password,
    $options
);
$pdo->exec(file_get_contents(__DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'database.sql'));

echo "Database schema imported successfully.\n";
