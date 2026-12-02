<?php
/**
 * Koneksi database (MySQLi). Sesuaikan konstanta di bawah dengan server Anda.
 * File database.sql ada di folder /database (terpisah dari kode program).
 */
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'db_presensi_izin');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    error_log('DB connection failed: ' . $e->getMessage());
    http_response_code(500);
    exit('Koneksi database gagal. Pastikan database.sql sudah diimport dan config/database.php sudah benar.');
}
