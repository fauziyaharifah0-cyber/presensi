<?php
// Mesin CRUD generik: tambah, ubah, hapus, cari, pagination
function crud($c) {
  global $conn; $pk = $c['pk']; $tbl = $c['table']; $self = basename($_SERVER['PHP_SELF']);
  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? '';
    if (($_POST['act'] ?? '') === 'delete') {
      if (!empty($c['protect_self']) && $id == user_aktif()['id']) { flash('Akun yang sedang dipakai tidak bisa dihapus.', 'err'); }
      else { $en = mysqli_stmt_errno(stmt("DELETE FROM $tbl WHERE $pk=?", [$id])); flash($en ? 'Data tidak dapat dihapus karena masih dipakai data lain.' : 'Data dihapus.', $en ? 'err' : 'ok'); }
    } else {
      $vals = []; $err = '';
      foreach ($c['fields'] as $f) {
        $v = trim($_POST[$f['name']] ?? '');
        if ($f['type'] === 'password') {
          if ($v === '' && $id) continue;
          if (strlen($v) < 6) $err = 'Password minimal 6 karakter.'; else $v = password_hash($v, PASSWORD_DEFAULT);
        } elseif ($v === '' && !empty($f['req'])) $err = $f['label'] . ' wajib diisi.';
        if ($v === '' && !empty($f['null'])) $v = null;
        $vals[$f['name']] = $v;
      }
      if ($err) flash($err, 'err');
      else {
        $vals += $c['fixed'] ?? []; $cols = array_keys($vals);
        $st = $id ? stmt("UPDATE $tbl SET " . implode(',', array_map(fn($k) => "$k=?", $cols)) . " WHERE $pk=?", [...array_values($vals), $id])
                  : stmt("INSERT INTO $tbl (" . implode(',', $cols) . ") VALUES (" . implode(',', array_fill(0, count($cols), '?')) . ")", array_values($vals));
        $en = mysqli_stmt_errno($st);
        flash($en == 1062 ? 'Data duplikat (username sudah dipakai).' : ($en ? 'Gagal menyimpan data.' : 'Data tersimpan.'), $en ? 'err' : 'ok');
      }
    }
    $q = $_GET; unset($q['edit']); header('Location: ' . $self . ($q ? '?' . http_build_query($q) : '')); exit;
  }
  $edit = isset($_GET['edit']) ? mysqli_fetch_assoc(mysqli_stmt_get_result(stmt("SELECT * FROM $tbl WHERE $pk=?", [$_GET['edit']]))) : null;
  if (!empty($c['tabs'])) { echo '<div class="tabs">'; foreach ($c['tabs'] as $f => $l) echo '<a class="' . ($f === $self ? 'on' : '') . '" href="' . $f . '">' . e($l) . '</a>'; echo '</div>'; }
  echo flash();
  echo '<div class="panel"><h3>' . ($edit ? 'Ubah ' : 'Tambah ') . e($c['title']) . '</h3><form method="post" data-validate novalidate class="grid-form"><input type="hidden" name="act" value="save"><input type="hidden" name="id" value="' . e($edit[$pk] ?? '') . '"><div class="alert err" id="js-error" hidden style="grid-column:1/-1"></div>';
  foreach ($c['fields'] as $f) {
    $n = $f['name']; $v = $f['type'] === 'password' ? '' : ($edit[$n] ?? '');
    $req = !empty($f['req']) && !($f['type'] === 'password' && $edit) ? ' required' : '';
    echo '<label>' . e($f['label']);
    if ($f['type'] === 'select') {
      echo '<select name="' . $n . '"' . $req . '><option value="">- Pilih -</option>';
      foreach ($f['opt'] as $k => $l) echo '<option value="' . e($k) . '"' . ((string)$v === (string)$k ? ' selected' : '') . '>' . e($l) . '</option>';
      echo '</select>';
    } else echo '<input type="' . $f['type'] . '" name="' . $n . '" value="' . e($v) . '"' . $req . ($f['type'] === 'password' && $edit ? ' placeholder="Kosongkan jika tidak diubah"' : '') . '>';
    echo '</label>';
  }
  echo '<div class="row-actions"><button class="btn btn-sm" type="submit">Simpan</button>' . ($edit ? ' <a class="btn btn-sm btn-gray" href="' . $self . '">Batal</a>' : '') . '</div></form></div>';

  $per = 8; $pg = max(1, (int)($_GET['page'] ?? 1)); $q = trim($_GET['q'] ?? ''); $where = $c['where'] ?? '1=1'; $p = [];
  if ($q !== '') { $w = []; foreach ($c['search'] as $s) { $w[] = "$s LIKE ?"; $p[] = "%$q%"; } $where .= ' AND (' . implode(' OR ', $w) . ')'; }
  $total = (int)mysqli_fetch_row(mysqli_stmt_get_result(stmt("SELECT COUNT(*) FROM ({$c['sql']} WHERE $where) t", $p)))[0];
  $pages = max(1, (int)ceil($total / $per)); $pg = min($pg, $pages);
  $rs = mysqli_stmt_get_result(stmt("{$c['sql']} WHERE $where ORDER BY $pk DESC LIMIT $per OFFSET " . (($pg - 1) * $per), $p));
  echo '<div class="panel"><form method="get" class="search">';
  foreach ($_GET as $k => $v) if (!in_array($k, ['q', 'page', 'edit'])) echo '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
  echo '<input type="search" name="q" placeholder="Cari..." value="' . e($q) . '"><button class="btn btn-sm">Cari</button></form><div class="table-wrap"><table><tr><th>No</th>';
  foreach ($c['cols'] as $l) echo '<th>' . e($l) . '</th>';
  echo '<th>Aksi</th></tr>'; $no = ($pg - 1) * $per;
  if ($total === 0) echo '<tr><td colspan="' . (count($c['cols']) + 2) . '">Data belum ada.</td></tr>';
  while ($r = mysqli_fetch_assoc($rs)) {
    echo '<tr><td>' . ++$no . '</td>'; foreach ($c['cols'] as $k => $l) echo '<td>' . e($r[$k]) . '</td>';
    $eq = $_GET; $eq['edit'] = $r[$pk]; unset($eq['page']);
    echo '<td class="row-actions"><a class="btn btn-sm" href="?' . e(http_build_query($eq)) . '">Ubah</a> <form method="post" onsubmit="return confirm(\'Hapus data ini?\')"><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="' . e($r[$pk]) . '"><button class="btn btn-sm btn-red">Hapus</button></form></td></tr>';
  }
  echo '</table></div><div class="pager">';
  for ($i = 1; $i <= $pages; $i++) echo '<a class="' . ($i === $pg ? 'on' : '') . '" href="?' . e(http_build_query(array_merge($_GET, ['page' => $i]))) . '">' . $i . '</a>';
  echo '</div></div>';
}
