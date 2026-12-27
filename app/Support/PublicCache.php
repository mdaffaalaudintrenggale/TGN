<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\Cache;

class PublicCache
{
    public const STORE = 'public';

    public const TTL = 60;

    public const SITE_TTL = 60;

    public const KEY_SETTINGS = 'public.site.settings.v1';

    public const KEY_SHARED = 'public.site.shared.v1';

    public const KEY_HOME = 'public.home.v1';

    public const KEY_EVENTS = 'public.events.v1';

    public const KEY_GALLERY = 'public.gallery.v1';

    public const KEY_STATS = 'public.stats.v1';

    public static function remember(string $key, int $ttl, Closure $callback): mixed
    {
        return Cache::store(self::STORE)->remember(
            $key,
            now()->addSeconds($ttl),
            $callback,
        );
    }

    public static function forgetSite(): void
    {
        self::forget(self::KEY_SETTINGS, self::KEY_SHARED);
    }

    public static function forgetEvents(): void
    {
        self::forget(self::KEY_EVENTS, self::KEY_GALLERY, self::KEY_HOME, self::KEY_STATS);
    }

    public static function forgetPhotos(): void
    {
        self::forget(self::KEY_SHARED, self::KEY_GALLERY, self::KEY_HOME, self::KEY_STATS);
    }

    public static function forgetRegistrations(): void
    {
        self::forget(self::KEY_EVENTS, self::KEY_HOME, self::KEY_STATS);
    }

    private static function forget(string ...$keys): void
    {
        $store = Cache::store(self::STORE);

        foreach (array_unique($keys) as $key) {
            $store->forget($key);
        }
    }
}
