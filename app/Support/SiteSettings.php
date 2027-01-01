<?php

namespace App\Support;

use App\Models\Setting;

class SiteSettings
{
    public const KEY = 'site';

    public const LOGO_SIZE_MIN = 50;

    public const LOGO_SIZE_MAX = 160;

    public const LOGO_SIZE_DEFAULT = 100;

    /**
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            'brand' => [
                'site_name' => 'Gelombang Run',
                'tagline' => 'Lari bareng, pulang bawa cerita.',
                'logo_url' => null,
                'logo_size' => self::LOGO_SIZE_DEFAULT,
                'footer_note' => 'Komunitas lari pagi di Bandung. Terbuka untuk siapa saja yang mau mulai.',
            ],
            'hero' => [
                'title' => 'Lari pagi, pulang bawa teman.',
                'sentence' => 'Komunitas lari Bandung untuk semua pace, dari pemula sampai maraton.',
                'image_url' => '/images/seed/hero.jpg',
                'image_alt' => 'Ribuan pelari memenuhi jalan saat gelaran lari pagi di Jakarta',
                'image_credit' => 'Biro Pers, Media, dan Informasi Sekretariat Presiden',
                'image_credit_url' => 'https://commons.wikimedia.org/wiki/File:Merdeka_Run_2026.jpg',
                'background_url' => null,
            ],
            'appearance' => self::appearanceDefaults(),
            'vision' => [
                'title' => 'Lari jadi kebiasaan yang bikin kangen.',
                'body' => 'Ruang aman untuk mulai berlari di Bandung. Tanpa syarat cepat, selalu ada teman.',
            ],
            'mission' => [
                ['title' => 'Buka pintu untuk pemula', 'body' => 'Sesi santai tiap minggu dengan rute ramah pemula.'],
                ['title' => 'Temani sampai terbiasa', 'body' => 'Dari 5K pertama sampai event berbayar, kami dampingi.'],
                ['title' => 'Rawat kebersamaan', 'body' => 'Usai lari, kami tutup dengan sarapan dan kopi.'],
            ],
            'about' => [
                'title' => 'Bukan soal siapa paling cepat.',
                'body' => "Gelombang Run dimulai dari lari pagi keliling kota lalu sarapan bareng. Kini tiap minggu puluhan orang ikut, dari ingin sehat sampai finis pertama.\n\nKami menyiapkan rute, pemandu pace, air, dan teman lari. Tugas Anda cuma datang dan mulai.",
                'image_url' => '/images/seed/about.jpg',
                'image_alt' => 'Sekelompok pelari melintasi taman di bawah pohon besar',
                'image_credit' => 'Kevin Wood (CC BY 2.0)',
                'image_credit_url' => 'https://commons.wikimedia.org/wiki/File:Bushy_parkrun_27th_September_2014_(15194006519).jpg',
                'values' => [
                    ['title' => 'Semua pace diterima', 'body' => 'Ada pemandu untuk pace santai, sedang, dan cepat. Tidak ada yang ditinggal sendirian.'],
                    ['title' => 'Rute jelas, air cukup', 'body' => 'Rute diumumkan sehari sebelumnya, lengkap dengan pos air dan titik kumpul.'],
                    ['title' => 'Selesai lari, ngopi bareng', 'body' => 'Setiap sesi ditutup dengan sarapan atau kopi di tempat yang sudah kami pilih.'],
                ],
            ],
            'home_gpx' => [
                'eyebrow' => 'Rute GPX',
                'title' => 'Unduh rute lari kami',
                'body' => 'Simpan rute ke jam tangan atau ponsel, lalu buka titik kumpulnya di Google Maps.',
                'download_label' => 'Unduh file GPX',
                'maps_label' => 'Buka Google Maps',
                'maps_url' => 'https://maps.google.com/?q=Gedung+Sate+Bandung',
                'gpx_disk' => null,
                'gpx_path' => null,
                'gpx_name' => null,
                'gpx_size' => null,
                'gpx_preview' => null,
            ],
            'schedule' => [
                ['day' => 'Selasa', 'time' => '05.30', 'place' => 'Gedung Sate', 'type' => 'Easy run 5 km'],
                ['day' => 'Kamis', 'time' => '05.30', 'place' => 'Taman Tegallega', 'type' => 'Interval santai'],
                ['day' => 'Sabtu', 'time' => '05.00', 'place' => 'Dago Pakar', 'type' => 'Trail 8 km'],
                ['day' => 'Minggu', 'time' => '05.30', 'place' => 'Taman Film', 'type' => 'Long run 12 km'],
            ],
            'faq' => [
                ['question' => 'Saya belum pernah lari 5 km, masih boleh ikut?', 'answer' => 'Boleh. Mulai dari sesi Easy run hari Selasa dengan pemandu pace santai. Anda bisa berjalan kaki kapan pun perlu.'],
                ['question' => 'Apa yang perlu dibawa saat event?', 'answer' => 'Sepatu lari yang nyaman, botol minum pribadi, dan kode tiket dari email atau halaman tiket. Pakaian ganti bisa dititipkan di pos bagasi.'],
                ['question' => 'Bagaimana cara memastikan pendaftaran saya masuk?', 'answer' => 'Setelah formulir dikirim, Anda langsung mendapat kode tiket. Simpan kode itu dan tunjukkan saat pengambilan race pack. Panitia menghubungi lewat WhatsApp untuk konfirmasi.'],
                ['question' => 'Bisakah pendaftaran dibatalkan atau dipindahkan?', 'answer' => 'Hubungi panitia lewat WhatsApp paling lambat tiga hari sebelum event. Pemindahan peserta ke event lain tergantung ketersediaan kuota.'],
            ],
            'contact' => [
                'email' => 'hai@gelombangrun.id',
                'whatsapp' => '6281234567890',
                'instagram' => '@gelombangrun',
                'youtube' => '@gelombangrun',
                'x' => '@gelombangrun',
                'tiktok' => '@gelombangrun',
                'strava' => 'Gelombang Run Bandung',
                'address' => 'Sekretariat: Jl. Dipatiukur No. 21, Bandung, Jawa Barat',
                'maps_url' => 'https://maps.google.com/?q=Gedung+Sate+Bandung',
            ],
            'payment' => self::paymentDefaults(),
            'theme' => self::themeDefaults(),
            'theme_light' => self::themeLightDefaults(),
            'copy' => self::copyDefaults(),
        ];
    }

    /**
     * @return array{qris_image_url: string|null, qris_merchant_name: string, bank_accounts: list<array{bank: string, account_number: string, account_name: string}>, instructions: string}
     */
    public static function paymentDefaults(): array
    {
        return [
            'qris_image_url' => null,
            'qris_merchant_name' => 'Gelombang Run',
            'bank_accounts' => [],
            'instructions' => 'Pilih salah satu metode pembayaran, selesaikan pembayaran, lalu unggah bukti pembayaran agar panitia dapat memverifikasi pendaftaran Anda.',
        ];
    }

