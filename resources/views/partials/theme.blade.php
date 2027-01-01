@php
    $themeVariables = [
        'paper' => '--color-paper',
        'paper_2' => '--color-paper-2',
        'paper_3' => '--color-paper-3',
        'ink' => '--color-ink',
        'ink_2' => '--color-ink-2',
        'muted' => '--color-muted',
        'rule' => '--color-rule',
        'accent' => '--color-accent',
        'accent_2' => '--color-accent-2',
        'accent_ink' => '--color-accent-ink',
        'card' => '--color-card',
        'card_soft' => '--color-card-soft',
        'card_ink' => '--color-card-ink',
        'frame' => '--color-frame',
    ];
    $themeDefaults = \App\Support\SiteSettings::themeDefaults();
    $themeLightDefaults = \App\Support\SiteSettings::themeLightDefaults();
    $themeColors = $site['theme'] ?? [];
    $themeLightColors = $site['theme_light'] ?? [];
    $fontPresets = \App\Support\SiteSettings::fontPresets();
    $fontKey = (string) ($site['appearance']['font'] ?? 'manrope');
    $font = $fontPresets[$fontKey] ?? $fontPresets['manrope'];
    $safeColor = static function (mixed $value, string $fallback): string {
        $color = strtolower(trim((string) $value));

        return preg_match('/^#[0-9a-f]{6}$/', $color) === 1 ? $color : $fallback;
    };
    $silhouetteColor = $safeColor(
        $site['appearance']['silhouette_color'] ?? null,
        $themeDefaults['silhouette_color'] ?? '#c6b1ff',
    );
@endphp
<style id="site-theme">
:root {
@foreach ($themeVariables as $themeKey => $themeVariable)
    {{ $themeVariable }}: {{ $safeColor($themeColors[$themeKey] ?? null, $themeDefaults[$themeKey] ?? '#000000') }};
@endforeach
    --font-display: {!! $font['display'] !!};
    --font-body: {!! $font['body'] !!};
    --font-outlier: var(--font-display);
    --weight-body: {{ $font['weight_body'] }};
    --weight-bold: {{ $font['weight_bold'] }};
    --display-weight: {{ $font['display_weight'] }};
    --color-silhouette: {{ $silhouetteColor }};
    --pattern-opacity: 0.10;
    color-scheme: dark;
}
html[data-theme="light"] {
@foreach ($themeVariables as $themeKey => $themeVariable)
    {{ $themeVariable }}: {{ $safeColor($themeLightColors[$themeKey] ?? null, $themeLightDefaults[$themeKey] ?? '#ffffff') }};
@endforeach
    --color-focus: #fe118f;
    --color-field-border: #b9b0a2;
    --color-field-bg: #ffffff;
    --color-card-muted: #5f594f;
    --color-card-rule-strong: #8f887c;
    --shadow-card: 0 18px 40px -24px oklch(30% 0.02 60 / 0.32);
    --shadow-pop: 0 28px 60px -28px oklch(25% 0.03 60 / 0.38);
    --shadow-glow: 0 32px 80px -44px oklch(55% 0.18 300 / 0.35);
    --color-silhouette: {{ $silhouetteColor }};
    --pattern-opacity: 0.20;
    color-scheme: light;
}
</style>
