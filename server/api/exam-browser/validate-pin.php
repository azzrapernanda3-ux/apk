<?php
/**
 * POST /api/exam-browser/validate-pin
 *
 * Body: { "pin": "123456", "device_id": "...", "student_name": "..." }
 *
 * Compares the submitted PIN to the bcrypt hash stored on the active
 * row in exam_browser_pins. Failed attempts are logged as
 * violation_type = 'pin_gagal'.
 */
declare(strict_types=1);
require __DIR__ . '/_common.php';

eb_method('POST');
eb_require_api_key();

$body  = eb_json_body();
$pin   = trim((string) ($body['pin'] ?? ''));
$devId = trim((string) ($body['device_id'] ?? ''));
$name  = trim((string) ($body['student_name'] ?? ''));

if ($pin === '' || !preg_match('/^\d{4,8}$/', $pin)) {
    eb_fail(400, 'bad_pin_format', 'PIN must be 4-8 digits');
}

try {
    $row = eb_db()
        ->query('SELECT pin_hash FROM exam_browser_pins
                  WHERE is_active = 1
                  ORDER BY id DESC LIMIT 1')
        ->fetch();

    if (!$row) {
        eb_fail(404, 'no_active_pin', 'no active PIN configured');
    }

    if (!password_verify($pin, (string) $row['pin_hash'])) {
        // Log failed attempt — but don't reveal the failure reason.
        $stmt = eb_db()->prepare(
            'INSERT INTO exam_browser_logs
               (occurred_at, device_id, student_name, violation_type,
                detail, ip_address)
             VALUES (NOW(), :dev, :name, "pin_gagal",
                     "wrong PIN at exit", :ip)'
        );
        $stmt->execute([
            ':dev'  => $devId !== '' ? $devId : 'unknown',
            ':name' => $name !== '' ? $name : null,
            ':ip'   => eb_client_ip(),
        ]);
        eb_fail(401, 'pin_invalid', 'PIN salah');
    }

    eb_ok(['valid' => true]);
} catch (Throwable $e) {
    error_log('[exam-browser] validate-pin: ' . $e->getMessage());
    eb_fail(500, 'server_error', 'failed to validate PIN');
}
