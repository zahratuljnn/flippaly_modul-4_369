# FlipPlay

Aplikasi katalog Anime & Manga: REST API Laravel dengan autentikasi JWT, role `user`/`creator`,
upload cover, dan frontend JavaScript murni.

## Teknologi
Laravel 12, PHP 8.2+, MySQL, JWT (`tymon/jwt-auth`), HTML/CSS/JavaScript, Vite.

## Instalasi
Butuh PHP 8.2+, Composer, Node.js 20.11+, dan MySQL.

### Backend (dari root project)
```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan jwt:secret
# buat database bernama flipplay, sesuaikan DB_* di .env
php artisan migrate --seed
php artisan db:seed --class=CreatorSeeder
php artisan storage:link
```

### Frontend
```bash
cd frontend
npm install
cp .env.example .env
```

## Menjalankan
Buka dua terminal:
```bash
php artisan serve                 # backend  -> http://localhost:8000
cd frontend && npm run dev        # frontend -> http://localhost:5173
```

## Akun demo
| Role | Email | Password |
|---|---|---|
| creator | creator@flipplay.test | password123 |
| user | daftar lewat halaman Register | bebas (min. 8) |

## Environment variable
| File | Variabel | Fungsi |
|---|---|---|
| `.env` | `APP_URL` | Dasar URL file upload |
| `.env` | `JWT_SECRET` | Kunci tanda tangan token |
| `.env` | `CORS_ALLOWED_ORIGINS` | Alamat frontend yang diizinkan |
| `frontend/.env` | `VITE_API_BASE_URL` | Base URL API |

## Struktur folder
| Folder | Isi |
|---|---|
| `app/Http` | Controller, Middleware, Request (validasi), Resource |
| `routes/api.php` | Daftar endpoint |
| `database` | Migration dan seeder |
| `frontend` | Halaman HTML dan `src/` (JavaScript, CSS) |
| `postman` | Postman Collection |

## Dokumentasi endpoint
Base URL: `http://localhost:8000/api`. Auth "Ya" berarti wajib header `Authorization: Bearer <token>`.

| Method | Endpoint | Auth | Role | Deskripsi |
|---|---|---|---|---|
| POST | `/register` | Tidak | Semua | Daftar akun |
| POST | `/login` | Tidak | Semua | Login, mengembalikan token JWT |
| GET | `/me` | Ya | user, creator | Profil pengguna aktif |
| POST | `/logout` | Ya | user, creator | Mematikan token |
| GET | `/media` | Tidak | Semua | Katalog (`search`, `type`, `aura`, `per_page`) |
| GET | `/media/{id}` | Tidak | Semua | Detail media |
| GET | `/creator/media` | Ya | creator | Daftar konten di Creator Studio |
| POST | `/creator/media` | Ya | creator | Tambah konten (multipart, `thumbnail` opsional) |
| GET | `/creator/media/{id}` | Ya | creator | Detail konten |
| PUT/PATCH | `/creator/media/{id}` | Ya | creator | Ubah konten (dengan file: POST + `_method=PATCH`) |
| DELETE | `/creator/media/{id}` | Ya | creator | Hapus konten |
| GET | `/users` | Ya | user, creator | Daftar pengguna |
| POST | `/users` | Ya | user, creator | Buat pengguna |
| GET | `/users/{id}` | Ya | user, creator | Detail pengguna dan koleksi |
| GET | `/users/{id}/collection` | Ya | user, creator | Lihat koleksi |
| POST | `/users/{id}/collection` | Ya | user, creator | Tambah media ke koleksi (`media_id`) |
| DELETE | `/users/{id}/collection/{mediaId}` | Ya | user, creator | Hapus media dari koleksi |

Status error: `401` belum login / token tidak berlaku, `403` role tidak sesuai,
`404` data tidak ada, `409` sudah ada di koleksi, `422` validasi gagal.
