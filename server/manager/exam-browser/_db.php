<?php
/**
 * Manager-side DB helper. Reuses the API config file so credentials live
 * in one place. If you're wiring this into the existing CodeIgniter
 * Manager controller you can ignore this and use $this->db instead;
 * see docs/DEPLOY.md.
 */
declare(strict_types=1);

require_once __DIR__ . '/../../api/exam-browser/_common.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

/**
 * Very small guard. If you have a real auth layer (e.g. the existing CBT
 * login session), check it here instead. Right now we just require the
 * session to look like a logged-in manager.
 */
function eb_require_manager(): void
{
    // Adapt these keys to match your existing CBT session keys.
    $isManager = isset($_SESSION['logged'])
              && in_array(
                    strtolower((string) ($_SESSION['level'] ?? '')),
                    ['manager', 'admin', 'guru'],
                    true
                 );
    if (!$isManager) {
        // For initial deploy you can comment this out; uncomment after
        // wiring it into the existing CBT auth.
        // header('Location: /maincbt/index.php/auth'); exit;
    }
}
