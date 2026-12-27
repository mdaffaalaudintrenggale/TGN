<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Registration;
use App\Support\GpxStorage;
use App\Support\SiteSettings;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class GpxController extends Controller
{
    public function __construct(private readonly GpxStorage $gpxStorage) {}

    public function home(): Response
    {
        $gpx = SiteSettings::all()['home_gpx'] ?? null;

        if (! is_array($gpx) || blank($gpx['gpx_disk'] ?? null) || blank($gpx['gpx_path'] ?? null)) {
            abort(404, 'Rute GPX beranda belum tersedia.');
        }

        return $this->gpxStorage->download(
            (string) $gpx['gpx_disk'],
            (string) $gpx['gpx_path'],
            isset($gpx['gpx_name']) ? (string) $gpx['gpx_name'] : null,
        );
    }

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
