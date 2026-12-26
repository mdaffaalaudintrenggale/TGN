<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateMemberProfileRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('member.profile', [
            'user' => $request->user(),
        ]);
    }

    public function update(UpdateMemberProfileRequest $request): RedirectResponse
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
        $user->email = $validated['email'];
        $user->phone = $validated['phone'] ?? null;
        $user->city = $validated['city'] ?? null;
        $user->save();

        return redirect()
            ->route('member.profile.edit')
            ->with('success', ! empty($validated['password'])
                ? 'Profil dan kata sandi berhasil diperbarui.'
                : 'Profil anggota berhasil diperbarui.');
    }
}
