<?php

namespace App\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

class ImageUploader
{
    /**
     * Allowed upload folders so a crafted kind cannot escape the uploads directory.
     *
     * @var list<string>
     */
    private const KINDS = ['logo', 'hero', 'hero-bg', 'about', 'poster', 'gallery', 'payment', 'payment-proof'];

    /**
     * Allowed image extensions mapped to the MIME type sent to Supabase Storage.
     *
     * @var array<string, string>
     */
    private const MIME_TYPES = [
        'jpg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
        'gif' => 'image/gif',
    ];

    /**
     * Store an uploaded image locally or in Supabase Storage, depending on config.
     *
     * @return array{url: string, width: int, height: int}
     */
    public function store(UploadedFile $file, string $kind): array
    {
        if (! in_array($kind, self::KINDS, true)) {
            throw new RuntimeException('Jenis unggahan tidak dikenal.');
        }

        $dimensions = @getimagesize($file->getRealPath());

        if ($dimensions === false) {
            throw new RuntimeException('Berkas bukan gambar yang valid.');
        }

        $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'jpg');
        $extension = $extension === 'jpeg' ? 'jpg' : $extension;

        if (! array_key_exists($extension, self::MIME_TYPES)) {
            throw new RuntimeException('Format gambar tidak didukung.');
        }

        $filename = Str::lower(Str::random(20)).'.'.$extension;
        $relativePath = $kind.'/'.$filename;

        $url = $this->usesSupabase()
            ? $this->storeOnSupabase($file, $relativePath, $extension)
            : $this->storeLocally($file, $relativePath);

