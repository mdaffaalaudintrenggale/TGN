# Dokumentasi Foto

Semua foto awal situs berasal dari **Wikimedia Commons** dan dipakai sebagai dokumentasi ilustratif (stand-in) untuk mengisi galeri, hero, dan halaman tentang. Foto-foto ini **bukan** dokumentasi asli kegiatan Gelombang Run Bandung; judul dan caption di seeder ditulis sebagai contoh konten yang dapat diedit. Sebelum situs dipublikasikan sebagai dokumentasi resmi komunitas, ganti dengan foto kegiatan sendiri.

Kredit fotografer, lisensi, dan tautan sumber disimpan di database:

- **Galeri** — kolom `photographer`, `license`, `credit_url` pada tabel `gallery_photos`.
- **Hero & Tentang** — pengaturan `hero.image_credit`, `hero.image_credit_url`, `about.image_credit`, `about.image_credit_url` pada konten situs.

Daftar kredit di footer situs dibangun otomatis dari data tersebut (`AppServiceProvider`), sehingga kredit foto seed otomatis hilang saat foto diganti atau dihapus.

## Daftar Aset Contoh

### Hero dan Tentang

| Berkas | Dimensi | Penggunaan | Kreator | Lisensi | Sumber |
| --- | --- | --- | --- | --- | --- |
| `public/images/seed/hero.jpg` | 1280×720 | Foto utama hero beranda | Biro Pers, Media, dan Informasi Sekretariat Presiden | Public domain | [Merdeka Run 2026.jpg](https://commons.wikimedia.org/wiki/File:Merdeka_Run_2026.jpg) |
| `public/images/seed/about.jpg` | 1600×1034 | Foto halaman Tentang | Kevin Wood | CC BY 2.0 | [Bushy parkrun 27th September 2014](https://commons.wikimedia.org/wiki/File:Bushy_parkrun_27th_September_2014_(15194006519).jpg) |

### Galeri (20 foto)

| No | Berkas | Judul di situs | Album | Dimensi | Kreator | Lisensi | Sumber |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | `g17.jpg` | Garis start penuh energi | Gelombang Run 10K Desember | 1280×853 | BPMI Sekretariat Presiden/Cahyo | Public domain | [Merdeka Run 8.0K.jpg](https://commons.wikimedia.org/wiki/File:Merdeka_Run_8.0K.jpg) |
| 2 | `g12.jpg` | Ribuan kaki melangkah bersamaan | Gelombang Run 10K Desember | 1600×851 | Infineos | CC BY-SA 4.0 | [Peserta Jakarta International Marathon 2024](https://commons.wikimedia.org/wiki/File:Peserta_Jakarta_International_Marathon_2024.jpg) |
| 3 | `g07.jpg` | Tinggal 300 meter menuju finis | Gelombang Run 10K Desember | 1600×1200 | Thomas Krakow | CC BY-SA 4.0 | [300 Meter vor dem Ziel beim Venloop 2023](https://commons.wikimedia.org/wiki/File:300_Meter_vor_dem_Ziel_beim_Venloop_2023.jpg) |
| 4 | `g32.jpg` | Rute kota dari ketinggian | Gelombang Run 10K Desember | 1280×848 | JarrahTree | CC BY 2.5 au | [City fun run passes Elizabeth Quay](https://commons.wikimedia.org/wiki/File:City_fun_run_passes_Elizabeth_Quay.jpg) |
| 5 | `g25.jpg` | Pace group 21K di kilometer 15 | Latihan Rutin | 1600×1200 | Steve Gregory | CC BY-SA 2.5 | [Bristol Half Marathon.jpg](https://commons.wikimedia.org/wiki/File:Bristol_Half_Marathon.jpg) |
| 6 | `g24.jpg` | Bayangan pelari di jalur berbatu | Trail Ceria Dago November | 1400×1867 | KeepActive Australia | CC BY-SA 4.0 | [Parkrun Runners on a track](https://commons.wikimedia.org/wiki/File:Parkrun_Runners_on_a_track.jpg) |
| 7 | `g45.jpg` | Latihan interval di bawah jembatan | Latihan Rutin | 1600×1200 | KeepActive Australia | CC BY-SA 4.0 | [2XU Wellness 10k run in St Kilda](https://commons.wikimedia.org/wiki/File:2XU_Wellness_10k_run_in_St_Kilda_Melbourne_Australia.jpg) |
| 8 | `g44.jpg` | Pemanasan sebelum long run | Latihan Rutin | 1600×1067 | Malcolm Neal | CC BY-SA 2.0 | [A Park Run in action](https://commons.wikimedia.org/wiki/File:A_Park_Run_in_action_-_geograph.org.uk_-_8390486.jpg) |
| 9 | `g14.jpg` | Pendinginan di lapangan | Latihan Rutin | 1600×1200 | Chuq | CC BY-SA 4.0 | [Claisebrook Cove parkrun, Perth](https://commons.wikimedia.org/wiki/File:Claisebrook_Cove_parkrun,_Perth,_Western_Australia_November_2023.jpg) |
| 10 | `g19.jpg` | Kumpul pagi komunitas | Latihan Rutin | 1600×1200 | Wistula | CC BY-SA 4.0 | [Runners group in Warsaw, 2026](https://commons.wikimedia.org/wiki/File:Runners_group_in_Warsaw,_2026,_Head_%26_Shoulders_flags_(2).jpg) |
| 11 | `g16.jpg` | Minggu pagi di Taman Film | Latihan Rutin | 1600×1200 | Chuq | CC BY-SA 4.0 | [Launceston parkrun, January 2025](https://commons.wikimedia.org/wiki/File:Launceston_parkrun,_January_2025_01.jpg) |
| 12 | `g15.jpg` | Long run menyusuri jalur bukit | Latihan Rutin | 1800×683 | Chuq | CC BY-SA 4.0 | [Queens Domain parkrun, December 2024](https://commons.wikimedia.org/wiki/File:Queens_Domain_parkrun,_December_2024.jpg) |
| 13 | `g23.jpg` | Briefing rute sebelum start | Latihan Rutin | 1600×1200 | KeepActive Australia | CC BY-SA 4.0 | [Start of a parkrun - Mullum Mullum](https://commons.wikimedia.org/wiki/File:Start_of_a_parkrun_-_Mullum_Mullum_parkrun.jpg) |
| 14 | `g03.jpg` | Melintasi padang rumput Dago Pakar | Trail Ceria Dago November | 1600×1195 | ValeryGL | CC BY-SA 4.0 | [Trail running moscow.jpg](https://commons.wikimedia.org/wiki/File:Trail_running_moscow.jpg) |
| 15 | `g26.jpg` | Tanjakan terakhir sebelum puncak | Trail Ceria Dago November | 1600×1062 | Robin McConnell | CC BY 2.0 | [Helvellyn Trail race.jpg](https://commons.wikimedia.org/wiki/File:Helvellyn_Trail_race.jpg) |
| 16 | `g43.jpg` | Melewati gerbang finis | Trail Ceria Dago November | 1600×1067 | Strubbl | CC BY-SA 4.0 | [Die letzten Meter vor dem Ziel des Karwendelmarsch](https://commons.wikimedia.org/wiki/File:Die_letzten_Meter_vor_dem_Ziel_des_Karwendelmarsch_in_Pertisau_2025-08-30.jpg) |
| 17 | `g36.jpg` | Kostum labu terbang di rute 5K | Fun Run Keluarga | 1400×933 | Photo by Joe Mabel | CC BY-SA 4.0 | [Wilkeson, WA - 2022 Ghostly 5K Trail Run 09](https://commons.wikimedia.org/wiki/File:Wilkeson,_WA_-_2022_Ghostly_5K_Trail_Run_09.jpg) |
| 18 | `g37.jpg` | Peri dan penyihir kecil di tikungan terakhir | Fun Run Keluarga | 1400×933 | Photo by Joe Mabel | CC BY-SA 4.0 | [Wilkeson, WA - 2022 Ghostly 5K Trail Run 12](https://commons.wikimedia.org/wiki/File:Wilkeson,_WA_-_2022_Ghostly_5K_Trail_Run_12.jpg) |
| 19 | `g28.jpg` | Satu bendera, satu langkah | Relay & Komunitas | 1600×1016 | Petty Officer 3rd Class Anthony Soto | Public domain | [Great Aloha Run 130218-G-DX440-002](https://commons.wikimedia.org/wiki/File:Great_Aloha_Run_130218-G-DX440-002.jpg) |
| 20 | `g02.jpg` | Anak dan orang tua start berdampingan | Fun Run Keluarga | 960×640 | Cunakidotcom | CC BY-SA 4.0 | [202. Heidelauf kurz nach dem Startschuss](https://commons.wikimedia.org/wiki/File:202._Heidelauf_kurz_nach_dem_Startschuss.jpg) |

Sumber data: `database/seeders/GalleryPhotoSeeder.php` dan `app/Support/SiteSettings.php`.

## Kewajiban Lisensi

- **Public domain** — bebas dipakai tanpa kewajiban atribusi; kredit tetap dicantumkan sebagai praktik baik.
- **CC BY** — wajib mencantumkan nama kreator, judul/sumber, dan lisensi. Jika foto diubah (crop, resize, koreksi warna), tambahkan keterangan bahwa foto telah diubah.
- **CC BY-SA** — sama seperti CC BY, ditambah karya turunan harus memakai lisensi yang sama (share-alike). Menyimpan versi resize/crop di situs adalah adaptasi; cantumkan lisensi dan tautan sumbernya.
- Tautan lisensi: [CC BY 2.0](https://creativecommons.org/licenses/by/2.0/), [CC BY-SA 2.0](https://creativecommons.org/licenses/by-sa/2.0/), [CC BY-SA 2.5](https://creativecommons.org/licenses/by-sa/2.5/), [CC BY 2.5 AU](https://creativecommons.org/licenses/by/2.5/au/), [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/).

## Mengganti dengan Foto Asli Komunitas

1. Siapkan foto asli (JPG/PNG/WebP) dan pastikan Anda memiliki izin dari fotografer serta orang yang tampak dalam foto.
2. Masuk ke `/admin/galeri` → **Unggah foto**. Isi judul, caption, album, event terkait, fotografer, tautan sumber, dan lisensi.
3. Untuk mengganti foto seed, klik **Edit** pada foto tersebut lalu unggah berkas baru; atau hapus foto seed dan unggah foto baru. Data seed di `public/images/seed` tetap aman di image, hanya record database-nya yang berubah.
4. Untuk mengganti foto hero dan foto halaman Tentang, buka `/admin/konten`, unggah gambar baru di bagian **Hero** atau **Tentang**, lalu perbarui teks alternatif, nama kredit, dan URL sumber kredit.
5. Untuk mengganti logo, gunakan bagian **Brand** di `/admin/konten`.

## Panduan Teknis Unggahan

- Format: JPG/JPEG, PNG, WebP. Ukuran maksimal 5 MB untuk galeri, poster, hero, dan tentang; logo maksimal 2 MB.
- Dimensi yang disarankan:
  - Hero: lanskap 16:9, minimal 1280×720 (disarankan 1600×900).
  - Tentang: lanskap 3:2, minimal 1600×1000.
  - Galeri: sisi terpanjang minimal 1200 px; orientasi lanskap atau potret keduanya didukung (lebar/tinggi disimpan untuk rasio tampilan).
  - Poster event: potret 4:5 atau 3:4, minimal 1000×1250.
  - Logo: PNG transparan atau SVG-nya tidak didukung unggah langsung; gunakan PNG latar transparan minimal 400×400.
- Teks alternatif wajib diisi untuk hero dan tentang, dan dianjurkan untuk foto galeri agar dapat diakses pembaca layar.
- Di lokal, unggahan masuk ke `public/uploads/{logo,hero,about,poster,gallery}`. Di Vercel, unggahan masuk ke bucket Supabase Storage `gelombang-run` dan tampil lewat URL publik bucket tersebut.
- Jangan menghapus folder `public/images/seed` dari kode selama foto seed masih dipakai di database; menghapus record foto di admin tidak menghapus berkas seed dari disk.
