<?php

namespace App\Support;

use App\Models\Event;
use Illuminate\Database\Eloquent\Collection;

class PublicEvents
{
    /**
     * @return Collection<int, Event>
     */
    public static function all(): Collection
    {
        return PublicCache::remember(PublicCache::KEY_EVENTS, PublicCache::TTL, fn (): Collection => Event::query()
            ->published()
            ->withCount('activeRegistrations')
            ->orderBy('starts_at')
            ->get());
    }
}
