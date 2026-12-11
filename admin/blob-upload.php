<?php
require '../config.php';
require_admin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed.']);
    exit;
}

$requestBody = json_decode((string)file_get_contents('php://input'), true);
if (!is_array($requestBody)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid upload request.']);
    exit;
}

$process = @proc_open(
    [blob_node_binary(), __DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'blob.js', 'handle-upload'],
    [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
    $pipes,
    dirname(__DIR__),
    null,
    ['bypass_shell' => true]
);
if (!is_resource($process)) {
    http_response_code(500);
    echo json_encode(['error' => 'Blob upload service is unavailable.']);
    exit;
}

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$payload = [
    'url' => $scheme . '://' . $host . '/admin/blob-upload.php',
    'headers' => ['content-type' => 'application/json'],
    'body' => $requestBody,
];
fwrite($pipes[0], json_encode($payload, JSON_THROW_ON_ERROR));
fclose($pipes[0]);
$stdout = stream_get_contents($pipes[1]);
$stderr = trim((string)stream_get_contents($pipes[2]));
fclose($pipes[1]);
fclose($pipes[2]);
$exitCode = proc_close($process);

if ($exitCode !== 0) {
    error_log('Vercel Blob client upload authorization failed: ' . ($stderr !== '' ? $stderr : 'Unknown error'));
    http_response_code(400);
    echo json_encode(['error' => $stderr !== '' ? $stderr : 'Blob upload authorization failed.']);
    exit;
}

echo $stdout;
