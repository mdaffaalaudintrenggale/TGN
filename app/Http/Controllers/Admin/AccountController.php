<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateAccountRequest;
use App\Support\QrCode;
use App\Support\SiteSettings;
use App\Support\Totp;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AccountController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();
        $mfaSecret = $user->hasPendingMfaSetup() ? (string) $user->two_factor_secret : null;
        $mfaQrSvg = null;

        if ($mfaSecret !== null) {
            $issuer = (string) (SiteSettings::all()['brand']['site_name'] ?? config('app.name', 'Gelombang Run'));
            $mfaQrSvg = QrCode::svg(
                Totp::otpauthUrl($issuer, (string) $user->email, $mfaSecret),
                200,
            );
        }

        return view('admin.account.edit', [
            'user' => $user,
            'mfaSecret' => $mfaSecret,
            'mfaQrSvg' => $mfaQrSvg,
        ]);
    }

    public function update(UpdateAccountRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $user = $request->user();

        if (! empty($validated['password'])) {
            if (! Hash::check((string) ($validated['current_password'] ?? ''), $user->password)) {
                throw ValidationException::withMessages([
                    'current_password' => 'Kata sandi saat ini belum benar.',
                ]);
            }

            $user->password = $validated['password'];
        }

        $user->name = $validated['name'];
        $user->email = strtolower($validated['email']);
        $user->save();

        return redirect()
            ->route('admin.account.edit')
            ->with('success', ! empty($validated['password'])
                ? 'Profil dan kata sandi berhasil diperbarui.'
                : 'Profil akun berhasil diperbarui.');
    }
}
