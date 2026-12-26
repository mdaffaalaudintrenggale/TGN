# Arsitektur Aplikasi

## Ringkasan

Gelombang Run adalah aplikasi **monolit Laravel 13** yang dirender di server dengan Blade. Semua permintaan HTTP masuk lewat `public/index.php`, ditangani router Laravel, lalu controller memanggil model Eloquent dan mengembalikan view atau redirect. Tidak ada API terpisah, SPA, atau proses background worker.

Karena target deploy hanya **Vercel + Supabase** (tanpa VPS), aplikasi dirancang **stateless di sisi container**:

```text
Pengunjung / Admin
       │ HTTPS
       ▼
Vercel Edge / Fluid compute
  Container FrankenPHP + Caddy (Dockerfile)
  ├── public/ (CSS, JS, font, gambar contoh) — dari image
  ├── Blade view — dikompilasi ke storage/framework/views (sementara per instance)
  └── PHP 8.4 + ekstensi pdo_pgsql, pgsql, intl, zip, opcache
       │
       ├──► Supabase Postgres (Session pooler 5432) — data, sesi, cache
       └──► Supabase Storage (REST API, bucket publik) — unggahan gambar

Komputer lokal / CI
  └── php artisan migrate --force  ──► Supabase Postgres
```

- **Data & sesi** tidak pernah disimpan di disk container. `SESSION_DRIVER=database` dan `CACHE_STORE=database` memakai tabel `sessions`, `cache`, dan `cache_locks` di Postgres.
- **Unggahan admin** disimpan ke Supabase Storage melalui REST API (`UPLOAD_DRIVER=supabase`). Tidak ada berkas yang ditulis ke `public/uploads` di produksi.
- **Antrian** memakai `QUEUE_CONNECTION=sync`; tidak ada job yang perlu worker. Tidak ada scheduler yang perlu cron.
- **Log** dikirim ke `stderr` (`LOG_CHANNEL=stderr`) agar terbaca di log runtime Vercel.
- **Migrasi** dijalankan dari luar container (lokal/CI), bukan saat container start.

## Alur Request

1. Vercel meneruskan semua path ke service container `app` (lihat `vercel.json`), lalu Caddy/FrankenPHP di `Caddyfile` melayani berkas statis di `public/` atau meneruskan request PHP ke `public/index.php`.
2. Middleware global Laravel menjalankan session (database), cookie, CSRF, dan `TrustProxies` (memercayai header `X-Forwarded-*` dari edge Vercel sehingga deteksi HTTPS dan IP klien benar).
3. `routes/web.php` memilih route, lalu middleware `admin` (`EnsureAdmin`) memeriksa `auth` + `is_admin` untuk rute `/admin/*`.
4. Controller memvalidasi input lewat FormRequest, memanggil model/helper, dan mengembalikan `View` atau `RedirectResponse`.
5. `AppServiceProvider` menyuntikkan `$site` (dari `SiteSettings`) dan `$photoCredits` ke semua layout/view, termasuk halaman error, agar brand, konten, dan kredit foto selalu konsisten.

## Struktur Kode

| Lokasi | Tanggung jawab |
| --- | --- |
| `routes/web.php` | Semua rute web publik, autentikasi, dan admin (`/admin/*`). |
| `app/Http/Controllers/` | `HomeController`, `EventController`, `RegistrationController`, `GalleryController`, `PageController`, `AuthController`. |
| `app/Http/Controllers/Admin/` | `DashboardController`, `EventController`, `RegistrationController`, `GalleryController`, `ContentController`, `AccountController`. |
| `app/Http/Requests/` | Validasi dan pesan error berbahasa Indonesia untuk event, pendaftaran, galeri, konten, dan akun. |
| `app/Http/Middleware/EnsureAdmin.php` | Redirect ke login jika belum masuk; `403` jika bukan admin. |
| `app/Models/` | `Event`, `Registration`, `GalleryPhoto`, `Setting`, `User` (memakai atribut `#[Fillable]` dan `casts()`). |
| `app/Support/SiteSettings.php` | Nilai default konten situs, penggabungan dengan JSON tersimpan, dan penyimpanan ke tabel `settings`. |
| `app/Support/ImageUploader.php` | Validasi gambar, penyimpanan lokal/Supabase Storage, pembuatan URL publik, dan penghapusan berkas lama. |
| `app/Support/RegistrationCode.php` | Pembuatan kode unik `GR-` + 6 karakter dari alfabet tanpa karakter ambigu (`A-Z` tanpa I/O, angka `2-9`), dengan pengecekan tabrakan. |
| `resources/views/` | Layout publik/admin/auth, halaman publik, form admin, komponen ikon, partial flash/pagination, halaman error 404. |
| `public/css/site.css`, `public/css/admin.css` | Tema Squeeze untuk situs publik dan panel admin (token warna/font di `:root`). |
| `public/js/site.js` | Navigasi mobile, konfirmasi hapus, salin/cetak tiket, lightbox galeri, pratinjau gambar, repeater baris form admin. |
| `public/fonts/`, `public/images/seed/` | Font Gabarito & Manrope yang di-host sendiri, serta gambar contoh. |
| `config/uploads.php` | Konfigurasi driver unggahan dan kredensial Supabase Storage. |
| `Dockerfile`, `Caddyfile`, `vercel.json`, `.dockerignore` | Konfigurasi image dan routing Vercel. |
| `tests/Feature/` | Test fitur untuk situs publik, pendaftaran, admin, unggahan lokal, dan Supabase Storage. |

