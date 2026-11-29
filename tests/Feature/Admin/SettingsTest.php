<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\Setting;
use App\Models\User;
use App\Services\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->adminWithTwoFactor()->create();
    }

    /**
     * The current values as form input, with some overridden.
     *
     * @param  array<string, mixed>  $overrides  setting key => value
     * @return array<string, mixed>
     */
    private function form(array $overrides = []): array
    {
        $values = array_merge(app(SiteSettings::class)->current(), $overrides);

        return collect($values)->mapWithKeys(fn ($value, $key) => [str_replace('.', '__', $key) => $value])->all();
    }

    public function test_the_settings_page_shows_the_current_values(): void
    {
        Setting::create(['key' => 'company.phone', 'value' => '+233 30 000 0000']);
        app(SiteSettings::class)->forget();

        $this->actingAs($this->admin)->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee(['Organisation details', 'Booking rules', 'Gallery'])
            ->assertSee('value="+233 30 000 0000"', false)
            ->assertSee('name="booking__client_cancellation_hours"', false);
    }

    public function test_saved_settings_apply_straight_away_and_are_audited(): void
    {
        $this->actingAs($this->admin)->put(route('admin.settings.update'), $this->form([
            'company.phone' => '+233 24 123 4567',
            'booking.client_cancellation_hours' => '72',
        ]))->assertRedirect(route('admin.settings.edit'))->assertSessionHas('success', 'Settings saved. They apply straight away.');

        $this->assertSame('+233 24 123 4567', config('eyecare.company.phone'));
        $this->assertSame(72, config('eyecare.booking.client_cancellation_hours'));
        $this->assertSame(['booking.client_cancellation_hours', 'company.phone'], Setting::orderBy('key')->pluck('key')->all());

        $this->get(route('contact'))->assertSee('+233 24 123 4567');

        $log = AuditLog::sole();
        $this->assertSame('settings.updated', $log->action);
        $this->assertSame(72, $log->new_values['booking.client_cancellation_hours']);
        $this->assertSame(48, $log->old_values['booking.client_cancellation_hours']);
    }

    public function test_stored_settings_are_applied_when_the_application_starts(): void
    {
        Setting::create(['key' => 'booking.feedback_link_days', 'value' => 10]);
        Setting::create(['key' => 'demo.user_password', 'value' => 'not-allowed']);
        $settings = app(SiteSettings::class);
        $settings->forget();

        $settings->apply();

        $this->assertSame(10, config('eyecare.booking.feedback_link_days'));
        $this->assertNotSame('not-allowed', config('eyecare.demo.user_password'), 'Only whitelisted settings are applied.');
    }

    public function test_setting_a_value_back_to_its_default_removes_the_override(): void
    {
        $this->actingAs($this->admin)->put(route('admin.settings.update'), $this->form(['gallery.per_page' => 24]));
        $this->assertSame(1, Setting::count());

        $this->put(route('admin.settings.update'), $this->form(['gallery.per_page' => 12]));

        $this->assertSame(0, Setting::count());
        $this->assertSame(12, config('eyecare.gallery.per_page'));
    }

    public function test_saving_without_changes_records_nothing(): void
    {
        $this->actingAs($this->admin)->put(route('admin.settings.update'), $this->form())->assertSessionHas('success', 'No changes to save.');

        $this->assertSame(0, AuditLog::count());
    }

    public function test_settings_are_validated(): void
    {
        $this->actingAs($this->admin)->put(route('admin.settings.update'), $this->form([
            'company.email' => 'not-an-email',
            'company.name' => '',
            'booking.alternative_response_days' => 0,
            'gallery.per_page' => 1000,
        ]))->assertSessionHasErrors(['company__email', 'company__name', 'booking__alternative_response_days', 'gallery__per_page']);

        $this->assertSame(0, Setting::count());
    }

    public function test_clients_cannot_change_settings(): void
    {
        $this->actingAs(User::factory()->client()->create());

        $this->get(route('admin.settings.edit'))->assertForbidden();
        $this->put(route('admin.settings.update'), $this->form(['company.name' => 'Hijacked']))->assertForbidden();

        $this->assertSame(0, Setting::count());
    }
}
