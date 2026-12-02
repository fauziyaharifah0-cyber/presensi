<?php
require_once '../config/auth.php'; require_login(['admin', 'wali_kelas']); $judul = 'Rekap Kehadiran';
$wali = user_aktif()['role'] === 'wali_kelas';
$idk = $wali ? kelas_wali() : (int)($_GET['kelas'] ?? 0);
$ok = fn($d, $def) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $d ?? '') ? $d : $def;
$dari = $ok($_GET['dari'] ?? '', date('Y-m-01')); $sampai = $ok($_GET['sampai'] ?? '', date('Y-m-d'));
$rs = $idk ? mysqli_stmt_get_result(stmt("SELECT u.nama,COALESCE(SUM(p.status='Hadir'),0) h,COALESCE(SUM(p.status='Izin'),0) i,COALESCE(SUM(p.status='Sakit'),0) s,COALESCE(SUM(p.status='Alfa'),0) a,COUNT(p.id_presensi) t FROM users u LEFT JOIN presensi p ON p.id_user=u.id_user AND p.tanggal BETWEEN ? AND ? WHERE u.role='siswa' AND u.id_kelas=? GROUP BY u.id_user,u.nama ORDER BY u.nama", [$dari, $sampai, $idk])) : null;
require 'layout_top.php'; ?>
<div class="panel noprint"><form method="get" class="grid-form">
<?php if (!$wali): ?><label>Kelas<select name="kelas" required><option value="">- Pilih -</option>
<?php foreach (opsi("SELECT id_kelas,nama_kelas FROM kelas") as $k => $l): ?><option value="<?= $k ?>" <?= $k == $idk ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></label><?php endif; ?>
<label>Dari<input type="date" name="dari" value="<?= e($dari) ?>"></label><label>Sampai<input type="date" name="sampai" value="<?= e($sampai) ?>"></label>
<div class="row-actions"><button class="btn btn-sm">Tampilkan</button> <button type="button" class="btn btn-sm btn-gray" onclick="window.print()">Cetak</button></div></form></div>
<div class="panel"><h3>Rekap kehadiran <?= e($dari) ?> s/d <?= e($sampai) ?></h3><div class="table-wrap"><table>
<tr><th>No</th><th>Nama</th><th>Hadir</th><th>Izin</th><th>Sakit</th><th>Alfa</th><th>Kehadiran</th></tr>
<?php $no = 0; if ($rs) while ($r = mysqli_fetch_assoc($rs)): ?><tr><td><?= ++$no ?></td><td><?= e($r['nama']) ?></td><td><?= $r['h'] ?></td><td><?= $r['i'] ?></td><td><?= $r['s'] ?></td><td><?= $r['a'] ?></td><td><?= $r['t'] ? round($r['h'] / $r['t'] * 100) . '%' : '-' ?></td></tr><?php endwhile;
if (!$no) echo '<tr><td colspan="7">' . ($idk ? 'Belum ada data.' : 'Pilih kelas terlebih dahulu.') . '</td></tr>'; ?></table></div></div>
<?php require 'layout_bottom.php';
