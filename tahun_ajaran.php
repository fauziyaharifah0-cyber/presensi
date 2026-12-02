<?php
require_once __DIR__ . '/../config/auth.php';
$user = require_login(['admin']);
$pageTitle = 'Tahun Ajaran';

$q = trim($_GET['q'] ?? ''); $like = "%$q%";
$total = (int)db_one($conn, "SELECT COUNT(*) c FROM tahun_ajaran WHERE nama LIKE ?", 's', [$like])['c'];
[$page, $pages, $offset] = paginate_info($total);
$rows = db_all($conn, "SELECT * FROM tahun_ajaran WHERE nama LIKE ? ORDER BY nama DESC, semester DESC LIMIT $offset, " . PER_PAGE, 's', [$like]);
include __DIR__ . '/layout/header.php';
?>
<?php include __DIR__ . '/layout/tabs.php'; ?>
<div class="card">
  <div class="card-head">
    <form class="toolbar" method="get" onsubmit="return false"><input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari tahun ajaran..." data-live-search></form>
    <button class="btn primary" type="button" data-modal-open="m-ta" data-title="Tambah Tahun Ajaran">+ Tambah</button>
  </div>
  <div id="table-container">
    <div class="table-wrap"><table>
      <thead><tr><th>No</th><th>Tahun Ajaran</th><th>Semester</th><th>Status</th><th>Aksi</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $n => $r): ?>
        <tr>
          <td><?= $offset + $n + 1 ?></td><td><?= e($r['nama']) ?></td><td><?= e($r['semester']) ?></td>
          <td><?= $r['is_aktif'] ? '<span class="badge ok">Aktif</span>' : '<span class="badge info">Nonaktif</span>' ?></td>
          <td>
            <button class="btn sm" type="button" data-modal-open="m-ta" data-title="Ubah Tahun Ajaran"
                    data-fill="<?= e(json_encode(['id' => $r['id'], 'nama' => $r['nama'], 'semester' => $r['semester'], 'is_aktif' => $r['is_aktif']])) ?>">Ubah</button>
            <form class="inline" method="post" action="<?= url('actions/tahun_ajaran.php') ?>">
              <?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <button class="btn sm danger" data-confirm="Hapus tahun ajaran ini?">Hapus</button>
            </form>
          </td>
        </tr>
      <?php endforeach; if (!$rows): ?><tr><td colspan="5" class="empty">Data tidak ditemukan.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
    <?= pagination_html($page, $pages) ?>
  </div>
</div>
<div class="modal" id="m-ta"><div class="modal-box">
  <h3 data-modal-title>Tambah Tahun Ajaran</h3>
  <form method="post" action="<?= url('actions/tahun_ajaran.php') ?>" data-validate novalidate>
    <?= csrf_field() ?><input type="hidden" name="aksi" value="simpan"><input type="hidden" name="id" value="">
    <div class="form-row"><label>Tahun Ajaran</label><input type="text" name="nama" required placeholder="2026/2027" pattern="[0-9]{4}/[0-9]{4}" data-pattern-msg="Format: 2026/2027"></div>
    <div class="form-row"><label>Semester</label><select name="semester" required><option value="Ganjil">Ganjil</option><option value="Genap">Genap</option></select></div>
    <div class="form-row"><label>Status</label><select name="is_aktif"><option value="0">Nonaktif</option><option value="1">Aktif</option></select>
      <div class="hint">Hanya satu tahun ajaran yang boleh aktif.</div></div>
    <div class="modal-actions"><button type="button" class="btn" data-modal-close>Batal</button><button class="btn primary">Simpan</button></div>
  </form>
</div></div>
<?php include __DIR__ . '/layout/footer.php'; ?>