        return [
            'url' => $url,
            'width' => (int) $dimensions[0],
            'height' => (int) $dimensions[1],
        ];
    }

    /**
     * Remove a previously uploaded file, never seeded assets under /images.
     */
    public function delete(?string $url): void
    {
        if (! $url) {
            return;
        }

        if (str_starts_with($url, '/uploads/')) {
            $this->deleteLocally($url);

            return;
        }

        $this->deleteFromSupabase($url);
    }

    /**
     * Whether the URL points to a file this application uploaded and may delete.
     */
    public function ownsUpload(?string $url): bool
    {
        if (! $url) {
            return false;
        }

        if (str_starts_with($url, '/uploads/')) {
            return true;
        }

        if (! $this->usesSupabase()) {
            return false;
        }

        try {
            $config = $this->supabaseConfig();
        } catch (RuntimeException) {
            return false;
        }

        return $this->supabasePathFromUrl($url, $config) !== null;
    }

    private function usesSupabase(): bool
    {
        return config('uploads.driver') === 'supabase';
    }

    private function storeLocally(UploadedFile $file, string $relativePath): string
    {
        $directory = public_path('uploads/'.dirname($relativePath));

        if (! is_dir($directory) && ! mkdir($directory, 0775, true) && ! is_dir($directory)) {
            throw new RuntimeException('Folder unggahan tidak bisa dibuat.');
        }

        $file->move($directory, basename($relativePath));

        return '/uploads/'.$relativePath;
    }

    private function deleteLocally(string $url): void
    {
        $relative = str_replace(['..', '\\'], '', ltrim($url, '/'));
        $path = public_path($relative);

        if (is_file($path)) {
            @unlink($path);
        }
    }

    private function storeOnSupabase(UploadedFile $file, string $relativePath, string $extension): string
    {
        $config = $this->supabaseConfig();
        $contents = file_get_contents($file->getRealPath());

        if ($contents === false) {
            throw new RuntimeException('Berkas unggahan tidak bisa dibaca.');
        }

        try {
            $response = Http::withHeaders($this->supabaseHeaders($config['key'], [
                'x-upsert' => 'false',
            ]))
                ->withBody($contents, self::MIME_TYPES[$extension])
                ->timeout($config['timeout'])
                ->post($this->supabaseStorageUrl($config, 'object/'.$config['bucket'].'/'.$relativePath));
        } catch (ConnectionException $exception) {
            throw new RuntimeException('Supabase Storage tidak bisa dihubungi.', previous: $exception);
        }

        if (! $response->successful()) {
            throw new RuntimeException('Unggahan ke Supabase Storage gagal (HTTP '.$response->status().').');
        }

        return rtrim((string) $config['url'], '/')
            .'/storage/v1/object/public/'
            .$config['bucket'].'/'.$relativePath;
    }

    private function deleteFromSupabase(string $url): void
    {
        if (! $this->usesSupabase()) {
            return;
        }

        try {
            $config = $this->supabaseConfig();
        } catch (RuntimeException $exception) {
            Log::warning('Gagal menghapus berkas Supabase: konfigurasi belum lengkap.', [
                'url' => $url,
                'error' => $exception->getMessage(),
            ]);

            return;
        }

        $path = $this->supabasePathFromUrl($url, $config);

        if ($path === null) {
            return;
        }

        try {
            $response = $this->sendSupabaseDelete($config, $path);

            if (! $response->successful() && $response->status() !== 404) {
                Log::warning('Supabase Storage menolak penghapusan berkas.', [
                    'path' => $path,
                    'status' => $response->status(),
                ]);
            }
        } catch (ConnectionException $exception) {
            Log::warning('Supabase Storage tidak bisa dihubungi saat menghapus berkas.', [
                'path' => $path,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    private function sendSupabaseDelete(array $config, string $path): Response
    {
        return Http::withHeaders($this->supabaseHeaders($config['key']))
            ->timeout($config['timeout'])
            ->delete($this->supabaseStorageUrl($config, 'object/'.$config['bucket'].'/'.$path));
    }

    /**
     * Extract the object path only when the URL belongs to our public bucket.
     *
     * @param  array{url: string, key: string, bucket: string, timeout: int}  $config
     */
    private function supabasePathFromUrl(string $url, array $config): ?string
    {
        $prefix = rtrim($config['url'], '/').'/storage/v1/object/public/'.$config['bucket'].'/';

        if (! str_starts_with($url, $prefix)) {
            return null;
        }

        $path = substr($url, strlen($prefix));

        if ($path === '' || str_contains($path, '..') || str_contains($path, '\\')) {
            return null;
        }

        return $path;
    }

    /**
     * @return array{url: string, key: string, bucket: string, timeout: int}
     */
    private function supabaseConfig(): array
    {
        $url = rtrim(trim((string) config('uploads.supabase.url')), '/');
        $key = trim((string) config('uploads.supabase.service_role_key'));
        $bucket = trim((string) config('uploads.supabase.bucket'));

        if ($url === '' || $key === '' || $bucket === '') {
            throw new RuntimeException('Supabase Storage belum dikonfigurasi (SUPABASE_URL, SUPABASE_SERVICE_ROLE_KEY, SUPABASE_BUCKET).');
        }

        return [
            'url' => $url,
            'key' => $key,
            'bucket' => $bucket,
            'timeout' => max(1, (int) config('uploads.supabase.timeout', 20)),
        ];
    }

    /**
     * Always send the key as "apikey". Legacy service_role JWT keys also need
     * an Authorization header, while new sb_secret_ keys are sent as apikey only.
     *
     * @param  array<string, string>  $extra
     * @return array<string, string>
     */
    private function supabaseHeaders(string $key, array $extra = []): array
    {
        $headers = ['apikey' => $key];

        if (str_starts_with($key, 'eyJ')) {
            $headers['Authorization'] = 'Bearer '.$key;
        }

        return array_merge($headers, $extra);
    }

    /**
     * @param  array{url: string, key: string, bucket: string, timeout: int}  $config
     */
    private function supabaseStorageUrl(array $config, string $path): string
    {
        return $config['url'].'/storage/v1/'.$path;
    }
}
