# Exam Browser CBT — Mas Al-Washliyah Stabat

WebView-based Android Exam Browser for the CBT system at
<https://cbt.masalwashliyahstabat.sch.id/maincbt/index.php/manager>, plus the
PHP/MySQL admin endpoints and database schema that drive it.

The repository is split into three deliverables:

| Folder       | Purpose                                                                 |
|--------------|--------------------------------------------------------------------------|
| `android/`   | Android Studio project (Kotlin, Retrofit, WebView, Kiosk, Alarm)         |
| `server/`    | PHP backend: 5 API endpoints + Manager "Exam Browser" menu               |
| `server/sql/`| MySQL schema for `exam_browser_*` tables                                 |
| `docs/`      | Deployment, Device Owner / Kiosk, API reference                          |

> **Honesty notice.** Without Device Owner provisioning, an Android app
> **cannot** truly lock down a device. This project ships **two modes**:
> a *standard WebView protection* mode that runs on any phone, and a
> *full kiosk mode* that requires you to set the app as Device Owner via
> ADB (see `docs/DEVICE_OWNER.md`). Don't promise full lockdown to a school
> until Device Owner is provisioned.

## Quick start

1. **Database** — import `server/sql/schema.sql` into the CBT database.
2. **Backend** — copy `server/` over the existing `maincbt/` CodeIgniter
   install (the manager menu hooks into the Manager controller; see
   `docs/DEPLOY.md` for the integration patch).
3. **Android** — open `android/` in Android Studio Hedgehog or newer,
   sync Gradle, set `API_BASE_URL` in `app/src/main/res/values/config.xml`,
   build the APK (`./gradlew assembleRelease`).
4. **Device Owner (optional, recommended for exams)** — see
   `docs/DEVICE_OWNER.md` to provision via ADB on a factory-reset device.

## Features

- Pulls exam-browser config from the server on launch
  (`status`, `cbt_url`, `pin`, `warning_message`, `alarm_enabled`).
- Renders the CBT page in a hardened WebView (JS, DOM storage, file
  upload, download manager, allowed-domain whitelist).
- **Exam Lock mode**: hardware Back is swallowed, exit only via the
  floating "Keluar" button which prompts a PIN that is validated by the
  server.
- **Anti-cheat alarm**: when the app goes to background (`onPause` /
  `onStop` while the WebView is active), a loud alarm fires and a
  full-screen warning is shown. A violation log is POSTed to the
  server with timestamp, device id, candidate name, and violation type.
- **Kiosk / Lock Task** when the app is Device Owner; otherwise a clear
  in-app banner says full lockdown is not active.

Read `docs/API.md` for the JSON contract between the app and the server.
