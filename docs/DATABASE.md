# Database

Aplikasi memakai **PostgreSQL** (lokal: PostgreSQL 16 di `.tools/pg`, produksi: Supabase Postgres). Test otomatis memakai SQLite in-memory agar cepat dan tidak bergantung pada server database. Semua migrasi ditulis dengan schema builder Laravel sehingga kompatibel dengan keduanya, kecuali tipe `jsonb` yang khusus PostgreSQL (test SQLite tetap berjalan karena SQLite menerima deklarasi tipe tersebut).

## Ringkasan Relasi

```text
users (akun admin, is_admin)
  └── tidak berelasi langsung ke tabel lain

events (1) ─────< registrations (N)
   │                   unique: (event_id, email)
   │                   unique: code
   │
   └──(opsional)──< gallery_photos (N)
                     event_id nullable, ON DELETE SET NULL

settings (key/value JSONB)   — konten situs, key "site"

Tabel bawaan Laravel:
  sessions, cache, cache_locks, jobs, job_batches, failed_jobs, password_reset_tokens
```

## Tabel

### `users`

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `id` | bigint PK | |
| `name` | string | Nama admin |
| `email` | string unique | Login admin |
| `email_verified_at` | timestamp nullable | |
| `password` | string | Hash bcrypt |
| `is_admin` | boolean default `false` | Syarat akses panel admin |
| `remember_token` | string nullable | |
| `created_at`, `updated_at` | timestamp | |

### `events`

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `id` | bigint PK | |
| `title` | string | Judul event |
| `slug` | string unique | Dibuat otomatis dari judul |
| `category` | string default `Road Run` | Kategori utama |
| `excerpt` | text | Ringkasan kartu event |
| `description` | longText | Deskripsi halaman detail |
| `highlights` | jsonb nullable | Array string poin highlight |
| `rundown` | jsonb nullable | Array `{time, activity}` |
| `categories` | jsonb nullable | Array string pilihan kategori peserta |
| `starts_at` | timestamp | Waktu mulai (index bersama `status`) |
| `ends_at` | timestamp nullable | |
| `location` | string | Nama lokasi |
| `city` | string default `Bandung` | |
| `maps_url` | string nullable | |
| `distance_label` | string default `5 km` | Label jarak |
| `price` | unsignedInteger default `0` | Rupiah; `0` = gratis |
| `quota` | unsignedInteger default `100` | Kuota peserta aktif |
| `poster_url` | string nullable | URL poster (lokal atau Supabase Storage) |
| `registration_open` | boolean default `true` | Saklar pendaftaran |
| `status` | string default `draft` (index) | `draft` atau `published` |
| `featured` | boolean default `false` | Event unggulan |
| `created_at`, `updated_at` | timestamp | |

Index: `status`, `slug` (unique), dan composite `(status, starts_at)`.

Status pendaftaran efektif dihitung di model `Event`: `published` + `registration_open` + belum lewat waktu + sisa kuota > 0.

### `registrations`

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `id` | bigint PK | |
| `event_id` | FK → `events.id` | `ON DELETE CASCADE` |
| `code` | string(20) unique | Kode tiket, format `GR-XXXXXX` |
| `full_name` | string | |
| `email` | string | Disimpan apa adanya setelah validasi; keunikan per event dicek case-insensitive di aplikasi |
| `phone` | string(30) | Nomor WhatsApp `08...` |
| `gender` | string(20) nullable | `Laki-laki` / `Perempuan` |
| `birth_date` | date nullable | |
| `emergency_name` | string | Kontak darurat |
| `emergency_phone` | string(30) | |
| `jersey_size` | string(10) nullable | `S`, `M`, `L`, `XL`, `XXL`, `3XL` |
| `category` | string(50) nullable | Salah satu kategori event |
| `notes` | text nullable | |
| `status` | string(20) default `pending` (index) | Lihat daftar status di bawah |
| `created_at`, `updated_at` | timestamp | |

Constraint: `unique(event_id, email)` dan `unique(code)`. Karena constraint database case-sensitive, pencegahan email ganda yang hanya berbeda huruf besar/kecil dilakukan di dalam transaksi dengan `lower(email) = ?`; constraint unik tetap menjadi pengaman terakhir untuk request bersamaan.

Status pendaftaran (`App\Models\Registration`):

| Nilai | Label | Dihitung sebagai peserta aktif (kuota)? |
| --- | --- | --- |
| `pending` | Menunggu konfirmasi | Ya |
| `confirmed` | Dikonfirmasi | Ya |
| `attended` | Hadir | Ya |
| `cancelled` | Dibatalkan | Tidak |

### `gallery_photos`

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `id` | bigint PK | |
| `title` | string | |
| `caption` | string nullable | |
| `image_url` | string | `/images/seed/...`, `/uploads/...`, atau URL publik Supabase Storage |
| `width`, `height` | unsignedInteger nullable | Dimensi gambar |
| `album` | string default `Latihan Rutin` (index) | Pengelompokan galeri |
| `event_id` | FK → `events.id` nullable | `ON DELETE SET NULL` |
| `photographer` | string nullable | Kredit fotografer |
| `credit_url` | string nullable | Tautan sumber |
| `license` | string nullable | Lisensi foto |
| `featured` | boolean default `false` | |
| `sort_order` | unsignedInteger default `0` | Urutan tampil |
| `created_at`, `updated_at` | timestamp | |