    public static function normalizeLogoSize(mixed $value): int
    {
        if (! is_numeric($value)) {
            return self::LOGO_SIZE_DEFAULT;
        }

        return max(
            self::LOGO_SIZE_MIN,
            min(self::LOGO_SIZE_MAX, (int) round((float) $value)),
        );
    }

    /**
     * @param  array<string, mixed>  $brand
     */
    public static function logoScale(array $brand): string
    {
        $size = self::normalizeLogoSize($brand['logo_size'] ?? self::LOGO_SIZE_DEFAULT);

        return number_format($size / 100, 2, '.', '');
    }

    /**
     * Editable wording for every public page, grouped by page section.
     *
     * @return array<string, array{label: string, description: string, fields: array<string, array{label: string, type: string, max: int, default: string, hint?: string}>}>
     */
    public static function copySchema(): array
    {
        $field = static fn (string $label, int $max, string $default, string $type = 'text', string $hint = ''): array => array_filter([
            'label' => $label,
            'type' => $type,
            'max' => $max,
            'default' => $default,
            'hint' => $hint,
        ], static fn (mixed $value): bool => $value !== '');

        return [
            'global' => [
                'label' => 'Navigasi, tombol & footer',
                'description' => 'Berlaku di seluruh halaman publik: menu utama, tombol tema, tautan footer, dan label media sosial.',
                'fields' => [
                    'skip_link' => $field('Tautan lompat ke konten', 60, 'Lewati ke konten'),
                    'nav_home' => $field('Menu beranda', 40, 'Beranda'),
                    'nav_events' => $field('Menu event', 40, 'Event'),
                    'nav_gallery' => $field('Menu galeri', 40, 'Galeri'),
                    'nav_about' => $field('Menu tentang', 40, 'Tentang'),
                    'nav_events_cta' => $field('Tombol daftar event di navigasi', 60, 'Daftar event'),
                    'theme_to_light' => $field('Label tombol ganti ke mode cerah', 60, 'Ganti ke mode cerah'),
                    'theme_to_dark' => $field('Label tombol ganti ke mode gelap', 60, 'Ganti ke mode gelap'),
                    'theme_mode_light' => $field('Teks tombol saat mode gelap', 40, 'Mode cerah'),
                    'theme_mode_dark' => $field('Teks tombol saat mode cerah', 40, 'Mode gelap'),
                    'footer_explore_heading' => $field('Judul kolom jelajahi', 60, 'Jelajahi'),
                    'footer_link_schedule' => $field('Tautan jadwal lari', 60, 'Jadwal lari'),
                    'footer_link_upcoming' => $field('Tautan event terdekat', 60, 'Event terdekat'),
                    'footer_link_gallery' => $field('Tautan galeri foto', 60, 'Galeri foto'),
                    'footer_link_about' => $field('Tautan tentang komunitas', 60, 'Tentang komunitas'),
                    'footer_contact_heading' => $field('Judul kolom kontak', 60, 'Sapa kami'),
                    'footer_social_heading' => $field('Judul kolom media sosial', 60, 'Ikuti kami'),
                    'footer_whatsapp_label' => $field('Awalan tautan WhatsApp', 40, 'WhatsApp'),
                    'footer_instagram_label' => $field('Awalan tautan Instagram', 40, 'Instagram'),
                    'footer_address_link' => $field('Tautan alamat & peta', 60, 'Alamat & peta'),
                    'footer_member_link' => $field('Tautan panel anggota', 60, 'Panel anggota'),
                    'footer_admin_link' => $field('Tautan masuk pengelola', 60, 'Masuk pengelola'),
                    'footer_rights' => $field('Penutup hak cipta', 100, 'Dibuat di Bandung.'),
                ],
            ],
            'home' => [
                'label' => 'Beranda',
                'description' => 'Teks di halaman beranda di luar isian utama (hero, visi & misi, cerita, jadwal, FAQ) yang diatur di menu Konten situs.',
                'fields' => [
                    'hero_cta_primary' => $field('Tombol utama hero', 60, 'Daftar event'),
                    'hero_cta_secondary' => $field('Tautan sekunder hero', 60, 'Lihat jadwal lari'),
                    'hero_art_badge' => $field('Label kecil di kartu visual hero', 60, 'Komunitas lari pagi'),
                    'hero_art_note' => $field('Catatan bawah di kartu visual hero', 140, 'Dari lari pertama sampai finis berikutnya.'),
                    'ticket_label' => $field('Label tiket event terdekat', 60, 'Event terdekat'),
                    'ticket_caption' => $field('Keterangan jadwal berikutnya', 60, 'Jadwal berikutnya'),
                    'ticket_empty_title' => $field('Judul saat belum ada event', 80, 'Belum ada jadwal baru.'),
                    'ticket_empty_body' => $field('Pesan saat belum ada event', 160, 'Ikuti Instagram kami untuk kabar event berikutnya.'),
                    'vision_eyebrow' => $field('Label kecil visi', 40, 'Visi'),
                    'mission_eyebrow' => $field('Label kecil misi', 40, 'Misi'),
                    'about_eyebrow' => $field('Label kecil cerita komunitas', 40, 'About us'),
                    'about_link' => $field('Tautan cerita komunitas', 60, 'Kenalan lebih dekat'),
                    'about_badge' => $field('Lencana di foto komunitas', 60, 'Semua pace diterima'),
                    'gallery_eyebrow' => $field('Label kecil galeri', 40, 'Galeri'),
                    'gallery_title' => $field('Judul bagian galeri', 100, 'Jejak langkah yang sudah lewat'),
                    'gallery_link' => $field('Tautan ke galeri lengkap', 60, 'Buka galeri lengkap'),
                    'faq_eyebrow' => $field('Label kecil tanya jawab', 40, 'Tanya jawab'),
                    'faq_title' => $field('Judul tanya jawab', 100, 'Pertanyaan yang sering mampir'),
                    'faq_intro' => $field('Pengantar tanya jawab', 240, 'Masih ada yang mengganjal? Sapa kami lewat WhatsApp, biasanya dibalas setelah sesi pagi.', 'textarea'),
                    'faq_cta' => $field('Tombol tanya lewat WhatsApp', 60, 'Tanya lewat WhatsApp'),
                    'closing_eyebrow' => $field('Label kecil panel penutup', 40, 'Mulai dari sini'),
                    'closing_title' => $field('Judul panel penutup', 80, 'Mau mulai lari?'),
                    'closing_body' => $field('Isi panel penutup', 160, 'Ambil satu tanggal di jadwal, kami tunggu di titik kumpul.'),
                    'closing_primary' => $field('Tombol utama panel penutup', 60, 'Pilih event'),
                    'closing_secondary' => $field('Tombol sekunder panel penutup', 60, 'Kenalan dulu'),
                ],
            ],
            'events' => [
                'label' => 'Halaman daftar event',
                'description' => 'Judul, pengantar, filter, dan pesan kosong di halaman /event. Data tiap event tetap diatur lewat menu Event.',
                'fields' => [
                    'meta_title' => $field('Judul tab browser', 80, 'Event Lari'),
                    'meta_description' => $field('Deskripsi untuk mesin pencari', 240, 'Jadwal lari Gelombang Run di Bandung: latihan mingguan dan event berbayar. Pilih kategori, cek kuota, lalu daftar langsung dari halaman event.', 'textarea'),
                    'head_eyebrow' => $field('Label kecil kepala halaman', 40, 'Event'),
                    'head_title' => $field('Judul kepala halaman', 100, 'Cari gelombang yang pas.'),
                    'head_body' => $field('Pengantar kepala halaman', 240, 'Dari easy run 5K sampai trail 8K, pilih yang paling dekat dengan ritme Anda. Latihan mingguan gratis, event berbayar tinggal pilih tanggal.', 'textarea'),
                    'stat_caption' => $field('Keterangan angka event', 60, 'event akan datang'),
                    'schedule_eyebrow' => $field('Label kecil jadwal', 40, 'Jadwal lari'),
                    'schedule_title' => $field('Judul jadwal mingguan', 100, 'Latihan tiap minggu'),
                    'schedule_body' => $field('Pengantar jadwal mingguan', 240, 'Datang ke sesi mana pun, tanpa perlu daftar dulu. Cukup hadir lima belas menit sebelum start di titik kumpul.', 'textarea'),
                    'schedule_empty_title' => $field('Judul saat jadwal kosong', 100, 'Jadwal latihan mingguan sedang disiapkan'),
                    'schedule_empty_body' => $field('Pesan saat jadwal kosong', 140, 'Ikuti Instagram kami untuk kabar sesi berikutnya.'),
                    'list_eyebrow' => $field('Label kecil daftar event', 40, 'Daftar event'),
                    'list_title' => $field('Judul daftar event', 100, 'Pilih tanggal, ajak teman.'),
                    'list_body' => $field('Pengantar daftar event', 240, 'Setiap event sudah termasuk rute, pemandu pace, air, dan teman lari. Sisa kursi diperbarui langsung dari pendaftaran aktif.', 'textarea'),
                    'filter_upcoming' => $field('Filter akan datang', 40, 'Akan datang'),
                    'filter_past' => $field('Filter sudah berlangsung', 40, 'Sudah berlangsung'),
                    'filter_all' => $field('Filter semua waktu', 40, 'Semua'),
                    'filter_all_categories' => $field('Filter semua kategori', 60, 'Semua kategori'),
                    'result_prefix' => $field('Awalan baris hasil', 40, 'Menampilkan'),
                    'result_unit' => $field('Satuan hasil event', 30, 'event'),
                    'result_category_prefix' => $field('Awalan nama kategori', 30, 'kategori'),
                    'result_upcoming_suffix' => $field('Akhiran hasil akan datang', 60, 'yang akan datang'),
                    'result_past_suffix' => $field('Akhiran hasil sudah berlangsung', 60, 'yang sudah berlangsung'),
                    'empty_title' => $field('Judul saat filter kosong', 100, 'Belum ada event di filter ini'),
                    'empty_body' => $field('Pesan saat filter kosong', 200, 'Coba ganti filter waktu atau kategori. Kami menambah jadwal baru setiap bulan.'),
                    'empty_cta' => $field('Tombol saat filter kosong', 60, 'Lihat event akan datang'),
                    'card_cta_register' => $field('Tombol daftar di kartu event', 40, 'Daftar'),
                    'card_cta_detail' => $field('Tombol detail di kartu event', 40, 'Lihat detail'),
                    'quota_from' => $field('Kata penghubung kuota', 20, 'dari'),
                    'quota_suffix' => $field('Akhiran kuota terisi', 40, 'kursi terisi'),
                    'timezone' => $field('Zona waktu', 10, 'WIB'),
                ],
            ],
            'event_detail' => [
                'label' => 'Halaman detail event',
                'description' => 'Judul bagian, tombol, dan pesan bantuan di halaman detail event. Isi cerita, highlight, rundown, dan poster tiap event diatur lewat menu Event.',
                'fields' => [
                    'cta_register' => $field('Tombol daftar sekarang', 60, 'Daftar sekarang'),
                    'cta_maps' => $field('Tombol buka peta', 60, 'Buka peta'),
                    'fact_date' => $field('Label tanggal', 40, 'Tanggal'),
                    'fact_time' => $field('Label waktu', 40, 'Waktu'),
                    'fact_location' => $field('Label titik kumpul', 40, 'Titik kumpul'),
                    'fact_distance' => $field('Label jarak', 40, 'Jarak'),
                    'fact_price' => $field('Label biaya', 40, 'Biaya'),
                    'fact_quota' => $field('Label kuota', 40, 'Kuota'),
                    'time_range' => $field('Kata rentang waktu', 20, 'sampai'),
                    'timezone' => $field('Zona waktu', 10, 'WIB'),
                    'quota_from' => $field('Kata penghubung kuota', 20, 'dari'),
                    'quota_suffix' => $field('Akhiran kuota terisi', 40, 'kursi terisi'),
                    'hint_open' => $field('Pesan saat pendaftaran dibuka', 200, 'Kode tiket langsung terbit setelah formulir pendaftaran dikirim. Sisa :count kursi.', 'textarea', 'Gunakan :count untuk jumlah sisa kursi.'),
                    'hint_past' => $field('Pesan untuk event yang sudah lewat', 200, 'Event ini sudah berlangsung. Lihat dokumentasi fotonya di galeri atau pilih jadwal berikutnya.', 'textarea'),
                    'hint_closed' => $field('Pesan saat pendaftaran ditutup', 200, 'Pendaftaran sedang tidak dibuka. Hubungi panitia lewat WhatsApp untuk informasi tambahan.', 'textarea'),
                    'about_title' => $field('Judul tentang event', 80, 'Tentang event ini'),
                    'highlights_title' => $field('Judul highlight event', 80, 'Yang Anda dapat'),
                    'gallery_title' => $field('Judul dokumentasi terkait', 80, 'Dokumentasi terkait'),
                    'gpx_eyebrow' => $field('Label kecil rute GPX', 40, 'Rute GPX'),
                    'gpx_title' => $field('Judul kartu GPX', 80, 'Unduh rute event'),
                    'gpx_body' => $field('Keterangan kartu GPX', 240, 'Berkas :file (:size) siap dipakai di jam tangan, ponsel, atau aplikasi navigasi.', 'textarea', 'Gunakan :file dan :size untuk nama serta ukuran berkas.'),
                    'gpx_button' => $field('Tombol unduh GPX', 60, 'Unduh rute GPX'),
                    'gpx_note_active' => $field('Catatan GPX untuk peserta aktif', 160, 'Akun Anda terdaftar sebagai peserta aktif event ini.'),
                    'gpx_note_linked' => $field('Catatan GPX untuk pengguna yang belum tertaut', 200, 'Rute hanya bisa diunduh peserta aktif. Tautkan kode tiket Anda dengan email yang sama saat mendaftar.'),
                    'gpx_button_login' => $field('Tombol masuk panel anggota', 60, 'Masuk panel anggota'),
                    'gpx_button_link' => $field('Tombol tautkan tiket', 80, 'Tautkan tiket di panel anggota'),
                    'gpx_note_guest' => $field('Catatan GPX untuk tamu', 200, 'Peserta aktif bisa mengunduh rute lewat halaman tiket atau panel anggota.'),
                    'gpx_stat_distance' => $field('Label jarak GPX', 40, 'Jarak'),
                    'gpx_stat_elevation' => $field('Label elevasi GPX', 40, 'Naik elevasi'),
                    'gpx_stat_points' => $field('Label jumlah titik rute', 40, 'titik rute'),
                    'rundown_title' => $field('Judul rundown', 80, 'Rundown acara'),
                    'help_title' => $field('Judul kartu bantuan', 80, 'Butuh bantuan?'),
                    'help_body' => $field('Isi kartu bantuan', 200, 'Tanya panitia soal rute, race pack, atau pendaftaran tim lewat WhatsApp.'),
                    'help_button' => $field('Tombol chat panitia', 60, 'Chat panitia'),
                    'help_email_prefix' => $field('Awalan tautan email bantuan', 40, 'atau email'),
                    'other_title' => $field('Judul event lain', 80, 'Event lain yang dekat'),
                    'other_link' => $field('Tautan semua event', 60, 'Semua event'),
                    'other_cta' => $field('Tombol detail event lain', 60, 'Lihat detail'),
                ],
            ],
            'about' => [
                'label' => 'Halaman tentang',
                'description' => 'Teks halaman /tentang. Judul dan cerita utama tetap diatur lewat menu Konten situs.',
                'fields' => [
                    'meta_title' => $field('Judul tab browser', 80, 'Tentang Kami'),
                    'meta_description' => $field('Deskripsi untuk mesin pencari', 240, 'Kenali Gelombang Run: komunitas lari pagi Bandung untuk semua pace, lengkap dengan akun resmi dan kontak panitia.', 'textarea'),
                    'head_eyebrow' => $field('Label kecil kepala halaman', 40, 'Tentang kami'),
                    'stat_participants' => $field('Label statistik pendaftar', 60, 'Pendaftar aktif'),
                    'stat_events' => $field('Label statistik event', 60, 'Event terbit'),
                    'stat_photos' => $field('Label statistik foto', 60, 'Foto dokumentasi'),
                    'photo_prefix' => $field('Awalan kredit foto', 20, 'Foto:'),
                    'principles_eyebrow' => $field('Label kecil prinsip', 40, 'Prinsip'),
                    'principles_title' => $field('Judul prinsip', 100, 'Yang kami pegang tiap minggu'),
                    'principles_body' => $field('Pengantar prinsip', 200, 'Tiga hal sederhana yang membuat semua orang betah datang lagi.'),
                    'accounts_eyebrow' => $field('Label kecil akun', 40, 'Akun-akun'),
                    'accounts_title' => $field('Judul akun', 80, 'Ikuti langkah kami.'),
                    'accounts_body' => $field('Pengantar akun', 220, 'Semua kabar latihan, perubahan jadwal, dan dokumentasi event dibagikan lewat kanal resmi berikut.'),
                    'instagram_note' => $field('Catatan akun Instagram', 120, 'Foto, rute, dan cerita tiap sesi.'),
                    'strava_note' => $field('Catatan akun Strava', 120, 'Cari klub kami dan catat jarak latihanmu.'),
                    'whatsapp_note' => $field('Catatan akun WhatsApp', 120, 'Tanya panitia sebelum ikut sesi pertama.'),
                    'email_note' => $field('Catatan akun Email', 120, 'Untuk pertanyaan, kolaborasi, atau undangan.'),
                    'contact_eyebrow' => $field('Label kecil kontak', 40, 'Kontak'),
                    'contact_title' => $field('Judul kontak', 80, 'Mampir atau sapa dulu'),
                    'contact_body' => $field('Pengantar kontak', 220, 'Kalau baru pertama kali ikut, kirim pesan singkat. Kami bantu carikan kelompok pace yang paling nyaman.'),
                    'contact_cta' => $field('Tombol chat WhatsApp', 60, 'Chat WhatsApp panitia'),
                    'contact_maps_link' => $field('Tautan peta', 60, 'Buka titik kumpul di peta'),
                ],
            ],
            'gallery' => [
                'label' => 'Halaman galeri',
                'description' => 'Teks halaman /galeri. Foto dan album tetap diatur lewat menu Galeri.',
                'fields' => [
                    'meta_title' => $field('Judul tab browser', 80, 'Galeri Foto'),
                    'meta_description' => $field('Deskripsi untuk mesin pencari', 240, 'Dokumentasi foto kegiatan lari Gelombang Run: garis start, latihan rutin, trail, dan fun run keluarga.', 'textarea'),
                    'head_title' => $field('Judul halaman', 100, 'Galeri Gelombang Run'),
                    'head_body' => $field('Pengantar halaman', 220, 'Wajah-wajah yang ikut berlari, berfoto, dan sarapan bareng. Klik satu foto untuk melihatnya lebih besar.'),
                    'stat_caption' => $field('Keterangan jumlah foto', 60, 'foto dokumentasi'),
                    'filter_all' => $field('Filter semua album', 60, 'Semua album'),
                    'result_prefix' => $field('Awalan baris hasil', 40, 'Menampilkan'),
                    'result_unit' => $field('Satuan hasil foto', 30, 'foto'),
                    'result_from_album' => $field('Awalan nama album aktif', 40, 'dari album'),
                    'result_from_albums' => $field('Awalan jumlah album', 20, 'dari'),
                    'result_album_unit' => $field('Satuan album', 30, 'album'),
                    'empty_title' => $field('Judul saat album kosong', 100, 'Belum ada foto di album ini'),
                    'empty_body' => $field('Pesan saat album kosong', 200, 'Panitia sedang memilah dokumentasi. Coba lihat album lain atau kembali lagi nanti.'),
                    'empty_cta' => $field('Tombol saat album kosong', 60, 'Lihat semua foto'),
                    'photo_prefix' => $field('Awalan kredit foto', 20, 'Foto:'),
                    'lightbox_prev' => $field('Tombol foto sebelumnya', 40, 'Sebelumnya'),
                    'lightbox_next' => $field('Tombol foto berikutnya', 40, 'Berikutnya'),
                ],
            ],
            'registration' => [
                'label' => 'Pendaftaran & tiket',
                'description' => 'Teks halaman formulir pendaftaran dan halaman tiket peserta.',
                'fields' => [
                    'meta_title_prefix' => $field('Awalan judul tab pendaftaran', 40, 'Daftar'),
                    'meta_description_template' => $field('Deskripsi mesin pencari pendaftaran', 240, 'Formulir pendaftaran :event dari :site. Isi data pelari, dapatkan kode tiket langsung.', 'textarea', 'Gunakan :event dan :site.'),
                    'ticket_meta_title' => $field('Judul tab browser tiket', 80, 'Tiket :code', 'text', 'Gunakan :code untuk kode tiket.'),
                    'ticket_meta_description_template' => $field('Deskripsi mesin pencari tiket', 240, 'Tiket pendaftaran :event dengan kode :code.', 'textarea', 'Gunakan :event dan :code.'),
                    'crumb_register' => $field('Teks remah roti pendaftaran', 40, 'Pendaftaran'),
                    'aside_seats' => $field('Label sisa kursi', 40, 'Sisa kursi'),
                    'back_to_event' => $field('Tautan kembali ke detail event', 60, 'Kembali ke detail event'),
                    'form_title' => $field('Judul formulir', 80, 'Formulir pendaftaran'),
                    'form_intro' => $field('Pengantar formulir', 200, 'Isi data pelari dan kontak darurat. Kode tiket terbit begitu formulir dikirim.'),
                    'error_title' => $field('Judul kesalahan formulir', 80, 'Ada :count bagian yang perlu dicek.', 'text', 'Gunakan :count untuk jumlah kesalahan.'),
                    'error_hint' => $field('Saran saat ada kesalahan', 160, 'Periksa pesan di bawah tiap isian, lalu kirim ulang.'),
                    'runner_legend' => $field('Judul kelompok data pelari', 60, 'Data pelari'),
                    'emergency_legend' => $field('Judul kelompok kontak darurat', 60, 'Kontak darurat'),
                    'email_hint' => $field('Petunjuk email', 100, 'Kode tiket juga dikirim ke email ini.'),
                    'phone_hint' => $field('Petunjuk nomor WhatsApp', 100, 'Boleh diawali 08, +62, atau 62.'),
                    'terms_label' => $field('Pernyataan persetujuan', 240, 'Saya setuju mengikuti ketentuan event dan bersedia dihubungi panitia lewat WhatsApp atau email.', 'textarea'),
                    'submit' => $field('Tombol kirim pendaftaran', 60, 'Kirim pendaftaran'),
                    'submit_note' => $field('Catatan bawah tombol kirim', 200, 'Dengan mengirim, Anda akan langsung melihat halaman tiket berisi kode pendaftaran.'),
                    'ticket_success_title' => $field('Judul tiket berhasil dibuat', 80, 'Pendaftaran Anda sudah masuk.'),
                    'ticket_success_body' => $field('Pesan tiket berhasil dibuat', 160, 'Simpan kode tiket di bawah, lalu tunjukkan saat pengambilan race pack.'),
                    'ticket_kind_prefix' => $field('Awalan jenis tiket', 40, 'Tiket peserta'),
                    'ticket_runner' => $field('Label nama pelari', 40, 'Nama pelari'),
                    'ticket_category' => $field('Label kategori', 40, 'Kategori'),
                    'ticket_jersey' => $field('Label ukuran jersey', 40, 'Ukuran jersey'),
                    'ticket_empty_field' => $field('Teks isian kosong', 40, 'Belum diisi'),
                    'ticket_cost' => $field('Label biaya', 40, 'Biaya'),
                    'ticket_code_label' => $field('Label kode tiket', 40, 'Kode tiket'),
                    'ticket_note_pending' => $field('Catatan tiket menunggu konfirmasi', 220, 'Panitia akan menghubungi Anda lewat WhatsApp untuk konfirmasi pembayaran atau pengambilan race pack.'),
                    'ticket_note_confirmed' => $field('Catatan tiket terkonfirmasi', 200, 'Pendaftaran sudah dikonfirmasi. Tunjukkan kode ini saat pengambilan race pack.'),
                    'ticket_note_attended' => $field('Catatan tiket sudah hadir', 200, 'Anda sudah tercatat hadir. Terima kasih sudah berlari bersama.'),
                    'ticket_note_cancelled' => $field('Catatan tiket dibatalkan', 200, 'Pendaftaran ini berstatus dibatalkan. Hubungi panitia bila menurut Anda ini keliru.'),
                    'ticket_copy' => $field('Tombol salin kode', 60, 'Salin kode tiket'),
                    'ticket_print' => $field('Tombol cetak tiket', 60, 'Cetak tiket'),
                    'ticket_gpx_eyebrow' => $field('Label kecil rute GPX tiket', 40, 'Rute GPX'),
                    'ticket_gpx_title' => $field('Judul rute GPX tiket', 100, 'Unduh rute :event', 'text', 'Gunakan :event untuk nama event.'),
                    'ticket_gpx_body' => $field('Keterangan rute GPX tiket', 240, 'Berkas :file (:size) siap dipakai di jam tangan, ponsel, atau aplikasi navigasi.', 'textarea', 'Gunakan :file dan :size.'),
                    'ticket_gpx_button' => $field('Tombol unduh GPX tiket', 60, 'Unduh rute GPX'),
                    'ticket_detail' => $field('Tombol detail event', 60, 'Lihat detail event'),
                    'ticket_other' => $field('Tombol pilih event lain', 60, 'Pilih event lain'),
                    'ticket_home' => $field('Tautan kembali ke beranda', 60, 'Kembali ke beranda'),
                    'ticket_participant_number' => $field('Label nomor peserta', 40, 'Nomor peserta'),
                    'ticket_payment_status' => $field('Label status pembayaran', 40, 'Status pembayaran'),
                    'ticket_qr_caption' => $field('Keterangan QR tiket', 160, 'Tunjukkan QR ini saat pengambilan race pack.'),
                    'ticket_pickup_title' => $field('Judul pengambilan race pack', 60, 'Pengambilan race pack'),
                    'ticket_pickup_location' => $field('Label lokasi pengambilan', 40, 'Lokasi pengambilan'),
                    'ticket_pickup_fallback' => $field('Pesan pengambilan bawaan', 200, 'Tunjukkan kode tiket atau QR kepada panitia saat pengambilan race pack.'),
                    'ticket_pay_cta' => $field('Tombol lanjutkan pembayaran', 60, 'Lanjutkan pembayaran'),
                    'ticket_email_sent' => $field('Catatan tiket terkirim ke email', 160, 'Tiket dan QR juga sudah dikirim ke email Anda.'),
                    'payment_meta_title' => $field('Judul tab browser pembayaran', 80, 'Pembayaran :code', 'text', 'Gunakan :code untuk kode tiket.'),
                    'payment_crumb' => $field('Teks remah roti pembayaran', 40, 'Pembayaran'),
                    'payment_title' => $field('Judul halaman pembayaran', 80, 'Selesaikan pembayaran'),
                    'payment_intro' => $field('Pengantar halaman pembayaran', 240, 'Pilih metode pembayaran di bawah ini. Setelah membayar, unggah bukti pembayaran agar panitia bisa memverifikasi pendaftaran Anda.', 'textarea'),
                    'payment_status_label' => $field('Label status pembayaran', 40, 'Status pembayaran'),
                    'payment_amount_label' => $field('Label total pembayaran', 40, 'Total pembayaran'),
                    'payment_method_label' => $field('Label metode pembayaran', 40, 'Metode pembayaran'),
                    'payment_qris_title' => $field('Judul QRIS', 60, 'Scan QRIS'),
                    'payment_qris_note' => $field('Catatan QRIS', 200, 'Scan kode QRIS berikut dari aplikasi e-wallet atau mobile banking Anda, lalu masukkan nominal sesuai total pembayaran.'),
                    'payment_qris_empty' => $field('Pesan bila QRIS belum diunggah', 160, 'Gambar QRIS belum diunggah panitia. Silakan gunakan transfer bank atau hubungi panitia.'),
                    'payment_bank_title' => $field('Judul transfer bank', 60, 'Transfer bank'),
                    'payment_bank_note' => $field('Catatan transfer bank', 200, 'Transfer ke salah satu rekening berikut, lalu simpan bukti transfer untuk diunggah.'),
                    'payment_bank_empty' => $field('Pesan bila rekening belum tersedia', 160, 'Rekening bank belum tersedia. Silakan hubungi panitia untuk informasi pembayaran.'),
                    'payment_instructions_title' => $field('Judul cara pembayaran', 60, 'Cara pembayaran'),
                    'payment_proof_title' => $field('Judul konfirmasi pembayaran', 80, 'Konfirmasi pembayaran'),
                    'payment_proof_note' => $field('Catatan konfirmasi pembayaran', 200, 'Sudah membayar? Unggah foto atau tangkapan layar bukti pembayaran (JPG, PNG, atau WebP, maksimal 5 MB).'),
                    'payment_proof_label' => $field('Label unggah bukti', 60, 'Unggah bukti pembayaran'),
                    'payment_proof_submit' => $field('Tombol kirim bukti', 60, 'Kirim bukti pembayaran'),
                    'payment_midtrans_submit' => $field('Tombol bayar otomatis', 60, 'Bayar otomatis'),
                    'payment_copy_account' => $field('Tombol salin nomor rekening', 60, 'Salin nomor rekening'),
                    'payment_back_ticket' => $field('Tautan kembali ke tiket', 60, 'Kembali ke tiket'),
                    'payment_review_title' => $field('Judul bukti sedang diperiksa', 80, 'Bukti pembayaran sedang diperiksa'),
                    'payment_review_body' => $field('Pesan bukti sedang diperiksa', 220, 'Panitia akan memverifikasi pembayaran Anda. Nomor peserta, QR, dan informasi pengambilan race pack akan dikirim ke email Anda setelah pembayaran dikonfirmasi.'),
                    'payment_paid_title' => $field('Judul pembayaran diterima', 80, 'Pembayaran sudah diterima'),
                    'payment_paid_body' => $field('Pesan pembayaran diterima', 220, 'Nomor peserta, QR tiket, dan informasi pengambilan race pack sudah dikirim ke email Anda.'),
                    'payment_failed_title' => $field('Judul pembayaran gagal', 80, 'Pembayaran belum berhasil'),
                    'payment_failed_body' => $field('Pesan pembayaran gagal', 220, 'Silakan coba lagi atau unggah bukti pembayaran manual di bawah.'),
                ],
            ],
            'email' => [
                'label' => 'Email tiket peserta',
                'description' => 'Isi email otomatis yang dikirim ke peserta setelah pembayaran dikonfirmasi, lengkap dengan nomor peserta dan QR tiket.',
                'fields' => [
                    'ticket_subject' => $field('Subjek email tiket', 120, 'Tiket :event Anda sudah aktif', 'text', 'Gunakan :event untuk nama event.'),
                    'ticket_greeting' => $field('Sapaan email', 80, 'Halo :name,', 'text', 'Gunakan :name untuk nama peserta.'),
                    'ticket_heading' => $field('Judul email', 120, 'Pembayaran diterima. Tiket Anda sudah aktif.'),
                    'ticket_intro' => $field('Pengantar email', 320, 'Nomor peserta dan QR tiket Anda sudah terbit. Tunjukkan QR atau kode tiket saat pengambilan race pack.', 'textarea'),
                    'ticket_event_label' => $field('Label event di email', 40, 'Event'),
                    'ticket_schedule_label' => $field('Label jadwal di email', 40, 'Jadwal'),
                    'ticket_code_label' => $field('Label kode tiket di email', 40, 'Kode tiket'),
                    'ticket_participant_label' => $field('Label nomor peserta di email', 40, 'Nomor peserta'),
                    'ticket_category_label' => $field('Label kategori di email', 40, 'Kategori'),
                    'ticket_pickup_title' => $field('Judul pengambilan race pack di email', 60, 'Pengambilan race pack'),
                    'ticket_pickup_location_label' => $field('Label lokasi pengambilan', 40, 'Lokasi'),
                    'ticket_qr_caption' => $field('Keterangan QR di email', 160, 'QR tiket peserta.'),
                    'ticket_button' => $field('Tombol buka tiket di email', 60, 'Buka tiket online'),
                    'ticket_footer' => $field('Catatan kaki email', 240, 'Email ini dikirim otomatis oleh :site. Simpan QR terlampir dan tunjukkan saat pengambilan race pack.', 'textarea', 'Gunakan :site untuk nama situs.'),
                ],
            ],
            'auth' => [
                'label' => 'Halaman masuk & 404',
                'description' => 'Judul dan pengantar halaman masuk pengelola, halaman anggota, dan halaman tidak ditemukan.',
                'fields' => [
                    'back_home' => $field('Tautan kembali ke situs publik', 80, 'Kembali ke situs publik'),
                    'admin_meta_title' => $field('Judul tab browser masuk pengelola', 80, 'Masuk Pengelola'),
                    'admin_title' => $field('Judul masuk pengelola', 80, 'Masuk pengelola'),
                    'admin_intro' => $field('Pengantar masuk pengelola', 200, 'Kelola event, pendaftar, galeri, dan konten situs dari satu tempat.'),
                    'admin_error_title' => $field('Judul gagal masuk', 80, 'Belum berhasil masuk.'),
                    'admin_submit' => $field('Tombol masuk admin', 60, 'Masuk ke panel admin'),
                    'admin_switch_prefix' => $field('Awalan tautan ke panel anggota', 60, 'Peserta event?'),
                    'admin_switch_link' => $field('Tautan ke panel anggota', 80, 'Masuk ke panel anggota'),
                    'member_meta_title' => $field('Judul tab browser masuk anggota', 80, 'Masuk Anggota'),
                    'member_meta_description' => $field('Deskripsi mesin pencari masuk anggota', 240, 'Halaman masuk panel anggota :site untuk melihat tiket dan mengunduh rute GPX.', 'textarea', 'Gunakan :site untuk nama situs.'),
                    'member_title' => $field('Judul masuk panel anggota', 80, 'Masuk panel anggota'),
                    'member_intro' => $field('Pengantar masuk panel anggota', 200, 'Lihat tiket event, tautkan pendaftaran lama, dan unduh rute GPX dari satu tempat.'),
                    'member_submit' => $field('Tombol masuk anggota', 60, 'Masuk ke panel anggota'),
                    'member_switch_prefix' => $field('Awalan tautan daftar anggota', 60, 'Belum punya akun?'),
                    'member_switch_link' => $field('Tautan daftar anggota', 80, 'Daftar sebagai anggota'),
                    'member_admin_prefix' => $field('Awalan tautan ke panel admin', 60, 'Pengelola situs?'),
                    'member_admin_link' => $field('Tautan ke panel admin', 80, 'Masuk panel admin'),
                    'register_meta_title' => $field('Judul tab browser daftar anggota', 80, 'Daftar Anggota'),
                    'register_meta_description' => $field('Deskripsi mesin pencari daftar anggota', 240, 'Buat akun anggota :site untuk menyimpan tiket event dan mengunduh rute GPX.', 'textarea', 'Gunakan :site untuk nama situs.'),
                    'register_title' => $field('Judul daftar anggota', 80, 'Buat akun anggota'),
                    'register_intro' => $field('Pengantar daftar anggota', 200, 'Simpan tiket event, tautkan pendaftaran lama, dan unduh rute GPX peserta.'),
                    'register_error_title' => $field('Judul kesalahan daftar anggota', 80, 'Ada :count isian yang perlu diperbaiki.', 'text', 'Gunakan :count untuk jumlah kesalahan.'),
                    'register_error_hint' => $field('Saran kesalahan daftar anggota', 160, 'Periksa pesan di bawah tiap isian, lalu kirim ulang.'),
                    'register_email_hint' => $field('Petunjuk email pendaftaran anggota', 160, 'Gunakan email yang sama saat mendaftar event agar tiket tertaut otomatis.'),
                    'register_submit' => $field('Tombol buat akun anggota', 60, 'Buat akun anggota'),
                    'register_switch_prefix' => $field('Awalan tautan masuk anggota', 60, 'Sudah punya akun?'),
                    'register_switch_link' => $field('Tautan masuk panel anggota', 80, 'Masuk panel anggota'),
                    'not_found_meta_title' => $field('Judul tab browser halaman tidak ditemukan', 80, 'Halaman tidak ditemukan'),
                    'not_found_title' => $field('Judul halaman tidak ditemukan', 100, 'Rute ini tidak ada di peta kami.'),
                    'not_found_body' => $field('Pesan halaman tidak ditemukan', 240, 'Mungkin tautannya salah ketik, atau eventnya sudah dipindahkan. Coba kembali ke beranda atau lihat jadwal lari terdekat.', 'textarea'),
                    'not_found_home' => $field('Tombol kembali ke beranda', 60, 'Kembali ke beranda'),
                    'not_found_events' => $field('Tombol lihat jadwal event', 60, 'Lihat jadwal event'),
                ],
            ],
            'member' => [
                'label' => 'Panel anggota',
                'description' => 'Teks halaman panel anggota: ringkasan tiket, formulir tautkan tiket, navigasi samping, dan halaman profil.',
                'fields' => [
                    'dashboard_meta_title' => $field('Judul tab browser panel', 80, 'Panel Anggota'),
                    'dashboard_meta_description' => $field('Deskripsi mesin pencari panel', 240, 'Panel anggota :site: lihat tiket event, tautkan pendaftaran lama, dan unduh rute GPX.', 'textarea', 'Gunakan :site untuk nama situs.'),
                    'breadcrumb' => $field('Teks remah roti panel anggota', 40, 'Panel anggota'),
                    'eyebrow' => $field('Label kecil kepala panel', 40, 'Panel anggota'),
                    'greeting' => $field('Sapaan pengguna', 60, 'Halo, :name', 'text', 'Gunakan :name untuk nama anggota.'),
                    'intro' => $field('Pengantar panel anggota', 220, 'Lihat tiket event Anda, tautkan pendaftaran lama, dan unduh rute GPX untuk event yang sudah terdaftar.'),
                    'claim_title' => $field('Judul formulir tautkan tiket', 80, 'Tautkan tiket lama'),
                    'claim_body' => $field('Pengantar tautkan tiket', 220, 'Sudah pernah mendaftar sebelum punya akun? Masukkan kode tiket dengan email yang sama seperti saat mendaftar.'),
                    'claim_label' => $field('Label kode tiket', 40, 'Kode tiket'),
                    'claim_submit' => $field('Tombol tautkan tiket', 60, 'Tautkan tiket'),
                    'list_title' => $field('Judul daftar tiket', 60, 'Tiket saya'),
                    'list_count' => $field('Jumlah tiket tertaut', 40, ':count tiket tertaut', 'text', 'Gunakan :count untuk jumlah tiket.'),
                    'empty_title' => $field('Judul saat belum ada tiket', 80, 'Belum ada tiket tertaut'),
                    'empty_body' => $field('Pesan saat belum ada tiket', 220, 'Daftar event yang sedang dibuka, atau tautkan kode tiket pendaftaran lama lewat formulir di atas.'),
                    'empty_events' => $field('Tombol cari event', 60, 'Cari event'),
                    'empty_profile' => $field('Tombol lengkapi profil', 60, 'Lengkapi profil'),
                    'ticket_missing_title' => $field('Judul tiket tanpa event', 60, 'Tiket :code', 'text', 'Gunakan :code untuk kode tiket.'),
                    'ticket_missing_note' => $field('Catatan tiket tanpa event', 160, 'Event untuk tiket ini sudah tidak tersedia.'),
                    'ticket_code_label' => $field('Label kode di kartu tiket', 40, 'Kode'),
                    'ticket_view' => $field('Tombol lihat tiket', 60, 'Lihat tiket'),
                    'ticket_gpx_button' => $field('Tombol unduh rute GPX', 60, 'Unduh rute GPX'),
                    'ticket_gpx_missing' => $field('Pesan rute GPX belum tersedia', 160, 'Rute GPX belum tersedia untuk event ini.'),
                    'ticket_gpx_cancelled' => $field('Pesan rute GPX dibatalkan', 160, 'Tiket dibatalkan, rute tidak bisa diunduh.'),
                    'nav_tickets' => $field('Menu tiket & rute', 40, 'Tiket & rute'),
                    'nav_profile' => $field('Menu profil & sandi', 40, 'Profil & sandi'),
                    'nav_events' => $field('Menu cari event', 40, 'Cari event'),
                    'nav_logout' => $field('Menu keluar', 40, 'Keluar'),
                    'profile_meta_title' => $field('Judul tab browser profil', 80, 'Profil Anggota'),
                    'profile_meta_description' => $field('Deskripsi mesin pencari profil', 240, 'Perbarui profil dan kata sandi akun panel anggota :site.', 'textarea', 'Gunakan :site untuk nama situs.'),
                    'profile_breadcrumb' => $field('Teks remah roti profil', 40, 'Profil'),
                    'profile_eyebrow' => $field('Label kecil kepala profil', 40, 'Akun anggota'),
                    'profile_title' => $field('Judul halaman profil', 80, 'Profil & kata sandi'),
                    'profile_intro' => $field('Pengantar halaman profil', 220, 'Perbarui data kontak dan ganti kata sandi panel anggota Anda.'),
                    'profile_form_title' => $field('Judul formulir profil', 60, 'Data anggota'),
                    'profile_form_intro' => $field('Pengantar formulir profil', 220, 'Gunakan email yang sama dengan saat mendaftar event agar tiket baru tertaut otomatis.'),
                    'profile_error_title' => $field('Judul kesalahan formulir profil', 80, 'Ada :count isian yang perlu diperbaiki.', 'text', 'Gunakan :count untuk jumlah kesalahan.'),
                    'profile_error_hint' => $field('Pesan kesalahan formulir profil', 160, 'Pesan kesalahan tampil di bawah masing-masing isian.'),
                    'profile_password_title' => $field('Judul bagian ganti kata sandi', 60, 'Ganti kata sandi'),
                    'profile_password_body' => $field('Pengantar bagian ganti kata sandi', 200, 'Kosongkan ketiga isian di bawah bila hanya ingin memperbarui profil.'),
                    'profile_submit' => $field('Tombol simpan profil', 60, 'Simpan perubahan profil'),
                ],
            ],
        ];
    }

