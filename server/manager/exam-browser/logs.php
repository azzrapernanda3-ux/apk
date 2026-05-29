<?php
/**
 * Manager > Exam Browser > Violation logs.
 */
declare(strict_types=1);
require __DIR__ . '/_db.php';
require __DIR__ . '/_layout.php';
eb_require_manager();

$type = (string) ($_GET['type']    ?? '');
$dev  = trim((string) ($_GET['device'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$per  = 25;
$off  = ($page - 1) * $per;

$where = '1=1';
$args  = [];
if ($type !== '') { $where .= ' AND violation_type = :t'; $args[':t'] = $type; }
if ($dev  !== '') { $where .= ' AND device_id     = :d'; $args[':d'] = $dev;  }

$pdo = eb_db();
$totalStmt = $pdo->prepare("SELECT COUNT(*) AS c FROM exam_browser_logs WHERE {$where}");
$totalStmt->execute($args);
$total = (int) $totalStmt->fetchColumn();

$stmt = $pdo->prepare(
    "SELECT id, occurred_at, device_id, student_name, student_id,
            violation_type, detail, ip_address, app_version
       FROM exam_browser_logs
      WHERE {$where}
   ORDER BY id DESC
      LIMIT {$per} OFFSET {$off}"
);
$stmt->execute($args);
$rows = $stmt->fetchAll();

$types = [
    '' => 'Semua jenis',
    'keluar_aplikasi'  => 'Keluar aplikasi',
    'pindah_aplikasi'  => 'Pindah aplikasi',
    'tombol_back'      => 'Tombol back',
    'domain_diblokir'  => 'Domain diblokir',
    'pin_gagal'        => 'PIN gagal',
    'kiosk_tidak_aktif'=> 'Kiosk tidak aktif',
    'lain'             => 'Lainnya',
];

eb_layout_start('Logs');
?>
<div class="card">
    <h2>Filter</h2>
    <form method="get">
        <div class="row">
            <label>Jenis pelanggaran
                <select name="type">
                    <?php foreach ($types as $k => $v): ?>
                        <option value="<?= htmlspecialchars($k) ?>"
                            <?= $type === $k ? 'selected' : '' ?>>
                            <?= htmlspecialchars($v) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Device ID
                <input type="text" name="device" value="<?= htmlspecialchars($dev) ?>">
            </label>
        </div>
        <p><button type="submit">Filter</button></p>
    </form>
</div>

<div class="card">
    <h2>Log (<?= $total ?> kejadian)</h2>
    <table>
        <thead>
        <tr>
            <th>Waktu</th><th>Peserta</th><th>Device</th>
            <th>Jenis</th><th>Detail</th><th>App</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= htmlspecialchars($r['occurred_at']) ?></td>
                <td>
                    <?= htmlspecialchars((string) ($r['student_name'] ?? '-')) ?>
                    <?php if ($r['student_id']): ?>
                        <br><small class="note"><?= htmlspecialchars($r['student_id']) ?></small>
                    <?php endif; ?>
                </td>
                <td style="font-family:ui-monospace,Menlo,monospace;font-size:12px;">
                    <?= htmlspecialchars($r['device_id']) ?>
                </td>
                <td><?= htmlspecialchars($r['violation_type']) ?></td>
                <td><?= htmlspecialchars((string) ($r['detail'] ?? '')) ?></td>
                <td><?= htmlspecialchars((string) ($r['app_version'] ?? '-')) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?>
            <tr><td colspan="6"><em>Tidak ada log untuk filter ini.</em></td></tr>
        <?php endif; ?>
        </tbody>
    </table>

    <?php
    $pages = max(1, (int) ceil($total / $per));
    if ($pages > 1):
        $qs = $_GET;
    ?>
    <p style="margin-top:14px;">
        <?php for ($i = 1; $i <= $pages; $i++):
            $qs['page'] = $i;
            $url = '?' . http_build_query($qs); ?>
            <?php if ($i === $page): ?>
                <strong><?= $i ?></strong>
            <?php else: ?>
                <a href="<?= htmlspecialchars($url) ?>"><?= $i ?></a>
            <?php endif; ?>
        <?php endfor; ?>
    </p>
    <?php endif; ?>
</div>
<?php eb_layout_end();