### `settings`

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `key` | string PK | Saat ini hanya `site` |
| `value` | jsonb | Struktur konten: `brand`, `hero`, `about`, `schedule`, `faq`, `contact` |
| `created_at`, `updated_at` | timestamp | |

`SiteSettings::all()` menggabungkan nilai default di kode dengan JSON tersimpan, sehingga kunci baru yang ditambahkan di kode tetap punya nilai awal.

### Tabel bawaan Laravel

- `sessions` — sesi web (dipakai saat `SESSION_DRIVER=database`, wajib di Vercel).
- `cache`, `cache_locks` — cache database dan cache lock (dipakai saat `CACHE_STORE=database`).
- `jobs`, `job_batches`, `failed_jobs` — antrian; aplikasi memakai `QUEUE_CONNECTION=sync`, tabel tetap ada dari migrasi bawaan.
- `password_reset_tokens` — bawaan Laravel; fitur reset password belum diaktifkan di UI.

## Data Contoh (Seeder)

`DatabaseSeeder` membuat:

- 1 admin: `admin@gelombangrun.id` / `gelombang123`.
- 10 event: 6 mendatang terbit, 3 sudah berlangsung terbit, 1 draf (`Gelombang Run 10K Maret`).
- 179 pendaftar tersebar di 9 event terbit (112 di event mendatang, 67 di event lampau) dengan status bervariasi.
- 20 foto galeri dengan kredit Wikimedia Commons.
- 1 baris `settings` (`key = site`) berisi konten awal yang dapat diedit di `/admin/konten`.

Seeder bersifat non-destruktif dan aman dijalankan ulang saat deploy:

- `SettingSeeder` hanya membuat baris `site` bila belum ada; konten yang sudah diedit admin tidak ditimpa.
- `EventSeeder`, `GalleryPhotoSeeder`, dan `RegistrationSeeder` hanya berjalan pada database yang benar-benar masih kosong. Bila sudah ada data tersimpan, seeder melewati data contoh dan tidak menambah data palsu.
- Admin default hanya dibuat bila belum ada akun admin; kata sandi dan email admin yang sudah ada tidak diubah.

## Koneksi Supabase Postgres

Di Vercel, isi Environment Variables berikut (detail di [DEPLOYMENT.md](DEPLOYMENT.md)):

```dotenv
DB_CONNECTION=pgsql
DB_URL=postgresql://postgres.[PROJECT-REF]:[PASSWORD]@[POOLER-HOST]:5432/postgres
DB_SSLMODE=require
SESSION_DRIVER=database
CACHE_STORE=database
```

Catatan:

- **Session pooler (port 5432)** adalah pilihan default: kompatibel dengan prepared statement Laravel dan mendukung transaksi (`lockForUpdate` saat pendaftaran). Gunakan connection string yang disalin dari tombol **Connect → Session pooler** di dashboard Supabase. Jika password mengandung karakter khusus seperti `@`, `:`, `/`, atau `#`, encode dulu sebagai URL (misalnya `@` menjadi `%40`).
- **Transaction pooler (port 6543)** bisa dipakai sebagai alternatif. Mode ini tidak mendukung prepared statement bernama, jadi set `DB_EMULATE_PREPARES=true` agar PDO mengemulasi prepared statement di sisi klien (aplikasi meneruskannya ke `PDO::ATTR_EMULATE_PREPARES` di `config/database.php`).
- Jalankan migrasi memakai koneksi **Session pooler** dari komputer lokal/CI, bukan dari dalam container:

  ```powershell
  php artisan migrate --force
  ```

- Aplikasi tidak memakai Supabase Data API (PostgREST) maupun RLS untuk tabel aplikasi; semua akses data lewat koneksi Postgres langsung dengan role database. Karena itu skema tetap di `public` dan RLS tidak perlu diaktifkan.
- Kolom `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` tidak perlu diisi di Vercel bila `DB_URL` sudah berisi semuanya.

## Backup dan Pemeliharaan

- Supabase menyediakan backup harian sesuai paket proyek; aktifkan Point-in-Time Recovery bila tersedia untuk data pendaftar yang penting.
- Backup manual dari lokal (butuh `pg_dump`):

  ```powershell
  pg_dump "postgresql://postgres.[PROJECT-REF]:[PASSWORD]@[POOLER-HOST]:5432/postgres?sslmode=require" -Fc -f gelombang-run-backup.dump
  ```

  Jangan commit berkas dump karena berisi data pribadi pendaftar (nama, email, nomor telepon).
- Reset data lokal: `php artisan migrate:fresh --seed`. Jangan pernah menjalankan `migrate:fresh` ke database Supabase produksi karena akan menghapus seluruh data.
- Menambah kolom: buat migrasi baru (`php artisan make:migration`), uji di lokal + test, lalu jalankan `php artisan migrate --force` ke Supabase sebelum/bersamaan dengan deploy kode yang membutuhkannya.

## Query yang Perlu Diperhatikan

- Semua pencarian admin memakai `whereLike`/`orWhereLike` bawaan Laravel agar berjalan di PostgreSQL (case-insensitive) dan SQLite (test).
- Kuota dan status pendaftaran dihitung dari relasi `activeRegistrations` (`status IN ('pending','confirmed','attended')`).
- Penghapusan event memakai cascade ke `registrations` dan `SET NULL` ke `gallery_photos`; foto galeri tetap ada tanpa event terkait.
