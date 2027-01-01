<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Totp;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin(Request $request): View|RedirectResponse
    {
        if ($request->user()?->is_admin) {
            return redirect()->route('admin.dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email belum benar.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $email = strtolower(trim($credentials['email']));
        $user = User::query()
            ->where('email', $email)
            ->where('is_admin', true)
            ->first();

        if (! $user || ! Hash::check((string) $credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi salah, atau akun ini bukan pengelola situs.',
            ]);
        }

        $remember = $request->boolean('remember');

        if ($user->hasMfaEnabled()) {
            $request->session()->put('mfa.pending_user_id', $user->id);
            $request->session()->put('mfa.remember', $remember);
            $request->session()->regenerate();

            return redirect()
                ->route('login.mfa')
                ->with('success', 'Masukkan kode verifikasi dua langkah untuk melanjutkan.');
        }

        Auth::login($user, $remember);
        $request->session()->regenerate();

        return redirect()
            ->intended(route('admin.dashboard'))
            ->with('success', 'Selamat datang kembali, '.$user->name.'.');
    }

    public function showMfaChallenge(Request $request): View|RedirectResponse
    {
        if ($request->user()?->is_admin) {
            return redirect()->route('admin.dashboard');
        }

        if (! $request->session()->has('mfa.pending_user_id')) {
            return redirect()
                ->route('login')
                ->with('error', 'Silakan masuk dengan email dan kata sandi terlebih dahulu.');
        }

        return view('auth.mfa');
    }

    public function verifyMfaChallenge(Request $request): RedirectResponse
    {
        $pendingUserId = $request->session()->get('mfa.pending_user_id');

        if (! $pendingUserId) {
            return redirect()
                ->route('login')
                ->with('error', 'Sesi verifikasi berakhir. Silakan masuk kembali.');
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40'],
        ], [
            'code.required' => 'Masukkan kode verifikasi dari aplikasi autentikator atau kode pemulihan.',
            'code.max' => 'Kode verifikasi terlalu panjang.',
        ]);

        $user = User::query()
            ->whereKey((int) $pendingUserId)
            ->where('is_admin', true)
            ->first();

        if (! $user || ! $user->hasMfaEnabled()) {
            $request->session()->forget(['mfa.pending_user_id', 'mfa.remember']);

            return redirect()
                ->route('login')
                ->with('error', 'Akun tidak lagi memerlukan verifikasi dua langkah. Silakan masuk kembali.');
        }

        $code = trim((string) $validated['code']);
        $verified = false;

        if (preg_match('/^[0-9]{6}$/', $code) === 1) {
            $slice = Totp::verify((string) $user->two_factor_secret, $code, 1);
            $lastSlice = $user->two_factor_last_used_step;

            if ($slice !== null && ($lastSlice === null || $slice > $lastSlice)) {
                $user->two_factor_last_used_step = $slice;
                $user->save();
                $verified = true;
            }
        } else {
            $normalized = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $code) ?? '');
            $hashes = $user->two_factor_recovery_codes ?? [];

            foreach ($hashes as $index => $hash) {
                if (is_string($hash) && Hash::check($normalized, $hash)) {
                    unset($hashes[$index]);
                    $user->two_factor_recovery_codes = array_values($hashes);
                    $user->save();
                    $verified = true;
                    break;
                }
            }
        }

        if (! $verified) {
            throw ValidationException::withMessages([
                'code' => 'Kode verifikasi salah atau sudah pernah dipakai. Coba kode terbaru.',
            ]);
        }

        $remember = (bool) $request->session()->pull('mfa.remember', false);
        $request->session()->forget('mfa.pending_user_id');
        $request->session()->regenerate();

        Auth::login($user, $remember);

        return redirect()
            ->intended(route('admin.dashboard'))
            ->with('success', 'Verifikasi berhasil. Selamat datang kembali, '.$user->name.'.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('home')
            ->with('success', 'Anda sudah keluar dari panel admin.');
    }
}
