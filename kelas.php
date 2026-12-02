<?php
require_once '../config/auth.php'; require_once '../config/crud.php'; require_login('admin'); $judul = 'Kelas & Jadwal';
require 'layout_top.php'; crud(['table'=>'kelas','pk'=>'id_kelas','title'=>'Kelas','tabs'=>['kelas.php'=>'Kelas','jadwal.php'=>'Jadwal Pelajaran','tahun.php'=>'Tahun Ajaran'],
 'fields'=>[['name'=>'nama_kelas','label'=>'Nama kelas','type'=>'text','req'=>1],['name'=>'wali_kelas','label'=>'Wali kelas','type'=>'select','opt'=>opsi("SELECT id_user,nama FROM users WHERE role='wali_kelas'"),'null'=>1]],
 'sql'=>"SELECT k.id_kelas,k.nama_kelas,u.nama wali FROM kelas k LEFT JOIN users u ON u.id_user=k.wali_kelas",
 'search'=>['k.nama_kelas','u.nama'],'cols'=>['nama_kelas'=>'Kelas','wali'=>'Wali kelas']]);
require 'layout_bottom.php';
