<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveMemberRequest;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MemberController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $members = User::query()
            ->where('is_admin', false)
            ->withCount([
                'registrations',
                'registrations as active_registrations_count' => fn ($query) => $query->whereIn('status', Registration::ACTIVE_STATUSES),
            ])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($inner) use ($search): void {
                    $inner->whereLike('name', '%'.$search.'%')
                        ->orWhereLike('email', '%'.$search.'%')
                        ->orWhereLike('phone', '%'.$search.'%')
                        ->orWhereLike('city', '%'.$search.'%');
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $counts = [
            'all' => User::query()->where('is_admin', false)->count(),
            'linked' => User::query()->where('is_admin', false)->whereHas('registrations')->count(),
            'new' => User::query()->where('is_admin', false)->where('created_at', '>=', now()->startOfMonth())->count(),
        ];

        return view('admin.members.index', compact('members', 'search', 'counts'));
    }

    public function create(): View
    {
        $member = new User([
            'city' => 'Bandung',
        ]);

        return view('admin.members.create', compact('member'));
    }

    public function store(SaveMemberRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $member = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'city' => $validated['city'] ?? null,
            'password' => $validated['password'],
            'is_admin' => false,
        ]);

        return redirect()
            ->route('admin.members.index')
            ->with('success', 'Anggota "'.$member->name.'" berhasil ditambahkan.');
    }

    public function edit(User $member): View
    {
        $this->ensureCommunityMember($member);

        return view('admin.members.edit', compact('member'));
    }

    public function update(SaveMemberRequest $request, User $member): RedirectResponse
    {
        $this->ensureCommunityMember($member);

        $validated = $request->validated();

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'city' => $validated['city'] ?? null,
        ];

        if (filled($validated['password'] ?? null)) {
            $payload['password'] = $validated['password'];
        }

        $member->update($payload);

        return redirect()
            ->route('admin.members.index')
            ->with('success', 'Data anggota "'.$member->name.'" berhasil diperbarui.');
    }

    public function destroy(User $member): RedirectResponse
    {
        $this->ensureCommunityMember($member);

        $name = $member->name;

        $member->registrations()->update(['user_id' => null]);
        $member->delete();

        return redirect()
            ->route('admin.members.index')
            ->with('success', 'Anggota "'.$name.'" dihapus. Riwayat pendaftarannya tetap tersimpan tanpa tautan akun.');
    }

    private function ensureCommunityMember(User $member): void
    {
        if ($member->is_admin) {
            abort(404);
        }
    }
}
