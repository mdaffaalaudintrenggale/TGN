<?php

namespace Tests\Feature;

use App\Models\GalleryPhoto;
use App\Models\User;
use App\Support\FileCleanup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FileRetentionTest extends TestCase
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

    private function trackUpload(?string $url): string
    {
        $path = public_path(ltrim((string) $url, '/'));
        $this->uploadedFiles[] = $path;

        return $path;
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Foto retensi',
            'album' => 'Latihan Rutin',
            'featured' => '0',
        ], $overrides);
    }

    public function test_replaced_upload_is_removed_automatically_after_seven_days(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.gallery.store'), $this->payload([
                'image' => $this->fakeImageUpload('lama.jpg'),
            ]))
            ->assertRedirect(route('admin.gallery.index'));

        $photo = GalleryPhoto::query()->sole();
        $oldPath = $this->trackUpload($photo->image_url);

        $this->actingAs($this->admin)
            ->patch(route('admin.gallery.update', $photo), $this->payload([
                'title' => 'Foto retensi baru',
                'image' => $this->fakeImageUpload('baru.jpg'),
            ]))
            ->assertRedirect(route('admin.gallery.index'));

        $photo->refresh();
        $newPath = $this->trackUpload($photo->image_url);

        $this->assertFileExists($oldPath);
        $this->assertFileExists($newPath);
        $this->assertSame(1, app(FileCleanup::class)->pendingCount());

        $this->travel(FileCleanup::RETENTION_DAYS - 1)->days();
        $this->artisan('uploads:purge')->assertSuccessful();
        $this->get(route('home'))->assertOk();

        $this->assertFileExists($oldPath);
        $this->assertSame(1, app(FileCleanup::class)->pendingCount());

        $this->travel(2)->days();
        $this->get(route('home'))->assertOk();

        $this->assertFileDoesNotExist($oldPath);
        $this->assertFileExists($newPath);
        $this->assertSame(0, app(FileCleanup::class)->pendingCount());
    }
}
