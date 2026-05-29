<?php
/**
 * GET /api/exam-browser/config
 *
 * Returns the runtime configuration the Android Exam Browser needs
 * before it can open the CBT page.
 *
 * Response:
 * {
 *   "ok": true,
 *   "status": "aktif" | "nonaktif",
 *   "cbt_url": "https://...",
 *   "warning_message": "string",
 *   "alarm_enabled": true,
 *   "allowed_domains": ["cbt.masalwashliyahstabat.sch.id", ...]
 * }
 */
declare(strict_types=1);
require __DIR__ . '/_common.php';

eb_method('GET');
eb_require_api_key();

try {
    $row = eb_db()
        ->query('SELECT status, cbt_url, warning_message, alarm_enabled
                   FROM exam_browser_settings WHERE id = 1')
        ->fetch();

    if (!$row) {
        eb_fail(500, 'no_settings_row', 'exam_browser_settings is empty');
    }

    eb_ok([
        'status'          => $row['status'],
        'cbt_url'         => $row['cbt_url'],
        'warning_message' => $row['warning_message'] ?? '',
        'alarm_enabled'   => ((int) $row['alarm_enabled']) === 1,
        'allowed_domains' => eb_allowed_domains(),
    ]);
} catch (Throwable $e) {
    error_log('[exam-browser] config: ' . $e->getMessage());
    eb_fail(500, 'server_error', 'failed to load config');
}
