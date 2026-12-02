<?php
require_once __DIR__ . '/../config/auth.php';
$user = require_login(['admin', 'wali_kelas']);
$pageTitle = 'Persetujuan Izin / Sakit';

$status = $_GET['status'] ?? 'menunggu';
if (!in_array($status, ['menunggu', 'disetujui', 'ditolak', ''], true)) $status = 'menunggu';
$q = trim($_GET['q'] ?? ''); $like = "%$q%";

$where = '(u.nama LIKE ? OR s.nis LIKE ?)'; $types = 'ss'; $params = [$like, $like];
if ($status !== '') { $where .= ' AND i.status = ?'; $types .= 's'; $params[] = $status; }
if ($user['role'] === 'wali_kelas') { $where .= ' AND k.wali_kelas_id = ?'; $types .= 'i'; $params[] = $user['id']; }

$from = "FROM izin i INNER JOIN siswa s ON s.id = i.siswa_id INNER JOIN users u ON u.id = s.user_id INNER JOIN kelas k ON k.id = s.kelas_id";
$total = (int)db_one($conn, "SELECT COUNT(*) c $from WHERE $where", $types, $params)['c'];
[$page, $pages, $offset] = paginate_info($total);
$rows = db_all($conn, "SELECT i.*, u.nama, s.nis, k.nama_kelas $from WHERE $where
                       ORDER BY FIELD(i.status,'menunggu','disetujui','ditolak'), i.created_at DESC LIMIT $offset, " . PER_PAGE, $types, $params);
include __DIR__ . '/layout/header.php';
?>
<div class="card">
  <form class="toolbar" method="get" onsubmit="return false" style="margin-bottom:1rem">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari nama / NIS..." data-live-search>
    <select name="status" data-live-search>
      <?php foreach (['menunggu' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', '' => 'Semua status'] as $v => $l): ?>
        <option value="<?= e($v) ?>" <?= $status === (string)$v ? 'selected' : '' ?>><?= e($l) ?></option>
      <?php endforeach; ?>
    </select>
  </form>
  <div id="table-container">
    <div class="table-wrap"><table>
      <thead><tr><th>Siswa</th><th>Kelas</th><th>Jenis</th><th>Tanggal</th><th>Status</th><th>Aksi</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r):
        $rentang = tgl_id($r['tanggal_mulai']) . ($r['tanggal_mulai'] !== $r['tanggal_selesai'] ? ' – ' . tgl_id($r['tanggal_selesai']) : '');
        $fill = [
          'id' => $r['id'], 'nama' => $r['nama'] . ' (' . $r['nis'] . ')', 'kelas' => $r['nama_kelas'],
          'jenis_txt' => ucfirst($r['jenis']), 'rentang' => $rentang, 'alasan' => $r['alasan'],
          'bukti' => $r['bukti_foto'] ? url('uploads/izin/' . rawurlencode($r['bukti_foto'])) : '',
          'catatan_approval' => $r['catatan_approval'] ?? '', 'status_txt' => status_label($r['status']),
          'pending' => $r['status'] === 'menunggu' ? '1' : '',
        ]; ?>
        <tr>
          <td><?= e($r['nama']) ?><div class="hint"><?= e($r['nis']) ?></div></td>
          <td><?= e($r['nama_kelas']) ?></td><td><?= e(ucfirst($r['jenis'])) ?></td><td><?= e($rentang) ?></td>
          <td><?= badge($r['status']) ?></td>
          <td><button class="btn sm <?= $r['status'] === 'menunggu' ? 'primary' : '' ?>" type="button" data-modal-open="m-review" data-fill="<?= e(json_encode($fill)) ?>">
            <?= $r['status'] === 'menunggu' ? 'Tinjau' : 'Detail' ?></button></td>
        </tr>
      <?php endforeach; if (!$rows): ?><tr><td colspan="6" class="empty">Tidak ada pengajuan.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
    <?= pagination_html($page, $pages) ?>
  </div>
</div>

<div class="modal" id="m-review"><div class="modal-box">
  <h3>Detail Pengajuan</h3>
  <dl class="detail">
    <dt>Siswa</dt><dd data-bind="nama"></dd>
    <dt>Kelas</dt><dd data-bind="kelas"></dd>
    <dt>Jenis</dt><dd data-bind="jenis_txt"></dd>
    <dt>Tanggal</dt><dd data-bind="rentang"></dd>
    <dt>Alasan</dt><dd data-bind="alasan"></dd>
    <dt>Status</dt><dd data-bind="status_txt"></dd>
    <dt>Foto Bukti</dt>
    <dd><a data-bind-src="bukti" target="_blank" rel="noopener"><img class="bukti-img" data-bind-src="bukti" alt="Bukti"></a></dd>
  </dl>
  <form method="post" action="<?= url('actions/izin_approval.php') ?>" data-validate novalidate>
    <?= csrf_field() ?><input type="hidden" name="id" value="">
    <div class="form-row" data-bind-show="pending">
      <label>Catatan (wajib jika menolak)</label>
      <input type="text" name="catatan" maxlength="255" placeholder="Contoh: Surat tidak jelas / sudah disetujui">
    </div>
    <div class="form-row" data-bind-show="catatan_approval"><label>Catatan Wali</label><div data-bind="catatan_approval"></div></div>
    <div class="modal-actions">
      <button type="button" class="btn" data-modal-close>Tutup</button>
      <span data-bind-show="pending" style="display:contents">
        <button class="btn danger" name="aksi" value="tolak" data-confirm="Tolak pengajuan ini?">Tolak</button>
        <button class="btn success" name="aksi" value="setujui" data-confirm="Setujui pengajuan? Presensi akan terisi otomatis.">Setujui</button>
      </span>
    </div>
  </form>
</div></div>
<?php include __DIR__ . '/layout/footer.php'; ?>
