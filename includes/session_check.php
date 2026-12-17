<?php

declare(strict_types=1);

function shopRequireLogin(): void
{
    $auth = require __DIR__ . '/../config/auth.php';
    $name = $auth['session_name'];

    $loggedIn = false;
    if (isset($_COOKIE[$name]) && is_string($_COOKIE[$name])) {
        $https = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
            || strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_name($name);
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => $https,
            'httponly' => true,
            'samesite' => $https ? 'None' : 'Lax',
        ]);

        $loggedIn = session_start(['read_and_close' => true])
            && ($_SESSION['logged_in'] ?? false) === true;
    }

    if (!$loggedIn) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode(['success' => false, 'message' => 'Unauthorised. Please log in.', 'data' => null]);
        exit;
    }
}