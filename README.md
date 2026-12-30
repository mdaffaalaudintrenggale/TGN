# Gelombang Run

Situs komunitas lari **Gelombang Run** (Bandung): halaman publik untuk melihat event, mendaftar, menyimpan tiket, dan melihat galeri foto, plus panel admin untuk mengelola event, pendaftar, galeri, konten situs, logo, dan akun.

Aplikasi ini disiapkan untuk berjalan di **Vercel + Supabase** tanpa VPS: database di Supabase Postgres, unggahan gambar di Supabase Storage, sesi dan cache di database.

## Fitur

### Publik

- **Beranda** — hero dengan tiket event terdekat, jadwal latihan rutin, sorotan event, cerita komunitas, FAQ, dan kontak.
- **Event** — daftar event mendatang dan yang sudah berlangsung, filter kategori, halaman detail dengan info rute, harga, kuota, highlight, dan rundown.
- **Pendaftaran** — formulir pendaftaran dengan validasi, cek kuota dan email ganda di dalam transaksi database, lalu kode tiket unik `GR-XXXXXX`.
- **Halaman tiket** — menampilkan data tiket tanpa membuka email atau nomor telepon pendaftar; tiket bisa dicetak.
- **Galeri** — dokumentasi foto dengan album, filter, lightbox, dan kredit fotografer.
- **Tentang** — cerita, nilai komunitas, jadwal, dan kontak.

### Admin (`/admin`)

- **Dashboard** — ringkasan event, pendaftar per status, dan aktivitas terbaru.
- **Event** — buat, ubah, hapus, atur status draf/terbit, pendaftaran dibuka/ditutup, poster, kuota, harga, dan kategori.
- **Pendaftar** — filter per event/status, cari nama/email/kode/telepon, ubah status (`pending`, `confirmed`, `cancelled`, `attended`), hapus, dan ekspor CSV (aman dari formula injection).
- **Galeri** — unggah, ubah metadata, ganti foto, tandai unggulan, atur urutan, dan hapus.
- **Konten situs** — nama & tagline brand, logo, hero, bagian tentang, nilai-nilai, jadwal latihan, FAQ, dan kontak.
- **Akun** — ubah nama, email, dan kata sandi.

## Teknologi

- PHP 8.3+ (lokal: PHP 8.6; container: PHP 8.4) dan Laravel 13
- Blade, CSS, dan JavaScript biasa di `public/` (tanpa langkah build Vite/Tailwind)
- PostgreSQL (lokal) / Supabase Postgres (produksi)
- Supabase Storage untuk unggahan gambar (lokal: `public/uploads`)
- PHPUnit; test berjalan di SQLite in-memory

## Struktur Singkat

```text
app/
  Http/Controllers/          Controller publik & admin
  Http/Middleware/EnsureAdmin.php
  Http/Requests/             Validasi form
  Models/                    Event, Registration, GalleryPhoto, Setting, User
  Support/                   ImageUploader, SiteSettings, RegistrationCode
config/uploads.php           Pilihan driver unggahan (local / supabase)
database/migrations|seeders  Skema & data contoh
docs/                        Panduan admin, arsitektur, database, deploy, foto
public/                      Aset publik (CSS, JS, font, gambar seed)
resources/views/             Template Blade
routes/web.php               Semua rute web
tests/Feature/               Test fitur
Dockerfile, Caddyfile, vercel.json   Konfigurasi deploy Vercel (Container/FrankenPHP)
```

## Menjalankan di Lokal

Kebutuhan: PHP 8.3+ dengan ekstensi `pdo_pgsql`, `pgsql`, `intl`, `zip`, `mbstring`, `fileinfo`, `curl`; Composer 2; PostgreSQL. Node.js tidak diperlukan untuk menjalankan aplikasi.

1. Pasang dependensi dan siapkan `.env`:

   ```powershell
   composer install
   Copy-Item .env.example .env
   php artisan key:generate
   ```

2. Siapkan PostgreSQL. Di workspace ini tersedia PostgreSQL portabel di `.tools/pg` dengan data di `.tools/pgdata` (port `5433`, database `gelombang_run`, user `postgres`, password `gelombang_dev`):

   ```powershell
   .\.tools\pg\pgsql\bin\pg_ctl.exe -D .\.tools\pgdata -l .\.tools\pg.log -o "-p 5433" start
   ```

   Jika memakai PostgreSQL lain, sesuaikan `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` di `.env`, lalu buat database `gelombang_run`.

3. Jalankan migrasi dan isi data contoh:

   ```powershell
   php artisan migrate --seed
   ```

   Untuk mengulang dari awal: `php artisan migrate:fresh --seed`.

4. Jalankan server:

   ```powershell
   php artisan serve --host=127.0.0.1 --port=8010
   ```

   Buka `http://127.0.0.1:8010`. Port `8000` bisa dipakai aplikasi lain; ganti `--port` bila perlu.

### Akun Admin Contoh

| Email | Kata sandi |
| --- | --- |
| `admin@gelombangrun.id` | `gelombang123` |

> Ganti kata sandi akun ini sebelum situs dipakai publik (menu **Akun** di panel admin).

### Data Contoh

Seeder membuat 1 akun admin, 10 event (6 mendatang, 3 sudah berlangsung, 1 draf), 179 pendaftar, 20 foto galeri, dan konten situs awal. Semua bisa diubah atau dihapus dari panel admin. Foto contoh berasal dari Wikimedia Commons dengan lisensi yang dicatat di [docs/DOKUMENTASI-FOTO.md](docs/DOKUMENTASI-FOTO.md).

## Pengujian dan Format Kode

```powershell
php artisan test --compact
vendor/bin/pint --dirty --format agent
```

Test memakai SQLite in-memory (lihat `phpunit.xml`) dan tidak menyentuh database PostgreSQL lokal. Unggahan di test memakai salinan sementara dari gambar seed sehingga aset asli tidak berubah.

## Deploy: Vercel + Supabase (tanpa VPS)

Ringkasan:

1. Buat proyek **Supabase**, siapkan koneksi Postgres (Session pooler, port `5432`), bucket Storage publik `gelombang-run`, dan ambil `service_role` key.
2. Jalankan `php artisan migrate --force` (dan `db:seed --force` untuk data awal; seeder non-destruktif dan aman dijalankan ulang) ke database Supabase dari komputer lokal/CI.
3. Deploy repo ke **Vercel**; `Dockerfile`, `Caddyfile`, dan `vercel.json` sudah disediakan (container FrankenPHP).
4. Isi Environment Variables di Vercel: `APP_KEY`, `APP_URL`, `DB_URL`, `DB_SSLMODE=require`, `SUPABASE_URL`, `SUPABASE_SERVICE_ROLE_KEY`, dan variabel lain di bawah.

Detail langkah, daftar variabel lengkap, dan troubleshooting ada di **[docs/DEPLOYMENT.md](docs/DEPLOYMENT.md)**.

## Dokumentasi

- [Panduan Admin](docs/PANDUAN-ADMIN.md) — cara memakai panel admin.
- [Arsitektur](docs/ARSITEKTUR.md) — alur request, modul, keamanan, dan storage.
- [Database](docs/DATABASE.md) — tabel, relasi, status, seed, dan koneksi Supabase.
- [Deployment Vercel + Supabase](docs/DEPLOYMENT.md) — langkah deploy dan operasional.
- [Dokumentasi Foto](docs/DOKUMENTASI-FOTO.md) — daftar foto contoh, lisensi, kredit, dan panduan mengganti foto.
