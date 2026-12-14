# MIKHMON V3 — baydewey/mikhmonv3-ros7 (Fork)

> **Fork of [laksa19/mikhmonv3](https://github.com/laksa19/mikhmonv3)** — added **RouterOS 7 support**, **production Docker image**, **GHCR publishing**, **reverse-proxy ready deployment**, and **security hardening**.

> **⚠️ Security Audit (2026-12-14):** Removed `include/config.php` from image & git history. Hardcoded router credentials were found in upstream repo — **rotate passwords on affected MikroTik devices** (see [Security Notes](#-security-notes)).

---

## 🚀 Quick Start (Production)

```bash
# 1. Clone this repo
git clone https://github.com/baydewey/mikhmonv3-ros7.git
cd mikhmonv3-ros7

# 2. Create data/config directories
mkdir -p data logs config include

# 3. Extract config templates from image (one-time)
docker run --rm ghcr.io/baydewey/mikhmon:latest cat /etc/nginx/nginx.conf > config/nginx.conf
docker run --rm ghcr.io/baydewey/mikhmon:latest cat /etc/nginx/http.d/default.conf > config/default.conf
docker run --rm ghcr.io/baydewey/mikhmon:latest cat /etc/supervisor/conf.d/supervisord.conf > config/supervisord.conf
docker run --rm ghcr.io/baydewey/mikhmon:latest cat /usr/local/etc/php-fpm.conf > config/php-fpm.conf
docker run --rm ghcr.io/baydewey/mikhmon:latest cat /usr/local/etc/php-fpm.d/www.conf > config/www.conf

# 4. Create router config from template
cp include/config.example.php include/config.php
# Edit include/config.php with your router credentials (NOT committed to git)

# 5. Deploy with Docker Compose
docker compose up -d
```

### Default Test Credentials (for fresh install testing)
The image includes a working default config for testing:
- **Mikhmon Admin:** `mikhmon` / `1234`
- **Test Router:** `router-mikhmon` @ `192.168.0.1` (API user: `mikhmon`, pass: `1234`)

> ⚠️ **Change these immediately in production!** Edit `include/config.php` via UI (Sessions → Settings) or manually.

### Access
- **Local:** `http://localhost:8080` (add `ports: - "8080:8080"` to compose if needed)
- **Production (via Nginx Proxy Manager):** `https://mikhmon.yourdomain.com`
  - SSL: Let's Encrypt wildcard cert
  - Force HTTPS + HSTS enabled

---

## 🐳 Docker Image

| Registry | Image | Tags |
|----------|-------|------|
| **GHCR** | `ghcr.io/baydewey/mikhmon` | `latest`, `v2` |

```bash
docker pull ghcr.io/baydewey/mikhmon:latest
```

**Image details:**
- Base: `php:8.3-fpm-alpine` + `nginx` + `supervisor`
- Non-root user: `mikhmon` (UID 1000)
- Capabilities dropped: `ALL`
- Security: `no-new-privileges:true`
- Exposed port: `8080` (internal) → map to host `127.0.0.1:8080` or via reverse proxy
- **No `config.php` in image** — uses bind mount from host
- **config.php is writable** — bind mount without `:ro` to allow UI edits (add/edit/delete routers)

---

## 📁 Persistent Data (Bind Mounts)

| Host Path | Container Path | Purpose |
|-----------|----------------|---------|
| `./data` | `/var/lib/mikhmon` | **SQLite database** (`settings.db`) — routers, users, profiles, vouchers, sales |
| `./logs` | `/var/log/nginx` | Nginx access/error logs |
| `./config/nginx.conf` | `/etc/nginx/nginx.conf` | Nginx main config (ro) |
| `./config/default.conf` | `/etc/nginx/http.d/default.conf` | Nginx vhost (ro) |
| `./config/supervisord.conf` | `/etc/supervisor/conf.d/supervisord.conf` | Supervisor (ro) |
| `./config/php-fpm.conf` | `/usr/local/etc/php-fpm.conf` | PHP-FPM main (ro) |
| `./config/www.conf` | `/usr/local/etc/php-fpm.d/www.conf` | PHP-FPM pool (ro) |
| `./include/config.php` | `/var/www/html/include/config.php` | Router credentials (**rw**, **gitignored**) |

> **Backup:** Copy `./data/settings.db` + `./include/config.php` — contains all router credentials, user profiles, hotspot/PPP/voucher config, sales records.

---

## ⚙️ Production compose.yaml

```yaml
# compose.yaml (included in this repo)
services:
  mikhmon:
    image: ghcr.io/baydewey/mikhmon:latest
    container_name: mikhmon
    hostname: mikhmon
    restart: unless-stopped
    init: true
    user: "1000:1000"           # non-root
    cap_drop: [ALL]             # drop all caps
    security_opt:
      - no-new-privileges:true
    dns:
      - 172.27.7.254            # AdGuardHome DNS
      - 172.27.7.253
    environment:
      - TZ=Asia/Makassar
    volumes:
      - ./data:/var/lib/mikhmon
      - ./logs:/var/log/nginx
      - ./config/nginx.conf:/etc/nginx/nginx.conf:ro
      - ./config/default.conf:/etc/nginx/http.d/default.conf:ro
      - ./config/supervisord.conf:/etc/supervisor/conf.d/supervisord.conf:ro
      - ./config/php-fpm.conf:/usr/local/etc/php-fpm.conf:ro
      - ./config/www.conf:/usr/local/etc/php-fpm.d/www.conf:ro
      - ./include/config.php:/var/www/html/include/config.php
    networks:
      - reverseproxy-nw
    labels:
      dockhand.name: Mikhmon
      dockhand.url: https://mikhmon.yourdomain.com
      dockhand.tags: network:cyan:router

networks:
  reverseproxy-nw:
    external: true
```

---

## ✨ Fork Enhancements (Not in Upstream)

| Feature | Description |
|---------|-------------|
| **RouterOS 7 API support** | Updated API class for ROS 7.x (legacy ROS 6 still works) |
| **GHCR image** | Pre-built, multi-tag image on `ghcr.io/baydewey/mikhmon` |
| **Production compose** | Bind mounts, non-root, cap-drop, DNS, labels, reverse-proxy network |
| **PHP 8.3 + Alpine** | Modern runtime, smaller attack surface |
| **Security hardening** | `user: 1000:1000`, `cap_drop: ALL`, `no-new-privileges`, read-only config mounts |
| **Nginx Proxy Manager ready** | Works with wildcard cert (`*.yourdomain.com`), force SSL, HSTS |
| **AdGuardHome DNS** | Uses local DNS resolvers (172.27.7.254/253) for internal resolution |
| **Dockhand integration** | Labels for service discovery (`dockhand.name`, `dockhand.url`, `dockhand.tags`) |
| **Healthcheck ready** | Add `/health` endpoint in PHP for Docker healthcheck (optional) |
| **Timezone preset** | `TZ=Asia/Makassar` (change via `.env`) |
| **No secrets in image** | `config.php` excluded via `.dockerignore`, provided at runtime via bind mount |
| **Writable config.php** | Bind mount without `:ro` allows UI to add/edit/delete routers |
| **Default test config** | Pre-configured admin + test router for fresh install verification |

---

## 🔧 Configuration

### Environment Variables
Create `.env` in stack root:
```bash
TZ=Asia/Makassar
# WFS_ADMIN_PW=your_strong_password  # if using init script
```

### Router Config (`include/config.php`)
1. Copy template: `cp include/config.example.php include/config.php`
2. Edit with your router details:
```php
$data['YOUR_ROUTER'] = array(
  '1' => 'YOUR_ROUTER!192.168.x.x',      // Router name + IP
  'YOUR_ROUTER@|@' => 'api_username',    // API username
  'YOUR_ROUTER#|#' => 'encrypted_pass',  // Use encrypt() function
  // ... other fields
);
```
3. Generate encrypted password:
```bash
php -r "require 'lib/routeros_api.class.php'; echo encrypt('your_password');"
```
4. **Never commit `config.php`** — already in `.gitignore`

### Nginx Proxy Manager
1. Add Proxy Host: `mikhmon.yourdomain.com` → `http://mikhmon:8080`
2. SSL: Let's Encrypt wildcard cert (`*.yourdomain.com`)
3. Enable: Force SSL, HTTP/2, HSTS, Block Common Exploits

---

## 🔒 Security Notes

### Credential Rotation Required
The upstream repository contained hardcoded router credentials in `include/config.php` with weak XOR+base64 encryption (key=128). This fork:

1. **Removed `config.php` from git history** via `git filter-repo`
2. **Excluded from Docker image** via `.dockerignore`
3. **Added `config.example.php`** as safe template
4. **Updated `.gitignore`** to prevent future commits

**If you used the default credentials from upstream, rotate passwords on these MikroTik devices:**
- Router `mikhmon` (user: `mikhmon`, pass: `icel`)
- Router `Wai-Fi` @ `192.168.0.1` (user: `mikbotam`)

### Image Security
- Runs as non-root UID 1000
- All capabilities dropped (`cap_drop: ALL`)
- No new privileges (`no-new-privileges:true`)
- Config mounts read-only (except `config.php` which is writable for UI edits)
- Secrets only in runtime bind mounts (not in image layers)

---

## 📦 Backup / Restore

```bash
# Backup (includes router config)
tar -czf mikhmon-backup-$(date +%F).tar.gz data/ config/ include/config.php

# Restore
tar -xzf mikhmon-backup-2026-12-14.tar.gz
docker compose up -d
```

---

## 🔄 Update Image

```bash
docker pull ghcr.io/baydewey/mikhmon:latest
docker compose up -d --force-recreate
```

---

## 📜 Original Changelog (Upstream)

*Preserved from [laksa19/mikhmonv3](https://github.com/laksa19/mikhmonv3):*

### Download update.zip
[update.zip](https://raw.githubusercontent.com/laksa19/laksa19.github.io/master/download/update.zip){:target="_blank"}

### Changelog

#### Update 06-30 2021 V3.20
1. Perbaikan typo script profile `on-login`.
   - Silakan update user profile dari Mikhmon, dengan cara membuka tiap user profile, kemudian klik Save.

#### Update 24-01 2021
1. Added docker-compose.yml for test-lab. added mikrotik routeros image.
   - git clone project
   - open project folder in terminal
   - run terminal command --> docker-compose up -d
   - go to localhost:8081. write ip address 192.168.88.1. write password 12345. apply configuration.
   - go to localhost:8080. user:mikhmon password:1234. add router. ip address 172.27.0.7, user:admin, password: 12345. write 'test' other inputs.last click save button
   - for stop --> docker-compose down

#### Update 09-08 2020 V3.19
1. Penambahan jumlah sisa voucher di "option comment" laman user list.

#### Update 04-07 2020
1. Added Dockerfile for test
   - git clone project
   - docker build --tag mikhmonv3 .
   - docker run --rm -i -t -p 8080:80 --name="mkhmn1" mikhmonv3
   - go to localhost:8080

#### Update 08-16 2019 V3.18
1. Penambahan harga jual. (Harga yang tampil di voucher)
   *update user profile isi harga jual(selling price) dan update juga template vouchernya, silakan download di [website](https://laksa19.github.io/?mikhmon/v3/voucher)
2. Untuk pengguna Termux, uninstall Mikhmon kemudian install lagi.

#### Update 08-06 2019 V3.17
1. Perbaikan live report.
2. Perbaikan generate users.
3. Penambahan idle tileout (auto logout).
4. Penambahan ping IP Mikrotik di session settings.

#### Update 07-14 2019 V3.16
1. Penambahan address pool di add user profile dan edit user profile
2. Notif new update di admin settings

#### Update 07-02 2019 V3.15
1. Update RouterOS API for support v6.45.x

#### Update 05-09 2019 V3.14
1. Perbaikan time zone untuk print / quick print.
2. Penambahan input comment setelah comment user berubah menjadi tanggal expired.

#### Update 04-06 2019 V3.13 r7
1. Perbaikan add user profile (gagal membuat monitor profile di scheduler).
2. Perbaikan edit profile (remove monitor profile untuk expired mode none).
3. Penambahan indikator monitor profile di laman list user profile dan edit user profile (Green = Monitor Profile aktif, Orange = Monitor Profile tidak aktif).
   `Monitor Profile adalah scheduler yang mengecek expired user`

#### Update 04-02 2019 V3.13 r6
1. Perbaikan penghitungan tanggal dan jam monitor user profile.
2. Perubahan global function ke local function.
   Silakan diupdate kembali user profilenya. (buka user profile dari Mikhmon, simpan kembali masing-masing user profile).
   Setelah update user profile hapus semua environment (system -> scripts -> environment).

#### Update 03-31 2019 V3.13 r5
1. Perbaikan user profile. (user expired dipergantian bulan). Silakan diupdate kembali user profilenya.
   [https://github.com/laksa19/mikhmonv3/issues/5](https://github.com/laksa19/mikhmonv3/issues/5)

#### Update 03-30 2019 V3.13 r4
1. Perbaikan edit user.
2. Penambahan nama profile di filter comment (user list).
3. Penambahan hapus expired user (klik expired pada kolom comment user list).
4. Perbaikan print laporan penjualan.

#### Update 03-27 2019 V3.13 r3
1. Perbaikan edit profile.
2. Perbaikan userlist (dobel comment di pilihan/filter user berdasarkan comment).
3. Penambahan changelog di laman About.

#### Update 03-22 2019 V3.13 r2
1. Perbaikan user profile, untuk data penjualan dobel (user 2 digit angka). Silakan diupdate kembali user profilenya.

#### Update 03-21 2019 V3.13 r1
1. Perbaikan user profile, untuk data penjualan tidak muncul di Mikhmon. Silakan diupdate kembali user profilenya.

#### Update 03-20 2019 V3.13
1. Perbaikan QR Code. Tidak lagi menggunakan Google chart API.
2. Perubahan variable QR Code menjadi `<?= $qrcode ?>` tanpa tag `<img>`.
   ! Perlu penyesuaian untuk template hotspot, ubah `<img src="<?= $qrcode ?>">` menjadi `<?= $qrcode ?>` tanpa tag `<img>`. Bagi yang menggunakan template default bisa reset template default untuk menyesuaikan QR Code.
3. Penghapusan Grace period.
4. Penghapusan info start dan end user.
5. Perubahan mode expired.
   Mode baru ini tidak lagi menggunakan scheduler per user. Sebagai gantinya informasi tanggal expired akan dipindahkan ke comment user setelah login. Silakan update user profile agar dapat menggunakan mode expired yang baru.
6. Cek status voucher tidak bisa untuk user yang masih menggunakan profile dengan mode expired versi 3.12.

#### Update 03-12 2019 V3.12 r1
1. Perbaikan user profile. Meminimalisir user terhapus sesaat setelah login. !Silakan update user profile dari Mikhmon.

#### Update 03-08 2019 V3.12
1. Perbaikan remove session.
2. Penambahan print untuk report
3. Penambahan filter berdasarkan comment dan range tanggal. (Mikhmon Online).

#### Update 02-14 2019 V3.11
1. Perbaikan dashboard blank.
2. Penggantian Print Bluetooth dengan Quick Printer
3. Penambahan Quick Print. Panduan, https://youtu.be/KGAsHU0qOBA

#### Update 02-06 2019 V3.10
1. Perbaikan delete logo.
2. Penambahan pilihan bahasa.
3. Dukungan untuk print voucher dari Android. Telah diuji untuk Zjiang Printer Thermal Bluetooth - ZJ-5802. Panduan, https://laksa19.github.io/printBT.html

#### Update 02-01 2019 V3.9 r3
1. Perbaikan cek empty session laman admin
2. Perbaikan resume report, untuk menampilkan resume bulan sebelumnya.

#### Update 01-29 2019 V3.9 r2
1. Perbaikan load time laman dashboard.
2. Perbaikan laman upload logo.

#### Update 01-29 2019 V3.9 r1
1. Perbaikan template voucher editor.
2. Penambahan short tabel.
3. Perbaikan reset hotspot user.

#### Update 01-27-2019 V3.9
1. Perbaikan CSS, penambahan tema Blue dan Green.
2. Cek Koneksi sebelum masuk dashboard dan berganti session.
3. Penambahan Indikator session Mikhmon yang aktif.
4. Penambahan fitur Resume Report.

#### Update 01-22-2019 V3.8
1. Perbaikan Theme.
2. Traffic dashboard dengan Highchart.
3. Penambahan fitur Traffic Monitor.

#### Update 01-17-2019 V3.7
1. Penambahan Light Theme.
2. Penambahan menu penggantian tema di navbar.

#### Update 12-21-2018 V3.6 r1
1. Penambahan Live Report

#### Update 12-1-2018 V3.6
1. Penambahan progress bar.
2. Enable price use decimal (.).
3. Filter report by prefix.
4. Export user to script.
5. Export user to csv.
6. Penggantian kolom print menjadi tombol dan penambahan pilihan comment di user list.
7. Perubahan cara print voucher dari user list.
8. Beautify template editor dan penambahan tombol view voucher.

#### Update 11-9-2018 V3.5
1. Penambahan chart traffic. Sesuaikan Max Rx dan Tx di Settings.
2. Penambahan pilihan filter di Report dan User Log.

#### Update 10-30-2018 V3.4
1. Penambahan cek spasi di nama user profile.
2. Penambahan user profile dan comment di Report. Yang perlu dilakukan adalah update user profile dari Mikhmon, buka user profile yang ingin diupdate kemudian klik Save.
3. Penambahan filter berdasarkan server hotspot di Hotspot Active.

#### Update 10-24-2018 V3.3
1. Perubahan struktur menu.
2. Penambahan Hotspot Cookie dan System Scheduler.
3. Perubahan Generate User. Menghilangkan huruf l,L,q,Q,o,O serta angka 1 dan 0.
4. Perbaikan remove user.

#### Update 09-10-2018 V3.2
1. Penambahan kolom Time Left di Hotspot Active.
2. Penambahan Parent Queue di Add dan Edit User Profile.
3. Penyesuaian format Data Limit user menjadi Byte Binary (base 2).
4. Reformat Uptime.

---

## 📄 License

Same as upstream (MIT) — see [LICENSE](LICENSE).

---

## 🙏 Credits

- **Original author:** [laksa19](https://github.com/laksa19) — MikhMon V3
- **Fork maintainer:** [baydewey](https://github.com/baydewey) — ROS7 support, Docker hardening, GHCR publishing, security audit, config.php fix