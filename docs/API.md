# API reference

All endpoints live under `/api/exam-browser/` and respond with
`application/json; charset=utf-8`. Every request must include
`X-Api-Key: <secret>` matching `config.local.php`. Errors look like:

```json
{ "ok": false, "error": "code", "message": "human-readable" }
```

## `GET /api/exam-browser/config`

Returns the runtime config the Android client needs.

```json
{
  "ok": true,
  "status": "aktif",
  "cbt_url": "https://cbt.masalwashliyahstabat.sch.id/maincbt/index.php",
  "warning_message": "Anda terdeteksi mencoba keluar dari Exam Browser.",
  "alarm_enabled": true,
  "allowed_domains": ["cbt.masalwashliyahstabat.sch.id"]
}
```

## `POST /api/exam-browser/validate-pin`

```json
{ "pin": "123456", "device_id": "abcd", "student_name": "Budi" }
```

Success → `{ "ok": true, "valid": true }`. Failure increments a
`pin_gagal` violation log automatically.

## `POST /api/exam-browser/log-violation`

```json
{
  "occurred_at": "2026-05-29T13:59:00Z",
  "device_id": "abcd",
  "student_name": "Budi",
  "student_id": "20240001",
  "violation_type": "pindah_aplikasi",
  "detail": "App entered onStop",
  "app_version": "1.0.0"
}
```

`violation_type` must be one of: `keluar_aplikasi`, `pindah_aplikasi`,
`tombol_back`, `domain_diblokir`, `pin_gagal`, `kiosk_tidak_aktif`,
`lain`.

## `POST /api/exam-browser/update-status`

Manager UI only. Any subset of fields:

```json
{
  "status": "aktif",
  "cbt_url": "https://...",
  "warning_message": "...",
  "alarm_enabled": true,
  "updated_by": "guru01"
}
```

## `POST /api/exam-browser/generate-pin`

Manager UI only.

```json
{ "generated_by": "guru01", "length": 6, "ttl_hours": 24 }
```

Response (note: cleartext PIN is shown **once**):

```json
{ "ok": true, "pin": "238147", "pin_masked": "23****",
  "expires_at": "2026-05-30T13:59:00+00:00" }
```
