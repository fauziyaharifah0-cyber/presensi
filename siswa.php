<?php
require_once __DIR__ . '/../config/auth.php';
$user = require_login(['admin']);
$pageTitle = 'Data Siswa';

$q = trim($_GET['q'] ?? '');
$kelasId = (int)($_GET['kelas_id'] ?? 0);
$like = "%$q%";
$where = "(u.nama LIKE ? OR s.nis LIKE ? OR u.username LIKE ?)";
$types = 'sss'; $params = [$like, $like, $like];
if ($kelasId) { $where .= ' AND s.kelas_id = ?'; $types .= 'i'; $params[] = $kelasId; }

$total = (int)db_one($conn, "SELECT COUNT(*) c FROM siswa s INNER JOIN users u ON u.id = s.user_id WHERE $where", $types, $params)['c'];
[$page, $pages, $offset] = paginate_info($total);
$rows = db_all($conn, "SELECT s.id, s.nis, s.kelas_id, u.nama, u.username, k.nama_kelas
                       FROM siswa s INNER JOIN users u ON u.id = s.user_id INNER JOIN kelas k ON k.id = s.kelas_id
                       WHERE $where ORDER BY k.nama_kelas, u.nama LIMIT $offset, " . PER_PAGE, $types, $params);
$kelasList = db_all($conn, "SELECT k.id, k.nama_kelas, t.nama ta FROM kelas k INNER JOIN tahun_ajaran t ON t.id = k.tahun_ajaran_id ORDER BY t.is_aktif DESC, k.nama_kelas");
include __DIR__ . '/layout/header.php';
?>
<div class="card">
  <div class="card-head">
    <form class="toolbar" method="get" onsubmit="return false">
      <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari nama / NIS..." data-live-search>
      <select name="kelas_id" data-live-search>
        <option value="">Semua kelas</option>
        <?php foreach ($kelasList as $k): ?><option value="<?= (int)$k['id'] ?>" <?= $kelasId === (int)$k['id'] ? 'selected' : '' ?>><?= e($k['nama_kelas'] . ' (' . $k['ta'] . ')') ?></option><?php endforeach; ?>
      </select>
    </form>
    <button class="btn primary" type="button" data-modal-open="m-siswa" data-title="Tambah Siswa">+ Tambah Siswa</button>
  </div>
  <div id="table-container">
    <div class="table-wrap"><table>
      <thead><tr><th>No</th><th>NIS</th><th>Nama</th><th>Username</th><th>Kelas</th><th>Aksi</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $n => $r): ?>
        <tr>
          <td><?= $offset + $n + 1 ?></td><td><?= e($r['nis']) ?></td><td><?= e($r['nama']) ?></td><td><?= e($r['username']) ?></td><td><?= e($r['nama_kelas']) ?></td>
          <td>
            <button class="btn sm" type="button" data-modal-open="m-siswa" data-title="Ubah Siswa"
                    data-fill="<?= e(json_encode(['id' => $r['id'], 'nama' => $r['nama'], 'username' => $r['username'], 'nis' => $r['nis'], 'kelas_id' => $r['kelas_id']])) ?>">Ubah</button>
            <form class="inline" method="post" action="<?= url('actions/siswa.php') ?>">
              <?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <button class="btn sm danger" data-confirm="Hapus siswa <?= e($r['nama']) ?> beserta seluruh presensi & izinnya?">Hapus</button>
            </form>
          </td>
        </tr>
      <?php endforeach; if (!$rows): ?><tr><td colspan="6" class="empty">Data tidak ditemukan.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
    <?= pagination_html($page, $pages) ?>
  </div>
</div>

<div class="modal" id="m-siswa"><div class="modal-box">
  <h3 data-modal-title>Tambah Siswa</h3>
  <form method="post" action="<?= url('actions/siswa.php') ?>" data-validate novalidate>
    <?= csrf_field() ?><input type="hidden" name="aksi" value="simpan"><input type="hidden" name="id" value="">
    <div class="form-row"><label>Nama Lengkap</label><input type="text" name="nama" required maxlength="100"></div>
    <div class="form-grid">
      <div class="form-row"><label>NIS</label><input type="text" name="nis" required pattern="[0-9]{4,20}" data-pattern-msg="NIS berupa angka (4-20 digit)."></div>
      <div class="form-row"><label>Kelas</label>
        <select name="kelas_id" required><option value="">- Pilih -</option>
          <?php foreach ($kelasList as $k): ?><option value="<?= (int)$k['id'] ?>"><?= e($k['nama_kelas'] . ' (' . $k['ta'] . ')') ?></option><?php endforeach; ?>
        </select></div>
    </div>
    <div class="form-row"><label>Username Login</label>
      <input type="text" name="username" required pattern="[A-Za-z0-9_.]{3,30}" data-pattern-msg="3-30 karakter: huruf, angka, titik, underscore."></div>
    <div class="form-row"><label>Password</label>
      <input type="password" name="password" minlength="6" data-required-new autocomplete="new-password">
      <div class="hint">Saat mengubah data, kosongkan jika password tidak diganti.</div></div>
    <div class="modal-actions"><button type="button" class="btn" data-modal-close>Batal</button><button class="btn primary">Simpan</button></div>
  </form>
</div></div>
<?php include __DIR__ . '/layout/footer.php'; ?>
