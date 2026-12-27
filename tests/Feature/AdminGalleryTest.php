<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\GalleryPhoto;
use App\Models\User;
use App\Support\FileCleanup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AdminGalleryTest extends TestCase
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

    private function seedUpload(string $originalName = 'foto.jpg'): UploadedFile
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
        return array_merge([
            'title' => 'Briefing rute sebelum start',
            'caption' => 'Pemandu menjelaskan jalur dan pos air.',
            'album' => 'Latihan Rutin',
            'photographer' => 'Tim Dokumentasi',
            'credit_url' => 'https://example.com/sumber-foto',
            'license' => 'CC BY-SA 4.0',
            'featured' => '1',
            'sort_order' => 7,
        ], $overrides);
    }

    public function test_gallery_admin_page_lists_and_filters_photos(): void
    {
        $trail = GalleryPhoto::factory()->create([
            'title' => 'Lari pagi di punggung bukit',
            'album' => 'Trail',
            'sort_order' => 1,
        ]);
        $training = GalleryPhoto::factory()->create([
            'title' => 'Pemanasan bersama di taman',
            'album' => 'Latihan Rutin',
            'sort_order' => 2,
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.gallery.index'))
            ->assertOk()
            ->assertSee($trail->title)
            ->assertSee($training->title);

        $this->actingAs($this->admin)
            ->get(route('admin.gallery.index', ['album' => 'Trail']))
            ->assertOk()
            ->assertSee($trail->title)
            ->assertDontSee($training->title);

        $this->actingAs($this->admin)
            ->get(route('admin.gallery.index', ['q' => 'pemanasan']))
            ->assertOk()
            ->assertSee($training->title)
            ->assertDontSee($trail->title);
    }

    public function test_admin_can_upload_a_photo_with_metadata(): void
    {
        $event = Event::factory()->create();

        $this->actingAs($this->admin)
            ->post(route('admin.gallery.store'), $this->payload([
                'event_id' => $event->id,
                'image' => $this->seedUpload(),
            ]))
            ->assertRedirect(route('admin.gallery.index'))
            ->assertSessionHas('success');

        $photo = GalleryPhoto::query()->sole();
        $this->trackUpload($photo->image_url);

        $this->assertSame('Briefing rute sebelum start', $photo->title);
        $this->assertSame('Latihan Rutin', $photo->album);
        $this->assertSame($event->id, $photo->event_id);
        $this->assertSame('Tim Dokumentasi', $photo->photographer);
        $this->assertSame('CC BY-SA 4.0', $photo->license);
        $this->assertTrue($photo->featured);
        $this->assertSame(7, $photo->sort_order);
        $this->assertStringStartsWith('/uploads/gallery/', $photo->image_url);
        $this->assertGreaterThan(0, $photo->width);
        $this->assertGreaterThan(0, $photo->height);
        $this->assertFileExists(public_path(ltrim($photo->image_url, '/')));
    }

    public function test_photo_upload_uses_next_sort_order_when_omitted(): void
    {
        GalleryPhoto::factory()->create(['sort_order' => 5]);

        $this->actingAs($this->admin)
            ->post(route('admin.gallery.store'), $this->payload([
                'sort_order' => null,
                'featured' => '0',
                'image' => $this->seedUpload(),
            ]))
            ->assertRedirect(route('admin.gallery.index'));

        $photo = GalleryPhoto::query()->latest('id')->firstOrFail();
        $this->trackUpload($photo->image_url);

        $this->assertSame(6, $photo->sort_order);
        $this->assertFalse($photo->featured);
    }

    public function test_photo_metadata_can_be_updated_without_replacing_the_file(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.gallery.store'), $this->payload([
                'image' => $this->seedUpload(),
            ]))
            ->assertRedirect(route('admin.gallery.index'));

        $photo = GalleryPhoto::query()->sole();
        $this->trackUpload($photo->image_url);
        $originalImage = $photo->image_url;
        $originalPath = public_path(ltrim($originalImage, '/'));

        $this->actingAs($this->admin)
            ->patch(route('admin.gallery.update', $photo), $this->payload([
                'title' => 'Judul foto diperbarui',
                'album' => 'Trail',
                'featured' => '0',
                'sort_order' => 3,
            ]))
            ->assertRedirect(route('admin.gallery.index'))
            ->assertSessionHas('success');

        $photo->refresh();

        $this->assertSame('Judul foto diperbarui', $photo->title);
        $this->assertSame('Trail', $photo->album);
        $this->assertFalse($photo->featured);
        $this->assertSame(3, $photo->sort_order);
        $this->assertSame($originalImage, $photo->image_url);
        $this->assertFileExists($originalPath);
    }

    public function test_replacing_a_photo_file_deletes_the_old_upload(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.gallery.store'), $this->payload([
                'image' => $this->seedUpload('lama.jpg'),
            ]))
            ->assertRedirect(route('admin.gallery.index'));

        $photo = GalleryPhoto::query()->sole();
        $oldImage = $photo->image_url;
        $oldPath = public_path(ltrim($oldImage, '/'));
        $this->trackUpload($oldImage);

        $this->assertFileExists($oldPath);

        $this->actingAs($this->admin)
            ->patch(route('admin.gallery.update', $photo), $this->payload([
                'title' => 'Foto dengan berkas baru',
                'image' => $this->seedUpload('baru.jpg'),
            ]))
            ->assertRedirect(route('admin.gallery.index'));

        $photo->refresh();
        $newPath = public_path(ltrim($photo->image_url, '/'));
        $this->trackUpload($photo->image_url);

        $this->assertNotSame($oldImage, $photo->image_url);
        $this->assertStringStartsWith('/uploads/gallery/', $photo->image_url);
        $this->assertFileExists($oldPath);
        $this->assertFileExists($newPath);

        $this->purgeUploadsAfterRetention();

        $this->assertFileDoesNotExist($oldPath);
        $this->assertFileExists($newPath);
    }

    public function test_deleting_uploaded_photo_removes_database_row_and_file_after_retention(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.gallery.store'), $this->payload([
                'image' => $this->seedUpload(),
            ]))
            ->assertRedirect(route('admin.gallery.index'));

        $photo = GalleryPhoto::query()->sole();
        $path = public_path(ltrim($photo->image_url, '/'));
        $this->trackUpload($photo->image_url);

        $this->actingAs($this->admin)
            ->delete(route('admin.gallery.destroy', $photo))
            ->assertRedirect(route('admin.gallery.index'))
            ->assertSessionHas('success');

        $this->assertModelMissing($photo);
        $this->assertFileExists($path);

        $this->purgeUploadsAfterRetention();

        $this->assertFileDoesNotExist($path);
    }

    public function test_deleting_seeded_photo_keeps_seed_asset_on_disk(): void
    {
        $photo = GalleryPhoto::factory()->create(['image_url' => '/images/seed/g23.jpg']);

        $this->actingAs($this->admin)
            ->delete(route('admin.gallery.destroy', $photo))
            ->assertRedirect(route('admin.gallery.index'));

        $this->assertModelMissing($photo);

        $this->purgeUploadsAfterRetention();

        $this->assertFileExists(public_path('images/seed/g23.jpg'));
    }

    public function test_photo_upload_validation_rejects_missing_file_and_bad_fields(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.gallery.index'))
            ->post(route('admin.gallery.store'), $this->payload([
                'title' => '',
                'album' => '',
                'event_id' => 99999,
                'credit_url' => 'bukan-url',
                'sort_order' => -1,
            ]))
            ->assertRedirect(route('admin.gallery.index'))
            ->assertSessionHasErrors(['title', 'album', 'event_id', 'image', 'credit_url', 'sort_order']);

        $this->assertDatabaseCount('gallery_photos', 0);
    }
}
