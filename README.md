# FlipPlay API (Laravel 12) - Demo Modul 4 Pemrograman Web

Lanjutan FlipPlay Modul 3 (OOP terminal) jadi REST API: Media (Anime/Manga) + User + koleksi (many-to-many).

## 1. Setup (urut)

```bash
# 1. Buat project Laravel 12 baru
composer create-project laravel/laravel:^12.0 flipplay-api
cd flipplay-api

# 2. Aktifkan routing API (bikin routes/api.php)
php artisan install:api

# 3. Timpa file bawaan dengan isi folder overlay ini
#    (app/, database/, routes/, tests/, postman/) -> salin ke root flipplay-api,
#    pilih "replace" kalau ditanya.

# 4. Database: buat DB "flipplay" di HeidiSQL/phpMyAdmin, lalu edit .env
#    DB_CONNECTION=mysql
#    DB_HOST=127.0.0.1
#    DB_PORT=3306
#    DB_DATABASE=flipplay
#    DB_USERNAME=root
#    DB_PASSWORD=
php artisan config:clear

# 5. Migrasi + data dummy (sama dengan index.php Modul 3)
php artisan migrate:fresh --seed

# 6. Cek route & jalankan
php artisan route:list --path=api
php artisan serve
```

Tips: kalau `install:api` menanyakan migrasi, jawab yes/no bebas; nanti `migrate:fresh --seed` yang menjalankan semuanya.

Test otomatis (opsional, pakai SQLite in-memory bawaan Laravel):

```bash
php artisan test
```

Pengujian Postman: Import `postman/FlipPlay.postman_collection.json` (variabel `base_url` = `http://127.0.0.1:8000/api`). Sudah berisi happy path + failure path.

## 2. Endpoint

| Method | Endpoint | Fungsi | Status |
|---|---|---|---|
| GET | `/api/media?search=&type=&aura=&per_page=` | Daftar media + pencarian judul, filter tipe, aura | 200 |
| GET | `/api/media/{id}` | Detail + pengguna yang mengoleksi (eager loading) | 200 / 404 |
| POST | `/api/media` | Tambah media | 201 / 422 |
| PATCH | `/api/media/{id}` | Ubah sebagian data | 200 / 404 / 422 |
| DELETE | `/api/media/{id}` | Hapus media | 200 / 404 |
| GET | `/api/users`, `/api/users/{id}` | Pengguna (+ koleksi di detail) | 200 / 404 |
| POST | `/api/users` | Buat pengguna | 201 / 422 |
| GET | `/api/users/{id}/collection` | Koleksi milik pengguna | 200 |
| POST | `/api/users/{id}/collection` body `{"media_id":1}` | **Custom action** attach ke koleksi | 201 / 409 / 422 |
| DELETE | `/api/users/{id}/collection/{media_id}` | **Custom action** detach dari koleksi | 200 / 404 |

Nilai `aura`: `high-energy`, `melancholy`, `binge-mode` (padanan Aura-Based Discovery di Modul 3).

## 3. Peta ke ketentuan demo & rubrik

| Ketentuan / rubrik | Di mana |
|---|---|
| Migration + pivot table | `database/migrations/*_create_media_table.php`, `*_create_media_user_table.php` |
| Relasi Eloquent belongsToMany | `app/Models/Media.php` (`users()`), `app/Models/User.php` (`media()`) |
| CRUD lengkap + status code | `app/Http/Controllers/MediaController.php` (200/201/404/422) |
| Form Request + 422 | `app/Http/Requests/StoreMediaRequest.php` (required POST, sometimes PATCH, unique title) |
| API Resource + whenLoaded | `app/Http/Resources/MediaResource.php`, `UserResource.php` |
| Custom action attach/detach + 409 | `UserController::addToCollection / removeFromCollection` |
| Routing + `route:list` | `routes/api.php` |
| Pengujian happy & failure path | `postman/` + `tests/Feature/FlipPlayApiTest.php` |

## 4. Catatan teknis (bagus buat sesi tanya-jawab)

- **Kenapa `media_user`?** Konvensi pivot: nama dua model singular, urut alfabet. Ada `unique(media_id, user_id)` supaya DB sendiri menolak duplikat.
- **`$table = 'media'` & `->parameters(['media' => 'media'])`:** "media" sudah bentuk jamak, jadi nama tabel dan parameter route ditulis eksplisit agar pluralizer Laravel tidak mengubahnya (misal jadi `medium`).
- **409 vs 422:** 422 = format/validasi input salah (judul kosong, media_id tidak ada). 409 = input valid tapi bentrok dengan data yang sudah ada (media sudah di koleksi).
- **Route Model Binding:** `show(Media $media)` otomatis 404 kalau ID tidak ada, tanpa `findOrFail()` manual.
- **`whenLoaded` / `whenCounted` / `whenPivotLoaded`:** relasi hanya muncul di JSON kalau memang di-load (hindari N+1 & response bengkak).
- **Race condition (Bab 4.4):** attach koleksi berpola "cek lalu ubah". Di sini dilindungi unique index di pivot + `catch UniqueConstraintViolationException` -> tetap 409 walau dua request bersamaan.
- **`ForceJsonResponse`:** memaksa `Accept: application/json` di route API, jadi 422 tidak berubah jadi redirect kalau lupa set header di Postman.
- **Accessor `length_label`:** padanan `getLengthLabel()` di Modul 3 ("28 eps" / "364 ch"). **Scope `search/ofType/aura`:** padanan `Library::search()` & `filterByAura()`.

## 5. Push ke GitHub

```bash
git init && git add . && git commit -m "FlipPlay REST API - Modul 4"
git branch -M main
git remote add origin https://github.com/<username>/<repo>.git
git push -u origin main
```
