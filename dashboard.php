<?php
require_once __DIR__ . '/../config/auth.php';
$user  = require_login();
$role  = $user['role'];
$today = date('Y-m-d');
$pageTitle = 'Dashboard';

if ($role === 'siswa') {
    $siswa = db_one($conn, "SELECT s.id, s.nis, k.nama_kelas FROM siswa s INNER JOIN kelas k ON k.id = s.kelas_id WHERE s.user_id = ?", 'i', [$user['id']]);
    $rekap = ['h' => 0, 'i' => 0, 's' => 0, 'a' => 0, 't' => 0];
    $izinTerakhir = [];
    if ($siswa) {
        $r = db_one($conn, "SELECT SUM(status='H') h, SUM(status='I') i, SUM(status='S') s, SUM(status='A') a, COUNT(*) t
                            FROM presensi WHERE siswa_id = ? AND tanggal BETWEEN ? AND ?",
                    'iss', [$siswa['id'], date('Y-m-01'), date('Y-m-t')]);
        foreach ($rekap as $k => $_) $rekap[$k] = (int)($r[$k] ?? 0);
        $izinTerakhir = db_all($conn, "SELECT * FROM izin WHERE siswa_id = ? ORDER BY created_at DESC LIMIT 5", 'i', [$siswa['id']]);
    }
    $persen = $rekap['t'] ? round($rekap['h'] / $rekap['t'] * 100) : 0;
} else {
    $scope = $role === 'admin' ? '' : ' AND k.wali_kelas_id = ' . (int)$user['id'];
    $totalSiswa = (int)db_one($conn, "SELECT COUNT(*) c FROM siswa s INNER JOIN kelas k ON k.id = s.kelas_id WHERE 1=1 $scope")['c'];
    $totalKelas = (int)db_one($conn, "SELECT COUNT(*) c FROM kelas k WHERE 1=1 $scope")['c'];
    $menunggu   = (int)db_one($conn, "SELECT COUNT(*) c FROM izin i INNER JOIN siswa s ON s.id = i.siswa_id
                                      INNER JOIN kelas k ON k.id = s.kelas_id WHERE i.status = 'menunggu' $scope")['c'];
    $hariIni = ['H' => 0, 'I' => 0, 'S' => 0, 'A' => 0];
    foreach (db_all($conn, "SELECT p.status, COUNT(*) c FROM presensi p INNER JOIN siswa s ON s.id = p.siswa_id
                            INNER JOIN kelas k ON k.id = s.kelas_id WHERE p.tanggal = ? $scope GROUP BY p.status", 's', [$today]) as $r) {
        $hariIni[$r['status']] = (int)$r['c'];
    }
    $tidakHadir = $hariIni['I'] + $hariIni['S'] + $hariIni['A'];

    // Grafik kehadiran: minggu (Senin-Jumat) dari data presensi terbaru
    $last = db_one($conn, "SELECT MAX(p.tanggal) d FROM presensi p INNER JOIN siswa s ON s.id = p.siswa_id
                           INNER JOIN kelas k ON k.id = s.kelas_id WHERE p.tanggal <= ? $scope", 's', [$today])['d'] ?? null;
    $senin = strtotime('monday this week', strtotime($last ?: $today));
    $hariChart = [];
    for ($i = 0; $i < 5; $i++) $hariChart[] = date('Y-m-d', strtotime("+$i day", $senin));
    $chart = []; $maxVal = 0;
    foreach (db_all($conn, "SELECT p.tanggal, p.status, COUNT(*) c FROM presensi p INNER JOIN siswa s ON s.id = p.siswa_id
                            INNER JOIN kelas k ON k.id = s.kelas_id WHERE p.tanggal BETWEEN ? AND ? $scope
                            GROUP BY p.tanggal, p.status", 'ss', [$hariChart[0], $hariChart[4]]) as $r) {
        $chart[$r['tanggal']][$r['status']] = (int)$r['c'];
        $maxVal = max($maxVal, (int)$r['c']);
    }
    $namaHari = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum'];
    $izinBaru = db_all($conn, "SELECT i.id, i.jenis, i.tanggal_mulai, i.tanggal_selesai, u.nama, k.nama_kelas
                               FROM izin i INNER JOIN siswa s ON s.id = i.siswa_id
                               INNER JOIN users u ON u.id = s.user_id
                               INNER JOIN kelas k ON k.id = s.kelas_id
                               WHERE i.status = 'menunggu' $scope ORDER BY i.created_at DESC LIMIT 5");
}
include __DIR__ . '/layout/header.php';
?>

<?php if ($role === 'siswa'): ?>
  <div class="card">
    <h2>Halo, <?= e($user['nama']) ?></h2>
    <?php if ($siswa): ?>
      <p class="hint">NIS <?= e($siswa['nis']) ?> &middot; Kelas <?= e($siswa['nama_kelas']) ?> &middot; Rekap bulan <?= e(date('m/Y')) ?></p>
    <?php else: ?>
      <p class="alert error">Akun Anda belum terhubung dengan data siswa. Hubungi admin.</p>
    <?php endif; ?>
  </div>
  <div class="grid stats">
    <div class="stat ok"><span>Hadir</span><b><?= $rekap['h'] ?></b></div>
    <div class="stat info"><span>Izin</span><b><?= $rekap['i'] ?></b></div>
    <div class="stat warn"><span>Sakit</span><b><?= $rekap['s'] ?></b></div>
    <div class="stat bad"><span>Alpa</span><b><?= $rekap['a'] ?></b></div>
    <div class="stat"><span>Persentase Kehadiran</span><b><?= $persen ?>%</b></div>
  </div>
  <div class="card" style="margin-top:1.25rem">
    <div class="card-head"><h2>Pengajuan Izin Terakhir</h2><a class="btn primary sm" href="<?= url('views/izin_saya.php') ?>">Ajukan Izin / Sakit</a></div>
    <div class="table-wrap"><table>
      <thead><tr><th>Jenis</th><th>Tanggal</th><th>Status</th></tr></thead>
      <tbody>
      <?php foreach ($izinTerakhir as $i): ?>
        <tr><td><?= e(ucfirst($i['jenis'])) ?></td>
            <td><?= e(tgl_id($i['tanggal_mulai'])) ?><?= $i['tanggal_mulai'] !== $i['tanggal_selesai'] ? ' – ' . e(tgl_id($i['tanggal_selesai'])) : '' ?></td>
            <td><?= badge($i['status']) ?></td></tr>
      <?php endforeach; if (!$izinTerakhir): ?>
        <tr><td colspan="3" class="empty">Belum ada pengajuan.</td></tr>
      <?php endif; ?>
      </tbody>
    </table></div>
  </div>

<?php else: ?>
  <div class="grid stats">
    <div class="stat c-blue"><span>Total Siswa</span><b><?= $totalSiswa ?></b></div>
    <div class="stat c-orange"><span>Izin/Sakit Pending</span><b><?= $menunggu ?></b></div>
    <div class="stat c-green"><span>Hadir Hari Ini</span><b><?= $hariIni['H'] ?></b></div>
    <div class="stat c-red"><span>Tidak Hadir</span><b><?= $tidakHadir ?></b></div>
  </div>

  <div class="card" style="margin-top:1.25rem">
    <h2>Grafik Kehadiran</h2>
    <div class="hint">Minggu <?= e(tgl_id($hariChart[0])) ?> – <?= e(tgl_id($hariChart[4])) ?><?= $role === 'wali_kelas' ? ' (kelas Anda)' : '' ?></div>
    <div class="chart-legend">
      <span><i class="bH"></i>Hadir</span><span><i class="bI"></i>Izin</span><span><i class="bS"></i>Sakit</span><span><i class="bA"></i>Alpha</span>
    </div>
    <div class="chart-body">
      <?php foreach ($hariChart as $i => $tgl): ?>
        <div class="chart-day">
          <div class="bars">
            <?php foreach (['H' => 'Hadir', 'I' => 'Izin', 'S' => 'Sakit', 'A' => 'Alpha'] as $st => $lbl):
              $v = $chart[$tgl][$st] ?? 0; $h = $maxVal ? round($v / $maxVal * 100) : 0; ?>
              <div class="bar b<?= $st ?>" style="height:<?= $h ?>%" title="<?= e($lbl . ': ' . $v) ?>"><?php if ($v): ?><span><?= $v ?></span><?php endif; ?></div>
            <?php endforeach; ?>
          </div>
          <div class="chart-label"><?= e($namaHari[$i]) ?><br><small><?= e(date('d/m', strtotime($tgl))) ?></small></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="card">
    <div class="card-head"><h2>Pengajuan Izin Menunggu Persetujuan</h2><a class="btn sm" href="<?= url('views/izin_approval.php') ?>">Lihat semua</a></div>
    <div class="table-wrap"><table>
      <thead><tr><th>Siswa</th><th>Kelas</th><th>Jenis</th><th>Tanggal</th></tr></thead>
      <tbody>
      <?php foreach ($izinBaru as $i): ?>
        <tr><td><?= e($i['nama']) ?></td><td><?= e($i['nama_kelas']) ?></td><td><?= e(ucfirst($i['jenis'])) ?></td>
            <td><?= e(tgl_id($i['tanggal_mulai'])) ?><?= $i['tanggal_mulai'] !== $i['tanggal_selesai'] ? ' – ' . e(tgl_id($i['tanggal_selesai'])) : '' ?></td></tr>
      <?php endforeach; if (!$izinBaru): ?>
        <tr><td colspan="4" class="empty">Tidak ada pengajuan yang menunggu.</td></tr>
      <?php endif; ?>
      </tbody>
    </table></div>
  </div>
<?php endif; ?>

<?php include __DIR__ . '/layout/footer.php'; ?>
