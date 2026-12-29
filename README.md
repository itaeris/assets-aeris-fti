# Space Asset

Aplikasi inventaris hardware IT. Backend memakai Laravel, frontend memakai Nuxt, Nuxt UI, dan Tailwind CSS.

Production: [https://asset.aeris-fti.com](https://asset.aeris-fti.com)

## Isi aplikasi

- Overview Dashboard
- Stock Laptop
- Part Stock, termasuk barcode `IT-AERIS-PART-{KATEGORI}-{YYYYMMDD}`
- Part History
- Hardware Asset, termasuk part yang di-assign ke user yang sama
- Subscription & Licenses
- Repaired Assets dan Complete Repaired
- Laptop Rental
- Handover Assets
- Trash Bin
- Pengaturan user dan hak akses menu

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

ASSET_STORAGE_PATH=/DATA/AppData/space-asset
FRONTEND_URL=http://localhost:3000
```

Buat database `asetdb`, lalu migrasi dan isi user awal:

```bash
php artisan migrate --seed
php artisan serve --host=127.0.0.1 --port=8000
```

API ada di `http://127.0.0.1:8000/api`.

Redis dipakai untuk cache. User `redis` harus ada dan boleh akses tanpa password:

```bash
redis-cli ACL SETUSER redis on nopass ~* &* +@all
```

File gambar dan invoice disimpan di `ASSET_STORAGE_PATH`.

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

Buka `http://localhost:3000`.

## Login

Masuk dengan email dan password, atau **Masuk dengan Google**.

Login Google hanya untuk user yang sudah terdaftar dan aktif di **Pengaturan → User**. Email yang belum ada di daftar itu ditolak, dan akun baru tidak dibuat otomatis.

User awal dari seeder:

| Email | Password | Peran |
|---|---|---|
| `andi.pratama@asetit.local` | `password` | Admin |

### Google OAuth

Buat OAuth client **Web application** di Google Cloud Console.

Authorized JavaScript origins:

- `http://localhost:3000`
- `https://asset.aeris-fti.com`

Authorized redirect URIs:

- `http://127.0.0.1:8000/api/auth/google/callback`
- `https://asset.aeris-fti.com/api/auth/google/callback`

Isi di `backend/.env`:

```env
FRONTEND_URL=http://localhost:3000
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URI=http://127.0.0.1:8000/api/auth/google/callback
```

Untuk production:

```env
FRONTEND_URL=https://asset.aeris-fti.com
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URI=https://asset.aeris-fti.com/api/auth/google/callback
```

Nilai production juga harus masuk ke secret deploy `PROD_ENV`.

## Struktur

```text
backend/     Laravel API, MySQL, cache Redis
frontend/    Nuxt 4, Nuxt UI 4, Tailwind CSS 4
```
