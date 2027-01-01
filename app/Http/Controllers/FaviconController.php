<?php

namespace App\Http\Controllers;

use App\Support\SiteSettings;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class FaviconController extends Controller
{
    public function __invoke(): Response
    {
        $logoUrl = SiteSettings::all()['brand']['logo_url'] ?? null;

        if (! is_string($logoUrl) || trim($logoUrl) === '') {
            return $this->fallback();
        }

        $logoUrl = trim($logoUrl);
        $svg = Cache::remember(
            'favicon.site.'.sha1($logoUrl),
            now()->addDay(),
            fn (): ?string => $this->buildSquareSvg($logoUrl),
        );

        if (! is_string($svg) || $svg === '') {
            return $this->fallback();
        }

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    private function fallback(): Response
    {
        $path = public_path('favicon.svg');
        $contents = is_file($path) ? (string) file_get_contents($path) : '';

        return response($contents, $contents === '' ? 404 : 200, [
            'Content-Type' => 'image/svg+xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    private function buildSquareSvg(string $logoUrl): ?string
    {
        $bytes = $this->readLogoBytes($logoUrl);

        if ($bytes === null) {
            return null;
        }

        $info = @getimagesizefromstring($bytes);
        $mime = is_array($info) ? ($info['mime'] ?? null) : null;

        if (! is_string($mime) || ! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return null;
        }

        $encoded = base64_encode($bytes);

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64" width="64" height="64">'
            .'<rect width="64" height="64" fill="#000000"/>'
            .'<image href="data:'.$mime.';base64,'.$encoded.'" x="0" y="0" width="64" height="64" preserveAspectRatio="xMidYMid meet"/>'
            .'</svg>';
    }

    private function readLogoBytes(string $logoUrl): ?string
    {
        try {
            $path = parse_url($logoUrl, PHP_URL_PATH);

            if (is_string($path) && str_starts_with($logoUrl, '/')) {
                $localPath = public_path(ltrim($path, '/'));

                if (is_file($localPath)) {
                    return (string) file_get_contents($localPath);
                }
            }

            if (preg_match('#^https?://#i', $logoUrl) !== 1) {
                return null;
            }

            $response = Http::accept('image/*')->timeout(8)->get($logoUrl);

            return $response->successful() ? $response->body() : null;
        } catch (Throwable) {
            return null;
        }
    }
}