## Rute Utama

### Publik

| Method | Path | Nama | Keterangan |
| --- | --- | --- | --- |
| GET | `/` | `home` | Beranda |
| GET | `/event` | `events.index` | Daftar event |
| GET | `/event/{slug}` | `events.show` | Detail event terbit |
| GET | `/event/{slug}/daftar` | `registrations.create` | Formulir pendaftaran (hanya jika dibuka) |
| POST | `/event/{slug}/daftar` | `registrations.store` | Simpan pendaftaran; throttle 10/menit |
| GET | `/tiket/{code}` | `registrations.ticket` | Tiket berdasarkan kode |
| GET | `/galeri` | `gallery.index` | Galeri foto |
| GET | `/tentang` | `about` | Halaman tentang |
| GET | `/up` | — | Health check bawaan Laravel |

### Autentikasi

| Method | Path | Nama | Keterangan |
| --- | --- | --- | --- |
| GET | `/masuk` | `login` | Form login admin |
| POST | `/masuk` | `login.store` | Proses login; throttle 8/menit |
| POST | `/keluar` | `logout` | Logout |

### Admin (`/admin`, middleware `admin`)

| Method | Path | Nama |
| --- | --- | --- |
| GET | `/admin` | `admin.dashboard` |
| GET/POST/PUT/DELETE | `/admin/event` dan `/admin/event/{event}` | resource `admin.event.*` (tanpa `show`) |
| GET | `/admin/pendaftar` | `admin.registrations.index` |
| GET | `/admin/pendaftar/ekspor` | `admin.registrations.export` |
| PATCH | `/admin/pendaftar/{registration}` | `admin.registrations.update` |
| DELETE | `/admin/pendaftar/{registration}` | `admin.registrations.destroy` |
| GET/POST | `/admin/galeri` | `admin.gallery.index`, `admin.gallery.store` |
| GET | `/admin/galeri/{photo}/edit` | `admin.gallery.edit` |
| PATCH/DELETE | `/admin/galeri/{photo}` | `admin.gallery.update`, `admin.gallery.destroy` |
| GET/PUT | `/admin/konten` | `admin.content.edit`, `admin.content.update` |
| GET/PUT | `/admin/akun` | `admin.account.edit`, `admin.account.update` |

## Alur Pendaftaran Event

`RegistrationController::store` memakai transaksi database dengan penguncian baris event:

1. Event dicari berdasarkan slug dan harus berstatus `published`.
2. Kategori yang dipilih harus ada di `Event::categoryOptions()`.
3. Di dalam `DB::transaction`, baris event dikunci dengan `lockForUpdate()` lalu dihitung ulang kuotanya. Status aktif yang dihitung: `pending`, `confirmed`, `attended`.
4. Pendaftaran ditolak bila event sudah lewat, pendaftaran ditutup, kuota penuh, atau email sudah terdaftar di event yang sama (dicek case-insensitive dengan `lower(email) = ?`).
5. Kode tiket dibuat oleh `RegistrationCode`, pendaftaran disimpan dengan status `pending`, lalu pengunjung diarahkan ke halaman tiket.
6. Pelanggaran unik dari database (misalnya dua request bersamaan dengan email sama) ditangkap sebagai `UniqueConstraintViolationException` dan diubah menjadi pesan validasi email.

Halaman tiket hanya menampilkan nama, kode, event, kategori, ukuran jersey, dan status; email, nomor WhatsApp, serta kontak darurat tidak pernah dirender di halaman publik tiket.

## Alur Unggahan Gambar (`ImageUploader`)

