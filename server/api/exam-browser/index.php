<?php
/**
 * Optional router: lets you expose /api/exam-browser as a single
 * entry point and dispatch on the trailing path. If you'd rather call
 * each endpoint directly (config.php, validate-pin.php, ...) you don't
 * need this file.
 */
declare(strict_types=1);

$path = $_SERVER['PATH_INFO'] ?? '';
$path = trim((string) $path, '/');

$routes = [
    'config'         => 'config.php',
    'validate-pin'   => 'validate-pin.php',
    'log-violation'  => 'log-violation.php',
    'update-status'  => 'update-status.php',
    'generate-pin'   => 'generate-pin.php',
];

if (!isset($routes[$path])) {
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(404);
    echo json_encode(['ok' => false, 'error' => 'not_found']);
    exit;
}

require __DIR__ . '/' . $routes[$path];
