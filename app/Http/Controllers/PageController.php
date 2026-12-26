<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\GalleryPhoto;
use App\Models\Registration;
use Illuminate\Contracts\View\View;

class PageController extends Controller
{
    public function about(): View
    {
        $stats = [
            'participants' => Registration::query()->whereIn('status', Registration::ACTIVE_STATUSES)->count(),
            'published_events' => Event::query()->published()->count(),
            'photos' => GalleryPhoto::query()->count(),
            'upcoming_events' => Event::query()->published()->upcoming()->count(),
        ];

        return view('pages.about', compact('stats'));
    }
}
