<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Totp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TwoFactorController extends Controller
{
    public function setup(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user?->is_admin) {
            abort(403);
        }

        if ($user->hasMfaEnabled()) {
            return back()->with('error', 'Verifikasi dua langkah sudah aktif.');
        }

        $user->two_factor_secret = Totp::generateSecret();
        $user->two_factor_recovery_codes = null;
        $user->two_factor_confirmed_at = null;
        $user->two_factor_last_used_step = null;
        $user->save();

        return redirect()
            ->route('admin.account.edit')
            ->with('success', 'Pindai kode QR dengan aplikasi autentikator, lalu masukkan kode 6 digit untuk mengaktifkan MFA.');
    }

    public function confirm(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'size:6', 'regex:/^[0-9]{6}$/'],
        ], [
            'code.required' => 'Masukkan kode 6 digit dari aplikasi autentikator.',
            'code.size' => 'Kode autentikator harus 6 digit.',
            'code.regex' => 'Kode autentikator hanya boleh berisi angka.',
        ]);

        $user = $request->user();

        if (! $user?->hasPendingMfaSetup()) {
            return redirect()
                ->route('admin.account.edit')
                ->with('error', 'Tidak ada proses pengaturan MFA yang sedang berjalan.');
        }

        $slice = Totp::verify((string) $user->two_factor_secret, (string) $validated['code']);

        if ($slice === null) {
            throw ValidationException::withMessages([
                'code' => 'Kode autentikator tidak valid atau sudah kedaluwarsa. Coba kode terbaru.',
            ]);
        }

        $recoveryCodes = [];

        for ($i = 0; $i < 8; $i++) {
            $recoveryCodes[] = strtoupper(Str::random(4).'-'.Str::random(4));
        }

        $user->two_factor_recovery_codes = array_map(
            static fn (string $code): string => Hash::make(strtoupper(preg_replace('/[^A-Z0-9]/i', '', $code) ?? '')),
            $recoveryCodes,
        );
        $user->two_factor_confirmed_at = now();
        $user->two_factor_last_used_step = $slice;
        $user->save();

        return redirect()
            ->route('admin.account.edit')
            ->with('success', 'Verifikasi dua langkah (MFA) berhasil diaktifkan. Simpan kode pemulihan di tempat aman.')
            ->with('mfa_recovery_codes', $recoveryCodes);
    }

    public function disable(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
        ], [
            'current_password.required' => 'Masukkan kata sandi saat ini untuk menonaktifkan MFA.',
        ]);

        $user = $request->user();

        if (! $user?->is_admin || ! Hash::check((string) $validated['current_password'], $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => 'Kata sandi saat ini belum benar.',
            ]);
        }

        $user->two_factor_secret = null;
        $user->two_factor_recovery_codes = null;
        $user->two_factor_confirmed_at = null;
        $user->two_factor_last_used_step = null;
        $user->save();

        return redirect()
            ->route('admin.account.edit')
            ->with('success', 'Verifikasi dua langkah (MFA) dinonaktifkan.');
    }
}
