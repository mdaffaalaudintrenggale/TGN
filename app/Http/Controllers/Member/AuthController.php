<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterMemberRequest;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin(Request $request): View|RedirectResponse
    {
        if ($request->user()) {
            return redirect()->route($request->user()->is_admin ? 'admin.dashboard' : 'member.dashboard');
        }

        return view('member.login');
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

        if (! Auth::attempt(['email' => $email, 'password' => $credentials['password'], 'is_admin' => false], $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi salah.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()
            ->intended(route('member.dashboard'))
            ->with('success', 'Selamat datang kembali, '.Auth::user()->name.'.');
    }

    public function showRegister(Request $request): View|RedirectResponse
    {
        if ($request->user()) {
            return redirect()->route($request->user()->is_admin ? 'admin.dashboard' : 'member.dashboard');
        }

        return view('member.register');
    }

    public function register(RegisterMemberRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'city' => $validated['city'] ?? null,
            'password' => $validated['password'],
            'is_admin' => false,
        ]);

        Auth::login($user);

        $request->session()->regenerate();

        return redirect()
            ->route('member.dashboard')
            ->with('success', 'Akun anggota berhasil dibuat. Selamat bergabung, '.$user->name.'!');
    }

    public function logout(Request $request): RedirectResponse
    {
        if ($request->user() && ! $request->user()->is_admin) {
            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return redirect()
            ->route('home')
            ->with('success', 'Anda sudah keluar dari panel anggota.');
    }
}
