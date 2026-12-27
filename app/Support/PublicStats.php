<?php

namespace App\Support;

use App\Models\Event;
use App\Models\Registration;
use Illuminate\Support\Facades\DB;

class PublicStats
{
    /**
     * @return array{participants: int, published_events: int, photos: int, upcoming_events: int}
     */
    public static function current(): array
    {
        return PublicCache::remember(PublicCache::KEY_STATS, PublicCache::TTL, function (): array {
            $row = DB::selectOne(
                'select
                    (select count(*) from registrations where status in (?, ?, ?)) as participants,
                    (select count(*) from events where status = ?) as published_events,
                    (select count(*) from gallery_photos) as photos,
                    (select count(*) from events where status = ? and starts_at >= ?) as upcoming_events',
                [
                    Registration::STATUS_PENDING,
                    Registration::STATUS_CONFIRMED,
                    Registration::STATUS_ATTENDED,
                    Event::STATUS_PUBLISHED,
                    Event::STATUS_PUBLISHED,
                    now(),
                ],
            );

            return [
                'participants' => (int) ($row->participants ?? 0),
                'published_events' => (int) ($row->published_events ?? 0),
                'photos' => (int) ($row->photos ?? 0),
                'upcoming_events' => (int) ($row->upcoming_events ?? 0),
            ];
        });
    }
}
