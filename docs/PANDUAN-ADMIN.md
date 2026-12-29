# Panduan Admin Gelombang Run

Panel admin ada di `/admin` dan hanya bisa diakses setelah masuk lewat `/masuk` dengan akun yang memiliki kolom `is_admin = true`.

- Akun contoh dari seeder: `admin@gelombangrun.id` / `gelombang123`.
- Ganti kata sandi default sebelum situs dipakai publik.
- Sesi admin disimpan di database, jadi tetap aktif meskipun aplikasi berjalan di beberapa instance Vercel.

## 1. Masuk dan Keluar

1. Buka `/masuk`.
2. Isi email dan kata sandi, lalu klik **Masuk**.
3. Setelah berhasil, Anda diarahkan ke Dashboard (`/admin`).
4. Untuk keluar, gunakan tombol **Keluar** di panel admin. Pengguna yang belum masuk atau bukan admin akan diarahkan kembali ke halaman login.

## 2. Dashboard

Dashboard menampilkan ringkasan:

- jumlah event (total, terbit, mendatang),
- jumlah pendaftar dan sebaran status (`pending`, `confirmed`, `attended`, `cancelled`),
- pendaftar baru bulan ini dan jumlah foto galeri,
- event terdekat, event dengan pendaftar aktif terbanyak, dan pendaftaran terbaru.

## 3. Mengelola Event

Menu **Event** (`/admin/event`).

### Daftar event

- Filter status **Terbit** atau **Draf**, filter waktu **Mendatang** atau **Sudah berlangsung**, dan pencarian judul/lokasi/kota.
- Setiap event menampilkan status pendaftaran: *Pendaftaran dibuka*, *Pendaftaran ditutup*, *Kuota penuh*, atau *Sudah berlangsung*.

### Membuat event

1. Klik **Tambah event**.
2. Isi kolom:
   - **Judul** — slug dibuat otomatis dan tetap unik. Jika judul diubah saat edit, slug ikut diperbarui.
   - **Kategori** (misalnya Road Run, Trail), **Ringkasan** (tampil di kartu), dan **Deskripsi**.
   - **Highlight** — satu poin per baris.
   - **Rundown** — satu baris per kegiatan, format `waktu | kegiatan`.
   - **Kategori peserta** — pisahkan dengan koma (misalnya `5K, 10K`). Jika kosong, pilihan kategori mengikuti label jarak.
   - **Mulai** dan **Selesai** (format tanggal-jam), **Lokasi**, **Kota**, dan **Tautan Maps**.
   - **Label jarak** (misalnya `10 km`), **Harga** dalam rupiah (isi `0` untuk gratis), dan **Kuota**.
   - **Poster** — JPG/PNG/WebP, maksimal 5 MB. Saat mengganti poster, poster lama dihapus otomatis (kecuali aset seed).
   - Centang **Buka pendaftaran** agar formulir pendaftaran aktif.
   - **Status**: simpan sebagai **Draf** (tidak tampil di publik) atau **Terbit**.
   - Centang **Unggulan** untuk menonjolkan event di beranda.
3. Klik **Simpan**.

> Menghapus event juga menghapus semua pendaftar event tersebut (cascade) dan posternya. Ekspor data pendaftar terlebih dahulu bila masih dibutuhkan.

## 4. Mengelola Pendaftar

Menu **Pendaftar** (`/admin/pendaftar`).

- **Filter** berdasarkan event, status, dan pencarian (nama, email, kode tiket, nomor WhatsApp).
- Ringkasan jumlah pendaftar per status mengikuti filter yang aktif.
- **Ubah status** lewat pilihan status di baris pendaftar:
  - `pending` — menunggu konfirmasi panitia,
  - `confirmed` — sudah dikonfirmasi,
  - `attended` — sudah hadir di event,
  - `cancelled` — dibatalkan.
  - Hanya status `pending`, `confirmed`, dan `attended` yang dihitung sebagai peserta aktif untuk kuota.
- **Hapus** menghapus pendaftaran secara permanen.
- **Ekspor CSV** mengunduh pendaftar sesuai filter aktif (UTF-8 dengan BOM agar rapi di Excel). Kolom: kode tiket, event, tanggal event, nama, email, WhatsApp, gender, tanggal lahir, kontak darurat, ukuran jersey, kategori, catatan, status, waktu daftar. Nilai yang diawali `=`, `+`, `-`, atau `@` diberi awalan `'` agar aman dibuka di spreadsheet.

