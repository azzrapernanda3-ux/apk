<?php
/**
 * POST /api/exam-browser/log-violation
 *
 * Body: {
 *   "occurred_at":    "2026-05-29T13:59:00Z",   // ISO-8601, optional
 *   "device_id":      "abcd1234",
 *   "student_name":   "Budi",                    // optional
 *   "student_id":     "20240001",                // optional
 *   "violation_type": "pindah_aplikasi",         // see enum in schema.sql
 *   "detail":         "free text",               // optional
 *   "app_version":    "1.0.0"                    // optional
 * }
 */
declare(strict_types=1);
require __DIR__ . '/_common.php';

eb_method('POST');
eb_require_api_key();

$body = eb_json_body();

$devId  = trim((string) ($body['device_id'] ?? ''));
$type   = trim((string) ($body['violation_type'] ?? ''));
$allowed = [
    'keluar_aplikasi', 'pindah_aplikasi', 'tombol_back',
    'domain_diblokir', 'pin_gagal', 'kiosk_tidak_aktif', 'lain',
];

if ($devId === '') {
    eb_fail(400, 'missing_device_id', 'device_id is required');
}
if (!in_array($type, $allowed, true)) {
    eb_fail(400, 'bad_violation_type', 'unknown violation_type');
}

$occurredAt = (string) ($body['occurred_at'] ?? '');
if ($occurredAt !== '') {
    $ts = strtotime($occurredAt);
    $occurredAt = $ts ? date('Y-m-d H:i:s', $ts) : date('Y-m-d H:i:s');
} else {
    $occurredAt = date('Y-m-d H:i:s');
}

try {
    $stmt = eb_db()->prepare(
        'INSERT INTO exam_browser_logs
           (occurred_at, device_id, student_name, student_id,
            violation_type, detail, ip_address, app_version)
         VALUES (:t, :dev, :name, :sid, :type, :detail, :ip, :ver)'
    );
    $stmt->execute([
        ':t'      => $occurredAt,
        ':dev'    => $devId,
        ':name'   => ($body['student_name'] ?? null) ?: null,
        ':sid'    => ($body['student_id']   ?? null) ?: null,
        ':type'   => $type,
        ':detail' => ($body['detail']       ?? null) ?: null,
        ':ip'     => eb_client_ip(),
        ':ver'    => ($body['app_version']  ?? null) ?: null,
    ]);
    eb_ok(['id' => (int) eb_db()->lastInsertId()]);
} catch (Throwable $e) {
    error_log('[exam-browser] log-violation: ' . $e->getMessage());
    eb_fail(500, 'server_error', 'failed to log violation');
}
