<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Registration;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class EventController extends Controller
{
    public function index(Request $request): View
    {
        $waktu = (string) $request->query('waktu', 'akan-datang');
        $waktu = in_array($waktu, ['akan-datang', 'sudah-berlangsung', 'semua'], true) ? $waktu : 'akan-datang';

        $categories = Event::query()
            ->published()
            ->select('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        $kategori = trim((string) $request->query('kategori', ''));
        $kategori = $categories->contains($kategori) ? $kategori : '';

        $query = Event::query()
            ->published()
            ->withCount('activeRegistrations');

        if ($waktu === 'akan-datang') {
            $query->upcoming()->orderBy('starts_at');
        } elseif ($waktu === 'sudah-berlangsung') {
            $query->past()->orderByDesc('starts_at');
        } else {
            $query->orderBy('starts_at');
        }

        if ($kategori !== '') {
            $query->where('category', $kategori);
        }

        $events = $query->get();

        $counts = [
            'akan-datang' => Event::query()->published()->upcoming()->count(),
            'sudah-berlangsung' => Event::query()->published()->past()->count(),
            'semua' => Event::query()->published()->count(),
        ];

        return view('events.index', compact('events', 'categories', 'waktu', 'kategori', 'counts'));
    }

    public function show(Request $request, string $slug): View
    {
        $event = Event::query()
            ->published()
            ->where('slug', $slug)
            ->withCount('activeRegistrations')
            ->with(['galleryPhotos' => fn ($query) => $query->orderBy('sort_order')->limit(4)])
            ->firstOrFail();

        $otherEvents = Event::query()
            ->published()
            ->upcoming()
            ->whereKeyNot($event->id)
            ->withCount('activeRegistrations')
            ->orderBy('starts_at')
            ->limit(3)
            ->get();

        $canDownloadGpx = false;
        $user = $request->user();

        if ($event->hasGpx()) {
            if ($user?->is_admin) {
                $canDownloadGpx = true;
            } elseif ($user) {
                $canDownloadGpx = Registration::query()
                    ->where('event_id', $event->id)
                    ->where('user_id', $user->id)
                    ->whereIn('status', Registration::ACTIVE_STATUSES)
                    ->exists();
            }
        }

        return view('events.show', compact('event', 'otherEvents', 'canDownloadGpx'));
    }
}
