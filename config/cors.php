<?php

declare(strict_types=1);

function shopApplyCors(array $methods): void
{
    $allowedOrigins = [
        'http://localhost:8100',  // ionic serve
        'http://localhost',       // Capacitor Android (http scheme)
        'https://localhost',      // Capacitor Android (default)
        'capacitor://localhost',  // Capacitor iOS
    ];

    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    header('Vary: Origin');

    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin !== '') {
        if (!in_array($origin, $allowedOrigins, true)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Origin not allowed.', 'data' => null]);
            exit;
        }
        header("Access-Control-Allow-Origin: $origin");
        header('Access-Control-Allow-Credentials: true');
        header('Access-Control-Allow-Methods: ' . implode(', ', $methods) . ', OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type');
    }

    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if ($method === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
    if (!in_array($method, $methods, true)) {
        http_response_code(405);
        header('Allow: ' . implode(', ', $methods) . ', OPTIONS');
        echo json_encode([
            'success' => false,
            'message' => 'Method not allowed. Use ' . implode(' or ', $methods) . '.',
            'data'    => null,
        ]);
        exit;
    }
}