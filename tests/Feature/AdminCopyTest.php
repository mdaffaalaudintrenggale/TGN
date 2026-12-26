<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use App\Support\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCopyTest extends TestCase
{
    use RefreshDatabase;

    public function test_copy_editor_renders_all_page_copy_groups_with_defaults(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.copy.edit'))
            ->assertOk()
            ->assertSee('Teks halaman')
            ->assertSee('Navigasi, tombol & footer')
            ->assertSee('Beranda')
            ->assertSee('Halaman masuk & 404')
            ->assertSee('Panel anggota')
            ->assertSee('Rute ini tidak ada di peta kami.')
            ->assertSee('name="copy[global][nav_home]"', false)
            ->assertSee('name="copy[home][hero_cta_primary]"', false)
            ->assertSee('name="copy[member][greeting]"', false);
    }

    public function test_admin_can_update_copy_and_public_pages_follow_the_new_text(): void
    {
        $admin = User::factory()->admin()->create();
        SiteSettings::save([
            'brand' => [
                'site_name' => 'Gelombang Uji',
                'logo_url' => '/uploads/logo/uji.png',
            ],
        ]);

        $this->actingAs($admin)
            ->put(route('admin.copy.update'), [
                'copy' => [
                    'global' => [
                        'nav_home' => 'Awal',
                        'footer_rights' => 'Hak cipta uji.',
                    ],
                    'home' => [
                        'hero_cta_primary' => 'Daftar sekarang juga',
                    ],
                    'events' => [
                        'head_title' => 'Pilih lari uji.',
                    ],
                    'event_detail' => [
                        'fact_date' => 'Tanggal uji',
                        'about_title' => 'Tentang uji',
                    ],
                    'about' => [
                        'principles_title' => 'Prinsip uji',
                    ],
                    'gallery' => [
                        'head_title' => 'Galeri uji',
                    ],
                    'registration' => [
                        'form_title' => 'Formulir uji',
                        'submit' => 'Kirim uji',
                        'ticket_copy' => 'Salin uji',
                    ],
                    'auth' => [
                        'admin_title' => 'Masuk uji',
                        'not_found_meta_title' => 'Tidak ada uji',
                        'not_found_title' => 'Hilang uji',
                    ],
                    'member' => [
                        'greeting' => 'Hai, :name',
                        'dashboard_meta_title' => 'Anggota uji',
                    ],
                ],
            ])
            ->assertRedirect(route('admin.copy.edit'))
            ->assertSessionHas('success');

        $saved = SiteSettings::all();
        $this->assertSame('Awal', $saved['copy']['global']['nav_home']);
        $this->assertSame('Gelombang Uji', $saved['brand']['site_name']);
        $this->assertSame('/uploads/logo/uji.png', $saved['brand']['logo_url']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Awal')
            ->assertSee('Daftar sekarang juga')
            ->assertSee('Hak cipta uji.')
            ->assertSee('/uploads/logo/uji.png', false);

        $event = Event::factory()->create(['title' => 'Lari Uji 10K']);
        $registration = Registration::factory()->for($event)->confirmed()->create(['code' => 'GR-UJI123']);
        $member = User::factory()->create(['name' => 'Raka Uji']);

        $this->get(route('events.index'))
            ->assertOk()
            ->assertSee('Pilih lari uji.');

        $this->get(route('events.show', $event->slug))
            ->assertOk()
            ->assertSee('Tanggal uji')
            ->assertSee('Tentang uji');

        $this->get(route('about'))
            ->assertOk()
            ->assertSee('Prinsip uji');

        $this->get(route('gallery.index'))
            ->assertOk()
            ->assertSee('Galeri uji');

        $this->get(route('registrations.create', $event->slug))
            ->assertOk()
            ->assertSee('Formulir uji')
            ->assertSee('Kirim uji');

        $this->get(route('registrations.ticket', $registration->code))
            ->assertOk()
            ->assertSee('Salin uji');

        $this->post(route('logout'))->assertRedirect(route('home'));

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Masuk uji');

        $this->actingAs($member)
            ->get(route('member.dashboard'))
            ->assertOk()
            ->assertSee('Hai, Raka Uji');

        $this->get('/rute-tidak-ada')
            ->assertNotFound()
            ->assertSee('Hilang uji')
            ->assertSee('<title>Tidak ada uji | Gelombang Uji</title>', false);
    }

    public function test_copy_fields_are_validated_against_their_maximum_length(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->from(route('admin.copy.edit'))
            ->put(route('admin.copy.update'), [
                'copy' => [
                    'global' => [
                        'nav_home' => str_repeat('a', 41),
                    ],
                ],
            ])
            ->assertRedirect(route('admin.copy.edit'))
            ->assertSessionHasErrors('copy.global.nav_home');

        $this->assertSame('Beranda', SiteSettings::all()['copy']['global']['nav_home']);
    }

    public function test_copy_editor_is_restricted_to_admins(): void
    {
        $this->get(route('admin.copy.edit'))->assertRedirect(route('login'));
        $this->put(route('admin.copy.update'), [])->assertRedirect(route('login'));

        $member = User::factory()->create();

        $this->actingAs($member)->get(route('admin.copy.edit'))->assertForbidden();
        $this->actingAs($member)->put(route('admin.copy.update'), [])->assertForbidden();
    }

    public function test_brand_logo_is_shown_in_header_mobile_menu_footer_auth_and_admin_sidebar(): void
    {
        $admin = User::factory()->admin()->create();
        SiteSettings::save([
            'brand' => [
                'site_name' => 'Gelombang Logo',
                'logo_url' => '/uploads/logo/logo-uji.png',
            ],
        ]);

        $home = $this->get(route('home'))->assertOk();
        $this->assertStringContainsString('src="/uploads/logo/logo-uji.png"', $home->getContent());
        $this->assertSame(3, substr_count($home->getContent(), '/uploads/logo/logo-uji.png'));
        $home->assertSee('data-theme-to-light="Ganti ke mode cerah"', false)
            ->assertSee('data-theme-mode-light="Mode cerah"', false);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('/uploads/logo/logo-uji.png', false);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('/uploads/logo/logo-uji.png', false);
    }
}
