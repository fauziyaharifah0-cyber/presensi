<?php
require_once '../config/auth.php'; require_login('wali_kelas'); $judul = 'Dashboard Wali Kelas';
$id = (int)user_aktif()['id'];
$kls = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id_kelas, nama_kelas FROM kelas WHERE wali_kelas=$id LIMIT 1"));
$idk = (int)($kls['id_kelas'] ?? 0);
$jml = scalar("SELECT COUNT(*) FROM users WHERE role='siswa' AND id_kelas=$idk");
$pending = scalar("SELECT COUNT(*) FROM pengajuan_izin p INNER JOIN users u ON u.id_user=p.id_user WHERE u.id_kelas=$idk AND p.status='Menunggu'");
$hadir = scalar("SELECT COUNT(*) FROM presensi p INNER JOIN users u ON u.id_user=p.id_user WHERE u.id_kelas=$idk AND p.tanggal=CURDATE() AND p.status='Hadir'");
$izin = mysqli_query($conn, "SELECT p.*, u.nama FROM pengajuan_izin p INNER JOIN users u ON u.id_user=p.id_user WHERE u.id_kelas=$idk ORDER BY p.id_pengajuan DESC LIMIT 5");
require 'layout_top.php'; ?>
<div class="cards">
  <div class="card"><small>Kelas diampu</small><b style="font-size:1.3rem"><?= e($kls['nama_kelas'] ?? '-') ?></b></div>
  <div class="card"><small>Jumlah siswa</small><b><?= $jml ?></b></div>
  <div class="card good"><small>Hadir hari ini</small><b><?= $hadir ?></b></div>
  <div class="card warn"><small>Izin perlu diperiksa</small><b><?= $pending ?></b></div>
</div>
<div class="panel"><h3>Pengajuan terbaru di kelas</h3><div class="table-wrap"><table>
<tr><th>Siswa</th><th>Jenis</th><th>Tanggal</th><th>Status</th></tr>
<?php if (mysqli_num_rows($izin) === 0): ?><tr><td colspan="4">Belum ada pengajuan.</td></tr><?php endif; ?>
<?php while ($r = mysqli_fetch_assoc($izin)): ?>
<tr><td><?= e($r['nama']) ?></td><td><?= e($r['jenis']) ?></td><td><?= e($r['tgl_mulai']) ?></td><td><span class="tag <?= e($r['status']) ?>"><?= e($r['status']) ?></span></td></tr>
<?php endwhile; ?></table></div></div>
<?php require 'layout_bottom.php';
