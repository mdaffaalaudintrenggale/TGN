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
        //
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
            $shared = SiteSettings::shared();

            $view->with('site', $shared['site']);
            $view->with('photoCredits', $shared['photoCredits']);
        });
    }

    /**
     * Register named rate limiters for public forms and authentication endpoints.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('registrations', fn (Request $request): Limit => Limit::perMinute(10)->by($request->ip()));

        RateLimiter::for('admin-login', fn (Request $request): Limit => Limit::perMinute(8)->by($request->ip()));

        RateLimiter::for('member-login', fn (Request $request): Limit => Limit::perMinute(8)->by($request->ip()));

        RateLimiter::for('member-register', fn (Request $request): Limit => Limit::perMinute(6)->by($request->ip()));

        RateLimiter::for('ticket-claim', function (Request $request): Limit {
            $userId = $request->user()?->getAuthIdentifier();

            return Limit::perMinute(10)->by($userId ? 'user:'.$userId : 'ip:'.$request->ip());
        });
    }
}
