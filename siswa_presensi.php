<?php
require_once '../config/auth.php'; require_login('siswa'); $judul = 'Presensi Hari Ini';
$id = (int)user_aktif()['id']; $idk = (int)user_aktif()['id_kelas']; $hari = hari_ini();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $j = (int)($_POST['jadwal'] ?? 0);
  if (scalar("SELECT COUNT(*) FROM jadwal WHERE id_jadwal=$j AND id_kelas=$idk AND hari='$hari'") && !scalar("SELECT COUNT(*) FROM presensi WHERE id_user=$id AND id_jadwal=$j AND tanggal=CURDATE()")) {
    stmt("INSERT INTO presensi (id_user,id_jadwal,tanggal,status) VALUES (?,?,CURDATE(),'Hadir')", [$id, $j]); flash('Presensi hadir tercatat.');
  } else flash('Presensi tidak dapat dicatat.', 'err');
  header('Location: siswa_presensi.php'); exit;
}
$rs = mysqli_stmt_get_result(stmt("SELECT j.id_jadwal,j.mata_pelajaran,j.jam,p.status FROM jadwal j LEFT JOIN presensi p ON p.id_jadwal=j.id_jadwal AND p.id_user=? AND p.tanggal=CURDATE() WHERE j.id_kelas=? AND j.hari=? ORDER BY j.jam", [$id, $idk, $hari]));
require 'layout_top.php'; echo flash(); ?>
<div class="panel"><h3><?= $hari ?>, <?= date('d-m-Y') ?></h3><div class="table-wrap"><table><tr><th>Jam</th><th>Mata pelajaran</th><th>Status</th></tr>
<?php $n = 0; while ($r = mysqli_fetch_assoc($rs)): $n++; ?><tr><td><?= e($r['jam']) ?></td><td><?= e($r['mata_pelajaran']) ?></td><td>
<?php if ($r['status']): ?><span class="tag"><?= e($r['status']) ?></span><?php else: ?><form method="post"><input type="hidden" name="jadwal" value="<?= $r['id_jadwal'] ?>"><button class="btn btn-sm">Tandai hadir</button></form><?php endif; ?></td></tr><?php endwhile;
if (!$n) echo '<tr><td colspan="3">Tidak ada jadwal pelajaran hari ini.</td></tr>'; ?></table></div></div>
<?php require 'layout_bottom.php';