- **Validasi**: `kind` harus salah satu dari `logo`, `hero`, `about`, `poster`, `gallery`; berkas harus gambar valid (`getimagesize`); ekstensi JPG/JPEG, PNG, WebP, atau GIF (formulir hanya mengizinkan JPG/JPEG/PNG/WebP). Nama berkas diacak 20 karakter huruf kecil.
- **Driver `local`** (default lokal/test): berkas dipindahkan ke `public/uploads/{kind}/{nama}` dan URL disimpan sebagai `/uploads/{kind}/{nama}`.
- **Driver `supabase`** (produksi/Vercel): berkas dikirim dengan `POST {SUPABASE_URL}/storage/v1/object/{bucket}/{kind}/{nama}` memakai header `apikey` dan `Authorization: Bearer <service_role>` serta `x-upsert: false`. URL publik yang disimpan: `{SUPABASE_URL}/storage/v1/object/public/{bucket}/{kind}/{nama}`. Bila konfigurasi belum lengkap atau Supabase mengembalikan status non-2xx, uploader melempar `RuntimeException` sehingga unggahan tidak tercatat setengah jalan.
- **Penghapusan**: hanya URL `/uploads/...` (lokal) atau URL publik yang cocok dengan bucket Supabase milik aplikasi ini yang dihapus. Aset seed `/images/seed/...` dan URL milik bucket lain tidak pernah dihapus. Penghapusan di Supabase bersifat best-effort: kegagalan dicatat ke log (`Log::warning`), tidak membatalkan penyimpanan data.
- Saat gambar diganti atau dihapus dari admin, controller menyimpan data baru terlebih dahulu, lalu memanggil `delete()` untuk URL lama.

## Keamanan

- **Autentikasi admin**: guard session Laravel, pemeriksaan `is_admin = true` saat login dan di middleware, regenerasi session saat login, invalidasi session saat logout.
- **CSRF** aktif untuk semua form web; **throttle** pada login dan pendaftaran publik.
- **Mass assignment** dibatasi lewat atribut `#[Fillable]` pada model.
- **Escaping**: output Blade memakai `{{ ... }}` sehingga aman dari XSS kecuali konten teks yang memang ditampilkan sebagai paragraf terformat; tautan yang dirender berasal dari input tervalidasi `url`.
- **Privasi pendaftar**: halaman tiket publik tidak membuka kontak; data lengkap hanya di panel admin.
- **Ekspor CSV**: nilai yang diawali karakter formula (`=`, `+`, `-`, `@`) diberi awalan apostrof.
- **Rahasia**: `APP_KEY`, `DB_URL` (berisi password database), dan `SUPABASE_SERVICE_ROLE_KEY` hanya disimpan di Environment Variables Vercel, tidak pernah di repo atau image. Service role key hanya dipakai server-side.
- **Trusted proxies**: `bootstrap/app.php` memercayai header proxy (`trustProxies(at: '*')`) karena container hanya dapat diakses lewat edge Vercel yang mengakhiri TLS.

## Frontend

- **Blade + CSS biasa**: tidak ada Vite, Tailwind, atau langkah bundling. `public/css/site.css` dan `public/css/admin.css` dimuat langsung; aset di `public/` ikut ke dalam image Docker.
- **Tema**: Squeeze — latar hijau hutan `oklch(41% .1 154)`, teks putih hangat, aksen peach, font Gabarito 800 untuk judul dan Manrope 500/700 untuk isi. Token warna, font, radius, dan spasi dideklarasikan di `:root`; kartu tiket event berwarna putih hangat menjadi elemen khas di hero.
- **JavaScript** (`public/js/site.js`): navigasi mobile, dialog konfirmasi hapus, salin/cetak tiket, lightbox galeri, pratinjau gambar sebelum unggah, dan repeater baris jadwal/FAQ/nilai di form konten. Semua fitur tetap dapat dipakai tanpa JavaScript untuk alur inti (form dan tautan biasa).
- **Font & gambar**: font di-host sendiri di `public/fonts`; gambar contoh di `public/images/seed`.

## Pengujian

- Semua test berada di `tests/Feature/` dan memakai SQLite in-memory (`phpunit.xml`), jadi tidak membutuhkan PostgreSQL atau jaringan.
- `tests/TestCase.php` menyediakan `fakeImageUpload()` yang menyalin gambar seed ke berkas sementara sebelum dibungkus `UploadedFile`, sehingga `move()` saat unggahan lokal tidak menghapus aset seed.
- `tests/Feature/SupabaseStorageTest.php` memakai `Http::fake()` dan `Http::preventStrayRequests()` untuk menguji unggah, ganti, hapus, proteksi URL asing/seed, kegagalan HTTP, dan konfigurasi tidak lengkap pada driver Supabase.
- Cakupan: halaman publik, pendaftaran (kuota, duplikat, validasi), autentikasi admin, CRUD event, pengelolaan pendaftar + ekspor CSV, galeri (unggah lokal & Supabase), konten situs, dan akun.

## File Deploy

| Berkas | Fungsi |
| --- | --- |
| `Dockerfile` | Multi-stage: base FrankenPHP PHP 8.4 + ekstensi, stage dependensi Composer, stage runtime dengan kepemilikan `www-data` dan environment produksi. |
| `Caddyfile` | Melayani `/app/public` dan meneruskan rute ke `index.php` pada port `{$PORT:80}`. |
| `vercel.json` | Mendefinisikan service container `app` dari `Dockerfile` dan rewrite semua path ke service tersebut. |
| `.dockerignore` | Mengecualikan `.env`, `.tools`, `vendor`, `tests`, unggahan lokal, cache, dan log dari image. |
