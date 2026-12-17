<?php
declare(strict_types=1);

ini_set('display_errors', '0');

const SESSION_NAME = 'PHONESHOPSESSID';
const ALLOWED_ORIGINS = [
    'http://localhost:8100',  // ionic serve
    'http://localhost',       // Capacitor Android (http scheme)
    'https://localhost',      // Capacitor Android (default)
    'capacitor://localhost',  // Capacitor iOS
];

function respond(int $status, bool $success, string $message, ?array $data = null): void
{
    http_response_code($status);
    echo json_encode(['success' => $success, 'message' => $message, 'data' => $data]);
    exit;
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Vary: Origin');

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin !== '') {
    if (!in_array($origin, ALLOWED_ORIGINS, true)) {
        respond(403, false, 'Origin not allowed.');
    }
    header("Access-Control-Allow-Origin: $origin");
    header('Access-Control-Allow-Credentials: true');
    header('Access-Control-Allow-Methods: POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method === 'OPTIONS') {
    http_response_code(204);
    exit;
}
if ($method !== 'POST') {
    header('Allow: POST, OPTIONS');
    respond(405, false, 'Method not allowed. Use POST.');
}

$isHttps = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
    || strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
$cookie = [
    'path'     => '/',
    'secure'   => $isHttps,
    'httponly' => true,
    'samesite' => $isHttps ? 'None' : 'Lax',
];

// No cookie means there is nothing to destroy (and no reason to create a session)
if (!isset($_COOKIE[SESSION_NAME])) {
    respond(200, true, 'No active session.');
}

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_name(SESSION_NAME);
session_set_cookie_params(['lifetime' => 0] + $cookie);

if (!session_start()) {
    respond(500, false, 'Could not access session. Please try again.');
}

$wasLoggedIn = ($_SESSION['logged_in'] ?? false) === true;
$_SESSION = [];
if (!session_destroy()) {
    respond(500, false, 'Could not log out. Please try again.');
}
setcookie(SESSION_NAME, '', ['expires' => time() - 3600] + $cookie);

respond(200, true, $wasLoggedIn ? 'Logout successful.' : 'No active session.');