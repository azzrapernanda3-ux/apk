<?php
/**
 * POST /api/exam-browser/generate-pin
 *
 * Body: { "generated_by": "manager_username", "length": 6, "ttl_hours": 24 }
 *
 * Generates a fresh exit PIN, stores a bcrypt hash in
 * exam_browser_pins, deactivates the previous PIN, and returns the
 * cleartext PIN ONCE so the manager can write it down. The plaintext
 * is never re-readable after this call.
 */
declare(strict_types=1);
require __DIR__ . '/_common.php';

eb_method('POST');
eb_require_api_key();

$body  = eb_json_body();
$len   = max(4, min(8, (int) ($body['length']    ?? 6)));
$ttl   = max(0, (int)        ($body['ttl_hours'] ?? 0)); // 0 = no expiry
$by    = trim((string)       ($body['generated_by'] ?? ''));

try {
    // 1) generate a numeric PIN with crypto-grade randomness
    $pin = '';
    for ($i = 0; $i < $len; $i++) {
        $pin .= random_int(0, 9);
    }
    $hash   = password_hash($pin, PASSWORD_BCRYPT);
    $masked = substr($pin, 0, 2) . str_repeat('*', $len - 2);

    $pdo = eb_db();
    $pdo->beginTransaction();
    $pdo->exec('UPDATE exam_browser_pins SET is_active = 0 WHERE is_active = 1');

    $stmt = $pdo->prepare(
        'INSERT INTO exam_browser_pins
            (pin_hash, pin_masked, is_active, generated_by, expires_at)
         VALUES (:h, :m, 1, :by, :exp)'
    );
    $stmt->execute([
        ':h'   => $hash,
        ':m'   => $masked,
        ':by'  => $by !== '' ? $by : null,
        ':exp' => $ttl > 0 ? date('Y-m-d H:i:s', time() + $ttl * 3600) : null,
    ]);
    $pdo->commit();

    eb_ok([
        'pin'        => $pin,         // shown once
        'pin_masked' => $masked,
        'expires_at' => $ttl > 0 ? gmdate('c', time() + $ttl * 3600) : null,
    ]);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[exam-browser] generate-pin: ' . $e->getMessage());
    eb_fail(500, 'server_error', 'failed to generate PIN');
}
