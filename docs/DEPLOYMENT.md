# Deployment Vercel + Supabase (Tanpa VPS)

Panduan ini menjelaskan cara menjalankan Gelombang Run hanya dengan **Vercel** (aplikasi Laravel dalam container FrankenPHP) dan **Supabase** (Postgres + Storage). Tidak ada VPS, tidak ada proses worker, dan tidak ada berkas yang perlu disimpan permanen di disk server.

## Gambaran

| Kebutuhan | Layanan | Konfigurasi |
| --- | --- | --- |
| Kode & halaman web | Vercel (Container preset, Dockerfile root) | `Dockerfile`, `Caddyfile`, `vercel.json` |
| Database | Supabase Postgres | `DB_CONNECTION=pgsql`, `DB_URL`, `DB_SSLMODE=require` |
| Sesi login & cache | Tabel Postgres (`sessions`, `cache`) | `SESSION_DRIVER=database`, `CACHE_STORE=database` |
| Unggahan gambar | Supabase Storage (bucket publik) | `UPLOAD_DRIVER=supabase`, `SUPABASE_URL`, `SUPABASE_SERVICE_ROLE_KEY`, `SUPABASE_BUCKET` |
| Antrian | Tidak dipakai (sync) | `QUEUE_CONNECTION=sync` |
| Log | Log runtime Vercel | `LOG_CHANNEL=stderr` |

> Runtime komunitas `vercel-php` sudah diarsipkan, jadi proyek ini memakai pendekatan resmi Vercel saat ini: **Dockerfile + FrankenPHP** yang dijalankan sebagai service container.

## Bagian 1 — Siapkan Supabase

### 1.1 Buat proyek

