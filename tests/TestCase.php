<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\UploadedFile;

abstract class TestCase extends BaseTestCase
{
    /**
     * Temporary copies handed to UploadedFile so the upload code can move them
     * without touching the seeded photos under public/images/seed.
     *
     * @var list<string>
     */
    private array $temporaryUploads = [];

    protected function tearDown(): void
    {
        foreach ($this->temporaryUploads as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }

        $this->temporaryUploads = [];

        parent::tearDown();
    }

    /**
     * Build a real JPEG upload from a seeded photo while keeping the seed intact.
     */
    protected function fakeImageUpload(string $originalName = 'foto.jpg', string $seedFile = 'g02.jpg'): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'gr-upload-');

        if ($path === false) {
            $this->fail('Tidak bisa membuat berkas unggahan sementara untuk pengujian.');
        }

        copy(public_path('images/seed/'.$seedFile), $path);
        $this->temporaryUploads[] = $path;

        return new UploadedFile($path, $originalName, 'image/jpeg', null, true);
    }
}
