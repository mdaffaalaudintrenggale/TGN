<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\GalleryPhoto;
use App\Models\Registration;
use App\Support\PublicStats;
use App\Support\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PublicCacheTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_reuses_cached_data_without_database_queries(): void
    {
        Event::factory()->create(['title' => 'Lari Pagi Cache']);
        GalleryPhoto::factory()->create(['title' => 'Foto Cache']);
        Registration::factory()->create();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Lari Pagi Cache')
            ->assertSee('Foto Cache');

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Lari Pagi Cache')
            ->assertSee('Foto Cache');

        $this->assertSame([], DB::getQueryLog());
    }

    public function test_public_caches_are_invalidated_when_content_changes(): void
    {
        $event = Event::factory()->create(['title' => 'Event Awal']);
        $photo = GalleryPhoto::factory()->create([
            'title' => 'Foto Awal',
            'photographer' => 'Fotografer Awal',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Event Awal')
            ->assertSee('Foto Awal');

        $this->get(route('gallery.index'))
            ->assertOk()
            ->assertSee('Foto Awal');

        $event->update(['title' => 'Event Baru']);
        $photo->update([
            'title' => 'Foto Baru',
            'photographer' => 'Fotografer Baru',
        ]);

        $current = SiteSettings::all();
        $current['brand']['site_name'] = 'Gelombang Baru';
        SiteSettings::save($current);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Gelombang Baru')
            ->assertSee('Event Baru')
            ->assertSee('Foto Baru')
            ->assertDontSee('Event Awal')
            ->assertDontSee('Foto Awal');

        $this->get(route('gallery.index'))
            ->assertOk()
            ->assertSee('Foto Baru')
            ->assertDontSee('Foto Awal');
    }

    public function test_registration_changes_refresh_cached_public_stats(): void
    {
        $event = Event::factory()->create();

        $this->assertSame(0, PublicStats::current()['participants']);

        $registration = Registration::factory()->create(['event_id' => $event->id]);

        $this->assertSame(1, PublicStats::current()['participants']);

        $registration->update(['status' => Registration::STATUS_CANCELLED]);

        $this->assertSame(0, PublicStats::current()['participants']);
    }
}
