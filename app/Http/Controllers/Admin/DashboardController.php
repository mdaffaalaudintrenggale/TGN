<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\GalleryPhoto;
use App\Models\Registration;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $statusCounts = Registration::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $stats = [
            'total_events' => Event::query()->count(),
            'published_events' => Event::query()->published()->count(),
            'upcoming_events' => Event::query()->published()->upcoming()->count(),
            'total_registrations' => Registration::query()->count(),
            'pending' => (int) ($statusCounts[Registration::STATUS_PENDING] ?? 0),
            'confirmed' => (int) ($statusCounts[Registration::STATUS_CONFIRMED] ?? 0),
            'attended' => (int) ($statusCounts[Registration::STATUS_ATTENDED] ?? 0),
            'cancelled' => (int) ($statusCounts[Registration::STATUS_CANCELLED] ?? 0),
            'new_this_month' => Registration::query()->where('created_at', '>=', now()->startOfMonth())->count(),
            'photos' => GalleryPhoto::query()->count(),
            'paid' => Registration::query()->where('payment_status', Registration::PAYMENT_PAID)->count(),
            'review' => Registration::query()->where('payment_status', Registration::PAYMENT_REVIEW)->count(),
        ];

        $upcomingEvents = Event::query()
            ->published()
            ->upcoming()
            ->withCount('activeRegistrations')
            ->orderBy('starts_at')
            ->limit(5)
            ->get();

        $topEvents = Event::query()
            ->published()
            ->withCount('activeRegistrations')
            ->orderByDesc('active_registrations_count')
            ->limit(5)
            ->get();

        $recentRegistrations = Registration::query()
            ->with('event')
            ->latest()
            ->limit(8)
            ->get();

        return view('admin.dashboard', compact('stats', 'upcomingEvents', 'topEvents', 'recentRegistrations'));
    }
}
