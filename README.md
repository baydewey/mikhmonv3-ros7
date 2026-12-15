# MIKHMON V3 — baydewey/mikhmonv3-ros7 (Fork)

> **Fork of [laksa19/mikhmonv3](https://github.com/laksa19/mikhmonv3)** — added **RouterOS 7 support**, **production Docker image**, **GHCR publishing**, **reverse-proxy ready deployment**, and **security hardening**.

---

## 🚀 Quick Start (Production)

```bash
# 1. Clone repo
git clone https://github.com/baydewey/mikhmonv3-ros7.git
cd mikhmonv3-ros7

# 2. Create data directory & extract configs from image (one-time)
#    NOTE: --entrypoint is REQUIRED because the image has ENTRYPOINT=entrypoint.sh
mkdir -p data/{config,logs,nginx-logs,nginx-cache,run/nginx,run/php-fpm,include}

docker run --rm --entrypoint cat ghcr.io/baydewey/mikhmon:latest /etc/nginx/nginx.conf > data/config/nginx.conf
docker run --rm --entrypoint cat ghcr.io/baydewey/mikhmon:latest /etc/nginx/http.d/default.conf > data/config/default.conf
docker run --rm --entrypoint cat ghcr.io/baydewey/mikhmon:latest /etc/supervisor/conf.d/supervisord.conf > data/config/supervisord.conf
docker run --rm --entrypoint cat ghcr.io/baydewey/mikhmon:latest /usr/local/etc/php-fpm.conf > data/config/php-fpm.conf
docker run --rm --entrypoint cat ghcr.io/baydewey/mikhmon:latest /usr/local/etc/php-fpm.d/www.conf > data/config/www.conf

# 3. Copy ALL PHP include files (REQUIRED — prevents white screen)
docker run --rm --entrypoint tar ghcr.io/baydewey/mikhmon:latest \
  -czf - -C /var/www/html include/ | tar -xzf - -C data/

# 4. Verify config files are not empty
wc -c data/config/*.conf   # all must be > 0

# 5. Fix permissions (container runs as UID 1000)
chown -R 1000:1000 data/

# 6. Deploy — config.php auto-created from template on first run
docker compose up -d
```

### Default Credentials (Admin only — Router added via UI)
| User | Password | Note |
|------|----------|------|
| `mikhmon` | `1234` | **Change immediately** in Pengaturan Admin |

> ⚠️ **No default router in image/repo.** Add via **Sessions → Tambah Router** after login.

### Access
| Environment | URL |
|-------------|-----|
| Local | `http://localhost:8080` (add `ports: - "8080:8080"` to compose) |
| Production (Nginx Proxy Manager) | `https://mikhmon.yourdomain.com` — SSL via Let's Encrypt wildcard, Force HTTPS + HSTS |

---

## 🐳 Docker Image

```bash
docker pull ghcr.io/baydewey/mikhmon:latest  # sha256:70b622b1547b
```

| Spec | Value |
|------|-------|
| Base | `php:8.3-fpm-alpine` + `nginx` + `supervisor` (all-in-one, ~256 MB) |
| User | `mikhmon` (UID 1000, non-root) |
| Security | `cap_drop: [ALL]`, `no-new-privileges:true`, read-only config mounts |
| Port | 8080 (internal) → reverse proxy only |
| DNS | 172.27.7.254 / 172.27.7.253 (AdGuardHome) |
| No secrets | `config.php` excluded via `.dockerignore`, provided at runtime |

---

## 📁 Persistent Data (All under `./data/`)

| Host Path | Container Path | Purpose |
|-----------|----------------|---------|
| `./data` | `/var/lib/mikhmon` | SQLite DB (`settings.db`) — routers, users, profiles, vouchers, sales |
| `./data/logs` | `/var/log/nginx` | Nginx + PHP-FPM error logs |
| `./data/nginx-logs` | `/var/lib/nginx/logs` | Nginx internal logs |
| `./data/nginx-cache` | `/var/cache/nginx` | Nginx temp/cache |
| `./data/run/nginx` | `/run/nginx` | Nginx PID |
| `./data/run/php-fpm` | `/run/php-fpm` | PHP-FPM PID |
| `./data/config/*` | `/etc/...` | Nginx, Supervisor, PHP-FPM configs (ro) |
| `./data/include/` | `/var/www/html/include/` | **All PHP includes + config.php (rw)** |

> **Backup:** `tar -czf mikhmon-backup-$(date +%F).tar.gz data/` — single directory contains everything.

---

## ⚙️ Production compose.yaml (included in repo)

```yaml
services:
  mikhmon:
    image: ghcr.io/baydewey/mikhmon:latest
    container_name: mikhmon
    hostname: mikhmon
    restart: unless-stopped
    init: true
    user: "1000:1000"
    cap_drop: [ALL]
    security_opt:
      - no-new-privileges:true
    dns:
      - 172.27.7.254
      - 172.27.7.253
    environment:
      - TZ=Asia/Makassar
    volumes:
      - ./data:/var/lib/mikhmon
      - ./data/logs:/var/log/nginx
      - ./data/nginx-logs:/var/lib/nginx/logs
      - ./data/nginx-cache:/var/cache/nginx
      - ./data/run/nginx:/run/nginx
      - ./data/run/php-fpm:/run/php-fpm
      - ./data/config/nginx.conf:/etc/nginx/nginx.conf:ro
      - ./data/config/default.conf:/etc/nginx/http.d/default.conf:ro
      - ./data/config/supervisord.conf:/etc/supervisor/conf.d/supervisord.conf:ro
      - ./data/config/php-fpm.conf:/usr/local/etc/php-fpm.conf:ro
      - ./data/config/www.conf:/usr/local/etc/php-fpm.d/www.conf:ro
      - ./data/include:/var/www/html/include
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

## 🔧 Adding a Router (via UI)

1. Login → **Sessions** → **Tambah Router**
2. Fill: Nama Sesi, IP Router, User API, Password API, Hotspot, DNS, Currency, dll.
3. Save → `data/include/config.php` updates automatically.

Generate encrypted password:
```bash
php -r "require 'lib/routeros_api.class.php'; echo encrypt('your_password');"
# Example: encrypt('1234') → aWNlbA==
```

---

## 🔄 Update Image

```bash
docker pull ghcr.io/baydewey/mikhmon:latest
docker compose up -d --force-recreate
```

---

## 📜 License

Same as upstream (MIT) — see [LICENSE](LICENSE).

---

## 🙏 Credits

- **Original author:** [laksa19](https://github.com/laksa19) — MikhMon V3
- **Fork maintainer:** [baydewey](https://github.com/baydewey) — ROS7 support, Docker hardening, GHCR publishing, config.php auto-creation, include/ mount fix