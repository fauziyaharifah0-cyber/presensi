<?php
require_once '../config/auth.php'; require_login('siswa'); $judul = 'Dashboard Siswa';
$id = (int)user_aktif()['id'];
$rek = ['Hadir'=>0,'Izin'=>0,'Sakit'=>0,'Alfa'=>0];
$q = mysqli_query($conn, "SELECT status, COUNT(*) n FROM presensi WHERE id_user=$id GROUP BY status");
while ($r = mysqli_fetch_assoc($q)) $rek[$r['status']] = $r['n'];
$total = array_sum($rek); $persen = $total ? round($rek['Hadir'] / $total * 100) : 0;
$izin = mysqli_query($conn, "SELECT * FROM pengajuan_izin WHERE id_user=$id ORDER BY id_pengajuan DESC LIMIT 5");
require 'layout_top.php'; ?>
<div class="cards">
  <div class="card good"><small>Hadir</small><b><?= $rek['Hadir'] ?></b></div>
  <div class="card"><small>Izin</small><b><?= $rek['Izin'] ?></b></div>
  <div class="card"><small>Sakit</small><b><?= $rek['Sakit'] ?></b></div>
  <div class="card warn"><small>Alfa</small><b><?= $rek['Alfa'] ?></b></div>
  <div class="card"><small>Persentase kehadiran</small><b><?= $persen ?>%</b></div>
</div>
<div class="panel"><h3>Pengajuan izin/sakit saya</h3><div class="table-wrap"><table>
<tr><th>Tanggal</th><th>Jenis</th><th>Alasan</th><th>Status</th></tr>
<?php if (mysqli_num_rows($izin) === 0): ?><tr><td colspan="4">Belum ada pengajuan.</td></tr><?php endif; ?>
<?php while ($r = mysqli_fetch_assoc($izin)): ?>
<tr><td><?= e($r['tgl_mulai']) ?></td><td><?= e($r['jenis']) ?></td><td><?= e($r['alasan']) ?></td><td><span class="tag <?= e($r['status']) ?>"><?= e($r['status']) ?></span></td></tr>
<?php endwhile; ?></table></div></div>
<?php require 'layout_bottom.php';
