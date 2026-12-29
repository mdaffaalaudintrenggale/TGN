<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PasswordToggleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  list<string>  $targets
     */
    private function assertPasswordToggles(string $html, array $targets): void
    {
        $this->assertSame(count($targets), substr_count($html, 'data-password-toggle'));
        $this->assertSame(count($targets), substr_count($html, 'type="password"'));
        $this->assertStringContainsString('class="password-toggle"', $html);
        $this->assertStringContainsString('aria-label="Tampilkan kata sandi"', $html);
        $this->assertStringContainsString('aria-pressed="false"', $html);
        $this->assertStringContainsString('password-toggle__icon--show', $html);
        $this->assertStringContainsString('password-toggle__icon--hide', $html);

        foreach ($targets as $target) {
            $this->assertStringContainsString('aria-controls="'.$target.'"', $html);
        }
    }

    public function test_auth_pages_render_password_toggle_for_every_password_input(): void
    {
        $login = $this->get(route('login'))->assertOk()->getContent();
        $this->assertPasswordToggles($login, ['password']);

        $memberLogin = $this->get(route('member.login'))->assertOk()->getContent();
        $this->assertPasswordToggles($memberLogin, ['password']);

        $register = $this->get(route('member.register'))->assertOk()->getContent();
        $this->assertPasswordToggles($register, ['password', 'password_confirmation']);
    }

    public function test_member_profile_password_inputs_have_toggle_buttons(): void
    {
        $member = User::factory()->create();

        $html = $this->actingAs($member)
            ->get(route('member.profile.edit'))
            ->assertOk()
            ->getContent();

        $this->assertPasswordToggles($html, ['current_password', 'password', 'password_confirmation']);
    }

    public function test_admin_account_and_member_forms_have_password_toggle_buttons(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();

        $account = $this->actingAs($admin)
            ->get(route('admin.account.edit'))
            ->assertOk()
            ->getContent();
        $this->assertPasswordToggles($account, ['current_password', 'password', 'password_confirmation']);

        $create = $this->actingAs($admin)
            ->get(route('admin.members.create'))
            ->assertOk()
            ->getContent();
        $this->assertPasswordToggles($create, ['password', 'password_confirmation']);

        $edit = $this->actingAs($admin)
            ->get(route('admin.members.edit', $member))
            ->assertOk()
            ->getContent();
        $this->assertPasswordToggles($edit, ['password', 'password_confirmation']);
    }

    public function test_password_toggle_assets_are_present(): void
    {
        $script = file_get_contents(public_path('js/site.js'));
        $publicCss = file_get_contents(public_path('css/public.css'));
        $siteCss = file_get_contents(public_path('css/site.css'));

        $this->assertStringContainsString('data-password-toggle', $script);
        $this->assertStringContainsString("input.type = reveal ? 'text' : 'password';", $script);
        $this->assertStringContainsString('Sembunyikan kata sandi', $script);
        $this->assertStringContainsString('.password-toggle', $publicCss);
        $this->assertStringContainsString('.password-toggle', $siteCss);
    }
}
