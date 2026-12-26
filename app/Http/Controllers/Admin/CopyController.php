<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateCopyRequest;
use App\Support\SiteSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class CopyController extends Controller
{
    public function edit(): View
    {
        $content = SiteSettings::all();
        $schema = SiteSettings::copySchema();

        return view('admin.copy.edit', compact('content', 'schema'));
    }

    public function update(UpdateCopyRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $input = is_array($validated['copy'] ?? null) ? $validated['copy'] : [];
        $content = SiteSettings::all();
        $copy = $content['copy'] ?? SiteSettings::copyDefaults();

        foreach (SiteSettings::copySchema() as $groupKey => $group) {
            foreach (array_keys($group['fields']) as $key) {
                if (array_key_exists($key, $input[$groupKey] ?? [])) {
                    $copy[$groupKey][$key] = trim((string) $input[$groupKey][$key]);
                } else {
                    $copy[$groupKey][$key] = $copy[$groupKey][$key] ?? $group['fields'][$key]['default'];
                }
            }
        }

        $content['copy'] = $copy;
        SiteSettings::save($content);

        return redirect()
            ->route('admin.copy.edit')
            ->with('success', 'Teks halaman berhasil disimpan.');
    }
}
