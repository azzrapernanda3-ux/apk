<?php
/**
 * Copy this file to config.local.php and edit. config.local.php is
 * git-ignored. Values can also be overridden by environment variables:
 *
 *   EB_DB_HOST  EB_DB_PORT  EB_DB_NAME  EB_DB_USER  EB_DB_PASS  EB_API_KEY
 */
return [
    'db_host' => '127.0.0.1',
    'db_port' => '3306',
    'db_name' => 'masalwashliyah_cbt',
    'db_user' => 'cbt_user',
    'db_pass' => 'change-me',

    // Shared secret the Android app sends in the X-Api-Key header.
    // Generate with: php -r "echo bin2hex(random_bytes(24));"
    'api_key' => 'change-this-to-a-long-random-string',
];
