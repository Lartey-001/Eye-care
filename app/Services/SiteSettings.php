<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Settings administrators can change without a deployment (§4.4 "Settings").
 *
 * Only the whitelisted keys below can be changed. Each overrides the matching config('eyecare.*') value,
 * whose .env/config value remains the default. Overrides are stored in the settings table, cached,
 * and applied when the application boots (and before each queued job, so workers see changes).
 * Deployment and security settings (rate limits, verification, upload limits, reference prefix)
 * stay in .env on purpose.
 */
class SiteSettings
{
    private const CACHE_KEY = 'site-settings.overrides';

    /**
     * Config values before any override was applied (the .env/config defaults).
     *
     * @var array<string, mixed>|null
     */
    private ?array $defaults = null;

    /**
     * key (under config "eyecare.") => definition.
     *
     * @return array<string, array{group: string, label: string, type: string, rules: list<string>, hint?: string}>
     */
    public static function definitions(): array
    {
        return [
            'company.name' => ['group' => 'Organisation details', 'label' => 'Organisation name', 'type' => 'text', 'rules' => ['required', 'string', 'max:100']],
            'company.short_name' => ['group' => 'Organisation details', 'label' => 'Short name', 'type' => 'text', 'rules' => ['required', 'string', 'max:40'], 'hint' => 'Shown large in the text logo, e.g. AcuVista.'],
            'company.motto' => ['group' => 'Organisation details', 'label' => 'Motto', 'type' => 'text', 'rules' => ['required', 'string', 'max:120']],
            'company.tagline' => ['group' => 'Organisation details', 'label' => 'Tagline', 'type' => 'text', 'rules' => ['required', 'string', 'max:200'], 'hint' => 'Shown on the home page and in search results.'],
            'company.email' => ['group' => 'Organisation details', 'label' => 'Public email address', 'type' => 'email', 'rules' => ['required', 'email', 'max:255']],
            'company.phone' => ['group' => 'Organisation details', 'label' => 'Public phone number', 'type' => 'tel', 'rules' => ['required', 'string', 'max:30', 'regex:/^[0-9+()\-\s]{6,30}$/']],
            'company.address' => ['group' => 'Organisation details', 'label' => 'Address', 'type' => 'text', 'rules' => ['required', 'string', 'max:255']],
            'company.hours' => ['group' => 'Organisation details', 'label' => 'Opening hours', 'type' => 'text', 'rules' => ['required', 'string', 'max:150']],
            'company.enquiries_email' => ['group' => 'Organisation details', 'label' => 'Email for website enquiries', 'type' => 'email', 'rules' => ['required', 'email', 'max:255'], 'hint' => 'Contact-form messages are sent here.'],

            'booking.client_cancellation_hours' => ['group' => 'Booking rules', 'label' => 'Clients can cancel until (hours before the activity)', 'type' => 'number', 'rules' => ['required', 'integer', 'min:0', 'max:720']],
            'booking.alternative_response_days' => ['group' => 'Booking rules', 'label' => 'Days a client has to answer a proposed alternative', 'type' => 'number', 'rules' => ['required', 'integer', 'min:1', 'max:60']],
            'booking.reminder_hours_before' => ['group' => 'Booking rules', 'label' => 'Send reminders this many hours before an activity', 'type' => 'number', 'rules' => ['required', 'integer', 'min:1', 'max:336']],
            'booking.feedback_link_days' => ['group' => 'Booking rules', 'label' => 'Days the feedback link stays valid', 'type' => 'number', 'rules' => ['required', 'integer', 'min:1', 'max:365']],

            'gallery.per_page' => ['group' => 'Gallery', 'label' => 'Photographs per page on the website', 'type' => 'number', 'rules' => ['required', 'integer', 'min:6', 'max:60']],
        ];
    }

    /**
     * Apply the stored overrides to the running configuration.
     */
    public function apply(): void
    {
        // Start from the defaults, so a removed override stops applying in long-running processes too.
        $values = array_merge($this->defaults(), $this->overrides());

        foreach ($values as $key => $value) {
            config(["eyecare.{$key}" => $value]);
        }

        // One source for the company name: Laravel's app name (email header and footer, two-factor app label) follows it.
        config(['app.name' => config('eyecare.company.name')]);
    }

    /**
     * The value currently in effect for every setting.
     *
     * @return array<string, mixed>
     */
    public function current(): array
    {
        $overrides = $this->overrides();

        return collect(self::definitions())->mapWithKeys(fn ($definition, $key) => [$key => $overrides[$key] ?? $this->defaults()[$key]])->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function defaults(): array
    {
        $this->captureDefaults();

        return $this->defaults;
    }

    /**
     * Save new values. A value equal to the default is stored as "no override", so a later change
     * to .env still takes effect. Returns the settings that changed: key => [old, new].
     *
     * @param  array<string, mixed>  $values
     * @return array<string, array{0: mixed, 1: mixed}>
     */
    public function save(array $values): array
    {
        $before = $this->current();
        $defaults = $this->defaults();
        $changes = [];

        DB::transaction(function () use ($values, $before, $defaults, &$changes): void {
            foreach (self::definitions() as $key => $definition) {
                if (! array_key_exists($key, $values)) {
                    continue;
                }

                $value = $definition['type'] === 'number' ? (int) $values[$key] : trim((string) $values[$key]);

                if ($value === $defaults[$key]) {
                    Setting::where('key', $key)->delete();
                } else {
                    Setting::updateOrCreate(['key' => $key], ['value' => $value]);
                }

                if ($value !== $before[$key]) {
                    $changes[$key] = [$before[$key], $value];
                }
            }
        });

        $this->forget();
        $this->apply();

        return $changes;
    }

    public function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Stored overrides for whitelisted keys only. Before the settings table exists (fresh install), none.
     *
     * @return array<string, mixed>
     */
    public function overrides(): array
    {
        try {
            $stored = Cache::rememberForever(self::CACHE_KEY, fn () => Setting::pluck('value', 'key')->all());
        } catch (QueryException) {
            return [];
        }

        return array_intersect_key($stored, self::definitions());
    }

    private function captureDefaults(): void
    {
        if ($this->defaults === null) {
            $this->defaults = collect(self::definitions())->mapWithKeys(fn ($definition, $key) => [$key => config("eyecare.{$key}")])->all();
        }
    }
}
