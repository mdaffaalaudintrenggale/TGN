<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use App\Support\PublicCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class RegressionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ThrottleRequests::class);
    }

    /**
     * @return array<string, mixed>
     */
    private function registrationPayload(array $overrides = []): array
    {
        return array_merge([
            'full_name' => 'Raka Pratama',
            'email' => 'raka.pratama@example.com',
            'phone' => '081298765432',
            'gender' => 'Laki-laki',
            'birth_date' => '1995-05-12',
            'emergency_name' => 'Sari Pratama',
            'emergency_phone' => '081311112222',
            'jersey_size' => 'L',
            'category' => '10K',
            'notes' => 'Tidak ada catatan kesehatan.',
            'terms' => '1',
        ], $overrides);
    }

    private function openEvent(array $overrides = []): Event
    {
        return Event::factory()->create(array_merge([
            'slug' => 'gelombang-run-10k',
            'categories' => ['5K', '10K'],
            'quota' => 20,
            'price' => 75000,
            'registration_open' => true,
            'status' => Event::STATUS_PUBLISHED,
            'starts_at' => now()->addDays(10),
        ], $overrides));
    }

    public function test_registration_form_birth_date_max_matches_server_validation(): void
    {
        $event = $this->openEvent();

        $this->get(route('registrations.create', $event->slug))
            ->assertOk()
            ->assertSee('name="birth_date"', false)
            ->assertSee('max="'.now()->subDay()->format('Y-m-d').'"', false)
            ->assertDontSee('max="'.now()->format('Y-m-d').'"', false);
    }

    public function test_auth_pages_use_the_same_stylesheet_version_as_public_pages(): void
    {
        $publicHome = (string) $this->get(route('home'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('#/css/public\.css\?v=\d+#', $publicHome);
        preg_match('#/css/public\.css\?v=\d+#', $publicHome, $matches);
        $stylesheetUrl = $matches[0];

        foreach ([
            route('login'),
            route('member.login'),
            route('member.register'),
        ] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee($stylesheetUrl, false);
        }
    }

    public function test_ticket_code_lookup_ignores_surrounding_whitespace_and_case(): void
    {
        $registration = Registration::factory()->create(['code' => 'GR-ABC234']);

        $this->get('/tiket/'.rawurlencode('  gr-abc234  '))
            ->assertOk()
            ->assertSee('GR-ABC234')
            ->assertSee($registration->full_name);
    }

    public function test_ticket_page_never_exposes_private_contact_details(): void
    {
        $registration = Registration::factory()->create([
            'code' => 'GR-PRIV23',
            'email' => 'rahasia@example.com',
            'phone' => '081299998888',
            'emergency_name' => 'Kontak Darurat',
            'emergency_phone' => '081377776666',
        ]);

        $this->get(route('registrations.ticket', $registration->code))
            ->assertOk()
            ->assertSee('GR-PRIV23')
            ->assertDontSee('rahasia@example.com')
            ->assertDontSee('081299998888')
            ->assertDontSee('Kontak Darurat')
            ->assertDontSee('081377776666');
    }

    public function test_validation_errors_keep_previously_entered_registration_values(): void
    {
        $event = $this->openEvent();

        $this->from(route('registrations.create', $event->slug))
            ->post(route('registrations.store', $event->slug), $this->registrationPayload([
                'full_name' => 'Nama Sudah Diisi',
                'email' => 'bukan-email',
            ]))
            ->assertRedirect(route('registrations.create', $event->slug))
            ->assertSessionHasErrors('email')
            ->assertSessionHasInput('full_name', 'Nama Sudah Diisi');

        $this->get(route('registrations.create', $event->slug))
            ->assertOk()
            ->assertSee('value="Nama Sudah Diisi"', false);
    }

    public function test_registration_links_logged_in_member_and_case_insensitive_email_blocks_duplicate(): void
    {
        $member = User::factory()->create(['email' => 'raka@example.com']);
        $event = $this->openEvent();

        $this->actingAs($member)
            ->post(route('registrations.store', $event->slug), $this->registrationPayload([
                'email' => '  RAKA@example.com ',
            ]))
            ->assertRedirect();

        $registration = Registration::query()->sole();

        $this->assertSame($member->id, $registration->user_id);
        $this->assertSame('raka@example.com', $registration->email);

        $this->actingAs($member)
            ->from(route('registrations.create', $event->slug))
            ->post(route('registrations.store', $event->slug), $this->registrationPayload([
                'email' => 'Raka@Example.com',
            ]))
            ->assertRedirect(route('registrations.create', $event->slug))
            ->assertSessionHasErrors('email');

        $this->assertDatabaseCount('registrations', 1);
    }

    public function test_gpx_route_download_requires_active_registration_or_admin(): void
    {
        $event = $this->openEvent([
            'gpx_disk' => 'local',
            'gpx_path' => 'gpx/rute-10k.gpx',
            'gpx_name' => 'rute-10k.gpx',
            'gpx_size' => 2048,
        ]);

        $active = Registration::factory()->for($event)->confirmed()->create(['code' => 'GR-ACTV23']);
        $cancelled = Registration::factory()->for($event)->cancelled()->create(['code' => 'GR-CANC23']);

        $this->get(route('events.gpx', $event->slug))->assertForbidden();
        $this->get(route('events.gpx', ['slug' => $event->slug, 'tiket' => $cancelled->code]))->assertForbidden();
        $this->get(route('events.gpx', ['slug' => $event->slug, 'tiket' => $active->code]))->assertNotFound();

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)
            ->get(route('events.gpx', $event->slug))
            ->assertNotFound();
    }

    public function test_registration_updates_invalidate_public_event_and_stats_cache(): void
    {
        $event = $this->openEvent(['quota' => 5]);

        $this->get(route('events.index'))->assertOk();
        $this->assertTrue(Cache::store(PublicCache::STORE)->has(PublicCache::KEY_EVENTS));

        $this->post(route('registrations.store', $event->slug), $this->registrationPayload())
            ->assertRedirect();

        $this->assertFalse(Cache::store(PublicCache::STORE)->has(PublicCache::KEY_EVENTS));
    }

    public function test_admin_registration_csv_export_neutralizes_spreadsheet_formulas(): void
    {
        $admin = User::factory()->admin()->create();
        $event = Event::factory()->create(['title' => 'Event Regresi']);
        Registration::factory()->for($event)->create([
            'full_name' => '=cmd|\' /C calc\'!A0',
            'email' => '+formula@example.com',
            'notes' => '@SUM(1+1)',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.registrations.export'));

        $response->assertOk();
        $content = $response->streamedContent();

        $this->assertStringContainsString("'=cmd", $content);
        $this->assertStringContainsString("'+formula@example.com", $content);
        $this->assertStringContainsString("'@SUM(1+1)", $content);
    }
}
