<?php
/**
 * Manager > Exam Browser > Settings page.
 * - Toggle aktif/nonaktif
 * - Edit CBT URL
 * - Edit warning message
 * - Toggle alarm
 */
declare(strict_types=1);
require __DIR__ . '/_db.php';
require __DIR__ . '/_layout.php';
eb_require_manager();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $stmt = eb_db()->prepare(
            'UPDATE exam_browser_settings
                SET status = :status,
                    cbt_url = :url,
                    warning_message = :wm,
                    alarm_enabled = :ae,
                    updated_by = :ub
              WHERE id = 1'
        );
        $stmt->execute([
            ':status' => ($_POST['status'] ?? 'nonaktif') === 'aktif' ? 'aktif' : 'nonaktif',
            ':url'    => trim((string) ($_POST['cbt_url'] ?? '')),
            ':wm'     => (string) ($_POST['warning_message'] ?? ''),
            ':ae'     => isset($_POST['alarm_enabled']) ? 1 : 0,
            ':ub'     => (string) ($_SESSION['username'] ?? 'manager'),
        ]);
        eb_flash('ok', 'Pengaturan disimpan.');
    } catch (Throwable $e) {
        eb_flash('err', 'Gagal menyimpan: ' . $e->getMessage());
    }
    header('Location: index.php');
    exit;
}

$row = eb_db()
    ->query('SELECT * FROM exam_browser_settings WHERE id = 1')
    ->fetch();

eb_layout_start('Settings');
eb_render_flash();
?>
<div class="card">
    <h2>Status Exam Browser</h2>
    <form method="post">
        <label>Status
            <select name="status">
                <option value="aktif"    <?= $row['status'] === 'aktif'    ? 'selected' : '' ?>>Aktif</option>
                <option value="nonaktif" <?= $row['status'] === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
            </select>
        </label>

        <label>URL CBT yang dibuka aplikasi
            <input type="url" name="cbt_url"
                   value="<?= htmlspecialchars($row['cbt_url']) ?>" required>
        </label>

        <label>Pesan peringatan (ditampilkan saat pelanggaran)
            <textarea name="warning_message"><?= htmlspecialchars((string) $row['warning_message']) ?></textarea>
        </label>

        <label>
            <input type="checkbox" name="alarm_enabled" value="1"
                   <?= ((int) $row['alarm_enabled']) ? 'checked' : '' ?>>
            Aktifkan alarm saat peserta mencoba keluar
        </label>

        <p style="margin-top:18px;">
            <button type="submit">Simpan</button>
            <small class="note" style="margin-left: 10px;">
                Terakhir diubah oleh
                <?= htmlspecialchars((string) ($row['updated_by'] ?? '-')) ?>
                pada <?= htmlspecialchars((string) ($row['updated_at'] ?? '-')) ?>.
            </small>
        </p>
    </form>
</div>
<?php eb_layout_end();
