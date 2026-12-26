<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Registration;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RegistrationController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->filters($request);
        $statuses = Registration::statusLabels();
        $events = Event::query()->orderByDesc('starts_at')->get(['id', 'title', 'starts_at']);

        $registrations = $this->filteredQuery($request)
            ->with('event')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $summary = $this->filteredQuery($request)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('admin.registrations.index', compact('registrations', 'statuses', 'events', 'filters', 'summary'));
    }

    public function update(Request $request, Registration $registration): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:'.implode(',', array_keys(Registration::statusLabels()))],
        ], [
            'status.required' => 'Pilih status pendaftar.',
            'status.in' => 'Status pendaftar tidak dikenal.',
        ]);

        $registration->update(['status' => $validated['status']]);

        return back()->with('success', 'Status '.$registration->full_name.' diubah menjadi '.strtolower($registration->statusLabel()).'.');
    }

    public function destroy(Registration $registration): RedirectResponse
    {
        $name = $registration->full_name;
        $registration->delete();

        return back()->with('success', 'Pendaftaran '.$name.' sudah dihapus.');
    }

    public function export(Request $request): StreamedResponse
    {
        $registrations = $this->filteredQuery($request)
            ->with('event')
            ->orderBy('event_id')
            ->orderBy('full_name')
            ->get();

        $filename = 'pendaftar-gelombang-run-'.now()->format('Ymd-His').'.csv';
        $statuses = Registration::statusLabels();

        return response()->streamDownload(function () use ($registrations, $statuses): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Kode tiket', 'Event', 'Tanggal event', 'Nama lengkap', 'Email', 'WhatsApp',
                'Gender', 'Tanggal lahir', 'Kontak darurat', 'Telepon darurat', 'Ukuran jersey',
                'Kategori', 'Catatan', 'Status', 'Waktu daftar',
            ], ',', '"', '');

            foreach ($registrations as $registration) {
                fputcsv($handle, [
                    $registration->code,
                    $registration->event?->title ?? '',
                    $registration->event?->starts_at?->format('Y-m-d H:i') ?? '',
                    $this->csvSafe($registration->full_name),
                    $this->csvSafe($registration->email),
                    $this->csvSafe($registration->phone),
                    $this->csvSafe($registration->gender ?? ''),
                    $registration->birth_date?->format('Y-m-d') ?? '',
                    $this->csvSafe($registration->emergency_name),
                    $this->csvSafe($registration->emergency_phone),
                    $registration->jersey_size ?? '',
                    $registration->category ?? '',
                    $this->csvSafe($registration->notes ?? ''),
                    $statuses[$registration->status] ?? $registration->status,
                    $registration->created_at?->format('Y-m-d H:i') ?? '',
                ], ',', '"', '');
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return array{event_id: string, status: string, q: string}
     */
    private function filters(Request $request): array
    {
        $status = (string) $request->query('status', '');
        $status = array_key_exists($status, Registration::statusLabels()) ? $status : '';

        $eventId = (string) $request->query('event_id', '');
        $eventId = ctype_digit($eventId) ? $eventId : '';

        return [
            'event_id' => $eventId,
            'status' => $status,
            'q' => trim((string) $request->query('q', '')),
        ];
    }

    /**
     * @return Builder<Registration>
     */
    private function filteredQuery(Request $request): Builder
    {
        $filters = $this->filters($request);

        return Registration::query()
            ->when($filters['event_id'] !== '', fn (Builder $query) => $query->where('event_id', (int) $filters['event_id']))
            ->when($filters['status'] !== '', fn (Builder $query) => $query->where('status', $filters['status']))
            ->when($filters['q'] !== '', function (Builder $query) use ($filters): void {
                $term = '%'.$filters['q'].'%';
                $query->where(function (Builder $inner) use ($term): void {
                    $inner->whereLike('full_name', $term)
                        ->orWhereLike('email', $term)
                        ->orWhereLike('code', $term)
                        ->orWhereLike('phone', $term);
                });
            });
    }

    private function csvSafe(string $value): string
    {
        $trimmed = ltrim($value);

        if ($trimmed !== '' && in_array($trimmed[0], ['=', '+', '-', '@'], true)) {
            return "'".$value;
        }

        return $value;
    }
}