    /**
     * @return array<string, array<string, string>>
     */
    public static function copyDefaults(): array
    {
        $defaults = [];

        foreach (self::copySchema() as $groupKey => $group) {
            foreach ($group['fields'] as $key => $definition) {
                $defaults[$groupKey][$key] = $definition['default'];
            }
        }

        return $defaults;
    }

    /**
     * @return array{default_mode: string, font: string, pattern: bool}
     */
    public static function appearanceDefaults(): array
    {
        return [
            'default_mode' => 'dark',
            'font' => 'manrope',
            'pattern' => true,
            'silhouette_color' => '#c6b1ff',
        ];
    }

    /**
     * @return array<string, array{label: string, display: string, body: string, weight_body: string, weight_bold: string, display_weight: string}>
     */
    public static function fontPresets(): array
    {
        $system = 'ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif';
        $manrope = '"Manrope", ui-sans-serif, sans-serif';

        return [
            'manrope' => [
                'label' => 'Manrope (bawaan)',
                'display' => $manrope,
                'body' => $manrope,
                'weight_body' => '500',
                'weight_bold' => '700',
                'display_weight' => '700',
            ],
            'gabarito' => [
                'label' => 'Gabarito (judul) + Manrope (isi)',
                'display' => '"Gabarito", "Manrope", ui-sans-serif, sans-serif',
                'body' => $manrope,
                'weight_body' => '500',
                'weight_bold' => '700',
                'display_weight' => '800',
            ],
            'system' => [
                'label' => 'Font sistem perangkat',
                'display' => $system,
                'body' => $system,
                'weight_body' => '500',
                'weight_bold' => '700',
                'display_weight' => '700',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function themeDefaults(): array
    {
        return [
            'paper' => '#111116',
            'paper_2' => '#17171e',
            'paper_3' => '#1d1d25',
            'ink' => '#f3f2f7',
            'ink_2' => '#d6d3e0',
            'muted' => '#afadbb',
            'rule' => '#303039',
            'accent' => '#c6b1ff',
            'accent_2' => '#7954e5',
            'accent_ink' => '#15151b',
            'card' => '#f4f3f8',
            'card_soft' => '#e9e6f1',
            'card_ink' => '#15151b',
            'frame' => '#7954e5',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function themeLightDefaults(): array
    {
        return [
            'paper' => '#fdfaf6',
            'paper_2' => '#f4efe7',
            'paper_3' => '#eae2d6',
            'ink' => '#1a1714',
            'ink_2' => '#3c362f',
            'muted' => '#6b645a',
            'rule' => '#d8cfc2',
            'accent' => '#fe118f',
            'accent_2' => '#6a4fe0',
            'accent_ink' => '#ffffff',
            'card' => '#ffffff',
            'card_soft' => '#f1ece3',
            'card_ink' => '#1a1714',
            'frame' => '#6a4fe0',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function themeLabels(): array
    {
        return [
            'paper' => 'Latar utama',
            'paper_2' => 'Latar lapis dua',
            'paper_3' => 'Latar lapis tiga',
            'ink' => 'Teks utama',
            'ink_2' => 'Teks isi',
            'muted' => 'Teks redup',
            'rule' => 'Garis pemisah',
            'accent' => 'Aksen terang',
            'accent_2' => 'Aksen pekat',
            'accent_ink' => 'Teks di atas aksen',
            'card' => 'Kartu terang',
            'card_soft' => 'Kartu lembut',
            'card_ink' => 'Teks kartu',
            'frame' => 'Bingkai foto',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function all(): array
    {
        return PublicCache::remember(PublicCache::KEY_SETTINGS, PublicCache::SITE_TTL, function (): array {
            $saved = Setting::query()->find(self::KEY)?->value ?? [];

            return self::merge(self::defaults(), is_array($saved) ? $saved : []);
        });
    }

    /**
     * @return array{site: array<string, mixed>}
     */
    public static function shared(): array
    {
        return PublicCache::remember(PublicCache::KEY_SHARED, PublicCache::SITE_TTL, function (): array {
            return [
                'site' => self::all(),
            ];
        });
    }

    /**
     * @param  array<string, mixed>  $value
     */
    public static function save(array $value): void
    {
        Setting::write(self::KEY, $value);
    }

    /**
     * Deep merge where sequential lists are replaced, not merged by index.
     *
     * @param  array<string, mixed>  $base
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    private static function merge(array $base, array $override): array
    {
        foreach ($override as $key => $value) {
            if (is_array($value) && ! array_is_list($value) && isset($base[$key]) && is_array($base[$key])) {
                $base[$key] = self::merge($base[$key], $value);
            } else {
                $base[$key] = $value;
            }
        }

        return $base;
    }
}
