<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\GalleryPhoto;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_endpoint_returns_ok(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_public_pages_render_successfully_with_seed_like_content(): void
    {
        $event = Event::factory()->create([
            'title' => 'Gelombang Run 10K',
            'slug' => 'gelombang-run-10k',
            'categories' => ['5K', '10K'],
        ]);
        $photo = GalleryPhoto::factory()->create([
            'title' => 'Pemanasan bersama di taman',
            'album' => 'Latihan Rutin',
        ]);
        $registration = Registration::factory()->for($event)->create(['code' => 'GR-SMOKE2']);

        $this->get(route('home'))->assertOk()->assertSee($event->title);
        $this->get(route('events.index'))->assertOk()->assertSee($event->title);
        $this->get(route('events.show', $event->slug))->assertOk()->assertSee($event->title);
        $this->get(route('registrations.create', $event->slug))->assertOk()->assertSee('Formulir pendaftaran');
        $this->get(route('registrations.ticket', $registration->code))->assertOk()->assertSee('GR-SMOKE2');
        $this->get(route('gallery.index'))->assertOk()->assertSee($photo->title);
        $this->get(route('about'))->assertOk()->assertSee('Bukan soal siapa paling cepat.');
    }

    public function test_auth_pages_render_successfully(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('Masuk pengelola');
        $this->get(route('member.login'))->assertOk()->assertSee('Masuk panel anggota');
        $this->get(route('member.register'))->assertOk()->assertSee('Buat akun anggota');
    }

    public function test_custom_not_found_page_renders(): void
    {
        $this->get('/alamat-yang-tidak-ada')
            ->assertNotFound()
            ->assertSee('Rute ini tidak ada di peta kami.');
    }

    public function test_required_public_assets_exist(): void
    {
        $assets = [
            'css/public.css',
            'css/site.css',
            'css/admin.css',
            'js/site.js',
            'js/topography.js',
            'fonts/fonts.css',
            'fonts/manrope-500-latin-7.woff2',
            'favicon.svg',
            'images/seed/hero.jpg',
        ];

        foreach ($assets as $asset) {
            $this->assertFileExists(public_path($asset), 'Aset publik hilang: '.$asset);
            $this->assertGreaterThan(0, filesize(public_path($asset)), 'Aset publik kosong: '.$asset);
        }
    }

    public function test_forms_include_csrf_token_and_expected_actions(): void
    {
        $event = Event::factory()->create([
            'slug' => 'gelombang-run-10k',
            'categories' => ['5K', '10K'],
            'registration_open' => true,
            'status' => Event::STATUS_PUBLISHED,
            'starts_at' => now()->addDays(10),
        ]);

        $this->get(route('registrations.create', $event->slug))
            ->assertOk()
            ->assertSee('action="'.route('registrations.store', $event->slug).'"', false)
            ->assertSee('name="_token"', false);

        $this->get(route('member.register'))
            ->assertOk()
            ->assertSee('action="'.route('member.register.store').'"', false)
            ->assertSee('name="_token"', false);

        $this->get(route('member.login'))
            ->assertOk()
            ->assertSee('action="'.route('member.login.store').'"', false)
            ->assertSee('name="_token"', false);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('action="'.route('login.store').'"', false)
            ->assertSee('name="_token"', false);
    }

    public function test_guest_access_to_protected_pages_redirects_to_login(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('member.dashboard'))->assertRedirect(route('member.login'));
        $this->get(route('member.profile.edit'))->assertRedirect(route('member.login'));
    }

    public function test_member_pages_render_successfully(): void
    {
        $member = User::factory()->create(['name' => 'Raka Pratama']);
        $event = Event::factory()->create(['title' => 'Long Run Pagi']);
        Registration::factory()->for($event)->confirmed()->create([
            'user_id' => $member->id,
            'full_name' => 'Raka Pratama',
            'code' => 'GR-SMOKE3',
        ]);

        $this->actingAs($member)
            ->get(route('member.dashboard'))
            ->assertOk()
            ->assertSee('Halo, Raka Pratama')
            ->assertSee('Long Run Pagi');

        $this->actingAs($member)
            ->get(route('member.profile.edit'))
            ->assertOk()
            ->assertSee('Profil & kata sandi');
    }

    public function test_admin_pages_render_successfully(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();
        $event = Event::factory()->create();
        $photo = GalleryPhoto::factory()->create();

        $pages = [
            route('admin.dashboard'),
            route('admin.event.index'),
            route('admin.event.create'),
            route('admin.event.edit', $event),
            route('admin.registrations.index'),
            route('admin.members.index'),
            route('admin.members.create'),
            route('admin.members.edit', $member),
            route('admin.gallery.index'),
            route('admin.gallery.edit', $photo),
            route('admin.content.edit'),
            route('admin.copy.edit'),
            route('admin.account.edit'),
        ];

        foreach ($pages as $url) {
            $response = $this->actingAs($admin)->get($url);

            $response->assertOk();
            $this->assertStringContainsString('<!DOCTYPE html>', (string) $response->getContent());
        }
    }
}
