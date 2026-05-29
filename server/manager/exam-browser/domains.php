<?php
/**
 * Manager > Exam Browser > Allowed domains.
 */
declare(strict_types=1);
require __DIR__ . '/_db.php';
require __DIR__ . '/_layout.php';
eb_require_manager();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    try {
        if ($action === 'add') {
            $d = strtolower(trim((string) ($_POST['domain'] ?? '')));
            $d = preg_replace('#^https?://#', '', (string) $d) ?? '';
            $d = explode('/', $d)[0];
            if (!preg_match('/^[a-z0-9.\-]+\.[a-z]{2,}$/', $d)) {
                throw new RuntimeException('Format domain tidak valid');
            }
            $stmt = eb_db()->prepare(
                'INSERT INTO exam_browser_allowed_domains (domain, is_active)
                 VALUES (:d, 1)
                 ON DUPLICATE KEY UPDATE is_active = 1'
            );
            $stmt->execute([':d' => $d]);
            eb_flash('ok', 'Domain ditambahkan.');
        } elseif ($action === 'toggle') {
            $id = (int) ($_POST['id'] ?? 0);
            eb_db()
                ->prepare('UPDATE exam_browser_allowed_domains
                              SET is_active = 1 - is_active
                            WHERE id = :id')
                ->execute([':id' => $id]);
            eb_flash('ok', 'Status domain diperbarui.');
        } elseif ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            eb_db()
                ->prepare('DELETE FROM exam_browser_allowed_domains WHERE id = :id')
                ->execute([':id' => $id]);
            eb_flash('ok', 'Domain dihapus.');
        }
    } catch (Throwable $e) {
        eb_flash('err', 'Gagal: ' . $e->getMessage());
    }
    header('Location: domains.php');
    exit;
}

$rows = eb_db()
    ->query('SELECT * FROM exam_browser_allowed_domains ORDER BY id')
    ->fetchAll();

eb_layout_start('Allowed Domains');
eb_render_flash();
?>
<div class="card">
    <h2>Tambah domain</h2>
    <form method="post">
        <input type="hidden" name="action" value="add">
        <div class="row">
            <input type="text" name="domain"
                   placeholder="contoh: cbt.masalwashliyahstabat.sch.id" required>
            <button type="submit">Tambah</button>
        </div>
        <small class="note">Subdomain harus diketik penuh. WebView mencocokkan
            host secara eksak (tidak otomatis termasuk subdomain).</small>
    </form>
</div>

<div class="card">
    <h2>Domain terdaftar</h2>
    <table>
        <thead><tr><th>Domain</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= htmlspecialchars($r['domain']) ?></td>
                <td><?= ((int) $r['is_active']) ? 'Aktif' : 'Nonaktif' ?></td>
                <td style="text-align:right;">
                    <form method="post" style="display:inline;">
                        <input type="hidden" name="action" value="toggle">
                        <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                        <button class="secondary" type="submit">Toggle</button>
                    </form>
                    <form method="post" style="display:inline;"
                          onsubmit="return confirm('Hapus domain ini?');">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                        <button class="danger" type="submit">Hapus</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php eb_layout_end();
