<?php

namespace Tests\Feature;

use App\Models\GalleryPhoto;
use App\Models\User;
use App\Support\FileCleanup;
use App\Support\ImageUploader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class SupabaseStorageTest extends TestCase
{
    use RefreshDatabase;

    private const BASE_URL = 'https://proyek.supabase.co';

    private const PUBLIC_PREFIX = self::BASE_URL.'/storage/v1/object/public/gelombang-run/';

    private const LEGACY_JWT_KEY = 'eyJhbGciOiJIUzI1NiJ9.eyJyb2xlIjoic2VydmljZV9yb2xlIn0.tanda-tangan';

    private const NEW_SECRET_KEY = 'sb_secret_contoh-kunci-rahasia';

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();

        // Legacy service_role keys are JWTs and use both headers.
        config([
            'uploads.driver' => 'supabase',
            'uploads.supabase.url' => self::BASE_URL,
            'uploads.supabase.service_role_key' => self::LEGACY_JWT_KEY,
            'uploads.supabase.bucket' => 'gelombang-run',
        ]);

        Http::preventStrayRequests();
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
            'title' => 'Foto di Supabase Storage',
            'album' => 'Latihan Rutin',
            'photographer' => 'Tim Dokumentasi',
            'featured' => '1',
            'sort_order' => 3,
        ], $overrides);
    }

    public function test_upload_sends_file_to_supabase_and_saves_public_url(): void
    {
        Http::fake([
            self::BASE_URL.'/storage/v1/object/gelombang-run/*' => Http::response(['Key' => 'gelombang-run/gallery/foto.jpg'], 200),
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.gallery.store'), $this->payload([
                'image' => $this->fakeImageUpload('foto.jpg'),
            ]))
            ->assertRedirect(route('admin.gallery.index'))
            ->assertSessionHas('success');

        $photo = GalleryPhoto::query()->sole();

        $this->assertStringStartsWith(self::PUBLIC_PREFIX.'gallery/', $photo->image_url);
        $this->assertStringEndsWith('.jpg', $photo->image_url);
        $this->assertGreaterThan(0, $photo->width);
        $this->assertGreaterThan(0, $photo->height);

        $relativePath = substr($photo->image_url, strlen(self::PUBLIC_PREFIX));
        $this->assertFileDoesNotExist(public_path('uploads/'.$relativePath));

        Http::assertSent(function (Request $request) use ($relativePath): bool {
            return $request->method() === 'POST'
                && $request->url() === self::BASE_URL.'/storage/v1/object/gelombang-run/'.$relativePath
                && $request->hasHeader('apikey', self::LEGACY_JWT_KEY)
                && $request->hasHeader('Authorization', 'Bearer '.self::LEGACY_JWT_KEY)
                && $request->hasHeader('x-upsert', 'false')
                && str_starts_with($request->body(), "\xFF\xD8\xFF");
        });
    }

    public function test_replacing_photo_deletes_old_supabase_object(): void
    {
        Http::fake([
            self::BASE_URL.'/storage/v1/object/gelombang-run/*' => Http::response(['Key' => 'gelombang-run/gallery/baru.jpg'], 200),
        ]);

        $photo = GalleryPhoto::factory()->create([
            'image_url' => self::PUBLIC_PREFIX.'gallery/lama.jpg',
        ]);

        $this->actingAs($this->admin)
            ->patch(route('admin.gallery.update', $photo), $this->payload([
                'title' => 'Foto pengganti',
                'image' => $this->fakeImageUpload('baru.jpg'),
            ]))
            ->assertRedirect(route('admin.gallery.index'));

        $photo->refresh();

        $this->assertStringStartsWith(self::PUBLIC_PREFIX.'gallery/', $photo->image_url);
        $this->assertNotSame(self::PUBLIC_PREFIX.'gallery/lama.jpg', $photo->image_url);

        Http::assertNotSent(fn (Request $request): bool => $request->method() === 'DELETE'
            && $request->url() === self::BASE_URL.'/storage/v1/object/gelombang-run/gallery/lama.jpg');

        $this->purgeUploadsAfterRetention();

        Http::assertSent(function (Request $request): bool {
            return $request->method() === 'DELETE'
                && $request->url() === self::BASE_URL.'/storage/v1/object/gelombang-run/gallery/lama.jpg'
                && $request->hasHeader('apikey', self::LEGACY_JWT_KEY)
                && $request->hasHeader('Authorization', 'Bearer '.self::LEGACY_JWT_KEY);
        });
    }

    public function test_new_supabase_secret_key_is_sent_only_in_apikey_header(): void
    {
        config(['uploads.supabase.service_role_key' => self::NEW_SECRET_KEY]);

        Http::fake([
            self::BASE_URL.'/storage/v1/object/gelombang-run/*' => Http::response(['Key' => 'gelombang-run/gallery/foto.jpg'], 200),
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.gallery.store'), $this->payload([
                'image' => $this->fakeImageUpload('foto.jpg'),
            ]))
            ->assertRedirect(route('admin.gallery.index'));

        $this->assertDatabaseCount('gallery_photos', 1);

        Http::assertSent(function (Request $request): bool {
            return $request->method() === 'POST'
                && $request->hasHeader('apikey', self::NEW_SECRET_KEY)
                && ! $request->hasHeader('Authorization');
        });
    }

    public function test_deleting_supabase_photo_removes_object_and_row(): void
    {
        Http::fake([
            self::BASE_URL.'/storage/v1/object/gelombang-run/*' => Http::response([], 200),
        ]);

        $photo = GalleryPhoto::factory()->create([
            'image_url' => self::PUBLIC_PREFIX.'gallery/hapus.jpg',
        ]);

        $this->actingAs($this->admin)
            ->delete(route('admin.gallery.destroy', $photo))
            ->assertRedirect(route('admin.gallery.index'));

        $this->assertModelMissing($photo);

        Http::assertNotSent(fn (Request $request): bool => $request->method() === 'DELETE');

        $this->purgeUploadsAfterRetention();

        Http::assertSent(fn (Request $request): bool => $request->method() === 'DELETE'
            && $request->url() === self::BASE_URL.'/storage/v1/object/gelombang-run/gallery/hapus.jpg');
    }

    public function test_seed_and_foreign_urls_are_never_deleted_from_supabase_or_disk(): void
    {
        Http::fake();

        $seeded = GalleryPhoto::factory()->create(['image_url' => '/images/seed/g23.jpg']);
        $foreign = GalleryPhoto::factory()->create([
            'image_url' => 'https://proyek-lain.supabase.co/storage/v1/object/public/gelombang-run/gallery/milik-orang.jpg',
        ]);

        $this->actingAs($this->admin)->delete(route('admin.gallery.destroy', $seeded))->assertRedirect();
        $this->actingAs($this->admin)->delete(route('admin.gallery.destroy', $foreign))->assertRedirect();

        $this->purgeUploadsAfterRetention();

        $this->assertFileExists(public_path('images/seed/g23.jpg'));
        Http::assertNothingSent();
    }

    public function test_failed_supabase_upload_throws_and_does_not_create_record(): void
    {
        Http::fake([
            self::BASE_URL.'/storage/v1/object/gelombang-run/*' => Http::response(['message' => 'Bucket not found'], 404),
        ]);

        $uploader = app(ImageUploader::class);

        try {
            $uploader->store($this->fakeImageUpload('foto.jpg'), 'gallery');
            $this->fail('Unggahan gagal seharusnya melempar RuntimeException.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('404', $exception->getMessage());
        }

        $this->assertDatabaseCount('gallery_photos', 0);
    }

    public function test_supabase_driver_requires_complete_configuration(): void
    {
        config(['uploads.supabase.service_role_key' => '']);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Supabase Storage belum dikonfigurasi');

        app(ImageUploader::class)->store($this->fakeImageUpload('foto.jpg'), 'gallery');
    }
}
