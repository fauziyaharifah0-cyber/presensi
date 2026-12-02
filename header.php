<?php
/** Layout atas. Butuh variabel: $user (dari require_login) dan $pageTitle. */
$flash = flash();
$cur   = basename($_SERVER['SCRIPT_NAME']);
// [file, label, role yang boleh, grup halaman yang membuat menu aktif]
$menu = [
    ['dashboard.php',     'Dashboard',        ['admin', 'wali_kelas', 'siswa'], null],
    ['users.php',         'Data Pengguna',    ['admin'], null],
    ['siswa.php',         'Data Siswa',       ['admin'], null],
    ['kelas.php',         'Kelas & Jadwal',   ['admin'], ['kelas.php', 'jadwal.php', 'tahun_ajaran.php']],
    ['presensi.php',      'Presensi',         ['admin', 'wali_kelas'], null],
    ['izin_approval.php', 'Izin/Sakit',       ['admin', 'wali_kelas'], null],
    ['izin_saya.php',     'Izin/Sakit',       ['siswa'], null],
    ['rekap.php',         'Rekap Kehadiran',  ['admin', 'wali_kelas'], null],
    ['rekap.php',         'Riwayat Presensi', ['siswa'], null],
    ['jadwal.php',        'Jadwal',           ['wali_kelas', 'siswa'], null],
];
$roleShort = ['admin' => 'Admin', 'wali_kelas' => 'Wali Kelas', 'siswa' => 'Siswa'][$user['role']] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle ?? 'Aplikasi') ?> — Presensi & Izin Siswa</title>
  <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head>
<body>
<div class="app">
  <aside class="sidebar no-print" id="sidebar">
    <div class="brand">
      <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10.5"/><path d="M12 6 5 9.5h14L12 6Z"/><path d="M7 11v5M10.3 11v5M13.7 11v5M17 11v5M5.5 17.5h13"/></svg>
      <div><b>SMKN 1 Depok</b><small>PRESENSI &amp; IZIN SISWA</small></div>
    </div>
    <nav class="nav">
      <?php foreach ($menu as $m):
        if (!in_array($user['role'], $m[2], true)) continue;
        $group = $m[3] ?? [$m[0]]; ?>
        <a href="<?= url('views/' . $m[0]) ?>" class="<?= in_array($cur, $group, true) ? 'active' : '' ?>"><?= e($m[1]) ?></a>
      <?php endforeach; ?>
      <a href="<?= url('logout.php') ?>" class="logout">Logout</a>
    </nav>
  </aside>
  <div class="main">
    <header class="topbar no-print">
      <button id="menu-toggle" type="button" aria-label="Menu">&#9776;</button>
      <h1><?= e($pageTitle ?? '') ?></h1>
      <details class="user-menu">
        <summary><?= e($roleShort) ?> &#9662;</summary>
        <div class="menu-pop"><strong><?= e($user['nama']) ?></strong><span><?= e(role_label($user['role'])) ?></span><a href="<?= url('logout.php') ?>">Keluar</a></div>
      </details>
    </header>
    <main class="content">
      <?php if ($flash): ?>
        <div class="alert <?= e($flash['type']) ?> no-print" data-autohide><?= e($flash['msg']) ?></div>
      <?php endif; ?>
