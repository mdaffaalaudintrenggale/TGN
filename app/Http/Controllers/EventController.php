<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Registration;
use App\Support\PublicEvents;
use App\Support\PublicGallery;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class EventController extends Controller
{
    public function index(Request $request): View
    {
        $waktu = (string) $request->query('waktu', 'akan-datang');
        $waktu = in_array($waktu, ['akan-datang', 'sudah-berlangsung', 'semua'], true) ? $waktu : 'akan-datang';

        $allEvents = PublicEvents::all();

        $categories = $allEvents
            ->pluck('category')
            ->unique()
            ->sort()
            ->values();

        $kategori = trim((string) $request->query('kategori', ''));
        $kategori = $categories->contains($kategori) ? $kategori : '';

        $now = now();

        $counts = [
            'akan-datang' => $allEvents
                ->filter(fn (Event $event): bool => $event->starts_at->greaterThanOrEqualTo($now))
                ->count(),
            'sudah-berlangsung' => $allEvents
                ->filter(fn (Event $event): bool => $event->starts_at->lessThan($now))
                ->count(),
            'semua' => $allEvents->count(),
        ];

        $events = match ($waktu) {
            'sudah-berlangsung' => $allEvents
                ->filter(fn (Event $event): bool => $event->starts_at->lessThan($now))
                ->sortByDesc(fn (Event $event): int => $event->starts_at->getTimestamp())
                ->values(),
            'semua' => $allEvents->values(),
            default => $allEvents
                ->filter(fn (Event $event): bool => $event->starts_at->greaterThanOrEqualTo($now))
                ->values(),
        };

        if ($kategori !== '') {
            $events = $events->where('category', $kategori)->values();
        }

        return view('events.index', compact('events', 'categories', 'waktu', 'kategori', 'counts'));
    }

    public function show(Request $request, string $slug): View
    {
        $allEvents = PublicEvents::all();
        $found = $allEvents->firstWhere('slug', $slug);

        if (! $found instanceof Event) {
            abort(404);
        }

        $eagerGallery = PublicGallery::all()
            ->where('event_id', $found->id)
            ->sortBy('sort_order')
            ->take(4)
            ->values();

        $event = (clone $found)->setRelation('galleryPhotos', $eagerGallery);

        $now = now();

        $otherEvents = $allEvents
            ->filter(fn (Event $item): bool => $item->id !== $event->id && $item->starts_at->greaterThanOrEqualTo($now))
            ->take(3)
            ->values();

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
