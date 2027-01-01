<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEventRequest;
use App\Http\Requests\UpdateEventRequest;
use App\Models\Event;
use App\Support\FileCleanup;
use App\Support\GpxStorage;
use App\Support\ImageUploader;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class EventController extends Controller
{
    public function __construct(
        private readonly ImageUploader $imageUploader,
        private readonly GpxStorage $gpxStorage,
        private readonly FileCleanup $fileCleanup,
    ) {}

    public function index(Request $request): View
    {
        $status = (string) $request->query('status', '');
        $status = in_array($status, [Event::STATUS_PUBLISHED, Event::STATUS_DRAFT], true) ? $status : '';

        $waktu = (string) $request->query('waktu', '');
        $waktu = in_array($waktu, ['upcoming', 'past'], true) ? $waktu : '';

        $search = trim((string) $request->query('q', ''));

        $events = Event::query()
            ->withCount('activeRegistrations')
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($waktu === 'upcoming', fn ($query) => $query->upcoming())
            ->when($waktu === 'past', fn ($query) => $query->past())
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($inner) use ($search): void {
                    $inner->whereLike('title', '%'.$search.'%')
                        ->orWhereLike('location', '%'.$search.'%')
                        ->orWhereLike('category', '%'.$search.'%');
                });
            })
            ->orderByDesc('starts_at')
            ->paginate(10)
            ->withQueryString();

        $counts = [
            'all' => Event::query()->count(),
            'published' => Event::query()->where('status', Event::STATUS_PUBLISHED)->count(),
            'draft' => Event::query()->where('status', Event::STATUS_DRAFT)->count(),
        ];

        return view('admin.events.index', compact('events', 'status', 'waktu', 'search', 'counts'));
    }

    public function create(): View
    {
        $event = new Event([
            'category' => 'Road Run',
            'city' => 'Bandung',
            'distance_label' => '5 km',
            'price' => 0,
            'quota' => 50,
            'registration_open' => true,
            'status' => Event::STATUS_DRAFT,
            'featured' => false,
            'starts_at' => now()->addWeek()->setTime(5, 30),
            'ends_at' => now()->addWeek()->setTime(8, 30),
        ]);

        return view('admin.events.form', compact('event'));
    }

    public function store(StoreEventRequest $request): RedirectResponse
    {
        $payload = $this->payload($request);
        $payload['slug'] = $this->uniqueSlug($payload['title']);

        if ($request->hasFile('poster')) {
            $payload['poster_url'] = $this->imageUploader->store($request->file('poster'), 'poster')['url'];
        }

        if ($request->hasFile('gpx')) {
            $payload = array_merge($payload, $this->gpxStorage->store($request->file('gpx')));
        }

        $event = Event::query()->create($payload);

        return redirect()
            ->route('admin.event.index')
            ->with('success', 'Event "'.$event->title.'" berhasil dibuat.');
    }

    public function edit(Event $event): View
    {
        return view('admin.events.form', compact('event'));
    }

    public function update(UpdateEventRequest $request, Event $event): RedirectResponse
    {
        $payload = $this->payload($request);

        if ($payload['title'] !== $event->title) {
            $payload['slug'] = $this->uniqueSlug($payload['title'], $event->id);
        }

        $oldPoster = $event->poster_url;
        $oldGpxDisk = $event->gpx_disk;
        $oldGpxPath = $event->gpx_path;
        $gpxChanged = false;

        if ($request->boolean('remove_poster')) {
            $payload['poster_url'] = null;
        }

        if ($request->hasFile('poster')) {
            $payload['poster_url'] = $this->imageUploader->store($request->file('poster'), 'poster')['url'];
        }

        if ($request->boolean('remove_gpx')) {
            $payload['gpx_disk'] = null;
            $payload['gpx_path'] = null;
            $payload['gpx_name'] = null;
            $payload['gpx_size'] = null;
            $payload['gpx_preview'] = null;
            $gpxChanged = true;
        }

        if ($request->hasFile('gpx')) {
            $payload = array_merge($payload, $this->gpxStorage->store($request->file('gpx')));
            $gpxChanged = true;
        }

        $event->update($payload);

        if ($request->hasFile('poster') || $request->boolean('remove_poster')) {
            $this->fileCleanup->scheduleImage($oldPoster);
        }

        if ($gpxChanged) {
            $this->fileCleanup->scheduleGpx($oldGpxDisk, $oldGpxPath);
        }

        return redirect()
            ->route('admin.event.index')
            ->with('success', 'Event "'.$event->title.'" berhasil diperbarui.');
    }

    public function destroy(Event $event): RedirectResponse
    {
        $title = $event->title;
        $poster = $event->poster_url;
        $gpxDisk = $event->gpx_disk;
        $gpxPath = $event->gpx_path;

        $event->delete();
        $this->fileCleanup->scheduleImage($poster);
        $this->fileCleanup->scheduleGpx($gpxDisk, $gpxPath);

        return redirect()
            ->route('admin.event.index')
            ->with('success', 'Event "'.$title.'" beserta pendaftarannya sudah dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(StoreEventRequest $request): array
    {
        $validated = $request->validated();

        return [
            'title' => $validated['title'],
            'category' => $validated['category'],
            'excerpt' => $validated['excerpt'],
            'description' => $validated['description'],
            'highlights' => $this->parseLines($validated['highlights_text'] ?? ''),
            'rundown' => $this->parseRundown($validated['rundown_text'] ?? ''),
            'categories' => $this->parseCategories($validated['categories_text'] ?? ''),
            'starts_at' => $validated['starts_at'],
            'ends_at' => $validated['ends_at'] ?? null,
            'location' => $validated['location'],
            'city' => $validated['city'],
            'maps_url' => $validated['maps_url'] ?? null,
            'pickup_location' => $validated['pickup_location'] ?? null,
            'pickup_info' => $validated['pickup_info'] ?? null,
            'distance_label' => $validated['distance_label'],
            'price' => (int) $validated['price'],
            'quota' => (int) $validated['quota'],
            'registration_open' => $request->boolean('registration_open'),
            'status' => $validated['status'],
            'featured' => $request->boolean('featured'),
        ];
    }

    /**
     * @return list<string>
     */
    private function parseLines(string $text): array
    {
        $lines = preg_split('/\r\n|\r|\n/', $text) ?: [];

        return array_values(array_filter(array_map('trim', $lines), fn (string $line): bool => $line !== ''));
    }

    /**
     * @return list<string>
     */
    private function parseCategories(string $text): array
    {
        $parts = preg_split('/[,\r\n]+/', $text) ?: [];

        return array_values(array_unique(array_filter(array_map('trim', $parts), fn (string $part): bool => $part !== '')));
    }

    /**
     * @return list<array{time: string, activity: string}>
     */
    private function parseRundown(string $text): array
    {
        $rows = [];

        foreach ($this->parseLines($text) as $line) {
            $parts = preg_split('/\s*[|;]\s*/', $line, 2) ?: [];

            if (count($parts) < 2) {
                $parts = preg_split('/\s+/', $line, 2) ?: [];
            }

            $time = trim($parts[0] ?? '');
            $activity = trim($parts[1] ?? '');

            if ($time !== '' && $activity !== '') {
                $rows[] = ['time' => $time, 'activity' => $activity];
            }
        }

        return $rows;
    }

    private function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title);
        $base = $base !== '' ? Str::limit($base, 170, '') : 'event';
        $slug = $base;
        $counter = 2;

        while (Event::query()
            ->where('slug', $slug)
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists()) {
            $slug = $base.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}
