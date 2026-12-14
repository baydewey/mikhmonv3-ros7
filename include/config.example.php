<?php
if(substr($_SERVER["REQUEST_URI"], -10) == "config.php"){header("Location:./");};

// CONTOH KONFIGURASI — SALIN KE include/config.php DAN ISI DATA ROUTER ANDA
// JANGAN COMMIT FILE config.php KE GIT (sudah di .gitignore)

/*
Struktur array router:
$data['NAMA_ROUTER'] = array(
  '1' => 'NAMA_ROUTER!IP_ROUTER',           // format: NAMA!IP
  'NAMA_ROUTER@|@' => 'USERNAME_API',        // username API MikroTik
  'NAMA_ROUTER#|#' => 'PASSWORD_TERENKRIPSI', // gunakan fungsi encrypt() di bawah
  'NAMA_ROUTER%...' => '...',                 // field tambahan (opsional)
);
*/

// Contoh kosong:
$data[''] = array ('1'=>'');

// Fungsi enkripsi (sama dengan lib/routeros_api.class.php)
// Gunakan di script terpisah untuk generate password terenkripsi:
/*
function encrypt($string, $key=128) {
    $result = '';
    for($i=0, $k= strlen($string); $i<$k; $i++) {
        $char = substr($string, $i, 1);
        $keychar = substr($key, ($i % strlen($key))-1, 1);
        $char = chr(ord($char)+ord($keychar));
        $result .= $char;
    }
    return base64_encode($result);
}
echo encrypt('password_anda');
*/