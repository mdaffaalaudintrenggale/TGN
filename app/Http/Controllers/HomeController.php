<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Support\PublicEvents;
use App\Support\PublicGallery;
use App\Support\PublicStats;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $now = now();

        $upcomingEvents = PublicEvents::all()
            ->filter(fn (Event $event): bool => $event->starts_at->greaterThanOrEqualTo($now))
            ->take(4)
            ->values();

        $nextEvent = $upcomingEvents->first();

        $photos = PublicGallery::all()
            ->sortBy([
                ['featured', 'desc'],
                ['sort_order', 'asc'],
            ])
            ->take(6)
            ->values();

        $stats = PublicStats::current();

        return view('home', compact('upcomingEvents', 'nextEvent', 'photos', 'stats'));
    }
}
