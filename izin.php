<?php
require_once '../config/auth.php'; require_login(['admin', 'wali_kelas']); $judul = 'Verifikasi Izin/Sakit';
$wali = user_aktif()['role'] === 'wali_kelas'; $idk = $wali ? kelas_wali() : 0;
$scope = $wali ? "AND u.id_kelas=$idk" : '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $id = (int)($_POST['id'] ?? 0); $aksi = $_POST['aksi'] ?? '';
  $p = mysqli_fetch_assoc(mysqli_query($conn, "SELECT p.*,u.id_kelas FROM pengajuan_izin p INNER JOIN users u ON u.id_user=p.id_user WHERE p.id_pengajuan=$id AND p.status='Menunggu' $scope"));
  if ($p && in_array($aksi, ['Disetujui', 'Ditolak'])) {
    stmt("UPDATE pengajuan_izin SET status=?,id_verifikator=? WHERE id_pengajuan=?", [$aksi, user_aktif()['id'], $id]);
    if ($aksi === 'Disetujui') terapkan_presensi($p);
    flash("Pengajuan $aksi.");
  } else flash('Pengajuan tidak ditemukan atau sudah diproses.', 'err');
  header('Location: izin.php'); exit;
}
$fs = in_array($_GET['status'] ?? '', ['Menunggu', 'Disetujui', 'Ditolak']) ? $_GET['status'] : '';
$rs = mysqli_stmt_get_result(stmt("SELECT p.*,u.nama,k.nama_kelas FROM pengajuan_izin p INNER JOIN users u ON u.id_user=p.id_user LEFT JOIN kelas k ON k.id_kelas=u.id_kelas WHERE 1=1 $scope" . ($fs ? " AND p.status=?" : '') . " ORDER BY p.id_pengajuan DESC", $fs ? [$fs] : []));
require 'layout_top.php'; echo flash(); ?>
<div class="panel"><form method="get" class="search"><select name="status" onchange="this.form.submit()"><option value="">Semua status</option>
<?php foreach (['Menunggu', 'Disetujui', 'Ditolak'] as $s): ?><option <?= $fs === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select></form>
<div class="table-wrap"><table><tr><th>Siswa</th><th>Kelas</th><th>Jenis</th><th>Tanggal</th><th>Alasan</th><th>Bukti</th><th>Status</th><th>Aksi</th></tr>
<?php $n = 0; while ($r = mysqli_fetch_assoc($rs)): $n++; ?><tr><td><?= e($r['nama']) ?></td><td><?= e($r['nama_kelas']) ?></td><td><?= e($r['jenis']) ?></td>
<td><?= e($r['tgl_mulai']) ?> s/d <?= e($r['tgl_selesai']) ?></td><td><?= e($r['alasan']) ?></td>
<td><?= $r['bukti_file'] ? '<a target="_blank" href="../uploads/' . e($r['bukti_file']) . '">Lihat</a>' : '-' ?></td>
<td><span class="tag <?= e($r['status']) ?>"><?= e($r['status']) ?></span></td>
<td class="row-actions"><?php if ($r['status'] === 'Menunggu'): foreach (['Disetujui' => '', 'Ditolak' => 'btn-red'] as $a => $cl): ?>
<form method="post"><input type="hidden" name="id" value="<?= $r['id_pengajuan'] ?>"><input type="hidden" name="aksi" value="<?= $a ?>"><button class="btn btn-sm <?= $cl ?>"><?= $a === 'Disetujui' ? 'Setujui' : 'Tolak' ?></button></form>
<?php endforeach; else: ?>-<?php endif; ?></td></tr><?php endwhile; if (!$n) echo '<tr><td colspan="8">Belum ada pengajuan.</td></tr>'; ?></table></div></div>
<?php require 'layout_bottom.php';
