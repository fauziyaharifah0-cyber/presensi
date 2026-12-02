<?php
$u = user_aktif(); $cur = basename($_SERVER['REQUEST_URI']);
$menu = [
 'admin' => ['Dashboard'=>'dashboard_admin.php','Data Pengguna'=>'pengguna.php?role=semua','Data Siswa'=>'pengguna.php?role=siswa','Kelas & Jadwal'=>'kelas.php|jadwal.php|tahun.php','Presensi'=>'presensi.php','Izin/Sakit'=>'izin.php','Rekap Kehadiran'=>'rekap.php'],
 'wali_kelas' => ['Dashboard'=>'dashboard_wali.php','Presensi Siswa'=>'presensi.php','Verifikasi Izin'=>'izin.php','Rekap Kehadiran'=>'rekap.php'],
 'siswa' => ['Dashboard'=>'dashboard_siswa.php','Jadwal'=>'siswa_jadwal.php','Presensi'=>'siswa_presensi.php','Ajukan Izin/Sakit'=>'siswa_ajukan.php','Riwayat'=>'siswa_riwayat.php'],
][$u['role']];
?>
<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($judul) ?> - SMKN 1 Depok</title><link rel="stylesheet" href="../assets/css/style.css"></head>
<body class="bg-sekolah"><div class="app">
<aside class="sidebar"><div class="brand">SMKN 1 Depok<small>Presensi & Izin/Sakit</small></div>
<?php foreach ($menu as $label => $files):
  $opts = explode('|', $files); $on = false;
  foreach ($opts as $o) if (strpos($cur, $o) === 0) $on = true; ?>
  <a href="<?= e($opts[0]) ?>" class="<?= $on ? 'active' : '' ?>"><?= e($label) ?></a>
<?php endforeach; ?>
<a href="../actions/logout.php">Keluar</a></aside>
<main class="main"><div class="topbar"><h2><?= e($judul) ?></h2><span>Halo, <?= e($u['nama']) ?></span><a href="../actions/logout.php">Keluar</a></div>
