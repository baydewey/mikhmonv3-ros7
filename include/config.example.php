<?php
if(substr($_SERVER["REQUEST_URI"], -10) == "config.php"){header("Location:./");};

// KONFIGURASI ADMIN DEFAULT
// Router ditambahkan via UI: Sessions > Tambah Router
// JANGAN COMMIT FILE config.php KE GIT (sudah di .gitignore)
// Password dienkripsi via fungsi encrypt() di lib/routeros_api.class.php
// Contoh: encrypt(1234) menghasilkan aWNlbA==

$data['mikhmon'] = array ('1'=>'mikhmon<|<mikhmon','mikhmon>|>aWNlbA==');

// SAAT UI MENAMBAH ROUTER BARU, ENTRY AKAN MUNCUL OTOMATIS DI BAWAH BARIS INI
// (ditulis oleh Mikhmon saat simpan dari halaman Sessions > Tambah Router)