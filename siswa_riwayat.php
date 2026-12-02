<?php
require_once '../config/auth.php'; require_login('siswa'); $judul = 'Riwayat Kehadiran';
$rs = mysqli_stmt_get_result(stmt("SELECT p.tanggal,p.status,p.keterangan,j.mata_pelajaran,j.jam FROM presensi p INNER JOIN jadwal j ON j.id_jadwal=p.id_jadwal WHERE p.id_user=? ORDER BY p.tanggal DESC,j.jam DESC LIMIT 50", [user_aktif()['id']]));
require 'layout_top.php'; ?>
<div class="panel"><div class="table-wrap"><table><tr><th>Tanggal</th><th>Mata pelajaran</th><th>Jam</th><th>Status</th><th>Keterangan</th></tr>
<?php $n = 0; while ($r = mysqli_fetch_assoc($rs)): $n++; ?><tr><td><?= e($r['tanggal']) ?></td><td><?= e($r['mata_pelajaran']) ?></td><td><?= e($r['jam']) ?></td><td><span class="tag"><?= e($r['status']) ?></span></td><td><?= e($r['keterangan']) ?></td></tr><?php endwhile;
if (!$n) echo '<tr><td colspan="5">Belum ada riwayat presensi.</td></tr>'; ?></table></div></div>
<?php require 'layout_bottom.php';
