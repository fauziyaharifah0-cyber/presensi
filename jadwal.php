<?php
require_once '../config/auth.php'; require_once '../config/crud.php'; require_login('admin'); $judul = 'Kelas & Jadwal';
$hari = array_combine(['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'], ['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu']);
require 'layout_top.php';
crud(['table'=>'jadwal','pk'=>'id_jadwal','title'=>'Jadwal','tabs'=>['kelas.php'=>'Kelas','jadwal.php'=>'Jadwal Pelajaran','tahun.php'=>'Tahun Ajaran'],
 'fields'=>[['name'=>'id_kelas','label'=>'Kelas','type'=>'select','opt'=>opsi("SELECT id_kelas,nama_kelas FROM kelas"),'req'=>1],
  ['name'=>'id_tahun','label'=>'Tahun ajaran','type'=>'select','opt'=>opsi("SELECT id_tahun,CONCAT(tahun,' ',semester) FROM tahun_ajaran"),'req'=>1],
  ['name'=>'hari','label'=>'Hari','type'=>'select','opt'=>$hari,'req'=>1],['name'=>'mata_pelajaran','label'=>'Mata pelajaran','type'=>'text','req'=>1],['name'=>'jam','label'=>'Jam (07:00-09:30)','type'=>'text','req'=>1]],
 'sql'=>"SELECT j.*,k.nama_kelas,CONCAT(t.tahun,' ',t.semester) ta FROM jadwal j INNER JOIN kelas k ON k.id_kelas=j.id_kelas INNER JOIN tahun_ajaran t ON t.id_tahun=j.id_tahun",
 'search'=>['k.nama_kelas','j.mata_pelajaran','j.hari'],'cols'=>['nama_kelas'=>'Kelas','hari'=>'Hari','mata_pelajaran'=>'Mata pelajaran','jam'=>'Jam','ta'=>'Tahun ajaran']]);
require 'layout_bottom.php';