Pendaftaran dari publik masuk dengan status `pending` dan langsung mendapat kode tiket `GR-XXXXXX`.

## 5. Mengelola Galeri Foto

Menu **Galeri** (`/admin/galeri`).

### Mengunggah foto

1. Isi **form unggah foto** di halaman galeri:
   - **Judul** (wajib), **Caption**, **Album** (wajib, misalnya `Latihan Rutin`, `Trail Ceria Dago November`).
   - **Event terkait** (opsional) untuk menautkan foto ke event.
   - **Berkas foto** — JPG/PNG/WebP, maksimal 5 MB. Lebar dan tinggi dibaca otomatis.
   - **Fotografer**, **Tautan sumber**, dan **Lisensi** — isi agar kredit tampil di footer dan halaman galeri.
   - **Unggulan** untuk menandai foto pilihan.
   - **Urutan** — kosongkan agar otomatis diletakkan di urutan terakhir.
2. Klik **Unggah foto**.

### Mengubah dan menghapus

- **Edit** membuka formulir metadata. Jika Anda mengunggah berkas baru, berkas lama dihapus otomatis setelah data tersimpan. Jika tidak mengganti berkas, URL foto tetap.
- **Hapus** menghapus data foto dan berkas unggahannya. Foto seed `/images/seed/...` tidak pernah dihapus dari disk.

> Di produksi (Vercel), unggahan disimpan di Supabase Storage. URL foto akan berbentuk `https://<project-ref>.supabase.co/storage/v1/object/public/gelombang-run/gallery/...`. Jangan menghapus bucket atau mengubahnya menjadi privat.

## 6. Mengelola Konten Situs

Menu **Konten** (`/admin/konten`). Satu formulir mengatur seluruh teks dan gambar situs:

- **Brand** — nama situs, tagline, catatan footer, dan logo (JPG/PNG/WebP, maksimal 2 MB). Centang **Hapus logo** untuk kembali tanpa logo.
- **Hero** — judul, satu kalimat pembuka, gambar (maks. 5 MB), teks alternatif, nama kredit, dan URL sumber kredit. Centang **Hapus gambar** untuk kembali ke gambar default.
- **Tentang** — judul, isi (paragraf dipisahkan baris kosong), gambar, teks alternatif, kredit, dan nilai-nilai komunitas (bisa ditambah/dihapus barisnya).
- **Jadwal latihan** — baris hari, jam, tempat, dan jenis latihan; baris kosong diabaikan.
- **FAQ** — pasangan pertanyaan dan jawaban; baris kosong diabaikan.
- **Kontak** — email, WhatsApp (wajib), Instagram, Strava, alamat, dan tautan Maps.

Klik **Simpan konten**. Nilai kosong yang tidak wajib akan disimpan sebagai teks kosong dan tidak ditampilkan. Kredit foto tetap tersimpan sebagai data dokumentasi meski tidak ditampilkan di footer.

## 7. Mengelola Akun

Menu **Akun** (`/admin/akun`).

- Ubah **nama** dan **email** login. Email harus unik.
- Untuk mengganti kata sandi, isi **kata sandi saat ini**, **kata sandi baru** (minimal 8 karakter), dan **konfirmasi kata sandi baru**. Kata sandi saat ini wajib benar jika Anda mengisi kata sandi baru.

## 8. Tips Unggahan Gambar

- Format yang didukung: JPG, PNG, WebP (GIF lolos validasi ekstensi di uploader, tetapi formulir hanya menerima JPG/JPEG/PNG/WebP). Gunakan JPG/WebP agar lebih ringan.
- Batas ukuran: logo maksimal 2 MB; foto lain (galeri, poster, hero, tentang) maksimal 5 MB.
- Rekomendasi dimensi: hero minimal 1280×720 (lanskap), foto tentang minimal 1600×1000, galeri minimal 1200 px di sisi terpanjang, logo persegi/lanskap dengan latar transparan atau kontras tinggi.
- Kompres foto sebelum diunggah dan pastikan Anda memiliki hak memakai foto tersebut. Isi kolom fotografer, sumber, dan lisensi.
- Di lokal, file tersimpan di `public/uploads/{logo,hero,about,poster,gallery}`. Di Vercel, file tersimpan di Supabase Storage dan tidak bergantung pada disk container.
