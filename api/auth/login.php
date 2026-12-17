<?php
declare(strict_types=1);

ini_set('display_errors', '0');

// Demo credentials: admin / PhoneShop@123
const DEMO_USERNAME = 'admin';
const DEMO_PASSWORD_HASH = '$2y$10$tKjHEZO52CbwGQ/piah8LepDpxOlaiBlKvA0W.1AUmqr5C.a4XaVi';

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

// CORS: only allow known app origins, with cookies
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

$contentType = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
if ($contentType !== 'application/json') {
    respond(415, false, 'Content-Type must be application/json.');
}

$input = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($input)) {
    respond(400, false, 'Invalid JSON body.');
}

$username = $input['username'] ?? null;
$password = $input['password'] ?? null;
if (!is_string($username) || !is_string($password) || trim($username) === '' || $password === '') {
    respond(400, false, 'Username and password are required.');
}
$username = trim($username);

// Evaluate both checks so the response doesn't reveal which one failed
$usernameOk = hash_equals(DEMO_USERNAME, $username);
$passwordOk = password_verify($password, DEMO_PASSWORD_HASH);
if (!$usernameOk || !$passwordOk) {
    respond(401, false, 'Invalid username or password.');
}

$isHttps = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
    || strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_name(SESSION_NAME);
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => $isHttps,
    'httponly' => true,
    'samesite' => $isHttps ? 'None' : 'Lax', // None + Secure is needed for the APK
]);

if (!session_start() || !session_regenerate_id(true)) {
    respond(500, false, 'Could not start session. Please try again.');
}

$_SESSION = [
    'logged_in' => true,
    'username'  => DEMO_USERNAME,
];
session_write_close();

respond(200, true, 'Login successful.', ['username' => DEMO_USERNAME]);