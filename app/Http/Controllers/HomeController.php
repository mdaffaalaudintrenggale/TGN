<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\GalleryPhoto;
use App\Models\Registration;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $upcomingEvents = Event::query()
            ->published()
            ->upcoming()
            ->withCount('activeRegistrations')
            ->orderBy('starts_at')
            ->limit(4)
            ->get();

        $nextEvent = $upcomingEvents->first();

        $photos = GalleryPhoto::query()
            ->with('event')
            ->orderByDesc('featured')
            ->orderBy('sort_order')
            ->limit(6)
            ->get();

        $stats = [
            'participants' => Registration::query()->whereIn('status', Registration::ACTIVE_STATUSES)->count(),
            'published_events' => Event::query()->published()->count(),
            'photos' => GalleryPhoto::query()->count(),
            'upcoming_events' => Event::query()->published()->upcoming()->count(),
        ];

        return view('home', compact('upcomingEvents', 'nextEvent', 'photos', 'stats'));
    }
}
