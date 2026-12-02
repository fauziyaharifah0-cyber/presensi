<?php
/** Folder aplikasi relatif terhadap document root. Ubah jika nama folder berbeda. */
define('BASE_URL', '');
define('MAX_UPLOAD', 2 * 1024 * 1024); // 2 MB
const PER_PAGE = 10;
const HARI_LIST = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function url(string $p = ''): string { return BASE_URL . '/' . ltrim($p, '/'); }
function redirect(string $p): void { header('Location: ' . url($p)); exit; }

/* ---------- Flash message ---------- */
function flash(?string $type = null, ?string $msg = null): ?array {
    if ($type !== null) { $_SESSION['flash'] = ['type' => $type, 'msg' => $msg]; return null; }
    if (isset($_SESSION['flash'])) { $f = $_SESSION['flash']; unset($_SESSION['flash']); return $f; }
    return null;
}
function back(string $page, string $type, string $msg): void { flash($type, $msg); redirect($page); }

/* ---------- CSRF ---------- */
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_verify(): bool {
    return isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string)$_POST['csrf']);
}
/** Dipakai di file actions/: hanya menerima POST + token CSRF valid. */
function require_post(string $fallback = 'views/dashboard.php'): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect($fallback);
    if (!csrf_verify()) back($fallback, 'error', 'Token keamanan tidak valid. Silakan ulangi.');
}

/* ---------- Database helper (prepared statement) ---------- */
function db_exec(mysqli $c, string $sql, string $types = '', array $params = []): mysqli_stmt {
    $s = $c->prepare($sql);
    if ($types !== '') $s->bind_param($types, ...$params);
    $s->execute();
    return $s;
}
function db_all(mysqli $c, string $sql, string $types = '', array $params = []): array {
    $s = db_exec($c, $sql, $types, $params);
    $r = $s->get_result()->fetch_all(MYSQLI_ASSOC);
    $s->close();
    return $r;
}
function db_one(mysqli $c, string $sql, string $types = '', array $params = []): ?array {
    $r = db_all($c, $sql, $types, $params);
    return $r[0] ?? null;
}

/** Daftar kelas yang boleh diakses: admin = semua, wali kelas = kelas miliknya. */
function kelas_boleh(mysqli $c, array $u): array {
    $sql = "SELECT k.id, k.nama_kelas, t.nama AS ta, t.semester
            FROM kelas k INNER JOIN tahun_ajaran t ON t.id = k.tahun_ajaran_id";
    if ($u['role'] === 'admin') return db_all($c, $sql . " ORDER BY t.is_aktif DESC, k.nama_kelas");
    return db_all($c, $sql . " WHERE k.wali_kelas_id = ? ORDER BY t.is_aktif DESC, k.nama_kelas", 'i', [$u['id']]);
}

/* ---------- Pagination ---------- */
function paginate_info(int $total, int $perPage = PER_PAGE): array {
    $pages = max(1, (int)ceil($total / $perPage));
    $page  = min(max(1, (int)($_GET['page'] ?? 1)), $pages);
    return [$page, $pages, ($page - 1) * $perPage];
}
function pagination_html(int $page, int $pages): string {
    if ($pages <= 1) return '';
    $q = $_GET; $h = '<nav class="pagination">';
    for ($i = 1; $i <= $pages; $i++) {
        $q['page'] = $i;
        $h .= '<a class="' . ($i === $page ? 'active' : '') . '" href="?' . e(http_build_query($q)) . '">' . $i . '</a>';
    }
    return $h . '</nav>';
}

/* ---------- Tanggal & tampilan ---------- */
function valid_date(?string $d): ?string {
    if (!$d) return null;
    $x = DateTime::createFromFormat('Y-m-d', $d);
    return ($x && $x->format('Y-m-d') === $d) ? $d : null;
}
function tgl_id(?string $d): string {
    if (!$d) return '-';
    $b = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $t = strtotime($d);
    return date('j', $t) . ' ' . $b[(int)date('n', $t)] . ' ' . date('Y', $t);
}
function tgl_short(?string $d): string { return $d ? date('d-m-Y', strtotime($d)) : '-'; }
function status_label(string $s): string {
    return ['H' => 'Hadir', 'I' => 'Izin', 'S' => 'Sakit', 'A' => 'Alpa',
            'menunggu' => 'Pending', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak'][$s] ?? $s;
}
function badge(string $s): string {
    $cls = ['H' => 'ok', 'I' => 'info', 'S' => 'warn', 'A' => 'bad',
            'menunggu' => 'warn', 'disetujui' => 'ok', 'ditolak' => 'bad'][$s] ?? 'info';
    return '<span class="badge ' . $cls . '">' . e(status_label($s)) . '</span>';
}
function role_label(string $r): string {
    return ['admin' => 'Admin / Kurikulum', 'wali_kelas' => 'Wali Kelas', 'siswa' => 'Siswa'][$r] ?? $r;
}
