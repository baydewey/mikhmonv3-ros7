# Langkah 2: Build dan Push Image Mikhmmon ke Registry

## Opsi A: Build & Push Lokal (Manual)

```bash
cd /home/wai/docker/mikhmon

# Build image lokal
./build-push.sh

# Build DAN push ke registry (GHCR, Docker Hub, dsb)
./build-push.sh ghcr.io/username v1.0.0
# atau
./build-push.sh docker.io/username v1.0.0
```

**Parameter:**
- `ghcr.io/username` — registry tujuan (GitHub Container Registry, Docker Hub, dll)
- `v1.0.0` — tag version (bisa `latest`, `v1.0.0`, `dev`, dll)

---

## Opsi B: GitHub Actions (Otomatis via CI/CD)

### 1. Siapkan Repository GitHub
```bash
cd /home/wai/docker/mikhmon
git init
git add .
git commit -m "Initial mikhmon Docker image"
git remote add origin https://github.com/username/mikhmon-docker.git
git push -u origin main
```

### 2. Aktifkan GitHub Packages / Container Registry
- Buka repo GitHub → **Settings** → **Actions** → **General**
- Scroll ke **Workflow permissions** → pilih **Read and write permissions**
- Save

### 3. Trigger Build Otomatis
Build jalan otomatis saat:
- Push ke branch `main`
- Buat tag `v*` (contoh: `v1.0.0`, `v2.3.1`)
- Manual via **Actions** tab → **Run workflow**

### 4. Manual Trigger (workflow_dispatch)
Di GitHub Actions UI:
1. Pilih workflow **Build and Push Mikhmmon**
2. Klik **Run workflow**
3. Isi:
   - `registry`: `ghcr.io` (atau `docker.io`)
   - `tag`: `v1.0.0` (default: `latest`)
4. Klik **Run workflow**

---

## Opsi C: Multi-Platform Build Lokal (Buildx)

```bash
cd /home/wai/docker/mikhmon

# Setup buildx (sekali saja)
docker buildx create --name mikhmon-builder --use
docker buildx inspect --bootstrap

# Build multi-platform (amd64 + arm64)
docker buildx bake -f docker-bake.hcl

# Atau push langsung ke registry
docker buildx bake -f docker-bake.hcl --push
```

---

## Verifikasi Image di Registry

### GHCR (GitHub Container Registry)
```bash
# Pull image
docker pull ghcr.io/username/mikhmon:v1.0.0

# Cek di browser
# https://github.com/username/mikhmon-docker/pkgs/container/mikhmon
```

### Docker Hub
```bash
docker pull docker.io/username/mikhmon:v1.0.0
# https://hub.docker.com/r/username/mikhmon
```

---

## Ringkasan Perintah Cepat

| Tujuan | Perintah |
|--------|----------|
| Build lokal saja | `./build-push.sh` |
| Push ke GHCR | `./build-push.sh ghcr.io/user v1.0.0` |
| Push ke Docker Hub | `./build-push.sh docker.io/user v1.0.0` |
| Multi-platform lokal | `docker buildx bake -f docker-bake.hcl` |
| Multi-platform + push | `docker buildx bake -f docker-bake.hcl --push` |
| CI/CD otomatis | `git tag v1.0.0 && git push origin v1.0.0` |

---

## Catatan Penting

1. **Secret Registry** — Untuk push otomatis via GitHub Actions, pastikan token memiliki akses `write:packages`
2. **Tagging** — Gunakan semantic versioning (`v1.0.0`, `v1.0.1`) untuk release, `latest` untuk development
3. **Platform** — Image dibangun untuk `linux/amd64` dan `linux/arm64` (kompatibel server & Raspberry Pi)
4. **Cache** — GitHub Actions menggunakan cache layer (`type=gha`) untuk build lebih cepat