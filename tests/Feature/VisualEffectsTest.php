<?php

namespace Tests\Feature;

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
            ->assertSee('/css/public.css?v=12', false)
            ->assertSee('/js/site.js?v=9', false);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('data-page-skeleton', false)
            ->assertSee('/css/public.css?v=12', false)
            ->assertSee('/js/site.js?v=9', false);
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
}
