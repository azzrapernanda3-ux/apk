# Deployment guide

This guide assumes the existing CBT install lives at
`/var/www/cbt.masalwashliyahstabat.sch.id/maincbt/` (CodeIgniter 3). Adjust
paths if your hosting layout is different.

## 1. Database

```sh
mysql -u root -p masalwashliyah_cbt < server/sql/schema.sql
```

This creates four tables (`exam_browser_settings`, `exam_browser_pins`,
`exam_browser_logs`, `exam_browser_allowed_domains`) and seeds the
default row plus the `cbt.masalwashliyahstabat.sch.id` whitelist entry.

## 2. PHP backend

Copy the `server/` folder to the web root, next to (not inside)
`maincbt/`:

```
/var/www/cbt.masalwashliyahstabat.sch.id/
├── maincbt/                # existing CodeIgniter app
└── server/                 # from this repo
    ├── api/exam-browser/
    └── manager/exam-browser/
```

Then create `server/api/exam-browser/config.local.php`:

```php
<?php return [
    'db_host' => '127.0.0.1',
    'db_name' => 'masalwashliyah_cbt',
    'db_user' => 'cbt_user',
    'db_pass' => '...',
    'api_key' => '... 48 chars random ...',  // must match the Android build
];
```

Generate the API key once:

```sh
php -r "echo bin2hex(random_bytes(24));"
```

Lock down the directory in your web server config:

- `server/api/exam-browser/_common.php` and `config.local.php` are blocked
  by the bundled `.htaccess`. On nginx, add an equivalent `location` block:

```nginx
location ~ ^/api/exam-browser/(_common|config\.local)\.php$ {
    return 404;
}
location /api/exam-browser/ {
    try_files $uri $uri/ /api/exam-browser/index.php?$query_string;
}
```

## 3. Wire the manager menu

Add one link to the manager sidebar view (path depends on your CBT
fork; commonly `application/views/manager/_sidebar.php` or
`application/views/template/menu.php`):

```php
<li>
    <a href="<?= base_url('index.php/manager/exam-browser') ?>">
        <i class="fa fa-lock"></i> Exam Browser
    </a>
</li>
```

Then copy the CodeIgniter bridge controller:

```sh
cp server/codeigniter/Exam_browser.php \
   maincbt/application/controllers/manager/Exam_browser.php
```

Visit `/maincbt/index.php/manager/exam-browser` — you should see the
"Settings", "PIN Keluar", "Allowed Domains", "Log Pelanggaran" tabs.

## 4. Android client

1. Open `android/` in Android Studio Hedgehog (or newer).
2. Edit `android/app/build.gradle.kts` and set the matching API key:
   ```
   -PexamBrowserApiKey=THE-KEY-FROM-STEP-2
   ```
   or put it in `~/.gradle/gradle.properties`:
   ```
   examBrowserApiKey=THE-KEY-FROM-STEP-2
   ```
3. Sync Gradle (Android Studio will create the wrapper jar
   automatically). From a terminal you can also run once:
   ```
   gradle wrapper --gradle-version 8.7
   ```
4. Build:
   ```
   ./gradlew :app:assembleRelease
   ```
5. Install: `adb install app/build/outputs/apk/release/app-release.apk`.

## 5. Smoke test

- Open the app on a device.
- The manager should set status = `aktif` from the web UI; refresh the
  app: the WebView should open the CBT page.
- Tap the floating "Keluar" FAB → enter the active PIN (visible
  freshly generated value from the manager UI) → app exits cleanly.
- Press Home: the alarm should ring and the full-screen warning
  appears. A log row appears in `Log Pelanggaran`.

## 6. (Recommended) Kiosk mode

See [`DEVICE_OWNER.md`](DEVICE_OWNER.md).