1. Masuk ke [supabase.com/dashboard](https://supabase.com/dashboard) dan buat proyek baru (catat **project ref**, password database, dan region).
2. Tunggu sampai database siap.

### 1.2 Ambil koneksi database

1. Buka tombol **Connect** di dashboard proyek, pilih tab untuk **Laravel** atau connection string.
2. Salin connection string **Session pooler** (port **5432**). Bentuknya seperti:

   ```text
   postgresql://postgres.[PROJECT-REF]:[PASSWORD]@[POOLER-HOST]:5432/postgres
   ```

3. Gunakan string ini sebagai `DB_URL` di Vercel dan di komputer lokal saat menjalankan migrasi.
   - **Session pooler (disarankan)** mendukung prepared statement dan transaksi, cocok dengan `lockForUpdate()` saat pendaftaran.
   - **Transaction pooler (port 6543)** boleh dipakai sebagai alternatif, tetapi wajib menambahkan `DB_EMULATE_PREPARES=true`.
   - Jangan pakai koneksi **direct** (`db.[PROJECT-REF].supabase.co`) karena sering hanya IPv6; pooler tersedia lewat IPv4.
   - Jika password mengandung karakter khusus (`@`, `:`, `/`, `#`, `?`), encode dulu (misalnya `@` → `%40`) atau reset password database ke karakter yang aman.

### 1.3 Buat bucket Storage publik

1. Buka menu **Storage** → **New bucket**.
2. Nama bucket: `gelombang-run`.
3. Aktifkan **Public bucket** (agar URL `.../object/public/...` bisa dibaca langsung tanpa signed URL).
4. Simpan. Tidak perlu membuat RLS policy untuk bucket ini karena unggahan hanya dilakukan server memakai kunci rahasia (yang melewati RLS).

Alternatif lewat **SQL Editor**:

```sql
insert into storage.buckets (id, name, public)
values ('gelombang-run', 'gelombang-run', true)
on conflict (id) do update set public = true;
```

### 1.4 Ambil URL dan kunci rahasia

Di **Settings → API Keys** (atau dialog **Connect**):

- `SUPABASE_URL` = `https://[PROJECT-REF].supabase.co`
- Kunci server = kunci rahasia baru `sb_secret_...` (disarankan) **atau** kunci lama `service_role` (JWT `eyJ...`).

Simpan kunci ini sebagai `SUPABASE_SERVICE_ROLE_KEY` di Vercel. **Jangan** pernah memakai `sb_publishable_...` atau `anon` untuk unggahan, dan jangan menaruh kunci rahasia di kode, browser, atau repo.

Cara aplikasi mengirim kunci:

- Kunci baru `sb_secret_...` dikirim lewat header `apikey`.
- Kunci lama `service_role` (JWT `eyJ...`) dikirim lewat `apikey` dan `Authorization: Bearer ...`.

## Bagian 2 — Jalankan Migrasi ke Database Supabase

Jalankan dari komputer lokal (butuh PHP + ekstensi `pdo_pgsql` + `psql`/Composer yang sudah terpasang untuk proyek ini). Jangan menjalankan migrasi otomatis saat container start.

**PowerShell:**

```powershell
cd C:\Ndak Jelas\TGN
php artisan config:clear

$env:DB_CONNECTION = 'pgsql'
$env:DB_URL = 'postgresql://postgres.[PROJECT-REF]:[PASSWORD]@[POOLER-HOST]:5432/postgres'
$env:DB_SSLMODE = 'require'

php artisan migrate --force
php artisan db:seed --force
```

Untuk **cmd.exe**, ganti tiga baris `$env:...` dengan:

```bat
set DB_CONNECTION=pgsql
set DB_URL=postgresql://postgres.[PROJECT-REF]:[PASSWORD]@[POOLER-HOST]:5432/postgres
set DB_SSLMODE=require
```

Variabel environment proses menimpa nilai di `.env` lokal, jadi database lokal tidak tersentuh. Setelah selesai, tutup terminal atau hapus variabel tersebut.

Catatan:

- `db:seed --force` mengisi akun admin, konten awal, 10 event contoh, 179 pendaftar contoh, dan 20 foto galeri contoh **hanya pada database yang masih kosong**. Seeder bersifat non-destruktif: menjalankan ulang `db:seed --force` saat deploy tidak menimpa konten, event, foto, pendaftar, atau akun admin yang sudah tersimpan. Untuk situs produksi yang bersih, Anda bisa menghapus data contoh lewat panel admin setelah login.
- **Segera ganti kata sandi** `admin@gelombangrun.id` (default `gelombang123`) lewat menu **Akun** setelah login pertama.
- Setiap kali ada migrasi baru di kode, jalankan `php artisan migrate --force` dengan cara yang sama sebelum atau sesudah deploy. Jangan menjalankan `migrate:fresh`, `db:wipe`, atau `migrate:reset` ke database Supabase produksi.
- Saat deploy ulang, cukup jalankan `php artisan migrate --force` (bila ada migrasi baru) dan opsional `php artisan db:seed --force`; keduanya tidak menghapus data yang sudah tersimpan.
- Jika memakai transaction pooler, tambahkan `$env:DB_EMULATE_PREPARES = 'true'` dan gunakan port `6543` pada `DB_URL`.

## Bagian 3 — Environment Variables di Vercel

Buka proyek Vercel → **Settings → Environment Variables** (atau lewat CLI `vercel env add`). Isi untuk environment **Production** (dan **Preview** bila ingin preview berfungsi):

| Variabel | Nilai | Wajib |
| --- | --- | --- |
| `APP_NAME` | `Gelombang Run` | tidak (default di config) |
| `APP_ENV` | `production` | ya (default image) |
| `APP_DEBUG` | `false` | ya (default image) |
| `APP_KEY` | hasil `php artisan key:generate --show` | **ya** |
| `APP_URL` | `https://domain-anda.vercel.app` (atau domain kustom) | **ya** |
| `APP_TIMEZONE` | `Asia/Jakarta` | tidak |
| `LOG_CHANNEL` | `stderr` | ya (default image) |
| `LOG_LEVEL` | `warning` | disarankan |
| `DB_CONNECTION` | `pgsql` | ya (default image) |
| `DB_URL` | connection string Session pooler Supabase | **ya** |
| `DB_SSLMODE` | `require` | **ya** |
| `DB_EMULATE_PREPARES` | `true` hanya jika memakai Transaction pooler port 6543 | kondisional |
| `SESSION_DRIVER` | `database` | ya (default image) |
| `SESSION_SECURE_COOKIE` | `true` | disarankan |
| `CACHE_STORE` | `database` | ya (default image) |
| `PUBLIC_CACHE_STORE` | `database` | ya (default image) |
| `QUEUE_CONNECTION` | `sync` | ya (default image) |
| `UPLOAD_DRIVER` | `supabase` | ya (default image) |
| `SUPABASE_URL` | `https://[PROJECT-REF].supabase.co` | **ya** |
| `SUPABASE_SERVICE_ROLE_KEY` | `sb_secret_...` atau `service_role` JWT | **ya** (rahasia) |
| `SUPABASE_BUCKET` | `gelombang-run` | tidak (default `gelombang-run`) |
| `SUPABASE_TIMEOUT` | `20` (detik) | tidak |

`APP_KEY` harus sama untuk semua instance dalam satu environment agar cookie/sesi bisa didekripsi. Buat kunci berbeda untuk Production dan Preview. Jangan isi `DB_HOST`/`DB_PORT`/`DB_USERNAME`/`DB_PASSWORD` jika `DB_URL` sudah berisi semuanya.

Nilai default `APP_ENV`, `APP_DEBUG`, `LOG_CHANNEL`, `DB_CONNECTION`, `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION`, dan `UPLOAD_DRIVER` sudah ditanam di `Dockerfile`; tetap mengisinya di Vercel boleh dan memudahkan audit.

## Bagian 4 — Deploy ke Vercel

### Opsi A — lewat Git (disarankan)

1. Push proyek ke repositori GitHub/GitLab/Bitbucket.
2. Di [vercel.com/new](https://vercel.com/new), import repositori tersebut.
3. Pastikan **Root Directory** adalah root proyek (tempat `Dockerfile`, `Caddyfile`, `vercel.json` berada).
4. Jika Vercel menanyakan framework, pilih **Container** (biasanya terdeteksi otomatis dari `Dockerfile` dan `vercel.json`).
5. Tambahkan Environment Variables dari Bagian 3.
6. Klik **Deploy**.

### Opsi B — lewat Vercel CLI

```powershell
npm install -g vercel
vercel login
cd C:\Ndak Jelas\TGN
vercel link

# ulangi untuk setiap variabel rahasia; pilih Production/Preview
vercel env add APP_KEY production
vercel env add DB_URL production
vercel env add SUPABASE_URL production
vercel env add SUPABASE_SERVICE_ROLE_KEY production

vercel deploy --prod
```

Untuk menguji container secara lokal diperlukan Docker Desktop dan Vercel CLI:

```powershell
vercel pull --environment=development
vercel dev
```

### Berkas yang Dipakai Saat Build

- `Dockerfile` — image multi-stage `dunglas/frankenphp:1-php8.4-bookworm`; menginstal ekstensi `intl`, `zip`, `pdo_pgsql`, `pgsql`, `opcache`; menjalankan `composer install --no-dev`; menyalin aplikasi dengan pemilik `www-data`; menjalankan sebagai user `www-data` di `/app`.
- `Caddyfile` — `root * /app/public` dan `php_server` di `:{$PORT:80}`.
- `vercel.json` — mendeklarasikan service `app` (runtime container, entrypoint `Dockerfile`) dan me-rewrite semua path ke service tersebut.
- `.dockerignore` — mengecualikan `.env*`, `.tools`, `vendor`, `tests`, `node_modules`, unggahan lokal, cache, dan log.

`.env` tidak ikut masuk ke image; semua konfigurasi masuk lewat Environment Variables saat runtime. Konfigurasi Laravel sengaja **tidak di-cache** saat build (`config:cache` tidak dijalankan) karena env baru tersedia saat container berjalan.

## Bagian 5 — Verifikasi Setelah Deploy

1. **Health check:** buka `https://domain-anda/up` → harus `200 OK`.
2. **Halaman publik:** buka `/`, `/event`, `/galeri`, `/tentang`. Pastikan CSS, font, dan gambar seed tampil.
3. **Pendaftaran:** daftar di salah satu event, salin kode tiket, buka `/tiket/GR-XXXXXX`, lalu cek Data Supabase → Table Editor → `registrations` dan `sessions`.
4. **Admin:** buka `/masuk`, login dengan akun admin. Ganti kata sandi di `/admin/akun`.
5. **Upload ke Supabase Storage:** di `/admin/galeri`, unggah satu foto. Setelah tersimpan, URL di database harus diawali:

   ```text
   https://[PROJECT-REF].supabase.co/storage/v1/object/public/gelombang-run/gallery/
   ```

   Buka URL tersebut di browser (harus tampil), lalu cek berkasnya di Supabase → Storage → `gelombang-run`. Hapus foto di admin dan pastikan objek di bucket ikut hilang.
6. **Edit konten:** ubah satu teks di `/admin/konten`, simpan, muat ulang beranda, lalu kembalikan bila perlu.
7. **Log:** pantau **Vercel → Project → Logs** (atau `vercel logs [deployment-url]`). Karena `LOG_CHANNEL=stderr`, error Laravel muncul di sana.

## Operasional

- **Deploy berikutnya:** push ke Git atau `vercel deploy --prod`. Jika ada migrasi baru, jalankan `php artisan migrate --force` ke `DB_URL` Supabase.
- **Domain kustom:** tambahkan di Vercel → Settings → Domains, lalu perbarui `APP_URL` dan redeploy.
- **Backup:** gunakan backup/PITR Supabase; jangan menyimpan dump berisi data pribadi pendaftar di repo.
- **Rotasi kunci:** jika `SUPABASE_SERVICE_ROLE_KEY` atau `DB_URL` bocor, rotasi di Supabase lalu perbarui Environment Variables Vercel dan redeploy.
- **Tidak perlu cron/worker:** tidak ada queue worker, scheduler, atau proses latar belakang yang dijalankan di Vercel.
- **Batas unggah:** Vercel Functions memiliki batas ukuran body request; formulir aplikasi sudah membatasi gambar maksimal 5 MB (logo 2 MB) sehingga aman di bawah batas tersebut.
- **File sementara:** view Blade dikompilasi ke `storage/framework/views` di dalam instance container. Ini wajar dan tidak perlu persisten; setiap instance membuat ulang cache view saat dimulai. Sesi, cache aplikasi, data, dan gambar tidak pernah bergantung pada disk container.

## Troubleshooting

| Gejala | Penyebab umum | Solusi |
| --- | --- | --- |
| Deployment `502` | Container gagal start atau port tidak cocok | Pastikan `Caddyfile` memakai `:{$PORT:80}`; cek log runtime Vercel. |
| `No application encryption key has been set` | `APP_KEY` belum diisi | `php artisan key:generate --show`, tambahkan sebagai `APP_KEY` di Vercel, redeploy. |
| Error koneksi database / SSL | `DB_URL` salah atau password belum di-encode | Salin ulang connection string Session pooler, encode karakter khusus, pastikan `DB_SSLMODE=require`. |
| `prepared statement ... already exists` / error aneh saat query | Memakai Transaction pooler (6543) tanpa emulasi | Tambahkan `DB_EMULATE_PREPARES=true` atau ganti ke Session pooler port 5432. |
| `too many connections` | Koneksi langsung/terlalu banyak instance | Gunakan pooler Supabase; pertahankan Session pooler dan hindari koneksi direct. |
| Error `relation "sessions" does not exist` atau cache | Migrasi belum dijalankan ke database Supabase | Jalankan `php artisan migrate --force` dengan `DB_URL` Supabase. |
| Login admin berhasil lalu langsung keluar | Sesi tidak tersimpan (driver file) atau cookie tidak aman | Pastikan `SESSION_DRIVER=database`, tabel `sessions` ada, `APP_URL` HTTPS, dan `SESSION_SECURE_COOKIE=true`. |
| Unggah gagal `Bucket not found` (404) | Bucket belum dibuat atau nama tidak cocok | Buat bucket publik `gelombang-run` atau sesuaikan `SUPABASE_BUCKET`. |
| Unggah gagal `403`/`401` | Kunci salah, kunci publishable, atau kunci sudah dirotasi | Pakai kunci rahasia `sb_secret_...`/`service_role`, perbarui env Vercel, redeploy. |
| Unggah gagal `Supabase Storage belum dikonfigurasi` | `SUPABASE_URL`, `SUPABASE_SERVICE_ROLE_KEY`, atau `SUPABASE_BUCKET` kosong | Lengkapi Environment Variables dan redeploy. |
| Redirect/login mengarah ke `http://` | `APP_URL` masih http atau domain salah | Set `APP_URL=https://...`; aplikasi sudah memercayai `X-Forwarded-*` dari Vercel. |
| Gambar unggahan 404 setelah beberapa saat | `UPLOAD_DRIVER` masih `local` sehingga file ditulis ke disk container sementara | Pastikan `UPLOAD_DRIVER=supabase` dan bucket publik. Di lingkungan Vercel (`VERCEL=1`), aplikasi otomatis memaksa driver `supabase` dan session/cache database agar data tidak hilang saat redeploy. |
| Data lama hilang setelah deploy | Menjalankan `migrate:fresh`/`db:wipe` ke database produksi, atau `DB_URL` Vercel mengarah ke database lain | Hanya gunakan `php artisan migrate --force` ke `DB_URL` Supabase produksi; seeder sudah non-destruktif sehingga aman dijalankan ulang. |
| Build gagal saat `composer install` | `composer.lock` tidak sinkron atau ekstensi kurang | Jalankan `composer install` di lokal untuk memastikan lockfile valid; jangan hapus `composer.lock`. |

## Checklist Go-Live

- [ ] Bucket `gelombang-run` dibuat dan bersifat publik.
- [ ] `php artisan migrate --force` (dan `db:seed --force` bila perlu) sudah dijalankan ke Supabase.
- [ ] Semua Environment Variables wajib sudah diisi untuk Production.
- [ ] `APP_DEBUG=false`, `APP_ENV=production`, `LOG_CHANNEL=stderr`.
- [ ] Kata sandi admin default sudah diganti; data contoh yang tidak dipakai sudah dihapus.
- [ ] `/up` mengembalikan `200`, pendaftaran uji berhasil, tiket tampil.
- [ ] Unggah dan hapus foto di `/admin/galeri` terbukti masuk/keluar dari Supabase Storage.
- [ ] Foto contoh sudah diganti dengan dokumentasi asli komunitas (lihat [DOKUMENTASI-FOTO.md](DOKUMENTASI-FOTO.md)).
