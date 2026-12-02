<?php
require_once '../config/auth.php'; require_login('admin'); $judul = 'Dashboard Admin/Kurikulum';
$siswa = scalar("SELECT COUNT(*) FROM users WHERE role='siswa'");
$kelas = scalar("SELECT COUNT(*) FROM kelas");
$pending = scalar("SELECT COUNT(*) FROM pengajuan_izin WHERE status='Menunggu'");
$hari = ['Hadir'=>0,'Izin'=>0,'Sakit'=>0,'Alfa'=>0];
$q = mysqli_query($conn, "SELECT status, COUNT(*) n FROM presensi WHERE tanggal=CURDATE() GROUP BY status");
while ($r = mysqli_fetch_assoc($q)) $hari[$r['status']] = $r['n'];
$izin = mysqli_query($conn, "SELECT p.*, u.nama, k.nama_kelas FROM pengajuan_izin p INNER JOIN users u ON u.id_user=p.id_user LEFT JOIN kelas k ON k.id_kelas=u.id_kelas WHERE p.status='Menunggu' ORDER BY p.id_pengajuan DESC LIMIT 5");
require 'layout_top.php'; ?>
<div class="cards">
  <div class="card"><small>Total siswa</small><b><?= $siswa ?></b></div>
  <div class="card"><small>Total kelas</small><b><?= $kelas ?></b></div>
  <div class="card warn"><small>Izin menunggu</small><b><?= $pending ?></b></div>
  <div class="card good"><small>Hadir hari ini</small><b><?= $hari['Hadir'] ?></b></div>
  <div class="card"><small>Izin / Sakit / Alfa hari ini</small><b><?= $hari['Izin'] ?> / <?= $hari['Sakit'] ?> / <?= $hari['Alfa'] ?></b></div>
</div>
<div class="panel"><h3>Pengajuan izin/sakit menunggu</h3><div class="table-wrap"><table>
<tr><th>Siswa</th><th>Kelas</th><th>Jenis</th><th>Tanggal</th><th>Status</th></tr>
<?php if (mysqli_num_rows($izin) === 0): ?><tr><td colspan="5">Belum ada pengajuan yang menunggu.</td></tr><?php endif; ?>
<?php while ($r = mysqli_fetch_assoc($izin)): ?>
<tr><td><?= e($r['nama']) ?></td><td><?= e($r['nama_kelas']) ?></td><td><?= e($r['jenis']) ?></td><td><?= e($r['tgl_mulai']) ?></td><td><span class="tag <?= e($r['status']) ?>"><?= e($r['status']) ?></span></td></tr>
<?php endwhile; ?></table></div></div>
<?php require 'layout_bottom.php';
