<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\SiteSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Settings administrators may change (§4.4 "Settings"); see SiteSettings for the whitelist.
 */
class SettingsController extends Controller
{
    public function edit(SiteSettings $settings): View
    {
        Gate::authorize(Permission::ManageSettings->value);

        return view('admin.settings.edit', [
            'groups' => collect(SiteSettings::definitions())->groupBy('group', preserveKeys: true),
            'values' => $settings->current(),
            'defaults' => $settings->defaults(),
            'overridden' => array_keys($settings->overrides()),
        ]);
    }

    public function update(Request $request, SiteSettings $settings, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize(Permission::ManageSettings->value);

        $definitions = SiteSettings::definitions();

        // Form field names use "__" instead of "." (dots in input names mean nested arrays).
        $rules = collect($definitions)->mapWithKeys(fn ($definition, $key) => [self::field($key) => $definition['rules']])->all();
        $attributes = collect($definitions)->mapWithKeys(fn ($definition, $key) => [self::field($key) => mb_strtolower($definition['label'])])->all();
        $validated = $request->validate($rules, ['company__phone.regex' => 'Enter a valid phone number using digits, spaces, +, - or brackets.'], $attributes);

        $values = collect($definitions)->mapWithKeys(fn ($definition, $key) => [$key => $validated[self::field($key)]])->all();
        $changes = $settings->save($values);

        if ($changes !== []) {
            $audit->record('settings.updated', null,
                array_map(fn ($change) => $change[0], $changes),
                array_map(fn ($change) => $change[1], $changes),
                'Settings changed: '.implode(', ', array_map(fn ($key) => $definitions[$key]['label'], array_keys($changes))));
        }

        return redirect()->route('admin.settings.edit')->with('success', $changes === [] ? 'No changes to save.' : 'Settings saved. They apply straight away.');
    }

    public static function field(string $key): string
    {
        return str_replace('.', '__', $key);
    }
}
