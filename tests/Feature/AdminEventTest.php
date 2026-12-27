<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\GalleryPhoto;
use App\Models\Registration;
use App\Models\User;
use App\Support\FileCleanup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminEventTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        $starts = now()->addDays(14)->setTime(5, 30);

        return array_merge([
            'title' => 'Gelombang Run 21K',
            'category' => 'Road Run',
            'excerpt' => 'Lari pagi jarak setengah maraton dari Gedung Sate.',
            'description' => "Paragraf pertama tentang rute.\n\nParagraf kedua tentang suasana.",
            'highlights_text' => "Jersey teknis\nMedali finisher\n\n",
            'rundown_text' => "05.00 | Kumpul dan pemanasan\n05.30 | Start bersama",
            'categories_text' => '10K, 21K, 10K',
            'starts_at' => $starts->format('Y-m-d\TH:i'),
            'ends_at' => $starts->copy()->addHours(4)->format('Y-m-d\TH:i'),
            'location' => 'Gedung Sate',
            'city' => 'Bandung',
            'maps_url' => 'https://maps.google.com/?q=Gedung+Sate',
            'distance_label' => '21 km',
            'price' => 150000,
            'quota' => 100,
            'registration_open' => '1',
            'status' => Event::STATUS_PUBLISHED,
            'featured' => '1',
        ], $overrides);
    }

    public function test_event_index_lists_and_filters_events(): void
    {
        Event::factory()->draft()->create([
            'title' => 'Draf Trail Dago',
            'location' => 'Dago Pakar',
            'category' => 'Trail',
        ]);
        Event::factory()->create([
            'title' => 'Terbit Fun Run',
            'location' => 'Gedung Sate',
            'category' => 'Fun Run',
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.event.index'))
            ->assertOk()
            ->assertSee('Draf Trail Dago')
            ->assertSee('Terbit Fun Run');

        $this->actingAs($this->admin)
            ->get(route('admin.event.index', ['status' => 'draft']))
            ->assertOk()
            ->assertSee('Draf Trail Dago')
            ->assertDontSee('Terbit Fun Run');

        $this->actingAs($this->admin)
            ->get(route('admin.event.index', ['waktu' => 'upcoming', 'q' => 'fun run']))
            ->assertOk()
            ->assertSee('Terbit Fun Run')
            ->assertDontSee('Draf Trail Dago');
    }

    public function test_admin_can_create_an_event_and_parse_structured_fields(): void
    {
        $response = $this->actingAs($this->admin)
            ->post(route('admin.event.store'), $this->payload());

        $response->assertRedirect(route('admin.event.index'));
        $response->assertSessionHas('success');

        $event = Event::query()->sole();

        $this->assertSame('Gelombang Run 21K', $event->title);
        $this->assertSame('gelombang-run-21k', $event->slug);
        $this->assertSame(['Jersey teknis', 'Medali finisher'], $event->highlights);
        $this->assertSame([
            ['time' => '05.00', 'activity' => 'Kumpul dan pemanasan'],
            ['time' => '05.30', 'activity' => 'Start bersama'],
        ], $event->rundown);
        $this->assertSame(['10K', '21K'], $event->categories);
        $this->assertSame(150000, $event->price);
        $this->assertSame(100, $event->quota);
        $this->assertTrue($event->registration_open);
        $this->assertTrue($event->featured);
        $this->assertSame(Event::STATUS_PUBLISHED, $event->status);

        $this->get(route('events.show', $event->slug))
            ->assertOk()
            ->assertSee('Gelombang Run 21K')
            ->assertSee('Medali finisher')
            ->assertSee('Start bersama');
    }

    public function test_slug_is_made_unique_when_title_already_exists(): void
    {
        Event::factory()->create([
            'title' => 'Gelombang Run 21K',
            'slug' => 'gelombang-run-21k',
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.event.store'), $this->payload())
            ->assertRedirect(route('admin.event.index'));

        $this->assertDatabaseHas('events', [
            'title' => 'Gelombang Run 21K',
            'slug' => 'gelombang-run-21k-2',
        ]);
    }

    public function test_admin_can_update_event_poster_and_remove_it_cleanly(): void
    {
        $uploadedPath = null;

        try {
            $file = $this->fakeImageUpload('poster.jpg');

            $this->actingAs($this->admin)
                ->post(route('admin.event.store'), $this->payload([
                    'title' => 'Event Dengan Poster',
                    'poster' => $file,
                ]))
                ->assertRedirect(route('admin.event.index'));

            $event = Event::query()->sole();

            $this->assertStringStartsWith('/uploads/poster/', $event->poster_url);
            $uploadedPath = public_path(ltrim($event->poster_url, '/'));
            $this->assertFileExists($uploadedPath);
            $this->assertGreaterThan(0, $event->poster_url ? 1 : 0);

            $this->actingAs($this->admin)
                ->put(route('admin.event.update', $event), $this->payload([
                    'title' => 'Event Poster Baru',
                    'remove_poster' => '1',
                    'featured' => '0',
                ]))
                ->assertRedirect(route('admin.event.index'));

            $event->refresh();

            $this->assertSame('Event Poster Baru', $event->title);
            $this->assertSame('event-poster-baru', $event->slug);
            $this->assertNull($event->poster_url);
            $this->assertFalse($event->featured);
            $this->assertFileExists($uploadedPath);

            $this->travel(FileCleanup::RETENTION_DAYS + 1)->days();
            $this->artisan('uploads:purge')->assertSuccessful();

            $this->assertFileDoesNotExist($uploadedPath);
        } finally {
            if ($uploadedPath && is_file($uploadedPath)) {
                unlink($uploadedPath);
            }
        }
    }

    public function test_removing_seeded_poster_does_not_delete_the_seed_asset(): void
    {
        $event = Event::factory()->create(['poster_url' => '/images/seed/g23.jpg']);

        $this->actingAs($this->admin)
            ->put(route('admin.event.update', $event), $this->payload([
                'title' => $event->title,
                'remove_poster' => '1',
            ]))
            ->assertRedirect(route('admin.event.index'));

        $this->assertNull($event->refresh()->poster_url);

        $this->travel(FileCleanup::RETENTION_DAYS + 1)->days();
        $this->artisan('uploads:purge')->assertSuccessful();

        $this->assertFileExists(public_path('images/seed/g23.jpg'));
    }

    public function test_event_validation_rejects_bad_dates_and_missing_fields(): void
    {
        $starts = now()->addDays(3)->setTime(5, 30);

        $this->actingAs($this->admin)
            ->from(route('admin.event.create'))
            ->post(route('admin.event.store'), [
                'title' => '',
                'category' => '',
                'excerpt' => '',
                'description' => '',
                'starts_at' => $starts->format('Y-m-d\TH:i'),
                'ends_at' => $starts->copy()->subHour()->format('Y-m-d\TH:i'),
                'location' => '',
                'city' => '',
                'distance_label' => '',
                'price' => -10,
                'quota' => 0,
                'status' => 'arsip',
            ])
            ->assertRedirect(route('admin.event.create'))
            ->assertSessionHasErrors([
                'title',
                'category',
                'excerpt',
                'description',
                'ends_at',
                'location',
                'city',
                'distance_label',
                'price',
                'quota',
                'status',
            ]);

        $this->assertDatabaseCount('events', 0);
    }

    public function test_deleting_event_removes_registrations_and_unlinks_gallery_photos(): void
    {
        $event = Event::factory()->create();
        $registration = Registration::factory()->for($event)->create();
        $photo = GalleryPhoto::factory()->create(['event_id' => $event->id]);

        $this->actingAs($this->admin)
            ->delete(route('admin.event.destroy', $event))
            ->assertRedirect(route('admin.event.index'));

        $this->assertModelMissing($event);
        $this->assertModelMissing($registration);
        $this->assertModelExists($photo);
        $this->assertNull($photo->refresh()->event_id);
    }
}
