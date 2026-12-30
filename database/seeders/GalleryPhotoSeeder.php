<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\GalleryPhoto;
use Illuminate\Database\Seeder;

class GalleryPhotoSeeder extends Seeder
{
    /**
     * Seed the photo documentation. Each external photo carries its Commons credit.
     */
    public function run(): void
    {
        if (GalleryPhoto::query()->exists()) {
            return;
        }

        $dimensions = [
            'g17' => [1280, 853], 'g12' => [1600, 851], 'g07' => [1600, 1200], 'g32' => [1280, 848],
            'g25' => [1600, 1200], 'g24' => [1400, 1867], 'g45' => [1600, 1200], 'g44' => [1600, 1067],
            'g14' => [1600, 1200], 'g19' => [1600, 1200], 'g16' => [1600, 1200], 'g15' => [1800, 683],
            'g23' => [1600, 1200], 'g03' => [1600, 1195], 'g26' => [1600, 1062], 'g43' => [1600, 1067],
            'g36' => [1400, 933], 'g37' => [1400, 933], 'g28' => [1600, 1016], 'g02' => [960, 640],
        ];

        $photos = [
            ['g17', 'Garis start penuh energi', 'Peserta 5K dan 10K berkumpul di Jalan Diponegoro sebelum pelepasan.', 'Gelombang Run 10K Desember', 'gelombang-run-10k-desember', true, 'BPMI Sekretariat Presiden/Cahyo', 'Public domain', 'https://commons.wikimedia.org/wiki/File:Merdeka_Run_8.0K.jpg'],
            ['g12', 'Ribuan kaki melangkah bersamaan', 'Lepas start, jalan kota berubah menjadi lautan jersey biru.', 'Gelombang Run 10K Desember', 'gelombang-run-10k-desember', false, 'Infineos', 'CC BY-SA 4.0', 'https://commons.wikimedia.org/wiki/File:Peserta_Jakarta_International_Marathon_2024.jpg'],
            ['g07', 'Tinggal 300 meter menuju finis', 'Seorang pelari mengangkat tangan saat memasuki kilometer terakhir.', 'Gelombang Run 10K Desember', 'gelombang-run-10k-desember', false, 'Thomas Krakow', 'CC BY-SA 4.0', 'https://commons.wikimedia.org/wiki/File:300_Meter_vor_dem_Ziel_beim_Venloop_2023.jpg'],
            ['g32', 'Rute kota dari ketinggian', 'Barisan pelari melintasi jembatan dan taman kota di pagi hari.', 'Gelombang Run 10K Desember', 'gelombang-run-10k-desember', false, 'JarrahTree', 'CC BY 2.5 au', 'https://commons.wikimedia.org/wiki/File:City_fun_run_passes_Elizabeth_Quay.jpg'],
            ['g25', 'Pace group 21K di kilometer 15', 'Pemandu pace menjaga ritme kelompok di sesi persiapan half marathon.', 'Latihan Rutin', null, true, 'Steve Gregory', 'CC BY-SA 2.5', 'https://commons.wikimedia.org/wiki/File:Bristol_Half_Marathon.jpg'],
            ['g24', 'Bayangan pelari di jalur berbatu', 'Sesi trail sore hari saat matahari mulai turun di balik pepohonan.', 'Trail Ceria Dago November', 'trail-ceria-dago-november', false, 'KeepActive Australia', 'CC BY-SA 4.0', 'https://commons.wikimedia.org/wiki/File:Parkrun_Runners_on_a_track.jpg'],
            ['g45', 'Latihan interval di bawah jembatan', 'Kelompok cepat menyelesaikan repetisi terakhir sebelum pendinginan.', 'Latihan Rutin', null, false, 'KeepActive Australia', 'CC BY-SA 4.0', 'https://commons.wikimedia.org/wiki/File:2XU_Wellness_10k_run_in_St_Kilda_Melbourne_Australia.jpg'],
            ['g44', 'Pemanasan sebelum long run', 'Peserta mengikuti pemanasan bersama di lapangan sebelum masuk rute.', 'Latihan Rutin', null, true, 'Malcolm Neal', 'CC BY-SA 2.0', 'https://commons.wikimedia.org/wiki/File:A_Park_Run_in_action_-_geograph.org.uk_-_8390486.jpg'],
            ['g14', 'Pendinginan di lapangan', 'Kelompok santai menutup sesi dengan pendinginan dan foto bersama.', 'Latihan Rutin', null, false, 'Chuq', 'CC BY-SA 4.0', 'https://commons.wikimedia.org/wiki/File:Claisebrook_Cove_parkrun,_Perth,_Western_Australia_November_2023.jpg'],
            ['g19', 'Kumpul pagi komunitas', 'Puluhan pelari berkumpul di titik start sebelum briefing rute.', 'Latihan Rutin', null, true, 'Wistula', 'CC BY-SA 4.0', 'https://commons.wikimedia.org/wiki/File:Runners_group_in_Warsaw,_2026,_Head_%26_Shoulders_flags_(2).jpg'],
            ['g16', 'Minggu pagi di Taman Film', 'Peserta long run berangkat bersama tepat pukul 05.30.', 'Latihan Rutin', null, false, 'Chuq', 'CC BY-SA 4.0', 'https://commons.wikimedia.org/wiki/File:Launceston_parkrun,_January_2025_01.jpg'],
            ['g15', 'Long run menyusuri jalur bukit', 'Rute tanah berbatu dengan pemandangan kota dari ketinggian.', 'Latihan Rutin', null, false, 'Chuq', 'CC BY-SA 4.0', 'https://commons.wikimedia.org/wiki/File:Queens_Domain_parkrun,_December_2024.jpg'],
            ['g23', 'Briefing rute sebelum start', 'Pemandu menjelaskan jalur, pos air, dan titik kumpul setelah finis.', 'Latihan Rutin', null, true, 'KeepActive Australia', 'CC BY-SA 4.0', 'https://commons.wikimedia.org/wiki/File:Start_of_a_parkrun_-_Mullum_Mullum_parkrun.jpg'],
            ['g03', 'Melintasi padang rumput Dago Pakar', 'Seorang pelari menyusuri jalur rumput sebelum masuk ke tanjakan.', 'Trail Ceria Dago November', 'trail-ceria-dago-november', true, 'ValeryGL', 'CC BY-SA 4.0', 'https://commons.wikimedia.org/wiki/File:Trail_running_moscow.jpg'],
            ['g26', 'Tanjakan terakhir sebelum puncak', 'Peserta 8K Trail menaiki tanjakan terakhir dengan energi yang tersisa.', 'Trail Ceria Dago November', 'trail-ceria-dago-november', false, 'Robin McConnell', 'CC BY 2.0', 'https://commons.wikimedia.org/wiki/File:Helvellyn_Trail_race.jpg'],
            ['g43', 'Melewati gerbang finis', 'Gerbang finis menjadi penyemangat terakhir sebelum sarapan bersama.', 'Trail Ceria Dago November', 'trail-ceria-dago-november', true, 'Strubbl', 'CC BY-SA 4.0', 'https://commons.wikimedia.org/wiki/File:Die_letzten_Meter_vor_dem_Ziel_des_Karwendelmarsch_in_Pertisau_2025-08-30.jpg'],
            ['g36', 'Kostum labu terbang di rute 5K', 'Peserta Fun Run Keluarga tidak mau kalah seru dengan anak-anak.', 'Fun Run Keluarga', 'fun-run-keluarga', false, 'Photo by Joe Mabel', 'CC BY-SA 4.0', 'https://commons.wikimedia.org/wiki/File:Wilkeson,_WA_-_2022_Ghostly_5K_Trail_Run_09.jpg'],
            ['g37', 'Peri dan penyihir kecil di tikungan terakhir', 'Dua peserta cilik Fun Run Keluarga berlari sambil membawa tongkat ajaib.', 'Fun Run Keluarga', 'fun-run-keluarga', false, 'Photo by Joe Mabel', 'CC BY-SA 4.0', 'https://commons.wikimedia.org/wiki/File:Wilkeson,_WA_-_2022_Ghostly_5K_Trail_Run_12.jpg'],
            ['g28', 'Satu bendera, satu langkah', 'Tim komunitas berlari bersama membawa bendera kebanggaan masing-masing.', 'Relay & Komunitas', null, false, 'Petty Officer 3rd Class Anthony Soto', 'Public domain', 'https://commons.wikimedia.org/wiki/File:Great_Aloha_Run_130218-G-DX440-002.jpg'],
            ['g02', 'Anak dan orang tua start berdampingan', 'Peserta termuda Fun Run Keluarga berlari bersama orang tuanya.', 'Fun Run Keluarga', 'fun-run-keluarga', false, 'Cunakidotcom', 'CC BY-SA 4.0', 'https://commons.wikimedia.org/wiki/File:202._Heidelauf_kurz_nach_dem_Startschuss.jpg'],
        ];

        $order = 1;

        foreach ($photos as [$key, $title, $caption, $album, $eventSlug, $featured, $photographer, $license, $creditUrl]) {
            $eventId = $eventSlug ? Event::query()->where('slug', $eventSlug)->value('id') : null;

            GalleryPhoto::query()->updateOrCreate(
                ['title' => $title],
                [
                    'caption' => $caption,
                    'image_url' => '/images/seed/'.$key.'.jpg',
                    'width' => $dimensions[$key][0],
                    'height' => $dimensions[$key][1],
                    'album' => $album,
                    'event_id' => $eventId,
                    'photographer' => $photographer,
                    'credit_url' => $creditUrl,
                    'license' => $license,
                    'featured' => $featured,
                    'sort_order' => $order++,
                ]
            );
        }
    }
}
