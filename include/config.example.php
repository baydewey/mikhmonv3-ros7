<?php
if(substr($_SERVER["REQUEST_URI"], -10) == "config.php"){header("Location:./");};

// CONTOH KONFIGURASI — SALIN KE include/config.php DAN EDIT SESUAI KEBUTUHAN
// JANGAN COMMIT FILE config.php KE GIT (sudah di .gitignore)

// Admin default: mikhmon / 1234
// Router API dibuat via UI (Sessions → Add Router) saat deploy pertama
$data['mikhmon'] = array ('1'=>'mikhmon<|<mikhmon','mikhmon>|>aWNlbA==');

/*
Struktur array router (dibuat otomatis via UI):
$data['NAMA_ROUTER'] = array(
  '1' => 'NAMA_ROUTER!IP_ROUTER',           // format: NAMA!IP
  'NAMA_ROUTER@|@' => 'USERNAME_API',        // username API MikroTik
  'NAMA_ROUTER#|#' => 'PASSWORD_TERENKRIPSI', // gunakan fungsi encrypt() di bawah
  'NAMA_ROUTER%...' => '...',                 // field tambahan (hotspot, dns, currency, dll)
);

// Field lengkap (urutan wajib, diisi oleh UI Settings):
// [1] => 'nama!ip'
// [2] => 'nama@|@username'
// [3] => 'nama#|#encrypted_password'
// [4] => 'nama%hotspot_name'
// [5] => 'nama^dns_name'
// [6] => 'nama&currency'
// [7] => 'nama*reload_interval'
// [8] => 'nama(iface'
// [9] => 'nama)infolp'
// [10] => 'nama=idle_timeout'
// [11] => 'nama@!@livereport_enable'

// Fungsi enkripsi (sama dengan lib/routeros_api.class.php)
// Jalankan di terminal untuk generate password terenkripsi:
// php -r "require 'lib/routeros_api.class.php'; echo encrypt('password_anda');"
// Password default '1234' = aWNlbA==
*/