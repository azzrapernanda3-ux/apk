<?php
/**
 * POST /api/exam-browser/update-status
 *
 * Used by the Manager UI (not the Android client) to toggle exam browser
 * state, set the CBT URL, edit warning message, and toggle alarm. Any
 * subset of fields can be passed.
 *
 * Body:
 * {
 *   "status":          "aktif" | "nonaktif",
 *   "cbt_url":         "https://...",
 *   "warning_message": "string",
 *   "alarm_enabled":   true|false,
 *   "updated_by":      "manager_username"
 * }
 */
declare(strict_types=1);
require __DIR__ . '/_common.php';

eb_method('POST');
eb_require_api_key();

$body = eb_json_body();

$fields = [];
$params = [];

if (array_key_exists('status', $body)) {
    $s = (string) $body['status'];
    if (!in_array($s, ['aktif', 'nonaktif'], true)) {
        eb_fail(400, 'bad_status', 'status must be aktif|nonaktif');
    }
    $fields[]      = 'status = :status';
    $params[':status'] = $s;
}

if (array_key_exists('cbt_url', $body)) {
    $url = (string) $body['cbt_url'];
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        eb_fail(400, 'bad_url', 'cbt_url must be a valid URL');
    }
    $fields[]        = 'cbt_url = :url';
    $params[':url']  = $url;
}

if (array_key_exists('warning_message', $body)) {
    $fields[]               = 'warning_message = :wm';
    $params[':wm']          = (string) $body['warning_message'];
}

if (array_key_exists('alarm_enabled', $body)) {
    $fields[]                  = 'alarm_enabled = :ae';
    $params[':ae']             = ((bool) $body['alarm_enabled']) ? 1 : 0;
}

if (array_key_exists('updated_by', $body)) {
    $fields[]                  = 'updated_by = :ub';
    $params[':ub']             = (string) $body['updated_by'];
}

if (!$fields) {
    eb_fail(400, 'no_fields', 'no recognized fields supplied');
}

$sql = 'UPDATE exam_browser_settings SET ' . implode(', ', $fields)
     . ' WHERE id = 1';

try {
    eb_db()->prepare($sql)->execute($params);
    eb_ok(['updated' => array_keys($body)]);
} catch (Throwable $e) {
    error_log('[exam-browser] update-status: ' . $e->getMessage());
    eb_fail(500, 'server_error', 'failed to update');
}
