<?php

namespace App\Providers;

use App\Models\GalleryPhoto;
use App\Support\SiteSettings;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer([
            'layouts.*',
            'home',
            'events.*',
            'registrations.*',
            'gallery.*',
            'pages.*',
            'auth.*',
            'member.*',
            'errors.*',
            'errors::*',
            'admin.*',
        ], function ($view): void {
            $site = SiteSettings::all();

            $credits = [];

            $photos = GalleryPhoto::query()
                ->whereNotNull('photographer')
                ->where('photographer', '!=', '')
                ->orderBy('sort_order')
                ->get(['title', 'photographer', 'license', 'credit_url']);

            foreach ($photos as $photo) {
                $key = mb_strtolower($photo->photographer.'|'.($photo->credit_url ?? ''));
                $credits[$key] = [
                    'title' => $photo->title,
                    'artist' => $photo->photographer,
                    'license' => $photo->license,
                    'url' => $photo->credit_url,
                ];
            }

            foreach (['hero', 'about'] as $section) {
                $artist = trim((string) ($site[$section]['image_credit'] ?? ''));
                $url = trim((string) ($site[$section]['image_credit_url'] ?? ''));

                if ($artist === '') {
                    continue;
                }

                $key = mb_strtolower($artist.'|'.$url);

                if (! isset($credits[$key])) {
                    $credits[$key] = [
                        'title' => $section === 'hero' ? 'Foto hero' : 'Foto halaman tentang',
                        'artist' => $artist,
                        'license' => '',
                        'url' => $url !== '' ? $url : null,
                    ];
                }
            }

            $view->with('site', $site);
            $view->with('photoCredits', array_values($credits));
        });
    }
}
