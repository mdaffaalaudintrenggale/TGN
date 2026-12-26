<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Registration;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $registrations = Registration::query()
            ->where('user_id', $request->user()->id)
            ->with('event')
            ->latest()
            ->get();

        return view('member.dashboard', [
            'user' => $request->user(),
            'registrations' => $registrations,
        ]);
    }

    public function claimTicket(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30'],
        ], [
            'code.required' => 'Kode tiket wajib diisi.',
            'code.max' => 'Kode tiket terlalu panjang.',
        ]);

        $code = strtoupper(trim($validated['code']));
        $user = $request->user();

        $registration = Registration::query()
            ->where('code', $code)
            ->first();

        if (! $registration) {
            throw ValidationException::withMessages([
                'code' => 'Kode tiket tidak ditemukan. Periksa kembali penulisan kode Anda.',
            ]);
        }

        if (strtolower(trim($registration->email)) !== strtolower(trim($user->email))) {
            throw ValidationException::withMessages([
                'code' => 'Kode tiket ini terdaftar dengan email lain. Pastikan email akun Anda sama dengan email saat mendaftar.',
            ]);
        }

        if ($registration->user_id !== null && (int) $registration->user_id !== (int) $user->id) {
            throw ValidationException::withMessages([
                'code' => 'Tiket ini sudah tertaut ke akun anggota lain.',
            ]);
        }

        if ((int) $registration->user_id === (int) $user->id) {
            return redirect()
                ->route('member.dashboard')
                ->with('success', 'Tiket '.$registration->code.' sudah tertaut di akun Anda.');
        }

        $registration->user_id = $user->id;
        $registration->save();

        return redirect()
            ->route('member.dashboard')
            ->with('success', 'Tiket '.$registration->code.' berhasil ditautkan ke akun Anda.');
    }
}
