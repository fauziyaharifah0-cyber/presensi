<?php
require_once '../config/auth.php'; require_login(['admin', 'wali_kelas']); $judul = 'Input Presensi';
$wali = user_aktif()['role'] === 'wali_kelas';
$idk = $wali ? kelas_wali() : (int)($_GET['kelas'] ?? 0);
$tgl = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['tanggal'] ?? '') ? $_GET['tanggal'] : date('Y-m-d');
$idj = (int)($_GET['jadwal'] ?? 0); $ST = ['Hadir', 'Izin', 'Sakit', 'Alfa'];
$jadwal = $idk ? opsi("SELECT id_jadwal,CONCAT(hari,' - ',mata_pelajaran,' (',jam,')') FROM jadwal WHERE id_kelas=$idk") : [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($jadwal[$idj])) {
  foreach (($_POST['status'] ?? []) as $uid => $st) {
    $uid = (int)$uid; if (!in_array($st, $ST) || !scalar("SELECT COUNT(*) FROM users WHERE id_user=$uid AND id_kelas=$idk AND role='siswa'")) continue;
    stmt("DELETE FROM presensi WHERE id_user=? AND id_jadwal=? AND tanggal=?", [$uid, $idj, $tgl]);
    stmt("INSERT INTO presensi (id_user,id_jadwal,tanggal,status,keterangan) VALUES (?,?,?,?,?)", [$uid, $idj, $tgl, $st, trim($_POST['ket'][$uid] ?? '') ?: null]);
  }
  flash('Presensi tersimpan.'); header('Location: ' . $_SERVER['REQUEST_URI']); exit;
}
require 'layout_top.php'; echo flash(); ?>
<div class="panel"><form method="get" class="grid-form">
<?php if (!$wali): ?><label>Kelas<select name="kelas" onchange="this.form.jadwal.value='';this.form.submit()"><option value="">- Pilih -</option>
<?php foreach (opsi("SELECT id_kelas,nama_kelas FROM kelas") as $k => $l): ?><option value="<?= $k ?>" <?= $k == $idk ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></label><?php endif; ?>
<label>Tanggal<input type="date" name="tanggal" value="<?= e($tgl) ?>" onchange="this.form.submit()"></label>
<label>Jadwal<select name="jadwal" onchange="this.form.submit()"><option value="">- Pilih -</option>
<?php foreach ($jadwal as $k => $l): ?><option value="<?= $k ?>" <?= $k == $idj ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></label></form></div>
<?php if (isset($jadwal[$idj])):
  $rs = mysqli_stmt_get_result(stmt("SELECT u.id_user,u.nama,p.status,p.keterangan FROM users u LEFT JOIN presensi p ON p.id_user=u.id_user AND p.id_jadwal=? AND p.tanggal=? WHERE u.role='siswa' AND u.id_kelas=? ORDER BY u.nama", [$idj, $tgl, $idk])); ?>
<div class="panel"><form method="post"><div class="table-wrap"><table><tr><th>No</th><th>Nama</th><th>Status</th><th>Keterangan</th></tr>
<?php $no = 0; while ($r = mysqli_fetch_assoc($rs)): ?><tr><td><?= ++$no ?></td><td><?= e($r['nama']) ?></td>
<td><select name="status[<?= $r['id_user'] ?>]"><?php foreach ($ST as $s): ?><option <?= ($r['status'] ?? 'Hadir') === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select></td>
<td><input name="ket[<?= $r['id_user'] ?>]" value="<?= e($r['keterangan']) ?>"></td></tr><?php endwhile; ?>
<?php if ($no === 0): ?><tr><td colspan="4">Belum ada siswa di kelas ini.</td></tr><?php endif; ?></table></div>
<p><button class="btn btn-sm">Simpan presensi</button></p></form></div>
<?php else: ?><div class="panel">Pilih <?= $wali ? '' : 'kelas, ' ?>tanggal, dan jadwal untuk mengisi presensi.</div><?php endif;
require 'layout_bottom.php';
