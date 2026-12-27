<?php

namespace App\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GpxStorage
{
    private const DISK_LOCAL = 'local';

    private const DISK_SUPABASE = 'supabase';

    private const CONTENT_TYPE = 'application/gpx+xml';

    /**
     * Store an uploaded GPX route on the local private disk or Supabase Storage.
     *
     * @return array{gpx_disk: string, gpx_path: string, gpx_name: string, gpx_size: int, gpx_preview: array<string, mixed>|null}
     */
    public function store(UploadedFile $file): array
    {
        if (strtolower($file->getClientOriginalExtension()) !== 'gpx') {
            throw new RuntimeException('Berkas rute harus berekstensi .gpx.');
        }

        $contents = file_get_contents($file->getRealPath());

        if ($contents === false) {
            throw new RuntimeException('Berkas unggahan tidak bisa dibaca.');
        }

        $relativePath = 'gpx/'.Str::lower(Str::random(20)).'.gpx';

        if ($this->usesSupabase()) {
            $this->storeOnSupabase($contents, $relativePath);
            $disk = self::DISK_SUPABASE;
        } else {
            $this->storeLocally($contents, $relativePath);
            $disk = self::DISK_LOCAL;
        }

        return [
            'gpx_disk' => $disk,
            'gpx_path' => $relativePath,
            'gpx_name' => $this->clientName($file),
            'gpx_size' => (int) $file->getSize(),
            'gpx_preview' => GpxRoute::analyze($contents),
        ];
    }

    /**
     * Remove a previously stored GPX file.
     */
    public function delete(?string $disk, ?string $path): void
    {
        if (! $disk || ! $path || ! $this->canDelete($disk, $path)) {
            return;
        }

        if ($disk === self::DISK_SUPABASE) {
            $this->deleteFromSupabase($path);

            return;
        }

        if ($disk === self::DISK_LOCAL) {
            Storage::disk('local')->delete($path);
        }
    }

    /**
     * Whether the stored GPX file belongs to a disk this application manages.
     */
    public function canDelete(?string $disk, ?string $path): bool
    {
        return $disk !== null
            && $path !== null
            && in_array($disk, [self::DISK_LOCAL, self::DISK_SUPABASE], true)
            && $this->isSafePath($path);
    }

    /**
     * Download a stored GPX file as an attachment.
     */
    public function download(?string $disk, ?string $path, ?string $name = null): StreamedResponse|Response
    {
        if (! $disk || ! $path || ! $this->isSafePath($path)) {
            abort(404);
        }

        $filename = $this->downloadName($name);

        if ($disk === self::DISK_SUPABASE) {
            return $this->downloadFromSupabase($path, $filename);
        }

        if ($disk !== self::DISK_LOCAL || ! Storage::disk('local')->exists($path)) {
            abort(404);
        }

        return Storage::disk('local')->download($path, $filename, [
            'Content-Type' => self::CONTENT_TYPE,
        ]);
    }

    private function usesSupabase(): bool
    {
        return config('uploads.driver') === 'supabase';
    }

    private function storeLocally(string $contents, string $relativePath): void
    {
        if (! Storage::disk('local')->put($relativePath, $contents)) {
            throw new RuntimeException('Berkas GPX tidak bisa disimpan di penyimpanan lokal.');
        }
    }

    private function storeOnSupabase(string $contents, string $relativePath): void
    {
        $config = $this->supabaseConfig();

        try {
            $response = Http::withHeaders($this->supabaseHeaders($config['key'], [
                'x-upsert' => 'false',
            ]))
                ->withBody($contents, self::CONTENT_TYPE)
                ->timeout($config['timeout'])
                ->post($this->supabaseStorageUrl($config, 'object/'.$config['bucket'].'/'.$relativePath));
        } catch (ConnectionException $exception) {
            throw new RuntimeException('Supabase Storage tidak bisa dihubungi.', previous: $exception);
        }

        if (! $response->successful()) {
            throw new RuntimeException('Unggahan GPX ke Supabase Storage gagal (HTTP '.$response->status().').');
        }
    }

    private function deleteFromSupabase(string $path): void
    {
        if (! $this->usesSupabase()) {
            return;
        }

        try {
            $config = $this->supabaseConfig();
        } catch (RuntimeException $exception) {
            Log::warning('Gagal menghapus berkas GPX Supabase: konfigurasi belum lengkap.', [
                'path' => $path,
                'error' => $exception->getMessage(),
            ]);

            return;
        }

        try {
            $response = Http::withHeaders($this->supabaseHeaders($config['key']))
                ->timeout($config['timeout'])
                ->delete($this->supabaseStorageUrl($config, 'object/'.$config['bucket'].'/'.$path));

            if (! $response->successful() && $response->status() !== 404) {
                Log::warning('Supabase Storage menolak penghapusan berkas GPX.', [
                    'path' => $path,
                    'status' => $response->status(),
                ]);
            }
        } catch (ConnectionException $exception) {
            Log::warning('Supabase Storage tidak bisa dihubungi saat menghapus berkas GPX.', [
                'path' => $path,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    private function downloadFromSupabase(string $path, string $filename): Response
    {
        try {
            $config = $this->supabaseConfig();

            $response = Http::withHeaders($this->supabaseHeaders($config['key']))
                ->timeout($config['timeout'])
                ->get($this->supabaseStorageUrl($config, 'object/'.$config['bucket'].'/'.$path));
        } catch (ConnectionException|RuntimeException $exception) {
            Log::warning('Berkas GPX Supabase tidak bisa diunduh.', [
                'path' => $path,
                'error' => $exception->getMessage(),
            ]);

            abort(404);
        }

        if (! $response->successful()) {
            abort(404);
        }

        return response($response->body(), 200, [
            'Content-Type' => self::CONTENT_TYPE,
            'Content-Disposition' => HeaderUtils::makeDisposition(
                HeaderUtils::DISPOSITION_ATTACHMENT,
                $filename,
                $this->asciiFallback($filename),
            ),
        ]);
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

    private function clientName(UploadedFile $file): string
    {
        $name = basename(str_replace('\\', '/', $file->getClientOriginalName()));
        $name = trim(preg_replace('/[\x00-\x1F\x7F"]+/', '', $name) ?? '');

        if ($name === '' || strtolower(pathinfo($name, PATHINFO_EXTENSION)) !== 'gpx') {
            return 'rute.gpx';
        }

        return mb_substr($name, 0, 200);
    }

    private function downloadName(?string $name): string
    {
        $name = basename(str_replace('\\', '/', (string) $name));
        $name = trim(preg_replace('/[\x00-\x1F\x7F\/\\\\]+/', '', $name) ?? '');

        if ($name === '') {
            return 'rute.gpx';
        }

        if (strtolower(pathinfo($name, PATHINFO_EXTENSION)) !== 'gpx') {
            $name .= '.gpx';
        }

        return mb_substr($name, 0, 200);
    }

    private function asciiFallback(string $filename): string
    {
        $fallback = preg_replace('/[^A-Za-z0-9._-]+/', '-', Str::ascii($filename)) ?? 'rute.gpx';
        $fallback = trim($fallback, '-');

        return str_ends_with(strtolower($fallback), '.gpx') ? $fallback : 'rute.gpx';
    }

    private function isSafePath(string $path): bool
    {
        return $path !== ''
            && ! str_starts_with($path, '/')
            && ! str_contains($path, '..')
            && ! str_contains($path, '\\');
    }
}
