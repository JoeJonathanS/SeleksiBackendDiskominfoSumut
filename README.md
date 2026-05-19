# Komdigi API Backend

API backend layanan pelaporan masyarakat untuk dua role: `government` dan `user`.

## Fitur utama

- Registrasi pengguna
- Login dengan JWT
- Logout dan blacklist token
- Buat laporan
- Ambil laporan per pengguna atau semua laporan untuk government
- Update laporan dan status (status hanya bisa diubah oleh government)

## Prasyarat

- PHP ^8.2
- Composer
- Database (MySQL / SQLite / PostgreSQL, sesuai konfigurasi `.env`)

## Instalasi

1. Salin file environment
   ```bash
   cp .env.example .env
   ```
2. Pasang dependensi
   ```bash
   composer install
   ```
3. Generate application key
   ```bash
   php artisan key:generate
   ```
4. Tambahkan JWT secret di `.env`
   ```env
   JWT_SECRET=some-random-secret
   ```
   Jika tidak diisi, sistem akan menggunakan `APP_KEY`.

## Migrasi database

Jalankan migrasi untuk membuat tabel `users`, `sessions`, dan `reports`:

```bash
php artisan migrate
```

## Menjalankan server

```bash
php artisan serve
```

Secara default API akan tersedia di `http://127.0.0.1:8000`.

## Endpoint API

Semua endpoint berada di prefix `/api`.

### 1. Register Pengguna

- URL: `POST /api/auth/register`
- Body JSON:
  ```json
  {
    "name": "Nama Pengguna",
    "email": "user@example.com",
    "password": "rahasia123",
    "role": "user"
  }
  ```
- Respons sukses: `201`

### 2. Login

- URL: `POST /api/auth/login`
- Body JSON:
  ```json
  {
    "email": "user@example.com",
    "password": "rahasia123"
  }
  ```
- Respons sukses: `200`
- Respons berisi field `token.access_token`, `token.token_type`, `token.expires_in`

### 3. Logout

- URL: `POST /api/auth/logout`
- Headers:
  - `Authorization: Bearer {access_token}`
- Body: kosong

### 4. Buat Laporan

- URL: `POST /api/report/create`
- Headers:
  - `Authorization: Bearer {access_token}`
- Body JSON:
  ```json
  {
    "title": "Laporan Jalan Rusak",
    "description": "Jalan rusak di depan RT 05",
    "location": "Jl. Sudirman No. 10",
    "category": "infrastruktur"
  }
  ```
- Respons sukses: `201`

### 5. Ambil Laporan

- URL: `POST /api/report/get`
- Headers:
  - `Authorization: Bearer {access_token}`
- Body JSON:
  ```json
  {
    "id": 1
  }
  ```
- Hanya pemilik laporan atau government yang dapat melihat laporan.

### 6. Ambil Semua Laporan

- URL: `POST /api/report/get-all`
- Headers:
  - `Authorization: Bearer {access_token}`
- Body: kosong
- Jika role `government`, akan menampilkan semua laporan.
- Jika role `user`, hanya menampilkan laporan miliknya.

### 7. Update Laporan

- URL: `POST /api/report/update`
- Headers:
  - `Authorization: Bearer {access_token}`
- Body JSON:
  ```json
  {
    "id": 1,
    "title": "Laporan diperbarui",
    "status": "reviewed"
  }
  ```
- `status` hanya bisa diperbarui oleh `government` dengan nilai:
  - `pending`
  - `reviewed`
  - `resolved`
  - `rejected`

## Catatan

- Password disimpan dalam bentuk hash.
- Autentikasi menggunakan JWT dengan masa berlaku 6 jam.
- Logout akan mencabut token melalui blacklist cache.
- Role yang tersedia:
  - `government`
  - `user`
