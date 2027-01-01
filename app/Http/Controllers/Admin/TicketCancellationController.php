<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Registration;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TicketCancellationController extends Controller
{
    public function index(Request $request): View
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'ip' => trim((string) $request->query('ip', '')),
        ];

        $cancelled = Registration::query()
            ->with('event')
            ->where('status', Registration::STATUS_CANCELLED)
            ->when($filters['q'] !== '', function ($query) use ($filters): void {
                $term = $filters['q'];
                $like = '%'.$term.'%';

                $query->where(function ($inner) use ($term, $like): void {
                    $inner->where('code', 'like', $like)
                        ->orWhere('full_name', 'like', $like)
                        ->orWhere('email', 'like', $like)
                        ->orWhere('ip_address', 'like', $like);

                    if (ctype_digit($term)) {
                        $inner->orWhere('id', (int) $term);
                    }
                });
            })
            ->when($filters['ip'] !== '', fn ($query) => $query->where('ip_address', $filters['ip']))
            ->orderByDesc('cancelled_at')
            ->orderByDesc('updated_at')
            ->paginate(15)
            ->withQueryString();

        $summary = [
            'cancelled' => Registration::query()->where('status', Registration::STATUS_CANCELLED)->count(),
            'cancelled_this_month' => Registration::query()
                ->where('status', Registration::STATUS_CANCELLED)
                ->where('cancelled_at', '>=', now()->startOfMonth())
                ->count(),
            'unique_ips' => Registration::query()
                ->where('status', Registration::STATUS_CANCELLED)
                ->whereNotNull('ip_address')
                ->distinct()
                ->count('ip_address'),
            'active' => Registration::query()
                ->whereIn('status', [Registration::STATUS_PENDING, Registration::STATUS_CONFIRMED])
                ->count(),
        ];

        $recentCancelledIps = Registration::query()
            ->where('status', Registration::STATUS_CANCELLED)
            ->whereNotNull('ip_address')
            ->selectRaw('ip_address, count(*) as total, max(cancelled_at) as last_cancelled_at')
            ->groupBy('ip_address')
            ->orderByDesc('total')
            ->limit(6)
            ->get();

        return view('admin.registrations.cancellations', compact('cancelled', 'filters', 'summary', 'recentCancelledIps'));
    }

    public function cancel(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'mode' => ['required', 'in:id,ip'],
            'identifier' => ['required', 'string', 'max:100'],
            'reason' => ['nullable', 'string', 'max:255'],
        ], [
            'mode.required' => 'Pilih metode pembatalan: ID atau IP.',
            'mode.in' => 'Metode pembatalan tidak dikenal.',
            'identifier.required' => 'Masukkan ID pendaftaran atau alamat IP.',
            'identifier.max' => 'ID atau IP terlalu panjang.',
            'reason.max' => 'Alasan pembatalan maksimal 255 karakter.',
        ]);

        $reason = trim((string) ($validated['reason'] ?? ''));
        $reason = $reason === '' ? null : Str::limit($reason, 255, '');
        $identifier = trim((string) $validated['identifier']);

        if ($validated['mode'] === 'id') {
            $this->cancelById($identifier, $reason);

            return back()->with('success', 'Tiket berhasil dibatalkan berdasarkan ID.');
        }

        $this->cancelByIp($identifier, $reason);

        return back()->with('success', 'Tiket dari alamat IP tersebut berhasil dibatalkan.');
    }

    private function cancelById(string $identifier, ?string $reason): void
    {
        if (! ctype_digit($identifier)) {
            throw ValidationException::withMessages([
                'identifier' => 'ID pendaftaran harus berupa angka.',
            ]);
        }

        $registration = Registration::query()->find((int) $identifier);

        if (! $registration) {
            throw ValidationException::withMessages([
                'identifier' => 'Pendaftaran dengan ID tersebut tidak ditemukan.',
            ]);
        }

        if ($registration->status === Registration::STATUS_ATTENDED) {
            throw ValidationException::withMessages([
                'identifier' => 'Peserta sudah tercatat hadir sehingga tiket tidak bisa dibatalkan.',
            ]);
        }

        if ($registration->status === Registration::STATUS_CANCELLED) {
            throw ValidationException::withMessages([
                'identifier' => 'Tiket pendaftaran ini sudah dibatalkan sebelumnya.',
            ]);
        }

        $registration->update([
            'status' => Registration::STATUS_CANCELLED,
            'cancelled_at' => now(),
            'cancellation_reason' => $reason,
        ]);
    }

    private function cancelByIp(string $identifier, ?string $reason): void
    {
        if (filter_var($identifier, FILTER_VALIDATE_IP) === false) {
            throw ValidationException::withMessages([
                'identifier' => 'Format alamat IP tidak valid. Contoh: 192.168.1.10.',
            ]);
        }

        $registrations = Registration::query()
            ->where('ip_address', $identifier)
            ->whereIn('status', [Registration::STATUS_PENDING, Registration::STATUS_CONFIRMED])
            ->get();

        if ($registrations->isEmpty()) {
            throw ValidationException::withMessages([
                'identifier' => 'Tidak ada tiket aktif yang tercatat dari alamat IP tersebut.',
            ]);
        }

        foreach ($registrations as $registration) {
            $registration->update([
                'status' => Registration::STATUS_CANCELLED,
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ]);
        }
    }
}
