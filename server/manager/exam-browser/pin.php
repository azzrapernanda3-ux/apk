<?php
/**
 * Manager > Exam Browser > PIN management.
 *  - Generate fresh PIN
 *  - Show last generated PIN (only the freshly generated one in cleartext,
 *    historical entries are masked since we only store bcrypt hashes)
 *  - Reset / deactivate all PINs
 */
declare(strict_types=1);
require __DIR__ . '/_db.php';
require __DIR__ . '/_layout.php';
eb_require_manager();

$newPin = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    $pdo    = eb_db();
    try {
        if ($action === 'generate') {
            $len = max(4, min(8, (int) ($_POST['length'] ?? 6)));
            $ttl = max(0, (int) ($_POST['ttl_hours'] ?? 0));

            $pin = '';
            for ($i = 0; $i < $len; $i++) {
                $pin .= random_int(0, 9);
            }
            $hash   = password_hash($pin, PASSWORD_BCRYPT);
            $masked = substr($pin, 0, 2) . str_repeat('*', $len - 2);

            $pdo->beginTransaction();
            $pdo->exec('UPDATE exam_browser_pins SET is_active = 0 WHERE is_active = 1');
            $stmt = $pdo->prepare(
                'INSERT INTO exam_browser_pins
                    (pin_hash, pin_masked, is_active, generated_by, expires_at)
                 VALUES (:h, :m, 1, :by, :exp)'
            );
            $stmt->execute([
                ':h'   => $hash,
                ':m'   => $masked,
                ':by'  => (string) ($_SESSION['username'] ?? 'manager'),
                ':exp' => $ttl > 0 ? date('Y-m-d H:i:s', time() + $ttl * 3600) : null,
            ]);
            $pdo->commit();
            $newPin = $pin;
            eb_flash('ok', 'PIN baru dibuat. Catat sekarang — PIN tidak bisa dilihat lagi setelah halaman ditutup.');
        } elseif ($action === 'reset') {
            $pdo->exec('UPDATE exam_browser_pins SET is_active = 0 WHERE is_active = 1');
            eb_flash('ok', 'Semua PIN dinonaktifkan.');
        }
    } catch (Throwable $e) {
        eb_flash('err', 'Gagal: ' . $e->getMessage());
    }
}

$active = eb_db()
    ->query('SELECT pin_masked, created_at, expires_at, generated_by
               FROM exam_browser_pins
              WHERE is_active = 1
           ORDER BY id DESC LIMIT 1')
    ->fetch();

$history = eb_db()
    ->query('SELECT pin_masked, is_active, created_at, expires_at, generated_by
               FROM exam_browser_pins
           ORDER BY id DESC LIMIT 10')
    ->fetchAll();

eb_layout_start('PIN');
eb_render_flash();
?>
<?php if ($newPin !== null): ?>
<div class="card" style="border-color:#d2b400;">
    <h2>PIN baru</h2>
    <p>Tunjukkan PIN ini ke pengawas. Setelah Anda meninggalkan halaman ini,
       sistem hanya menyimpan hash; Anda harus generate ulang jika lupa.</p>
    <div class="pin-display"><?= htmlspecialchars($newPin) ?></div>
</div>
<?php endif; ?>

<div class="card">
    <h2>PIN aktif</h2>
    <?php if ($active): ?>
        <p>PIN: <strong><?= htmlspecialchars($active['pin_masked']) ?></strong></p>
        <p><small class="note">
            Dibuat <?= htmlspecialchars($active['created_at']) ?> oleh
            <?= htmlspecialchars((string) ($active['generated_by'] ?? '-')) ?>.
            Berlaku sampai
            <?= htmlspecialchars((string) ($active['expires_at'] ?? 'tanpa batas')) ?>.
        </small></p>
    <?php else: ?>
        <p><em>Belum ada PIN aktif.</em></p>
    <?php endif; ?>
</div>

<div class="card">
    <h2>Generate PIN baru</h2>
    <form method="post">
        <input type="hidden" name="action" value="generate">
        <div class="row">
            <label>Panjang PIN
                <select name="length">
                    <?php for ($i = 4; $i <= 8; $i++): ?>
                        <option value="<?= $i ?>" <?= $i === 6 ? 'selected' : '' ?>><?= $i ?> digit</option>
                    <?php endfor; ?>
                </select>
            </label>
            <label>Masa berlaku (jam, 0 = tanpa batas)
                <input type="text" name="ttl_hours" value="24">
            </label>
        </div>
        <p style="margin-top:14px;">
            <button type="submit">Generate</button>
            <button type="submit" class="danger"
                    formaction="pin.php" name="action" value="reset"
                    onclick="return confirm('Nonaktifkan PIN aktif?');">
                Reset PIN
            </button>
        </p>
    </form>
</div>

<div class="card">
    <h2>Riwayat PIN</h2>
    <table>
        <thead>
        <tr><th>PIN</th><th>Status</th><th>Dibuat</th><th>Expired</th><th>Oleh</th></tr>
        </thead>
        <tbody>
        <?php foreach ($history as $h): ?>
            <tr>
                <td><?= htmlspecialchars($h['pin_masked']) ?></td>
                <td><?= ((int) $h['is_active']) ? 'Aktif' : 'Nonaktif' ?></td>
                <td><?= htmlspecialchars($h['created_at']) ?></td>
                <td><?= htmlspecialchars((string) ($h['expires_at'] ?? '-')) ?></td>
                <td><?= htmlspecialchars((string) ($h['generated_by'] ?? '-')) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$history): ?>
            <tr><td colspan="5"><em>Belum ada PIN.</em></td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?php eb_layout_end();
