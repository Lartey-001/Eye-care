<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PasswordVisibilityToggleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_sign_in_password_has_one_accessible_toggle_that_cannot_submit_the_form(): void
    {
        $html = $this->get(route('login'))->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'data-password-toggle'));
        $this->assertStringContainsString('data-module="password-toggle"', $html);
        $this->assertMatchesRegularExpression('/<button\s+type="button"\s+data-password-toggle\s+aria-controls="password"\s+aria-pressed="false"\s+aria-label="Show password"/', $html);
        $this->assertStringContainsString('id="password"', $html);
        $this->assertStringContainsString('type="password"', $html);
    }

    public function test_registration_has_an_independent_toggle_for_each_password_field(): void
    {
        $html = $this->get(route('register'))->assertOk()->getContent();

        $this->assertSame(2, substr_count($html, 'data-password-toggle'));
        $this->assertStringContainsString('aria-controls="password"', $html);
        $this->assertStringContainsString('aria-controls="password_confirmation"', $html);
        $this->assertSame(2, substr_count($html, 'data-module="password-toggle"'), 'Each field has its own wrapper, so each toggles on its own.');
    }

    public function test_other_password_forms_are_unchanged(): void
    {
        $this->get(route('password.reset', 'any-token'))->assertOk()->assertDontSee('data-password-toggle', false);

        $this->actingAs(User::factory()->client()->create())
            ->get(route('password.confirm'))
            ->assertOk()
            ->assertDontSee('data-password-toggle', false);
    }
}
