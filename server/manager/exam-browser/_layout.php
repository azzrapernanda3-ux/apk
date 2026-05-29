<?php
/**
 * Shared layout fragment for the Exam Browser manager pages.
 *
 * Usage:
 *   require __DIR__ . '/_layout.php';
 *   eb_layout_start('Settings');
 *   echo '<p>your page</p>';
 *   eb_layout_end();
 */
declare(strict_types=1);

function eb_layout_start(string $title): void
{
    $tabs = [
        'index.php'    => 'Settings',
        'pin.php'      => 'PIN Keluar',
        'domains.php'  => 'Allowed Domains',
        'logs.php'     => 'Log Pelanggaran',
    ];
    $current = basename($_SERVER['PHP_SELF'] ?? '');
    ?>
    <!doctype html>
    <html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title>Exam Browser — <?= htmlspecialchars($title) ?></title>
        <style>
            body { font-family: -apple-system, "Segoe UI", Roboto, sans-serif;
                   background: #f4f6fb; color: #1d2433; margin: 0; }
            header { background: #1f4068; color: #fff; padding: 14px 20px; }
            header h1 { margin: 0; font-size: 18px; font-weight: 600; }
            nav { background: #fff; padding: 0 20px; border-bottom: 1px solid #dde3ef; }
            nav a { display: inline-block; padding: 12px 14px; color: #1f4068;
                    text-decoration: none; font-weight: 500; }
            nav a.active { border-bottom: 2px solid #1f4068; }
            main { max-width: 980px; margin: 24px auto; padding: 0 20px; }
            .card { background: #fff; border: 1px solid #e3e8f1; border-radius: 8px;
                    padding: 20px; margin-bottom: 18px; }
            .card h2 { margin: 0 0 12px; font-size: 16px; }
            label { display: block; font-weight: 500; margin-top: 12px; }
            input[type=text], input[type=url], textarea, select {
                width: 100%; padding: 8px 10px; box-sizing: border-box;
                border: 1px solid #cbd2e1; border-radius: 6px; font: inherit;
                margin-top: 4px; background: #fff;
            }
            textarea { min-height: 80px; }
            button, .btn { background: #1f4068; color: #fff; border: 0;
                           padding: 9px 16px; border-radius: 6px; cursor: pointer;
                           font: inherit; }
            button.secondary { background: #6c7793; }
            button.danger { background: #b03030; }
            .row { display: flex; gap: 12px; }
            .row > * { flex: 1; }
            .flash { padding: 10px 14px; border-radius: 6px; margin-bottom: 14px; }
            .flash.ok { background: #e3f4e2; color: #1c5e20; }
            .flash.err { background: #fbe2e2; color: #7a1f1f; }
            table { width: 100%; border-collapse: collapse; }
            th, td { text-align: left; padding: 8px 10px; border-bottom: 1px solid #e3e8f1; font-size: 14px; }
            th { background: #f0f3fa; }
            .pin-display { font-family: ui-monospace, Menlo, Consolas, monospace;
                           font-size: 28px; letter-spacing: 6px; padding: 12px;
                           background: #fff7d6; border: 1px dashed #d2b400;
                           border-radius: 6px; display: inline-block; }
            small.note { color: #6c7793; }
        </style>
    </head>
    <body>
    <header><h1>Manager &raquo; Exam Browser</h1></header>
    <nav>
        <?php foreach ($tabs as $file => $label):
            $cls = $current === $file ? 'active' : ''; ?>
            <a class="<?= $cls ?>" href="<?= $file ?>"><?= htmlspecialchars($label) ?></a>
        <?php endforeach; ?>
    </nav>
    <main>
    <?php
}

function eb_layout_end(): void
{
    echo '</main></body></html>';
}

function eb_flash(string $kind, string $msg): void
{
    $_SESSION['eb_flash'] = ['kind' => $kind, 'msg' => $msg];
}

function eb_render_flash(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if (!empty($_SESSION['eb_flash'])) {
        $f = $_SESSION['eb_flash'];
        unset($_SESSION['eb_flash']);
        $cls = $f['kind'] === 'ok' ? 'ok' : 'err';
        echo '<div class="flash ' . $cls . '">' . htmlspecialchars($f['msg']) . '</div>';
    }
}
