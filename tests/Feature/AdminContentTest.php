<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\FileCleanup;
use App\Support\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminContentTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    /** @var list<string> */
    private array $uploadedFiles = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    protected function tearDown(): void
    {
        foreach ($this->uploadedFiles as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }

        parent::tearDown();
    }

    private function seedUpload(string $originalName = 'gambar.jpg'): UploadedFile
    {
        return $this->fakeImageUpload($originalName);
    }

    private function trackUpload(?string $url): void
    {
        if ($url && str_starts_with($url, '/uploads/')) {
            $this->uploadedFiles[] = public_path(ltrim($url, '/'));
        }
    }

    private function purgeUploadsAfterRetention(): void
    {
        $this->travel(FileCleanup::RETENTION_DAYS + 1)->days();
        $this->artisan('uploads:purge')->assertSuccessful();
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_replace_recursive([
            'brand' => [
                'site_name' => 'Gelombang Run Bandung',
                'tagline' => 'Lari bareng tiap minggu.',
                'footer_note' => 'Komunitas lari pagi terbuka untuk semua.',
            ],
            'hero' => [
                'title' => 'Lari pagi, pulang bawa cerita.',
                'sentence' => 'Ikut lari santai lalu sarapan bersama di Bandung.',
                'image_alt' => 'Peserta lari pagi di taman kota',
                'image_credit' => 'Fotografer Komunitas',
                'image_credit_url' => 'https://example.com/hero',
            ],
            'vision' => [
                'title' => 'Lari jadi kebiasaan yang bikin kangen.',
                'body' => 'Ruang aman untuk mulai berlari di Bandung.',
            ],
            'mission_title' => ['Buka pintu untuk pemula', 'Temani sampai terbiasa', ''],
            'mission_body' => ['Sesi santai tiap minggu.', 'Dari 5K pertama sampai event berbayar.', ''],
            'about' => [
                'title' => 'Berlari tanpa tekanan waktu.',
                'body' => "Paragraf pertama cerita komunitas.\n\nParagraf kedua tentang jadwal latihan.",
                'image_alt' => 'Kelompok pelari melintasi taman',
                'image_credit' => 'Fotografer Komunitas',
                'image_credit_url' => 'https://example.com/about',
            ],
            'values_title' => ['Semua pace diterima', 'Rute aman', ''],
            'values_body' => ['Pemandu menyesuaikan ritme.', 'Pos air tersedia di tiap 3 km.', ''],
            'home_gpx' => [
                'eyebrow' => 'Rute mingguan',
                'title' => 'Ikuti rute lari kami',
                'body' => 'Unduh rute GPX lalu buka titik kumpul di Google Maps.',
                'download_label' => 'Unduh GPX',
                'maps_label' => 'Lihat peta',
                'maps_url' => 'https://maps.google.com/?q=Gedung+Sate+Bandung',
            ],
            'schedule_day' => ['Senin', 'Rabu', ''],
            'schedule_time' => ['05.30', '16.00', ''],
            'schedule_place' => ['Gedung Sate', 'Taman Film', ''],
            'schedule_type' => ['Easy run 5K', 'Interval 6x400m', ''],
            'faq_question' => ['Apakah pemula boleh ikut?', 'Apakah ada bagasi?', ''],
            'faq_answer' => ['Boleh, ada pace group santai.', 'Ada, di titik kumpul.', ''],
            'contact' => [
                'email' => 'halo@example.com',
                'whatsapp' => '628111222333',
                'instagram' => '@gelombangrunbandung',
                'strava' => 'Gelombang Run Bandung',
                'address' => 'Jl. Dipatiukur No. 21, Bandung',
                'maps_url' => 'https://maps.google.com/?q=Gedung+Sate',
            ],
        ], $overrides);
    }

    public function test_content_editor_renders_defaults_without_saved_settings(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.content.edit'))
            ->assertOk()
            ->assertSee('Konten situs')
            ->assertSee('Lari pagi, pulang bawa teman.')
            ->assertSee('Gelombang Run')
            ->assertSee('Bukan soal siapa paling cepat.')
            ->assertSee('Warna situs')
            ->assertSee('Bingkai foto')
            ->assertSee('name="theme[frame]"', false);
    }

    public function test_partial_saved_settings_are_merged_with_defaults(): void
    {
        SiteSettings::save([
            'brand' => ['site_name' => 'Nama Tersimpan'],
        ]);

        $content = SiteSettings::all();

        $this->assertSame('Nama Tersimpan', $content['brand']['site_name']);
        $this->assertSame('Lari bareng, pulang bawa cerita.', $content['brand']['tagline']);
        $this->assertSame('Lari pagi, pulang bawa teman.', $content['hero']['title']);
        $this->assertNotEmpty($content['schedule']);
        $this->assertNotEmpty($content['faq']);

        $this->actingAs($this->admin)
            ->get(route('admin.content.edit'))
            ->assertOk()
            ->assertSee('Nama Tersimpan')
            ->assertSee('Lari pagi, pulang bawa teman.');
    }

    public function test_admin_can_save_all_content_fields_and_repeaters(): void
    {
        $this->actingAs($this->admin)
            ->put(route('admin.content.update'), $this->payload())
            ->assertRedirect(route('admin.content.edit'))
            ->assertSessionHas('success');

        $content = SiteSettings::all();

        $this->assertSame('Gelombang Run Bandung', $content['brand']['site_name']);
        $this->assertSame('Lari bareng tiap minggu.', $content['brand']['tagline']);
        $this->assertSame('Komunitas lari pagi terbuka untuk semua.', $content['brand']['footer_note']);
        $this->assertSame('Lari pagi, pulang bawa cerita.', $content['hero']['title']);
        $this->assertSame('Ikut lari santai lalu sarapan bersama di Bandung.', $content['hero']['sentence']);
        $this->assertSame('/images/seed/hero.jpg', $content['hero']['image_url']);
        $this->assertSame('Fotografer Komunitas', $content['hero']['image_credit']);
        $this->assertSame('https://example.com/hero', $content['hero']['image_credit_url']);
        $this->assertSame('Lari jadi kebiasaan yang bikin kangen.', $content['vision']['title']);
        $this->assertSame('Ruang aman untuk mulai berlari di Bandung.', $content['vision']['body']);
        $this->assertSame([
            ['title' => 'Buka pintu untuk pemula', 'body' => 'Sesi santai tiap minggu.'],
            ['title' => 'Temani sampai terbiasa', 'body' => 'Dari 5K pertama sampai event berbayar.'],
        ], $content['mission']);
        $this->assertSame('Berlari tanpa tekanan waktu.', $content['about']['title']);
        $this->assertSame("Paragraf pertama cerita komunitas.\n\nParagraf kedua tentang jadwal latihan.", $content['about']['body']);
        $this->assertSame('/images/seed/about.jpg', $content['about']['image_url']);
        $this->assertSame([
            ['title' => 'Semua pace diterima', 'body' => 'Pemandu menyesuaikan ritme.'],
            ['title' => 'Rute aman', 'body' => 'Pos air tersedia di tiap 3 km.'],
        ], $content['about']['values']);
        $this->assertSame('Rute mingguan', $content['home_gpx']['eyebrow']);
        $this->assertSame('Ikuti rute lari kami', $content['home_gpx']['title']);
        $this->assertSame('Unduh rute GPX lalu buka titik kumpul di Google Maps.', $content['home_gpx']['body']);
        $this->assertSame('Unduh GPX', $content['home_gpx']['download_label']);
        $this->assertSame('Lihat peta', $content['home_gpx']['maps_label']);
        $this->assertSame('https://maps.google.com/?q=Gedung+Sate+Bandung', $content['home_gpx']['maps_url']);
        $this->assertNull($content['home_gpx']['gpx_path']);
        $this->assertSame([
            ['day' => 'Senin', 'time' => '05.30', 'place' => 'Gedung Sate', 'type' => 'Easy run 5K'],
            ['day' => 'Rabu', 'time' => '16.00', 'place' => 'Taman Film', 'type' => 'Interval 6x400m'],
        ], $content['schedule']);
        $this->assertSame([
            ['question' => 'Apakah pemula boleh ikut?', 'answer' => 'Boleh, ada pace group santai.'],
            ['question' => 'Apakah ada bagasi?', 'answer' => 'Ada, di titik kumpul.'],
        ], $content['faq']);
        $this->assertSame('halo@example.com', $content['contact']['email']);
        $this->assertSame('628111222333', $content['contact']['whatsapp']);
        $this->assertSame('@gelombangrunbandung', $content['contact']['instagram']);
        $this->assertSame('Gelombang Run Bandung', $content['contact']['strava']);
        $this->assertSame('Jl. Dipatiukur No. 21, Bandung', $content['contact']['address']);
        $this->assertSame('https://maps.google.com/?q=Gedung+Sate', $content['contact']['maps_url']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Gelombang Run Bandung')
            ->assertSee('Lari pagi, pulang bawa cerita.')
            ->assertSee('Ikut lari santai lalu sarapan bersama di Bandung.')
            ->assertDontSee('Fotografer Komunitas')
            ->assertSee('Lari jadi kebiasaan yang bikin kangen.')
            ->assertSee('Ruang aman untuk mulai berlari di Bandung.')
            ->assertSee('Buka pintu untuk pemula')
            ->assertSee('Sesi santai tiap minggu.')
            ->assertSee('Temani sampai terbiasa')
            ->assertSee('Dari 5K pertama sampai event berbayar.')
            ->assertSee('Apakah pemula boleh ikut?')
            ->assertSee('Boleh, ada pace group santai.')
            ->assertDontSee('id="jadwal-lari"', false);

        $this->get(route('events.index'))
            ->assertOk()
            ->assertSee('Senin')
            ->assertSee('Easy run 5K')
            ->assertSee('Rabu')
            ->assertSee('Interval 6x400m');

        $this->get(route('about'))
            ->assertOk()
            ->assertSee('Berlari tanpa tekanan waktu.')
            ->assertSee('Semua pace diterima')
            ->assertSee('Pos air tersedia di tiap 3 km.')
            ->assertSee('628111222333');
    }

    public function test_admin_can_upload_replace_and_remove_brand_logo(): void
    {
        $this->actingAs($this->admin)
            ->put(route('admin.content.update'), $this->payload([
                'brand' => ['logo' => $this->seedUpload('logo-pertama.jpg')],
            ]))
            ->assertRedirect(route('admin.content.edit'));

        $firstLogo = SiteSettings::all()['brand']['logo_url'];
        $this->trackUpload($firstLogo);
        $firstPath = public_path(ltrim((string) $firstLogo, '/'));

        $this->assertStringStartsWith('/uploads/logo/', (string) $firstLogo);
        $this->assertFileExists($firstPath);

        $faviconTag = '<link rel="icon" href="'.route('favicon', ['v' => substr(sha1((string) $firstLogo), 0, 8)]).'" type="image/svg+xml">';
        $this->get(route('home'))->assertOk()->assertSee($faviconTag, false);
        $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertOk()->assertSee($faviconTag, false);
        auth()->logout();
        $this->app['auth']->forgetGuards();
        $this->get(route('login'))->assertOk()->assertSee($faviconTag, false);

        $favicon = $this->get(route('favicon'))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml; charset=UTF-8')
            ->getContent();

        $this->assertStringContainsString('viewBox="0 0 64 64"', $favicon);
        $this->assertStringContainsString('<rect width="64" height="64" fill="#000000"/>', $favicon);
        $this->assertStringContainsString('preserveAspectRatio="xMidYMid meet"', $favicon);
        $this->assertStringContainsString('data:image/jpeg;base64,', $favicon);

        $this->actingAs($this->admin)
            ->put(route('admin.content.update'), $this->payload([
                'brand' => ['logo' => $this->seedUpload('logo-kedua.jpg')],
            ]))
            ->assertRedirect(route('admin.content.edit'));

        $secondLogo = SiteSettings::all()['brand']['logo_url'];
        $this->trackUpload($secondLogo);
        $secondPath = public_path(ltrim((string) $secondLogo, '/'));

        $this->assertNotSame($firstLogo, $secondLogo);
        $this->assertFileExists($firstPath);
        $this->assertFileExists($secondPath);

        $this->purgeUploadsAfterRetention();

        $this->assertFileDoesNotExist($firstPath);
        $this->assertFileExists($secondPath);

        $this->actingAs($this->admin)
            ->put(route('admin.content.update'), $this->payload([
                'brand' => ['remove_logo' => '1'],
            ]))
            ->assertRedirect(route('admin.content.edit'));

        $this->assertNull(SiteSettings::all()['brand']['logo_url']);
        $this->assertFileExists($secondPath);

        $this->purgeUploadsAfterRetention();

        $this->assertFileDoesNotExist($secondPath);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('<link rel="icon" href="/favicon.svg" type="image/svg+xml">', false);

        $this->get(route('favicon'))
            ->assertOk()
            ->assertSee('rx="0"', false);
    }

    public function test_admin_can_replace_and_restore_hero_and_about_images(): void
    {
        $this->actingAs($this->admin)
            ->put(route('admin.content.update'), $this->payload([
                'hero' => ['image' => $this->seedUpload('hero.jpg')],
                'about' => ['image' => $this->seedUpload('about.jpg')],
            ]))
            ->assertRedirect(route('admin.content.edit'));

        $content = SiteSettings::all();
        $heroImage = $content['hero']['image_url'];
        $aboutImage = $content['about']['image_url'];
        $this->trackUpload($heroImage);
        $this->trackUpload($aboutImage);
        $heroPath = public_path(ltrim((string) $heroImage, '/'));
        $aboutPath = public_path(ltrim((string) $aboutImage, '/'));

        $this->assertStringStartsWith('/uploads/hero/', (string) $heroImage);
        $this->assertStringStartsWith('/uploads/about/', (string) $aboutImage);
        $this->assertFileExists($heroPath);
        $this->assertFileExists($aboutPath);

        $this->actingAs($this->admin)
            ->put(route('admin.content.update'), $this->payload([
                'hero' => ['remove_image' => '1'],
                'about' => ['remove_image' => '1'],
            ]))
            ->assertRedirect(route('admin.content.edit'));

        $content = SiteSettings::all();

        $this->assertSame('/images/seed/hero.jpg', $content['hero']['image_url']);
        $this->assertSame('/images/seed/about.jpg', $content['about']['image_url']);
        $this->assertSame(SiteSettings::defaults()['hero']['image_alt'], $content['hero']['image_alt']);
        $this->assertSame(SiteSettings::defaults()['about']['image_credit'], $content['about']['image_credit']);
        $this->assertFileExists($heroPath);
        $this->assertFileExists($aboutPath);

        $this->purgeUploadsAfterRetention();

        $this->assertFileDoesNotExist($heroPath);
        $this->assertFileDoesNotExist($aboutPath);
        $this->assertFileExists(public_path('images/seed/hero.jpg'));
        $this->assertFileExists(public_path('images/seed/about.jpg'));
    }

    public function test_removing_default_images_does_not_delete_seed_assets(): void
    {
        $defaults = SiteSettings::defaults();

        $this->actingAs($this->admin)
            ->put(route('admin.content.update'), $this->payload([
                'hero' => [
                    'remove_image' => '1',
                    'image_alt' => $defaults['hero']['image_alt'],
                    'image_credit' => $defaults['hero']['image_credit'],
                    'image_credit_url' => $defaults['hero']['image_credit_url'],
                ],
                'about' => [
                    'remove_image' => '1',
                    'image_alt' => $defaults['about']['image_alt'],
                    'image_credit' => $defaults['about']['image_credit'],
                    'image_credit_url' => $defaults['about']['image_credit_url'],
                ],
            ]))
            ->assertRedirect(route('admin.content.edit'));

        $content = SiteSettings::all();

        $this->assertSame('/images/seed/hero.jpg', $content['hero']['image_url']);
        $this->assertSame('/images/seed/about.jpg', $content['about']['image_url']);
        $this->assertFileExists(public_path('images/seed/hero.jpg'));
        $this->assertFileExists(public_path('images/seed/about.jpg'));
    }

    public function test_content_validation_rejects_missing_fields_bad_urls_and_non_images(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.content.edit'))
            ->put(route('admin.content.update'), [
                'brand' => [
                    'site_name' => '',
                    'logo' => UploadedFile::fake()->create('dokumen.pdf', 20, 'application/pdf'),
                ],
                'hero' => [
                    'title' => '',
                    'sentence' => '',
                    'image_alt' => '',
                    'image_credit_url' => 'bukan-url',
                    'image' => UploadedFile::fake()->create('dokumen.pdf', 20, 'application/pdf'),
                ],
                'about' => [
                    'title' => '',
                    'body' => '',
                    'image_alt' => '',
                    'image_credit_url' => 'bukan-url',
                ],
                'contact' => [
                    'email' => 'bukan-email',
                    'whatsapp' => '',
                    'maps_url' => 'bukan-url',
                ],
                'theme' => [
                    'paper' => 'merah',
                    'frame' => '#12345',
                ],
            ])
            ->assertRedirect(route('admin.content.edit'))
            ->assertSessionHasErrors([
                'brand.site_name',
                'brand.logo',
                'hero.title',
                'hero.sentence',
                'hero.image_alt',
                'hero.image_credit_url',
                'hero.image',
                'vision.title',
                'vision.body',
                'about.title',
                'about.body',
                'about.image_alt',
                'about.image_credit_url',
                'contact.email',
                'contact.whatsapp',
                'contact.maps_url',
                'theme.paper',
                'theme.frame',
            ]);

        $this->assertDatabaseCount('settings', 0);
    }

    public function test_admin_can_save_theme_palette_and_public_pages_inject_it(): void
    {
        $this->actingAs($this->admin)
            ->put(route('admin.content.update'), $this->payload([
                'theme' => [
                    'paper' => '#0B1020',
                    'accent' => '#FF5500',
                    'frame' => '#00AA88',
                ],
            ]))
            ->assertRedirect(route('admin.content.edit'))
            ->assertSessionHas('success');

        $theme = SiteSettings::all()['theme'];

        $this->assertSame('#0b1020', $theme['paper']);
        $this->assertSame('#ff5500', $theme['accent']);
        $this->assertSame('#00aa88', $theme['frame']);
        $this->assertSame(SiteSettings::themeDefaults()['paper_2'], $theme['paper_2']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('id="site-theme"', false)
            ->assertSee('--color-paper: #0b1020;', false)
            ->assertSee('--color-accent: #ff5500;', false)
            ->assertSee('--color-frame: #00aa88;', false)
            ->assertSee('<meta name="theme-color" content="#0b1020">', false);

        auth()->logout();
        $this->app['auth']->forgetGuards();

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('--color-paper: #0b1020;', false)
            ->assertSee('--color-frame: #00aa88;', false);

        $this->actingAs($this->admin)
            ->put(route('admin.content.update'), $this->payload())
            ->assertRedirect(route('admin.content.edit'));

        $preserved = SiteSettings::all()['theme'];

        $this->assertSame('#0b1020', $preserved['paper']);
        $this->assertSame('#ff5500', $preserved['accent']);
        $this->assertSame('#00aa88', $preserved['frame']);

        $this->actingAs($this->admin)
            ->get(route('admin.content.edit'))
            ->assertOk()
            ->assertSee('Warna situs')
            ->assertSee('name="theme[paper]"', false)
            ->assertSee('value="#0b1020"', false)
            ->assertDontSee('id="site-theme"', false);
    }

    public function test_admin_can_save_appearance_light_palette_and_hero_background(): void
    {
        $this->actingAs($this->admin)
            ->put(route('admin.content.update'), $this->payload([
                'hero' => [
                    'background' => $this->seedUpload('hero-bg.jpg'),
                ],
                'appearance' => [
                    'default_mode' => 'light',
                    'font' => 'gabarito',
                    'pattern' => '1',
                ],
                'theme_light' => [
                    'paper' => '#FDF6EC',
                    'accent' => '#AA4411',
                    'frame' => '#2266AA',
                ],
            ]))
            ->assertRedirect(route('admin.content.edit'))
            ->assertSessionHas('success');

        $content = SiteSettings::all();
        $backgroundUrl = $content['hero']['background_url'];
        $this->trackUpload($backgroundUrl);
        $backgroundPath = public_path(ltrim((string) $backgroundUrl, '/'));

        $this->assertStringStartsWith('/uploads/hero-bg/', (string) $backgroundUrl);
        $this->assertFileExists($backgroundPath);
        $this->assertFileExists(public_path('images/pattern-topography.svg'));
        $this->assertSame('light', $content['appearance']['default_mode']);
        $this->assertSame('gabarito', $content['appearance']['font']);
        $this->assertTrue($content['appearance']['pattern']);
        $this->assertSame('#fdf6ec', $content['theme_light']['paper']);
        $this->assertSame('#aa4411', $content['theme_light']['accent']);
        $this->assertSame('#2266aa', $content['theme_light']['frame']);
        $this->assertSame(SiteSettings::themeLightDefaults()['card'], $content['theme_light']['card']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-theme="light"', false)
            ->assertSee('data-default-theme="light"', false)
            ->assertSee('data-pattern="on"', false)
            ->assertSee('gelombang-theme', false)
            ->assertSee('data-theme-toggle', false)
            ->assertSee('rv-hero--backdrop', false)
            ->assertSee('class="rv-hero__backdrop"', false)
            ->assertSee($backgroundUrl, false)
            ->assertSee('--color-paper: #fdf6ec;', false)
            ->assertSee('--color-accent: #aa4411;', false)
            ->assertSee('--color-frame: #2266aa;', false)
            ->assertSee('--font-display: "Gabarito", "Manrope", ui-sans-serif, sans-serif;', false)
            ->assertSee('--display-weight: 800;', false)
            ->assertSee('--pattern-opacity: 0.20;', false)
            ->assertSee('<meta name="theme-color" content="#fdf6ec">', false);

        $this->actingAs($this->admin)
            ->get(route('admin.content.edit'))
            ->assertOk()
            ->assertSee('Tampilan situs')
            ->assertSee('Warna situs mode cerah')
            ->assertSee('name="appearance[default_mode]"', false)
            ->assertSee('name="appearance[font]"', false)
            ->assertSee('name="appearance[pattern]"', false)
            ->assertSee('name="hero[background]"', false)
            ->assertSee('name="theme_light[paper]"', false)
            ->assertSee('value="#fdf6ec"', false)
            ->assertDontSee('id="site-theme"', false);

        auth()->logout();
        $this->app['auth']->forgetGuards();

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('data-theme="light"', false)
            ->assertSee('auth-theme-toggle', false)
            ->assertSee('--color-paper: #fdf6ec;', false)
            ->assertSee('--font-display: "Gabarito", "Manrope", ui-sans-serif, sans-serif;', false)
            ->assertSee('<meta name="theme-color" content="#fdf6ec">', false);

        $this->actingAs($this->admin)
            ->put(route('admin.content.update'), $this->payload([
                'hero' => ['remove_background' => '1'],
                'appearance' => [
                    'default_mode' => 'dark',
                    'font' => 'system',
                ],
            ]))
            ->assertRedirect(route('admin.content.edit'));

        $updated = SiteSettings::all();

        $this->assertNull($updated['hero']['background_url']);
        $this->assertSame('dark', $updated['appearance']['default_mode']);
        $this->assertSame('system', $updated['appearance']['font']);
        $this->assertFalse($updated['appearance']['pattern']);
        $this->assertSame('#fdf6ec', $updated['theme_light']['paper']);
        $this->assertFileExists($backgroundPath);

        $this->purgeUploadsAfterRetention();

        $this->assertFileDoesNotExist($backgroundPath);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-theme="dark"', false)
            ->assertSee('data-pattern="off"', false)
            ->assertDontSee('rv-hero--backdrop', false)
            ->assertSee('ui-sans-serif, system-ui', false)
            ->assertSee('<meta name="theme-color" content="#111116">', false);
    }

    public function test_admin_can_upload_edit_replace_and_remove_homepage_gpx(): void
    {
        Storage::fake('local');

        $firstXml = '<?xml version="1.0" encoding="UTF-8"?><gpx xmlns="http://www.topografix.com/GPX/1/1" version="1.1" creator="Gelombang Run"><trk><name>Rute Beranda Pertama</name><trkseg><trkpt lat="-6.9000" lon="107.6000"><ele>700</ele></trkpt><trkpt lat="-6.9050" lon="107.6050"><ele>720</ele></trkpt><trkpt lat="-6.9100" lon="107.6100"><ele>710</ele></trkpt></trkseg></trk></gpx>';
        $secondXml = '<?xml version="1.0" encoding="UTF-8"?><gpx xmlns="http://www.topografix.com/GPX/1/1" version="1.1" creator="Gelombang Run"><trk><name>Rute Beranda Kedua</name><trkseg><trkpt lat="-6.9200" lon="107.6200"><ele>710</ele></trkpt><trkpt lat="-6.9250" lon="107.6250"><ele>730</ele></trkpt></trkseg></trk></gpx>';

        $this->actingAs($this->admin)
            ->get(route('admin.content.edit'))
            ->assertOk()
            ->assertSee('Rute GPX beranda')
            ->assertSee('Unggah berkas GPX');

        $this->actingAs($this->admin)
            ->put(route('admin.content.update'), $this->payload([
                'home_gpx' => [
                    'title' => 'Ikuti rute lari minggu ini',
                    'gpx' => UploadedFile::fake()->createWithContent('rute-beranda.gpx', $firstXml),
                ],
            ]))
            ->assertRedirect(route('admin.content.edit'))
            ->assertSessionHas('success');

        $content = SiteSettings::all()['home_gpx'];
        $firstPath = (string) $content['gpx_path'];

        $this->assertSame('Ikuti rute lari minggu ini', $content['title']);
        $this->assertSame('local', $content['gpx_disk']);
        $this->assertStringStartsWith('gpx/', $firstPath);
        $this->assertSame('rute-beranda.gpx', $content['gpx_name']);
        $this->assertSame(strlen($firstXml), $content['gpx_size']);
        $this->assertSame(3, $content['gpx_preview']['point_count']);
        $this->assertCount(3, $content['gpx_preview']['points']);
        Storage::disk('local')->assertExists($firstPath);

        auth()->logout();
        $this->app['auth']->forgetGuards();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('id="rute-gpx"', false)
            ->assertSee('Ikuti rute lari minggu ini')
            ->assertSee('Unduh rute GPX lalu buka titik kumpul di Google Maps.')
            ->assertSee('Unduh GPX')
            ->assertDontSee('Berkas GPX:')
            ->assertSee('Lihat peta')
            ->assertSee(route('home.gpx'), false)
            ->assertSee('https://maps.google.com/?q=Gedung+Sate+Bandung', false)
            ->assertSee('<polyline points="', false)
            ->assertSee('<strong>3</strong> titik rute', false);

        $this->get(route('home.gpx'))
            ->assertOk()
            ->assertDownload('rute-beranda.gpx');

        $this->assertSame($firstXml, Storage::disk('local')->get($firstPath));

        $this->actingAs($this->admin)
            ->put(route('admin.content.update'), $this->payload([
                'home_gpx' => [
                    'title' => 'Rute terbaru',
                    'gpx' => UploadedFile::fake()->createWithContent('rute-baru.gpx', $secondXml),
                ],
            ]))
            ->assertRedirect(route('admin.content.edit'));

        $replaced = SiteSettings::all()['home_gpx'];
        $secondPath = (string) $replaced['gpx_path'];

        $this->assertNotSame($firstPath, $secondPath);
        $this->assertSame('Rute terbaru', $replaced['title']);
        $this->assertSame('rute-baru.gpx', $replaced['gpx_name']);
        $this->assertSame(2, $replaced['gpx_preview']['point_count']);
        Storage::disk('local')->assertExists($firstPath);
        Storage::disk('local')->assertExists($secondPath);

        $this->travel(FileCleanup::RETENTION_DAYS + 1)->days();
        $this->artisan('uploads:purge')->assertSuccessful();

        Storage::disk('local')->assertMissing($firstPath);
        Storage::disk('local')->assertExists($secondPath);

        $this->get(route('home.gpx'))
            ->assertOk()
            ->assertDownload('rute-baru.gpx');

        $this->assertSame($secondXml, Storage::disk('local')->get($secondPath));

        $this->actingAs($this->admin)
            ->put(route('admin.content.update'), $this->payload([
                'home_gpx' => ['remove_gpx' => '1'],
            ]))
            ->assertRedirect(route('admin.content.edit'));

        $removed = SiteSettings::all()['home_gpx'];

        $this->assertNull($removed['gpx_disk']);
        $this->assertNull($removed['gpx_path']);
        $this->assertNull($removed['gpx_name']);
        $this->assertNull($removed['gpx_size']);
        $this->assertNull($removed['gpx_preview']);
        $this->assertSame('Rute mingguan', $removed['eyebrow']);

        auth()->logout();
        $this->app['auth']->forgetGuards();

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('id="rute-gpx"', false);

        $this->get(route('home.gpx'))->assertNotFound();
    }

    public function test_homepage_gpx_upload_rejects_invalid_files(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.content.edit'))
            ->put(route('admin.content.update'), $this->payload([
                'home_gpx' => [
                    'gpx' => UploadedFile::fake()->createWithContent('rute.pdf', '<gpx></gpx>'),
                ],
            ]))
            ->assertRedirect(route('admin.content.edit'))
            ->assertSessionHasErrors(['home_gpx.gpx']);

        $this->actingAs($this->admin)
            ->from(route('admin.content.edit'))
            ->put(route('admin.content.update'), $this->payload([
                'home_gpx' => [
                    'gpx' => UploadedFile::fake()->createWithContent('rute.gpx', 'bukan berkas gpx'),
                ],
            ]))
            ->assertRedirect(route('admin.content.edit'))
            ->assertSessionHasErrors(['home_gpx.gpx']);

        $this->assertDatabaseCount('settings', 0);
    }

    public function test_saving_site_content_keeps_custom_page_copy(): void
    {
        $copy = SiteSettings::copyDefaults();
        $copy['home']['hero_cta_primary'] = 'Gabung sekarang';
        SiteSettings::save(['copy' => $copy]);

        $this->actingAs($this->admin)
            ->put(route('admin.content.update'), $this->payload())
            ->assertRedirect(route('admin.content.edit'));

        $this->assertSame('Gabung sekarang', SiteSettings::all()['copy']['home']['hero_cta_primary']);
    }

    public function test_admin_can_save_social_accounts_and_footer_links_follow_them(): void
    {
        $this->actingAs($this->admin)
            ->put(route('admin.content.update'), $this->payload([
                'contact' => [
                    'instagram' => '@gelombangrunbandung',
                    'youtube' => 'https://www.youtube.com/@gelombangrunbandung',
                    'x' => 'gelombangrunbandung',
                    'tiktok' => '@gelombangrunbandung',
                ],
            ]))
            ->assertRedirect(route('admin.content.edit'))
            ->assertSessionHas('success');

        $contact = SiteSettings::all()['contact'];

        $this->assertSame('@gelombangrunbandung', $contact['instagram']);
        $this->assertSame('https://www.youtube.com/@gelombangrunbandung', $contact['youtube']);
        $this->assertSame('gelombangrunbandung', $contact['x']);
        $this->assertSame('@gelombangrunbandung', $contact['tiktok']);

        auth()->logout();
        $this->app['auth']->forgetGuards();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('href="https://www.youtube.com/@gelombangrunbandung"', false)
            ->assertSee('href="https://instagram.com/gelombangrunbandung"', false)
            ->assertSee('href="https://x.com/gelombangrunbandung"', false)
            ->assertSee('href="https://tiktok.com/@gelombangrunbandung"', false);
    }

    public function test_appearance_and_hero_background_validation_rejects_bad_input(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.content.edit'))
            ->put(route('admin.content.update'), $this->payload([
                'hero' => [
                    'background' => UploadedFile::fake()->create('latar.pdf', 200, 'application/pdf'),
                ],
                'appearance' => [
                    'default_mode' => 'senja',
                    'font' => 'comic-sans',
                    'silhouette_color' => 'ungu',
                ],
                'theme_light' => [
                    'paper' => 'krem',
                    'accent' => '#12345',
                ],
            ]))
            ->assertRedirect(route('admin.content.edit'))
            ->assertSessionHasErrors([
                'hero.background',
                'appearance.default_mode',
                'appearance.font',
                'appearance.silhouette_color',
                'theme_light.paper',
                'theme_light.accent',
            ]);

        $this->assertDatabaseCount('settings', 0);
    }

    public function test_silhouette_color_defaults_and_can_be_customized(): void
    {
        $this->assertSame('#c6b1ff', SiteSettings::defaults()['appearance']['silhouette_color']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('--color-silhouette: #c6b1ff;', false);

        $this->actingAs($this->admin)
            ->get(route('admin.content.edit'))
            ->assertOk()
            ->assertSee('Warna siluet')
            ->assertSee('name="appearance[silhouette_color]"', false)
            ->assertSee('data-theme-hex="silhouette"', false);

        $this->actingAs($this->admin)
            ->put(route('admin.content.update'), $this->payload([
                'appearance' => ['silhouette_color' => '#33AA88'],
            ]))
            ->assertRedirect(route('admin.content.edit'))
            ->assertSessionHas('success');

        $this->assertSame('#33aa88', SiteSettings::all()['appearance']['silhouette_color']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('--color-silhouette: #33aa88;', false);

        auth()->logout();
        $this->app['auth']->forgetGuards();

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('--color-silhouette: #33aa88;', false);

        $this->actingAs($this->admin)
            ->put(route('admin.content.update'), $this->payload())
            ->assertRedirect(route('admin.content.edit'));

        $this->assertSame('#33aa88', SiteSettings::all()['appearance']['silhouette_color']);
    }

    public function test_default_light_theme_accent_uses_bright_pink(): void
    {
        $this->assertSame('#fe118f', SiteSettings::themeLightDefaults()['accent']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('--color-accent: #fe118f;', false)
            ->assertSee('--color-focus: #fe118f;', false)
            ->assertDontSee('5136c9', false);
    }

    public function test_content_editor_shows_logo_size_control_and_live_preview(): void
    {
        $this->assertSame(100, SiteSettings::defaults()['brand']['logo_size']);

        SiteSettings::save([
            'brand' => [
                'site_name' => 'Gelombang Pratinjau',
                'tagline' => 'Lari pagi bareng.',
                'logo_url' => '/uploads/logo/uji.png',
                'logo_size' => 125,
            ],
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.content.edit'))
            ->assertOk()
            ->assertSee('Pratinjau sebelum disimpan')
            ->assertSee('Seperti ini logo tampil di situs')
            ->assertSee('Gelombang Pratinjau')
            ->assertSee('name="brand[logo_size]"', false)
            ->assertSee('type="range"', false)
            ->assertSee('min="50"', false)
            ->assertSee('max="160"', false)
            ->assertSee('value="125"', false)
            ->assertSee('data-logo-preview', false)
            ->assertSee('data-logo-saved-src="/uploads/logo/uji.png"', false)
            ->assertSee('--brand-logo-scale: 1.25;', false)
            ->assertSee('data-logo-preview-img', false)
            ->assertSee('data-logo-preview-mark', false)
            ->assertSee('data-logo-size-input', false)
            ->assertSee('Header situs')
            ->assertSee('Footer situs')
            ->assertSee('Halaman masuk')
            ->assertSee('Sidebar panel admin');
    }

    public function test_admin_can_save_logo_size_and_layouts_render_its_scale(): void
    {
        $this->actingAs($this->admin)
            ->put(route('admin.content.update'), $this->payload([
                'brand' => ['logo_size' => 150],
            ]))
            ->assertRedirect(route('admin.content.edit'))
            ->assertSessionHas('success');

        $this->assertSame(150, SiteSettings::all()['brand']['logo_size']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('style="--brand-logo-scale: 1.50"', false);

        auth()->logout();
        $this->app['auth']->forgetGuards();

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('style="--brand-logo-scale: 1.50"', false);

        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('style="--brand-logo-scale: 1.50"', false);

        $this->actingAs($this->admin)
            ->put(route('admin.content.update'), $this->payload([
                'brand' => ['logo_size' => 65],
            ]))
            ->assertRedirect(route('admin.content.edit'));

        $this->assertSame(65, SiteSettings::all()['brand']['logo_size']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('style="--brand-logo-scale: 0.65"', false);

        $this->actingAs($this->admin)
            ->put(route('admin.content.update'), $this->payload())
            ->assertRedirect(route('admin.content.edit'));

        $this->assertSame(65, SiteSettings::all()['brand']['logo_size']);
    }

    public function test_logo_size_validation_rejects_out_of_range_and_non_numeric_values(): void
    {
        foreach ([49, 161, 'besar'] as $value) {
            $this->actingAs($this->admin)
                ->from(route('admin.content.edit'))
                ->put(route('admin.content.update'), $this->payload([
                    'brand' => ['logo_size' => $value],
                ]))
                ->assertRedirect(route('admin.content.edit'))
                ->assertSessionHasErrors('brand.logo_size');
        }

        $this->assertDatabaseCount('settings', 0);
    }
}
