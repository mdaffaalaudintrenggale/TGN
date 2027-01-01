<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VisualEffectsTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_and_auth_layouts_include_the_page_skeleton_and_updated_assets(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-page-skeleton', false)
            ->assertSee('page-skeleton__card', false)
            ->assertSee('/css/public.css?v=18', false)
            ->assertSee('/js/site.js?v=14', false);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('data-page-skeleton', false)
            ->assertSee('/css/public.css?v=18', false)
            ->assertSee('/js/site.js?v=14', false);
    }

    public function test_admin_image_inputs_include_client_side_crop_dialog(): void
    {
        $script = (string) file_get_contents(public_path('js/site.js'));
        $adminCss = (string) file_get_contents(public_path('css/admin.css'));
        $publicCss = (string) file_get_contents(public_path('css/public.css'));
        $topography = (string) file_get_contents(public_path('js/topography.js'));

        $this->assertStringContainsString('input[type="file"][data-crop]', $script);
        $this->assertStringContainsString('crop-dialog', $script);
        $this->assertStringContainsString('canvas.toBlob', $script);
        $this->assertStringContainsString('DataTransfer', $script);
        $this->assertStringContainsString('data-crop-remove-bg', $script);
        $this->assertStringContainsString('removeCanvasBackground', $script);
        $this->assertStringContainsString('data-logo-remove-bg', $script);
        $this->assertStringContainsString('.crop-dialog {', $adminCss);
        $this->assertStringContainsString('.crop-box {', $adminCss);
        $this->assertStringContainsString('.crop-option {', $adminCss);
        $this->assertStringContainsString('.logo-bg-actions {', $adminCss);
        $this->assertStringContainsString('--color-silhouette', $publicCss);
        $this->assertStringContainsString('--color-silhouette', $topography);
        $this->assertMatchesRegularExpression('/\.gallery-item__zoom\s*\{[^}]*color:\s*#ffffff;/s', $publicCss);

        $this->actingAs(User::factory()->admin()->create());

        $this->get(route('admin.content.edit'))
            ->assertOk()
            ->assertSee('data-image-input data-crop', false)
            ->assertSee('data-logo-remove-bg', false)
            ->assertSee('Hapus latar belakang logo');

        $this->get(route('admin.event.create'))
            ->assertOk()
            ->assertSee('data-image-input data-crop', false);

        $this->get(route('admin.gallery.index'))
            ->assertOk()
            ->assertSee('data-image-input data-crop', false);
    }

    public function test_public_styles_define_skeleton_and_reveal_effects(): void
    {
        $stylesheet = (string) file_get_contents(public_path('css/public.css'));

        $this->assertStringContainsString('.skeleton {', $stylesheet);
        $this->assertStringContainsString('@keyframes skeleton-shimmer', $stylesheet);
        $this->assertStringContainsString('.page-skeleton {', $stylesheet);
        $this->assertStringContainsString('img.is-loading', $stylesheet);
        $this->assertStringContainsString('@keyframes reveal-fade-up', $stylesheet);
        $this->assertStringContainsString('@keyframes reveal-push', $stylesheet);
        $this->assertStringContainsString('.reveal-ready [data-reveal]', $stylesheet);
        $this->assertStringContainsString('prefers-reduced-motion: reduce', $stylesheet);
    }

    public function test_site_script_handles_skeleton_progress_and_reveal_animations(): void
    {
        $script = (string) file_get_contents(public_path('js/site.js'));

        $this->assertStringContainsString('data-page-skeleton', $script);
        $this->assertStringContainsString('is-page-loading', $script);
        $this->assertStringContainsString('IntersectionObserver', $script);
        $this->assertStringContainsString("'data-reveal'", $script);
        $this->assertStringContainsString('revealPushSelectors', $script);
        $this->assertStringContainsString('prefers-reduced-motion', $script);
        $this->assertStringContainsString("image.classList.add('is-loading')", $script);
    }

    public function test_logo_preview_styles_and_scripts_use_controlled_scale(): void
    {
        $publicCss = (string) file_get_contents(public_path('css/public.css'));
        $adminCss = (string) file_get_contents(public_path('css/admin.css'));
        $siteCss = (string) file_get_contents(public_path('css/site.css'));
        $script = (string) file_get_contents(public_path('js/site.js'));

        $this->assertStringContainsString('calc(34px * var(--brand-logo-scale, 1))', $publicCss);
        $this->assertStringContainsString('object-fit: contain;', $publicCss);
        $this->assertStringContainsString('.logo-size-control', $adminCss);
        $this->assertStringContainsString('.logo-preview', $adminCss);
        $this->assertStringContainsString('--logo-preview-base', $adminCss);
        $this->assertStringContainsString('calc(42px * var(--brand-logo-scale, 1))', $siteCss);
        $this->assertStringContainsString('data-logo-preview', $script);
        $this->assertStringContainsString('renderLogoPreview', $script);
        $this->assertStringContainsString('brand-logo-scale', $script);
        $this->assertMatchesRegularExpression('/\.rv-nav__logo\s*\{[^}]*width:\s*calc\(34px \* var\(--brand-logo-scale, 1\)\);[^}]*height:\s*calc\(34px \* var\(--brand-logo-scale, 1\)\);[^}]*border-radius:\s*0;/s', $publicCss);
        $this->assertMatchesRegularExpression('/\.brand-logo\s*\{[^}]*width:\s*calc\(42px \* var\(--brand-logo-scale, 1\)\);[^}]*height:\s*calc\(42px \* var\(--brand-logo-scale, 1\)\);[^}]*border-radius:\s*0;/s', $siteCss);
    }
}
