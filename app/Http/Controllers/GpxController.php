<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Registration;
use App\Support\GpxStorage;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class GpxController extends Controller
{
    public function __construct(private readonly GpxStorage $gpxStorage) {}

    public function download(Request $request, string $slug): Response
    {
        $event = Event::query()
            ->published()
            ->where('slug', $slug)
            ->firstOrFail();

        if (! $event->hasGpx()) {
            abort(404, 'Rute GPX belum tersedia untuk event ini.');
        }

        if (! $this->canDownload($request, $event)) {
            abort(403, 'Rute GPX hanya tersedia untuk peserta terdaftar event ini.');
        }

        return $this->gpxStorage->download($event->gpx_disk, $event->gpx_path, $event->gpx_name);
    }

    private function canDownload(Request $request, Event $event): bool
    {
        $user = $request->user();

        if ($user?->is_admin) {
            return true;
        }

        $ticket = strtoupper(trim((string) $request->query('tiket', '')));

        if ($ticket !== '') {
            $hasTicket = Registration::query()
                ->where('event_id', $event->id)
                ->where('code', $ticket)
                ->whereIn('status', Registration::ACTIVE_STATUSES)
                ->exists();

            if ($hasTicket) {
                return true;
            }
        }

        if (! $user) {
            return false;
        }

        return Registration::query()
            ->where('event_id', $event->id)
            ->where('user_id', $user->id)
            ->whereIn('status', Registration::ACTIVE_STATUSES)
            ->exists();
    }
}
