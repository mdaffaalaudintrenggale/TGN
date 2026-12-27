<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateCopyRequest;
use App\Support\SiteSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CopyController extends Controller
{
    public function edit(Request $request): View
    {
        $content = SiteSettings::all();
        $schema = SiteSettings::copySchema();
        $groups = [];

        foreach ($schema as $groupKey => $group) {
            $groups[$groupKey] = $group['label'];
        }

        $requestedGroup = (string) $request->query('halaman', '');
        $activeGroup = array_key_exists($requestedGroup, $schema)
            ? $requestedGroup
            : (array_key_exists('home', $schema) ? 'home' : (string) array_key_first($schema));

        return view('admin.copy.edit', [
            'content' => $content,
            'schema' => $schema,
            'groups' => $groups,
            'activeGroup' => $activeGroup,
            'active' => $schema[$activeGroup],
        ]);
    }

    public function update(UpdateCopyRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $input = is_array($validated['copy'] ?? null) ? $validated['copy'] : [];
        $content = SiteSettings::all();
        $copy = $content['copy'] ?? SiteSettings::copyDefaults();
        $schema = SiteSettings::copySchema();
        $requestedGroup = (string) $request->input('halaman', '');
        $activeGroup = array_key_exists($requestedGroup, $schema)
            ? $requestedGroup
            : (array_key_exists('home', $schema) ? 'home' : (string) array_key_first($schema));

        foreach ($schema as $groupKey => $group) {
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
            ->route('admin.copy.edit', ['halaman' => $activeGroup])
            ->with('success', 'Teks halaman berhasil disimpan.');
    }
}
