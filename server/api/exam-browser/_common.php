<?php
/**
 * Exam Browser API — shared bootstrap.
 *
 * Drop the api/exam-browser/ folder anywhere served by PHP, e.g.
 *   /var/www/cbt.masalwashliyahstabat.sch.id/api/exam-browser/
 * and point a rewrite at index.php, or expose each endpoint directly.
 *
 * Configure DB credentials via environment variables or by editing
 * config.local.php (see config.example.php).
 */

declare(strict_types=1);

// ---------------------------------------------------------------------------
// Common HTTP setup
// ---------------------------------------------------------------------------
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('X-Content-Type-Options: nosniff');

// The Android client is the only authorized caller, but we still emit CORS
// headers in case the manager UI ever calls these endpoints over fetch().
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Api-Key, X-Device-Id');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// ---------------------------------------------------------------------------
// Config loader
// ---------------------------------------------------------------------------
function eb_config(): array
{
    static $cfg = null;
    if ($cfg !== null) {
        return $cfg;
    }

    $localFile = __DIR__ . '/config.local.php';
    $exampleFile = __DIR__ . '/config.example.php';
    if (is_file($localFile)) {
        /** @var array $cfg */
        $cfg = require $localFile;
    } elseif (is_file($exampleFile)) {
        /** @var array $cfg */
        $cfg = require $exampleFile;
    } else {
        $cfg = [];
    }

    // Allow environment overrides — handy on PaaS / CI.
    $env = [
        'db_host'   => getenv('EB_DB_HOST'),
        'db_port'   => getenv('EB_DB_PORT'),
        'db_name'   => getenv('EB_DB_NAME'),
        'db_user'   => getenv('EB_DB_USER'),
        'db_pass'   => getenv('EB_DB_PASS'),
        'api_key'   => getenv('EB_API_KEY'),
    ];
    foreach ($env as $k => $v) {
        if ($v !== false && $v !== '') {
            $cfg[$k] = $v;
        }
    }

    return $cfg;
}

// ---------------------------------------------------------------------------
// PDO factory
// ---------------------------------------------------------------------------
function eb_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $cfg = eb_config();
    $host = $cfg['db_host'] ?? '127.0.0.1';
    $port = (string) ($cfg['db_port'] ?? '3306');
    $name = $cfg['db_name'] ?? '';
    $user = $cfg['db_user'] ?? '';
    $pass = $cfg['db_pass'] ?? '';

    $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    return $pdo;
}

// ---------------------------------------------------------------------------
// JSON helpers
// ---------------------------------------------------------------------------
function eb_json_body(): array
{
    $raw = file_get_contents('php://input') ?: '';
    if ($raw === '') {
        return [];
    }
    try {
        $decoded = json_decode($raw, true, 32, JSON_THROW_ON_ERROR);
    } catch (JsonException $e) {
        eb_fail(400, 'invalid_json', $e->getMessage());
        return []; // unreachable; eb_fail exits.
    }
    return is_array($decoded) ? $decoded : [];
}

function eb_ok(array $data = [], int $status = 200): void
{
    http_response_code($status);
    echo json_encode(
        ['ok' => true] + $data,
        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
    );
    exit;
}

function eb_fail(int $status, string $code, string $message = ''): void
{
    http_response_code($status);
    echo json_encode([
        'ok'      => false,
        'error'   => $code,
        'message' => $message,
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

// ---------------------------------------------------------------------------
// Auth: shared secret API key (sent in X-Api-Key)
// ---------------------------------------------------------------------------
function eb_require_api_key(): void
{
    $expected = eb_config()['api_key'] ?? '';
    if ($expected === '') {
        // No key configured — treat as open in dev, but warn loudly.
        error_log('[exam-browser] WARNING: api_key is empty; endpoints are unauthenticated.');
        return;
    }
    $got = $_SERVER['HTTP_X_API_KEY'] ?? '';
    if (!hash_equals($expected, $got)) {
        eb_fail(401, 'unauthorized', 'invalid api key');
    }
}

function eb_method(string $expected): void
{
    if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') !== strtoupper($expected)) {
        eb_fail(405, 'method_not_allowed', 'expected ' . $expected);
    }
}

function eb_client_ip(): string
{
    foreach (['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'] as $h) {
        $v = $_SERVER[$h] ?? '';
        if ($v !== '') {
            return explode(',', $v)[0];
        }
    }
    return '';
}

// ---------------------------------------------------------------------------
// Domain whitelist accessor
// ---------------------------------------------------------------------------
function eb_allowed_domains(): array
{
    $rows = eb_db()
        ->query('SELECT domain FROM exam_browser_allowed_domains WHERE is_active = 1')
        ->fetchAll();
    return array_map(static fn($r) => (string) $r['domain'], $rows);
}
