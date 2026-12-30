<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\GalleryPhoto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminFormActionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_admin_edit_form_has_a_sticky_save_action_at_the_top(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();
        $event = Event::factory()->create();
        $photo = GalleryPhoto::factory()->create();

        $pages = [
            [route('admin.content.edit'), 'Simpan konten situs', 'Identitas dan logo'],
            [route('admin.copy.edit'), 'Simpan teks halaman', 'id="teks-'],
            [route('admin.event.create'), 'Simpan event', 'Informasi utama'],
            [route('admin.event.edit', $event), 'Simpan perubahan', 'Informasi utama'],
            [route('admin.members.create'), 'Simpan anggota', 'Data anggota'],
            [route('admin.members.edit', $member), 'Simpan perubahan', 'Data anggota'],
            [route('admin.gallery.index'), 'Unggah foto', 'Judul foto'],
            [route('admin.gallery.edit', $photo), 'Simpan perubahan', 'Judul foto'],
            [route('admin.account.edit'), 'Simpan perubahan akun', 'Nama lengkap'],
        ];

        foreach ($pages as [$url, $saveLabel, $firstFieldMarker]) {
            $this->actingAs($admin)
                ->get($url)
                ->assertOk()
                ->assertSeeInOrder(['form-actions--sticky', $saveLabel, $firstFieldMarker], false);
        }
    }

    public function test_admin_stylesheet_makes_form_actions_sticky(): void
    {
        $stylesheet = (string) file_get_contents(public_path('css/admin.css'));

        $this->assertStringContainsString('.form-actions--sticky {', $stylesheet);
        $this->assertStringContainsString('position: sticky;', $stylesheet);
    }
}
