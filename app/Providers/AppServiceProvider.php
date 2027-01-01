<?php

namespace App\Providers;

use App\Models\Event;
use App\Models\GalleryPhoto;
use App\Models\Registration;
use App\Models\Setting;
use App\Support\PublicCache;
use App\Support\SiteSettings;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->preferPersistentStorageOnVercel();
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureRateLimiting();

        Setting::saved(static function (Setting $setting): void {
            if ($setting->key === SiteSettings::KEY) {
                PublicCache::forgetSite();
            }
        });

        Setting::deleted(static function (Setting $setting): void {
            if ($setting->key === SiteSettings::KEY) {
                PublicCache::forgetSite();
            }
        });

        Event::saved(static function (): void {
            PublicCache::forgetEvents();
        });

        Event::deleted(static function (): void {
            PublicCache::forgetEvents();
        });

        GalleryPhoto::saved(static function (): void {
            PublicCache::forgetPhotos();
        });

        GalleryPhoto::deleted(static function (): void {
            PublicCache::forgetPhotos();
        });

        Registration::saved(static function (): void {
            PublicCache::forgetRegistrations();
        });

        Registration::deleted(static function (): void {
            PublicCache::forgetRegistrations();
        });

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
            $view->with('site', SiteSettings::shared()['site']);
        });
    }

    /**
     * Vercel container disks are ephemeral, so never fall back to file storage there.
     */
    private function preferPersistentStorageOnVercel(): void
    {
        if (! filter_var(env('VERCEL', false), FILTER_VALIDATE_BOOL)) {
            return;
        }

        if (in_array(config('session.driver'), ['file', 'array'], true)) {
            config(['session.driver' => 'database']);
        }

        if (in_array(config('cache.default'), ['file', 'array'], true)) {
            config(['cache.default' => 'database']);
        }

        if (config('cache.stores.public.driver') === 'file') {
            config([
                'cache.stores.public.driver' => 'database',
                'cache.stores.public.connection' => config('cache.stores.database.connection'),
                'cache.stores.public.table' => config('cache.stores.database.table'),
                'cache.stores.public.lock_connection' => config('cache.stores.database.lock_connection'),
                'cache.stores.public.lock_table' => config('cache.stores.database.lock_table'),
            ]);
        }

        if (config('uploads.driver') === 'local') {
            config(['uploads.driver' => 'supabase']);
        }
    }

    /**
     * Register named rate limiters for public forms and authentication endpoints.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('registrations', fn (Request $request): Limit => Limit::perMinute(10)->by($request->ip()));

        RateLimiter::for('admin-login', fn (Request $request): Limit => Limit::perMinute(8)->by($request->ip()));

        RateLimiter::for('admin-mfa', fn (Request $request): Limit => Limit::perMinute(6)->by('mfa:'.$request->ip()));

        RateLimiter::for('member-login', fn (Request $request): Limit => Limit::perMinute(8)->by($request->ip()));

        RateLimiter::for('member-register', fn (Request $request): Limit => Limit::perMinute(6)->by($request->ip()));

        RateLimiter::for('ticket-claim', function (Request $request): Limit {
            $userId = $request->user()?->getAuthIdentifier();

            return Limit::perMinute(10)->by($userId ? 'user:'.$userId : 'ip:'.$request->ip());
        });
    }
}
