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

    public function test_every_admin_edit_form_has_save_button_in_header_and_no_sticky_duplicate(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();
        $event = Event::factory()->create();
        $photo = GalleryPhoto::factory()->create();

        $pages = [
            [route('admin.content.edit'), 'contentForm', 'Simpan konten situs', 'Identitas dan logo'],
            [route('admin.copy.edit'), 'copyForm', 'Simpan teks halaman', 'id="teks-'],
            [route('admin.event.create'), 'eventForm', 'Simpan event', 'Informasi utama'],
            [route('admin.event.edit', $event), 'eventForm', 'Simpan perubahan', 'Informasi utama'],
            [route('admin.members.create'), 'memberForm', 'Simpan anggota', 'Data anggota'],
            [route('admin.members.edit', $member), 'memberForm', 'Simpan perubahan', 'Data anggota'],
            [route('admin.gallery.index'), 'galleryUploadForm', 'Unggah foto', 'Judul foto'],
            [route('admin.gallery.edit', $photo), 'galleryEditForm', 'Simpan perubahan', 'Judul foto'],
            [route('admin.account.edit'), 'accountForm', 'Simpan perubahan akun', 'Nama lengkap'],
            [route('admin.payments.edit'), 'paymentForm', 'Simpan pengaturan pembayaran', 'QRIS'],
        ];

        foreach ($pages as [$url, $formId, $saveLabel, $firstFieldMarker]) {
            $response = $this->actingAs($admin)->get($url);

            $response->assertOk()
                ->assertSee('admin-topbar__save', false)
                ->assertSee('form="'.$formId.'"', false)
                ->assertSee($saveLabel)
                ->assertSeeInOrder(['admin-topbar__save', $saveLabel, $firstFieldMarker], false)
                ->assertDontSee('form-actions--sticky', false);
        }
    }

    public function test_admin_stylesheet_has_clean_scrollbars_sticky_header_and_hover_borders(): void
    {
        $stylesheet = (string) file_get_contents(public_path('css/admin.css'));

        $this->assertStringContainsString('.admin-topbar {', $stylesheet);
        $this->assertStringContainsString('position: sticky;', $stylesheet);
        $this->assertStringContainsString('.admin-topbar__save {', $stylesheet);
        $this->assertStringContainsString('scrollbar-width: none !important;', $stylesheet);
        $this->assertStringContainsString('::-webkit-scrollbar', $stylesheet);
        $this->assertStringContainsString('border-color: transparent;', $stylesheet);
        $this->assertStringContainsString('.admin-photo:hover', $stylesheet);
        $this->assertStringContainsString('.admin-preview img:hover', $stylesheet);
        $this->assertStringContainsString('.field input', $stylesheet);
    }
}
