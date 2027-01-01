<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\GalleryPhoto;
use App\Support\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_shows_upcoming_events_and_hides_drafts(): void
    {
        $upcoming = Event::factory()->create(['title' => 'Long Run Minggu Pagi']);
        $draft = Event::factory()->draft()->create(['title' => 'Event Draf Rahasia']);
        $past = Event::factory()->past()->create(['title' => 'Event Lama']);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Lari pagi, pulang bawa teman.');
        $response->assertSee($upcoming->title);
        $response->assertDontSee($draft->title);
        $response->assertDontSee($past->title);
    }

    public function test_homepage_hides_gpx_section_until_a_route_is_uploaded(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertDontSee('id="rute-gpx"', false)
            ->assertDontSee(route('home.gpx'), false);

        $this->get(route('home.gpx'))->assertNotFound();
    }

    public function test_homepage_renders_vision_mission_about_teaser_and_theme_tokens(): void
    {
        $defaults = SiteSettings::defaults();
        $aboutParagraphs = preg_split('/\R\R+/', $defaults['about']['body']);

        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertSee('data-site-nav', false)
            ->assertSee('id="site-theme"', false)
            ->assertSee('--color-paper: #111116;', false)
            ->assertSee('--color-frame: #7954e5;', false)
            ->assertSee('<meta name="theme-color" content="#111116">', false)
            ->assertSee('id="visi-misi"', false)
            ->assertSee('id="about-us"', false)
            ->assertSee($defaults['vision']['title'])
            ->assertSee($defaults['vision']['body'])
            ->assertSee($defaults['about']['title'])
            ->assertSee($aboutParagraphs[0])
            ->assertDontSee($aboutParagraphs[1])
            ->assertDontSee('rv-beliefs', false)
            ->assertDontSee('rv-hero__note', false);

        foreach ($defaults['mission'] as $item) {
            $response->assertSee($item['title'])->assertSee($item['body']);
        }

        $this->assertStringContainsString('<details class="rv-faq__item">', $response->getContent());
        $this->assertStringNotContainsString('<details class="rv-faq__item" open', $response->getContent());
    }

    public function test_public_pages_use_unified_navbar_and_animated_topography_backdrop(): void
    {
        $css = file_get_contents(public_path('css/public.css'));
        $script = file_get_contents(public_path('js/topography.js'));

        $this->assertStringNotContainsString('.rv-nav.is-scrolled', $css);
        $this->assertStringNotContainsString('.rv-nav.is-hidden', $css);
        $this->assertStringContainsString('.site-topography', $css);
        $this->assertStringContainsString('html[data-topography="ready"] .site-topography', $css);
        $this->assertStringContainsString('prefers-reduced-motion: reduce', $script);
        $this->assertStringNotContainsString('pointermove', $script);
        $this->assertStringNotContainsString('ripple', $script);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('class="site-topography" data-topography', false)
            ->assertSee('/js/topography.js?v=3', false)
            ->assertSee('/css/public.css?v=18', false);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('class="site-topography" data-topography', false)
            ->assertSee('/js/topography.js?v=3', false);
    }

    public function test_registration_form_fields_stay_light_in_light_mode(): void
    {
        $css = file_get_contents(public_path('css/public.css'));

        $this->assertStringContainsString('--color-field-bg: #f3f2f7;', $css);
        $this->assertMatchesRegularExpression('/\.card \.field input:not\(\[type="checkbox"\]\)[^{]*\{[^}]*background:\s*var\(--color-field-bg\);/s', $css);
        $this->assertMatchesRegularExpression('/\.card \.field option \{[^}]*background:\s*var\(--color-field-bg\);/s', $css);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('--color-field-bg: #ffffff;', false);
    }

    public function test_weekly_schedule_lives_on_event_page_not_homepage(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('id="jadwal-lari"', false);

        $this->get(route('events.index'))
            ->assertOk()
            ->assertSee('id="jadwal-lari"', false)
            ->assertSee('Selasa')
            ->assertSee('Easy run 5 km');
    }

    public function test_event_index_filters_by_time_and_category(): void
    {
        $upcomingTrail = Event::factory()->create([
            'title' => 'Trail Pagi Dago',
            'category' => 'Trail',
            'starts_at' => now()->addDays(5),
        ]);
        $upcomingRoad = Event::factory()->create([
            'title' => 'Road Run Kota',
            'category' => 'Road Run',
            'starts_at' => now()->addDays(8),
        ]);
        $past = Event::factory()->past()->create([
            'title' => 'Fun Run Setahun Lalu',
            'category' => 'Fun Run',
        ]);
        $draft = Event::factory()->draft()->create(['title' => 'Draf Internal']);

        $this->get(route('events.index'))
            ->assertOk()
            ->assertSee($upcomingTrail->title)
            ->assertSee($upcomingRoad->title)
            ->assertDontSee($past->title)
            ->assertDontSee($draft->title);

        $this->get(route('events.index', ['waktu' => 'sudah-berlangsung']))
            ->assertOk()
            ->assertSee($past->title)
            ->assertDontSee($upcomingTrail->title);

        $this->get(route('events.index', ['waktu' => 'semua', 'kategori' => 'Trail']))
            ->assertOk()
            ->assertSee($upcomingTrail->title)
            ->assertDontSee($upcomingRoad->title)
            ->assertDontSee($past->title);
    }

    public function test_event_detail_is_visible_only_for_published_events(): void
    {
        $event = Event::factory()->create([
            'title' => 'Gelombang Run 10K',
            'highlights' => ['Jersey teknis', 'Medali finisher'],
            'rundown' => [['time' => '05.00', 'activity' => 'Kumpul dan pemanasan']],
        ]);
        $draft = Event::factory()->draft()->create();

        $this->get(route('events.show', $event->slug))
            ->assertOk()
            ->assertSee('Gelombang Run 10K')
            ->assertSee('Jersey teknis')
            ->assertSee('Kumpul dan pemanasan');

        $this->get(route('events.show', $draft->slug))->assertNotFound();
    }

    public function test_gallery_filters_by_album_and_uses_credit_labels(): void
    {
        $trailPhoto = GalleryPhoto::factory()->create([
            'title' => 'Lari pagi di punggung bukit',
            'album' => 'Trail',
            'photographer' => 'Rani Foto',
            'license' => 'CC BY 4.0',
            'sort_order' => 1,
        ]);
        $trainingPhoto = GalleryPhoto::factory()->create([
            'title' => 'Pemanasan bersama di taman',
            'album' => 'Latihan Rutin',
            'sort_order' => 2,
        ]);

        $this->get(route('gallery.index'))
            ->assertOk()
            ->assertSee($trailPhoto->title)
            ->assertSee($trainingPhoto->title)
            ->assertSee('Rani Foto (CC BY 4.0)');

        $this->get(route('gallery.index', ['album' => 'Trail']))
            ->assertOk()
            ->assertSee($trailPhoto->title)
            ->assertSee('Menampilkan 1 foto dari album Trail.')
            ->assertDontSee('data-title="'.$trainingPhoto->title.'"', false);
    }

    public function test_about_page_and_custom_not_found_page_render(): void
    {
        $this->get(route('about'))
            ->assertOk()
            ->assertSee('Bukan soal siapa paling cepat.');

        $this->get('/rute-yang-tidak-ada')
            ->assertNotFound()
            ->assertSee('Rute ini tidak ada di peta kami.');
    }

    public function test_footer_renders_social_links_under_the_brand_and_hides_photo_credits(): void
    {
        $response = $this->get(route('home'))->assertOk();

        $response
            ->assertSee('class="rv-footer__cols"', false)
            ->assertSee('class="footer-social"', false)
            ->assertDontSee('class="credits"', false)
            ->assertDontSee('Kredit foto')
            ->assertDontSee('footer-col--social', false)
            ->assertSee('href="https://youtube.com/@gelombangrun"', false)
            ->assertSee('href="https://instagram.com/gelombangrun"', false)
            ->assertSee('href="https://x.com/gelombangrun"', false)
            ->assertSee('href="https://tiktok.com/@gelombangrun"', false)
            ->assertSee('aria-label="YouTube @gelombangrun"', false)
            ->assertSee('aria-label="Instagram @gelombangrun"', false)
            ->assertSee('aria-label="X @gelombangrun"', false)
            ->assertSee('aria-label="TikTok @gelombangrun"', false);

        $html = $response->getContent();
        $brandPosition = strpos($html, 'class="rv-footer__brand"');
        $socialPosition = strpos($html, 'class="footer-social"');
        $colsPosition = strpos($html, 'class="rv-footer__cols"');

        $this->assertNotFalse($brandPosition);
        $this->assertNotFalse($socialPosition);
        $this->assertNotFalse($colsPosition);
        $this->assertLessThan($socialPosition, $brandPosition);
        $this->assertLessThan($colsPosition, $socialPosition);
    }
}
