<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateContentRequest;
use App\Support\FileCleanup;
use App\Support\GpxStorage;
use App\Support\ImageUploader;
use App\Support\SiteSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class ContentController extends Controller
{
    public function __construct(
        private readonly ImageUploader $imageUploader,
        private readonly GpxStorage $gpxStorage,
        private readonly FileCleanup $fileCleanup,
    ) {}

    public function edit(): View
    {
        $content = SiteSettings::all();

        return view('admin.content.edit', compact('content'));
    }

    public function update(UpdateContentRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $current = SiteSettings::all();
        $defaults = SiteSettings::defaults();

        $homeGpx = array_merge($defaults['home_gpx'], $current['home_gpx'] ?? []);
        $oldHomeGpxDisk = $homeGpx['gpx_disk'] ?? null;
        $oldHomeGpxPath = $homeGpx['gpx_path'] ?? null;
        $homeGpxChanged = false;

        if ($request->boolean('home_gpx.remove_gpx')) {
            $homeGpx = array_merge($homeGpx, [
                'gpx_disk' => null,
                'gpx_path' => null,
                'gpx_name' => null,
                'gpx_size' => null,
                'gpx_preview' => null,
            ]);
            $homeGpxChanged = true;
        }

        if ($request->hasFile('home_gpx.gpx')) {
            $homeGpx = array_merge($homeGpx, $this->gpxStorage->store($request->file('home_gpx.gpx')));
            $homeGpxChanged = true;
        }

        if ($homeGpxChanged) {
            $this->fileCleanup->scheduleGpx($oldHomeGpxDisk, $oldHomeGpxPath);
        }

        foreach (['eyebrow', 'title', 'body', 'download_label', 'maps_label', 'maps_url'] as $field) {
            if (array_key_exists($field, $validated['home_gpx'] ?? [])) {
                $homeGpx[$field] = trim((string) ($validated['home_gpx'][$field] ?? ''));
            }
        }

        $logoUrl = $current['brand']['logo_url'] ?? null;
        $oldLogo = $logoUrl;
        $logoSize = SiteSettings::normalizeLogoSize(
            $validated['brand']['logo_size']
                ?? $current['brand']['logo_size']
                ?? SiteSettings::LOGO_SIZE_DEFAULT,
        );

        if ($request->boolean('brand.remove_logo')) {
            $logoUrl = null;
        }

        if ($request->hasFile('brand.logo')) {
            $logoUrl = $this->imageUploader->store($request->file('brand.logo'), 'logo')['url'];
        }

        if ($oldLogo !== $logoUrl && ($request->hasFile('brand.logo') || $request->boolean('brand.remove_logo'))) {
            $this->fileCleanup->scheduleImage($oldLogo);
        }

        $hero = $this->imageSection(
            $request,
            'hero',
            $current['hero'] ?? $defaults['hero'],
            $defaults['hero'],
            $validated['hero'],
        );

        $heroBackgroundUrl = $current['hero']['background_url'] ?? null;
        $oldHeroBackground = $heroBackgroundUrl;

        if ($request->boolean('hero.remove_background')) {
            $heroBackgroundUrl = null;
        }

        if ($request->hasFile('hero.background')) {
            $heroBackgroundUrl = $this->imageUploader->store($request->file('hero.background'), 'hero-bg')['url'];
        }

        if ($oldHeroBackground !== $heroBackgroundUrl && ($request->hasFile('hero.background') || $request->boolean('hero.remove_background'))) {
            $this->fileCleanup->scheduleImage($oldHeroBackground);
        }

        $hero['background_url'] = $heroBackgroundUrl;

        $about = $this->imageSection(
            $request,
            'about',
            $current['about'] ?? $defaults['about'],
            $defaults['about'],
            $validated['about'],
        );

        $mission = [];
        $missionTitles = $validated['mission_title'] ?? [];
        $missionBodies = $validated['mission_body'] ?? [];

        foreach ($missionTitles as $index => $title) {
            $title = trim((string) $title);
            $body = trim((string) ($missionBodies[$index] ?? ''));

            if ($title !== '' && $body !== '') {
                $mission[] = ['title' => $title, 'body' => $body];
            }
        }

        $values = [];
        $valueTitles = $validated['values_title'] ?? [];
        $valueBodies = $validated['values_body'] ?? [];

        foreach ($valueTitles as $index => $title) {
            $title = trim((string) $title);
            $body = trim((string) ($valueBodies[$index] ?? ''));

            if ($title !== '' && $body !== '') {
                $values[] = ['title' => $title, 'body' => $body];
            }
        }

        $schedule = [];
        $days = $validated['schedule_day'] ?? [];
        $times = $validated['schedule_time'] ?? [];
        $places = $validated['schedule_place'] ?? [];
        $types = $validated['schedule_type'] ?? [];

        foreach ($days as $index => $day) {
            $row = [
                'day' => trim((string) $day),
                'time' => trim((string) ($times[$index] ?? '')),
                'place' => trim((string) ($places[$index] ?? '')),
                'type' => trim((string) ($types[$index] ?? '')),
            ];

            if ($row['day'] !== '' && $row['time'] !== '' && $row['place'] !== '' && $row['type'] !== '') {
                $schedule[] = $row;
            }
        }

        $faq = [];
        $questions = $validated['faq_question'] ?? [];
        $answers = $validated['faq_answer'] ?? [];

        foreach ($questions as $index => $question) {
            $question = trim((string) $question);
            $answer = trim((string) ($answers[$index] ?? ''));

            if ($question !== '' && $answer !== '') {
                $faq[] = ['question' => $question, 'answer' => $answer];
            }
        }

        $theme = $current['theme'] ?? $defaults['theme'];

        foreach (array_keys($defaults['theme']) as $key) {
            if (! array_key_exists($key, $validated['theme'] ?? [])) {
                continue;
            }

            $value = strtolower(trim((string) $validated['theme'][$key]));

            if (preg_match('/^#[0-9a-f]{6}$/', $value) === 1) {
                $theme[$key] = $value;
            }
        }

        $themeLight = $current['theme_light'] ?? $defaults['theme_light'];

        foreach (array_keys($defaults['theme_light']) as $key) {
            if (! array_key_exists($key, $validated['theme_light'] ?? [])) {
                continue;
            }

            $value = strtolower(trim((string) $validated['theme_light'][$key]));

            if (preg_match('/^#[0-9a-f]{6}$/', $value) === 1) {
                $themeLight[$key] = $value;
            }
        }

        $appearance = array_merge($defaults['appearance'], $current['appearance'] ?? []);

        if (is_array($validated['appearance'] ?? null)) {
            $mode = (string) ($validated['appearance']['default_mode'] ?? $appearance['default_mode']);

            if (in_array($mode, ['dark', 'light'], true)) {
                $appearance['default_mode'] = $mode;
            }

            $font = (string) ($validated['appearance']['font'] ?? $appearance['font']);

            if (array_key_exists($font, SiteSettings::fontPresets())) {
                $appearance['font'] = $font;
            }

            $appearance['pattern'] = $request->boolean('appearance.pattern');

            if (array_key_exists('silhouette_color', $validated['appearance'])) {
                $silhouette = strtolower(trim((string) $validated['appearance']['silhouette_color']));

                if (preg_match('/^#[0-9a-f]{6}$/', $silhouette) === 1) {
                    $appearance['silhouette_color'] = $silhouette;
                }
            }
        }

        SiteSettings::save([
            'brand' => [
                'site_name' => $validated['brand']['site_name'],
                'tagline' => (string) ($validated['brand']['tagline'] ?? ''),
                'logo_url' => $logoUrl,
                'logo_size' => $logoSize,
                'footer_note' => (string) ($validated['brand']['footer_note'] ?? ''),
            ],
            'appearance' => $appearance,
            'hero' => $hero,
            'vision' => [
                'title' => $validated['vision']['title'],
                'body' => $validated['vision']['body'],
            ],
            'mission' => $mission,
            'about' => array_merge($about, ['values' => $values]),
            'home_gpx' => $homeGpx,
            'schedule' => $schedule,
            'faq' => $faq,
            'contact' => [
                'email' => (string) ($validated['contact']['email'] ?? ''),
                'whatsapp' => (string) $validated['contact']['whatsapp'],
                'instagram' => (string) ($validated['contact']['instagram'] ?? ''),
                'youtube' => (string) ($validated['contact']['youtube'] ?? ''),
                'x' => (string) ($validated['contact']['x'] ?? ''),
                'tiktok' => (string) ($validated['contact']['tiktok'] ?? ''),
                'strava' => (string) ($validated['contact']['strava'] ?? ''),
                'address' => (string) ($validated['contact']['address'] ?? ''),
                'maps_url' => (string) ($validated['contact']['maps_url'] ?? ''),
            ],
            'payment' => $current['payment'] ?? $defaults['payment'],
            'theme' => $theme,
            'theme_light' => $themeLight,
            'copy' => $current['copy'] ?? $defaults['copy'],
        ]);

        return redirect()
            ->route('admin.content.edit')
            ->with('success', 'Konten situs berhasil disimpan.');
    }

    /**
     * @param  array<string, mixed>  $current
     * @param  array<string, mixed>  $defaults
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function imageSection(UpdateContentRequest $request, string $key, array $current, array $defaults, array $input): array
    {
        $imageUrl = $current['image_url'] ?? $defaults['image_url'];
        $imageAlt = $input['image_alt'];
        $credit = (string) ($input['image_credit'] ?? '');
        $creditUrl = (string) ($input['image_credit_url'] ?? '');
        $oldImage = $imageUrl;

        if ($request->boolean($key.'.remove_image')) {
            $imageUrl = $defaults['image_url'];
            $imageAlt = $defaults['image_alt'];
            $credit = $defaults['image_credit'] ?? '';
            $creditUrl = $defaults['image_credit_url'] ?? '';
        }

        if ($request->hasFile($key.'.image')) {
            $imageUrl = $this->imageUploader->store($request->file($key.'.image'), $key)['url'];
        }

        if ($oldImage !== $imageUrl && ($request->hasFile($key.'.image') || $request->boolean($key.'.remove_image'))) {
            $this->fileCleanup->scheduleImage($oldImage);
        }

        $section = [
            'title' => $input['title'],
            'image_url' => $imageUrl,
            'image_alt' => $imageAlt,
            'image_credit' => $credit,
            'image_credit_url' => $creditUrl,
        ];

        if ($key === 'hero') {
            $section['sentence'] = $input['sentence'];
        }

        if ($key === 'about') {
            $section['body'] = $input['body'];
        }

        return $section;
    }
}
