<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use App\Support\FileCleanup;
use App\Support\GpxRoute;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GpxTest extends TestCase
{
    use RefreshDatabase;

    private const GPX_XML = '<?xml version="1.0" encoding="UTF-8"?><gpx version="1.1" creator="Gelombang Run"><trk><name>Rute 10K</name></trk></gpx>';

    private const BASE_URL = 'https://proyek.supabase.co';

    private const BUCKET = 'gelombang-run';

    private const JWT_KEY = 'eyJhbGciOiJIUzI1NiJ9.eyJyb2xlIjoic2VydmljZV9yb2xlIn0.tanda-tangan';

    private const NEW_SECRET_KEY = 'sb_secret_contoh-kunci-rahasia';

    private function gpxFile(string $name = 'rute-10k.gpx', ?string $contents = null): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $contents ?? self::GPX_XML);
    }

    /**
     * @return array<string, mixed>
     */
    private function eventPayload(array $overrides = []): array
    {
        $starts = now()->addDays(14)->setTime(5, 30);

        return array_merge([
            'title' => 'Gelombang Run 21K',
            'category' => 'Road Run',
            'excerpt' => 'Lari pagi jarak setengah maraton dari Gedung Sate.',
            'description' => "Paragraf pertama tentang rute.\n\nParagraf kedua tentang suasana.",
            'highlights_text' => "Jersey teknis\nMedali finisher",
            'rundown_text' => "05.00 | Kumpul dan pemanasan\n05.30 | Start bersama",
            'categories_text' => '10K, 21K',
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
            'featured' => '0',
        ], $overrides);
    }

    private function eventWithGpx(array $overrides = []): Event
    {
        return Event::factory()->create(array_merge([
            'gpx_disk' => 'local',
            'gpx_path' => 'gpx/rute-10k.gpx',
            'gpx_name' => 'rute-10k.gpx',
            'gpx_size' => strlen(self::GPX_XML),
        ], $overrides));
    }

    private function logout(): void
    {
        $this->app['auth']->forgetGuards();
    }

    private function purgeUploadsAfterRetention(): void
    {
        $this->travel(FileCleanup::RETENTION_DAYS + 1)->days();
        $this->artisan('uploads:purge')->assertSuccessful();
    }

    public function test_admin_can_upload_gpx_when_creating_an_event(): void
    {
        Storage::fake('local');
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.event.store'), $this->eventPayload([
                'gpx' => $this->gpxFile(),
            ]))
            ->assertRedirect(route('admin.event.index'))
            ->assertSessionHas('success');

        $event = Event::query()->sole();

        $this->assertSame('local', $event->gpx_disk);
        $this->assertStringStartsWith('gpx/', $event->gpx_path);
        $this->assertStringEndsWith('.gpx', $event->gpx_path);
        $this->assertSame('rute-10k.gpx', $event->gpx_name);
        $this->assertSame(strlen(self::GPX_XML), $event->gpx_size);
        $this->assertTrue($event->hasGpx());
        Storage::disk('local')->assertExists($event->gpx_path);
        $this->assertSame(self::GPX_XML, Storage::disk('local')->get($event->gpx_path));

        $this->actingAs($admin)->get(route('events.show', $event->slug))
            ->assertOk()
            ->assertSee('Rute GPX')
            ->assertSee('rute-10k.gpx')
            ->assertSee('Unduh rute GPX')
            ->assertSee(route('events.gpx', $event->slug), false);
    }

    public function test_admin_can_replace_remove_and_delete_event_gpx_files(): void
    {
        Storage::fake('local');
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.event.store'), $this->eventPayload([
            'title' => 'Event Rute Awal',
            'gpx' => $this->gpxFile('rute-awal.gpx', '<gpx>awal</gpx>'),
        ]))->assertRedirect(route('admin.event.index'));

        $event = Event::query()->sole();
        $firstPath = $event->gpx_path;
        Storage::disk('local')->assertExists($firstPath);

        $this->actingAs($admin)->put(route('admin.event.update', $event), $this->eventPayload([
            'title' => 'Event Rute Awal',
            'categories_text' => '10K, 21K',
            'gpx' => $this->gpxFile('rute-baru.gpx', '<gpx>baru</gpx>'),
        ]))->assertRedirect(route('admin.event.index'));

        $event->refresh();
        $secondPath = $event->gpx_path;

        $this->assertNotSame($firstPath, $secondPath);
        $this->assertSame('rute-baru.gpx', $event->gpx_name);
        $this->assertSame(strlen('<gpx>baru</gpx>'), $event->gpx_size);
        Storage::disk('local')->assertExists($firstPath);
        Storage::disk('local')->assertExists($secondPath);

        $this->purgeUploadsAfterRetention();

        Storage::disk('local')->assertMissing($firstPath);
        Storage::disk('local')->assertExists($secondPath);

        $this->actingAs($admin)->put(route('admin.event.update', $event), $this->eventPayload([
            'title' => 'Event Rute Awal',
            'categories_text' => '10K, 21K',
            'remove_gpx' => '1',
        ]))->assertRedirect(route('admin.event.index'));

        $event->refresh();

        $this->assertNull($event->gpx_disk);
        $this->assertNull($event->gpx_path);
        $this->assertNull($event->gpx_name);
        $this->assertNull($event->gpx_size);
        $this->assertFalse($event->hasGpx());
        Storage::disk('local')->assertExists($secondPath);

        $this->purgeUploadsAfterRetention();

        Storage::disk('local')->assertMissing($secondPath);

        $this->actingAs($admin)->put(route('admin.event.update', $event), $this->eventPayload([
            'title' => 'Event Rute Awal',
            'categories_text' => '10K, 21K',
            'gpx' => $this->gpxFile('rute-hapus.gpx', '<gpx>hapus</gpx>'),
        ]))->assertRedirect(route('admin.event.index'));

        $event->refresh();
        $thirdPath = $event->gpx_path;
        Storage::disk('local')->assertExists($thirdPath);

        $this->actingAs($admin)->delete(route('admin.event.destroy', $event))
            ->assertRedirect(route('admin.event.index'));

        $this->assertModelMissing($event);
        Storage::disk('local')->assertExists($thirdPath);

        $this->purgeUploadsAfterRetention();

        Storage::disk('local')->assertMissing($thirdPath);
    }

    public function test_gpx_upload_validation_rejects_invalid_files(): void
    {
        Storage::fake('local');
        $admin = User::factory()->admin()->create();

        $cases = [
            $this->gpxFile('rute.txt', self::GPX_XML),
            $this->gpxFile('rute-gpx', self::GPX_XML),
            $this->gpxFile('rute.gpx', 'bukan berkas rute'),
            UploadedFile::fake()->create('rute-besar.gpx', 6000, 'application/gpx+xml'),
        ];

        foreach ($cases as $file) {
            $this->actingAs($admin)
                ->from(route('admin.event.create'))
                ->post(route('admin.event.store'), $this->eventPayload(['gpx' => $file]))
                ->assertRedirect(route('admin.event.create'))
                ->assertSessionHasErrors('gpx');
        }

        $this->assertDatabaseCount('events', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_gpx_download_access_rules(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('gpx/rute-10k.gpx', self::GPX_XML);

        $event = $this->eventWithGpx(['slug' => 'gelombang-run-10k']);
        $otherEvent = $this->eventWithGpx(['slug' => 'event-lain', 'gpx_path' => 'gpx/lain.gpx']);
        $noGpx = Event::factory()->create(['slug' => 'tanpa-gpx']);
        $draft = Event::factory()->draft()->create([
            'slug' => 'event-draf',
            'gpx_disk' => 'local',
            'gpx_path' => 'gpx/rute-10k.gpx',
            'gpx_name' => 'rute-10k.gpx',
        ]);
        $missing = $this->eventWithGpx(['slug' => 'berkas-hilang', 'gpx_path' => 'gpx/hilang.gpx']);

        $admin = User::factory()->admin()->create();
        $activeMember = User::factory()->create();
        $pendingMember = User::factory()->create();
        $cancelledMember = User::factory()->create();
        $stranger = User::factory()->create();

        Registration::factory()->for($event)->confirmed()->create([
            'user_id' => $activeMember->id,
            'code' => 'GR-AKT234',
        ]);
        Registration::factory()->for($event)->create([
            'user_id' => $pendingMember->id,
            'code' => 'GR-PND234',
        ]);
        $cancelled = Registration::factory()->for($event)->cancelled()->create([
            'user_id' => $cancelledMember->id,
            'code' => 'GR-BTL234',
        ]);
        Registration::factory()->for($event)->confirmed()->create([
            'user_id' => null,
            'code' => 'GR-KODE23',
        ]);
        $otherRegistration = Registration::factory()->for($otherEvent)->confirmed()->create([
            'user_id' => $stranger->id,
            'code' => 'GR-OTHR23',
        ]);

        $url = route('events.gpx', $event->slug);

        $this->actingAs($admin)->get($url)
            ->assertOk()
            ->assertDownload('rute-10k.gpx')
            ->assertHeader('content-type', 'application/gpx+xml');

        $this->logout();

        $this->get($url)->assertForbidden();
        $this->get($url.'?tiket=GR-SALAH')->assertForbidden();

        $this->get(route('events.gpx', ['slug' => $event->slug, 'tiket' => 'gr-kode23']))
            ->assertOk()
            ->assertDownload('rute-10k.gpx');

        $this->get(route('events.gpx', ['slug' => $event->slug, 'tiket' => $cancelled->code]))
            ->assertForbidden();

        $this->get(route('events.gpx', ['slug' => $event->slug, 'tiket' => $otherRegistration->code]))
            ->assertForbidden();

        $this->actingAs($activeMember)->get($url)->assertOk()->assertDownload('rute-10k.gpx');
        $this->actingAs($pendingMember)->get($url)->assertOk()->assertDownload('rute-10k.gpx');

        $this->actingAs($cancelledMember)->get($url)->assertForbidden();
        $this->actingAs($stranger)->get($url)->assertForbidden();

        $this->actingAs($admin)->get(route('events.gpx', $noGpx->slug))->assertNotFound();
        $this->actingAs($admin)->get(route('events.gpx', $draft->slug))->assertNotFound();
        $this->actingAs($admin)->get(route('events.gpx', $missing->slug))->assertNotFound();
        $this->actingAs($admin)->get('/event/tidak-ada/gpx')->assertNotFound();
    }

    public function test_gpx_is_uploaded_downloaded_and_deleted_on_supabase(): void
    {
        config([
            'uploads.driver' => 'supabase',
            'uploads.supabase.url' => self::BASE_URL,
            'uploads.supabase.service_role_key' => self::JWT_KEY,
            'uploads.supabase.bucket' => self::BUCKET,
        ]);

        Http::preventStrayRequests();
        Http::fake(function (Request $request) {
            if ($request->method() === 'GET') {
                return Http::response(self::GPX_XML, 200, ['Content-Type' => 'application/gpx+xml']);
            }

            return Http::response([], 200);
        });

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.event.store'), $this->eventPayload([
                'gpx' => $this->gpxFile(),
            ]))
            ->assertRedirect(route('admin.event.index'))
            ->assertSessionHas('success');

        $event = Event::query()->sole();
        $oldPath = $event->gpx_path;

        $this->assertSame('supabase', $event->gpx_disk);
        $this->assertStringStartsWith('gpx/', $oldPath);
        $this->assertSame('rute-10k.gpx', $event->gpx_name);
        $this->assertSame(strlen(self::GPX_XML), $event->gpx_size);

        Http::assertSent(function (Request $request) use ($oldPath): bool {
            return $request->method() === 'POST'
                && $request->url() === self::BASE_URL.'/storage/v1/object/'.self::BUCKET.'/'.$oldPath
                && $request->hasHeader('apikey', self::JWT_KEY)
                && $request->hasHeader('Authorization', 'Bearer '.self::JWT_KEY)
                && $request->hasHeader('x-upsert', 'false')
                && $request->hasHeader('Content-Type', 'application/gpx+xml')
                && str_contains($request->body(), '<gpx');
        });

        $this->actingAs($admin)->get(route('events.gpx', $event->slug))
            ->assertOk()
            ->assertDownload('rute-10k.gpx')
            ->assertHeader('content-type', 'application/gpx+xml')
            ->assertSee('Rute 10K');

        $this->actingAs($admin)->put(route('admin.event.update', $event), $this->eventPayload([
            'title' => 'Gelombang Run 21K',
            'categories_text' => '10K, 21K',
            'gpx' => $this->gpxFile('rute-baru.gpx', '<gpx><trk><name>Rute Baru</name></trk></gpx>'),
        ]))->assertRedirect(route('admin.event.index'));

        $event->refresh();
        $newPath = $event->gpx_path;

        $this->assertNotSame($oldPath, $newPath);
        $this->assertSame('rute-baru.gpx', $event->gpx_name);

        $this->purgeUploadsAfterRetention();

        Http::assertSent(fn (Request $request): bool => $request->method() === 'DELETE'
            && $request->url() === self::BASE_URL.'/storage/v1/object/'.self::BUCKET.'/'.$oldPath
            && $request->hasHeader('apikey', self::JWT_KEY)
            && $request->hasHeader('Authorization', 'Bearer '.self::JWT_KEY));

        $this->actingAs($admin)->put(route('admin.event.update', $event), $this->eventPayload([
            'title' => 'Gelombang Run 21K',
            'categories_text' => '10K, 21K',
            'remove_gpx' => '1',
        ]))->assertRedirect(route('admin.event.index'));

        $event->refresh();

        $this->assertNull($event->gpx_path);
        $this->assertFalse($event->hasGpx());

        $this->purgeUploadsAfterRetention();

        Http::assertSent(fn (Request $request): bool => $request->method() === 'DELETE'
            && $request->url() === self::BASE_URL.'/storage/v1/object/'.self::BUCKET.'/'.$newPath);
    }

    public function test_supabase_gpx_download_returns_not_found_when_object_is_missing(): void
    {
        config([
            'uploads.driver' => 'supabase',
            'uploads.supabase.url' => self::BASE_URL,
            'uploads.supabase.service_role_key' => self::JWT_KEY,
            'uploads.supabase.bucket' => self::BUCKET,
        ]);

        Http::preventStrayRequests();
        Http::fake([
            self::BASE_URL.'/storage/v1/object/'.self::BUCKET.'/*' => Http::response(['message' => 'Not found'], 404),
        ]);

        $event = $this->eventWithGpx([
            'gpx_disk' => 'supabase',
            'gpx_path' => 'gpx/hilang.gpx',
        ]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('events.gpx', $event->slug))->assertNotFound();
    }

    public function test_supabase_gpx_upload_with_secret_key_sends_only_apikey_header(): void
    {
        config([
            'uploads.driver' => 'supabase',
            'uploads.supabase.url' => self::BASE_URL,
            'uploads.supabase.service_role_key' => self::NEW_SECRET_KEY,
            'uploads.supabase.bucket' => self::BUCKET,
        ]);

        Http::preventStrayRequests();
        Http::fake([
            self::BASE_URL.'/storage/v1/object/'.self::BUCKET.'/*' => Http::response([], 200),
        ]);

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.event.store'), $this->eventPayload([
                'gpx' => $this->gpxFile(),
            ]))
            ->assertRedirect(route('admin.event.index'));

        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
            && $request->hasHeader('apikey', self::NEW_SECRET_KEY)
            && ! $request->hasHeader('Authorization'));
    }

    public function test_gpx_route_preview_is_public_while_download_stays_gated(): void
    {
        Storage::fake('local');
        $admin = User::factory()->admin()->create();
        $gpx = '<?xml version="1.0" encoding="UTF-8"?><gpx xmlns="http://www.topografix.com/GPX/1/1" version="1.1" creator="Gelombang Run"><trk><name>Rute Latihan</name><trkseg><trkpt lat="-6.9000" lon="107.6000"><ele>700</ele></trkpt><trkpt lat="-6.9050" lon="107.6050"><ele>720</ele></trkpt><trkpt lat="-6.9100" lon="107.6100"><ele>710</ele></trkpt></trkseg></trk></gpx>';

        $this->actingAs($admin)
            ->post(route('admin.event.store'), $this->eventPayload([
                'gpx' => $this->gpxFile('rute-latihan.gpx', $gpx),
            ]))
            ->assertRedirect(route('admin.event.index'));

        $event = Event::query()->sole();
        $preview = $event->gpx_preview;

        $this->assertIsArray($preview);
        $this->assertSame(3, $preview['point_count']);
        $this->assertSame(20, $preview['elevation_gain_m']);
        $this->assertGreaterThan(1.0, $preview['distance_km']);
        $this->assertLessThan(2.0, $preview['distance_km']);
        $this->assertCount(3, $preview['points']);

        foreach ($preview['points'] as $point) {
            $this->assertCount(2, $point);
            $this->assertGreaterThanOrEqual(0.0, $point[0]);
            $this->assertLessThanOrEqual(320.0, $point[0]);
            $this->assertGreaterThanOrEqual(0.0, $point[1]);
            $this->assertLessThanOrEqual(180.0, $point[1]);
        }

        $this->logout();

        $this->get(route('events.show', $event->slug))
            ->assertOk()
            ->assertSee('Rute GPX')
            ->assertSee('Pratinjau rute GPX', false)
            ->assertSee('<polyline points="', false)
            ->assertSee('Jarak <strong>', false)
            ->assertSee('Naik elevasi <strong>20 m</strong>', false)
            ->assertSee('<strong>3</strong> titik rute', false)
            ->assertSee('Masuk panel anggota')
            ->assertDontSee(route('events.gpx', $event->slug), false);

        $this->get(route('events.gpx', $event->slug))->assertForbidden();

        $this->actingAs($admin)->put(route('admin.event.update', $event), $this->eventPayload([
            'title' => 'Gelombang Run 21K',
            'categories_text' => '10K, 21K',
            'remove_gpx' => '1',
        ]))->assertRedirect(route('admin.event.index'));

        $event->refresh();

        $this->assertNull($event->gpx_preview);
        $this->assertFalse($event->hasGpx());

        $this->logout();

        $this->get(route('events.show', $event->slug))
            ->assertOk()
            ->assertDontSee('Pratinjau rute GPX')
            ->assertDontSee('Rute GPX');
    }

    public function test_gpx_route_analysis_samples_large_routes_and_ignores_malformed_files(): void
    {
        $trackPoints = '';

        for ($index = 0; $index <= 399; $index++) {
            $lat = -6.9 + ($index * 0.0001);
            $lon = 107.6 + ($index * 0.00015);
            $trackPoints .= '<trkpt lat="'.$lat.'" lon="'.$lon.'"><ele>'.(700 + ($index % 10)).'</ele></trkpt>';
        }

        $analysis = GpxRoute::analyze('<?xml version="1.0"?><gpx><trk><trkseg>'.$trackPoints.'</trkseg></trk></gpx>');

        $this->assertNotNull($analysis);
        $this->assertSame(400, $analysis['point_count']);
        $this->assertCount(160, $analysis['points']);
        $this->assertIsInt($analysis['elevation_gain_m']);
        $this->assertGreaterThan(0, $analysis['elevation_gain_m']);

        foreach ($analysis['points'] as $point) {
            $this->assertGreaterThanOrEqual(0.0, $point[0]);
            $this->assertLessThanOrEqual(320.0, $point[0]);
            $this->assertGreaterThanOrEqual(0.0, $point[1]);
            $this->assertLessThanOrEqual(180.0, $point[1]);
        }

        $this->assertNull(GpxRoute::analyze('bukan xml gpx'));
        $this->assertNull(GpxRoute::analyze('<gpx><trk><trkseg><trkpt lat="-6.9" lon="107.6"/></trkseg></trk></gpx>'));
        $this->assertNull(GpxRoute::analyze('<gpx><trk><trkseg><trkpt lat="95" lon="107.6"/><trkpt lat="-6.9" lon="107.7"/></trkseg></trk></gpx>'));

        $noElevation = GpxRoute::analyze('<gpx><rte><rtept lat="-6.9" lon="107.6"/><rtept lat="-6.91" lon="107.61"/></rte></gpx>');

        $this->assertNotNull($noElevation);
        $this->assertNull($noElevation['elevation_gain_m']);
        $this->assertSame(2, $noElevation['point_count']);
    }
}
