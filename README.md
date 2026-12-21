# Space Asset

Dashboard manajemen inventaris perangkat keras IT kantor. Backend memakai Laravel, frontend memakai Nuxt dengan Nuxt UI dan Tailwind CSS.

## Isi aplikasi

- Dashboard: ringkasan aset, grafik, garansi, dan maintenance
- Data aset: daftar, filter, tambah, dan edit
- Detail aset: `/asets/{kategori}/{id}`
- Peminjaman, maintenance, dan laporan
- Data contoh dari seeder

## Syarat

- PHP 8.3+
- Composer
- Node.js 22+
- MySQL
- Redis

## Menjalankan

### 1. Backend

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
```

Isi koneksi di `backend/.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=asetdb
DB_USERNAME=root
DB_PASSWORD=

CACHE_STORE=redis
REDIS_CLIENT=predis
REDIS_HOST=127.0.0.1
REDIS_USERNAME=redis
REDIS_PASSWORD=null
REDIS_PORT=6379
```

Buat database `asetdb`, lalu migrasi dan isi data contoh:

```bash
php artisan migrate --seed
php artisan serve --host=127.0.0.1 --port=8000
```

API ada di `http://127.0.0.1:8000/api`.

Redis dipakai untuk cache ringkasan dashboard. User `redis` harus ada dan boleh akses tanpa password:

```bash
redis-cli ACL SETUSER redis on nopass ~* &* +@all
```

### 2. Frontend

```bash
cd frontend
npm install
```

Buat `frontend/.env`:

```env
NUXT_PUBLIC_API_BASE=http://127.0.0.1:8000/api
```

Jalankan:

```bash
npm run dev
```

Buka `http://127.0.0.1:3000`.

## Data contoh

Seeder mengisi aset hardware, riwayat, peminjaman, dan jadwal maintenance.

| Seeder | Isi |
|---|---|
| `AssetSeeder` | Laptop, PC, monitor, printer, server, network, proyektor, peripheral |
| `LoanSeeder` | Peminjaman aktif, terlambat, dan sudah dikembalikan |
| `MaintenanceJobSeeder` | Jadwal rutin, perbaikan, terlambat, dan selesai |

Mengulang dari awal:

```bash
cd backend
php artisan migrate:fresh --seed
```

## Struktur

```text
backend/     Laravel API, MySQL, cache Redis
frontend/    Nuxt 4, Nuxt UI 4, Tailwind CSS 4
index.html   Preview statis awal
```
