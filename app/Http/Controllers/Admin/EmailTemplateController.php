<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\NotificationTemplate;
use App\Services\AuditLogger;
use App\Services\EmailTemplates;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Editable wording for the emails sent to requesters (§4.4 "Notifications"). Only the subject line
 * and opening message can be changed; "Reset" returns an email to the standard wording.
 */
class EmailTemplateController extends Controller
{
    public function index(): View
    {
        Gate::authorize(Permission::ManageTemplates->value);

        return view('admin.email-templates.index', [
            'definitions' => EmailTemplates::definitions(),
            'templates' => NotificationTemplate::with('editor')->get()->keyBy('key'),
        ]);
    }

    public function edit(string $key, EmailTemplates $templates): View
    {
        Gate::authorize(Permission::ManageTemplates->value);
        abort_unless(EmailTemplates::isEditable($key), 404);

        $template = NotificationTemplate::firstWhere('key', $key);
        $sample = $templates->sampleBooking();

        return view('admin.email-templates.edit', [
            'key' => $key,
            'definition' => EmailTemplates::definitions()[$key],
            'template' => $template,
            'placeholders' => EmailTemplates::PLACEHOLDERS,
            'preview' => $template ? [
                'subject' => $templates->subject($template->subject, $sample),
                'message' => Str::markdown($templates->message($template->body, $sample), ['html_input' => 'escape', 'allow_unsafe_links' => false]),
            ] : null,
        ]);
    }

    public function update(Request $request, string $key, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize(Permission::ManageTemplates->value);
        abort_unless(EmailTemplates::isEditable($key), 404);

        $knownPlaceholders = function (string $attribute, mixed $value, Closure $fail): void {
            $unknown = EmailTemplates::unknownPlaceholders((string) $value);
            if ($unknown !== []) {
                $fail('Unknown placeholder: {{ '.implode(' }}, {{ ', $unknown).' }}. Use only the placeholders listed.');
            }
        };

        $data = $request->validate([
            'subject' => ['required', 'string', 'max:200', 'not_regex:/[\r\n]/', $knownPlaceholders],
            'body' => ['required', 'string', 'max:5000', $knownPlaceholders],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        $data['is_active'] = (bool) ($data['is_active'] ?? false);

        $template = NotificationTemplate::firstOrNew(['key' => $key]);
        $before = $template->exists ? $template->only(['subject', 'body', 'is_active']) : [];

        $template->fill($data + ['name' => EmailTemplates::definitions()[$key]['name']]);
        $template->forceFill(['updated_by' => $request->user()->id])->save();

        $audit->record('email_template.updated', $template, $before, $template->only(['subject', 'body', 'is_active']), 'Email wording changed: '.$template->name);

        return redirect()->route('admin.email-templates.edit', $key)->with('success', $data['is_active']
            ? 'Saved. This wording is now used for new emails.'
            : 'Saved as a draft. The standard wording is still used until you switch it on.');
    }

    public function destroy(string $key, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize(Permission::ManageTemplates->value);
        abort_unless(EmailTemplates::isEditable($key), 404);

        $template = NotificationTemplate::firstWhere('key', $key);

        if ($template) {
            $audit->record('email_template.reset', $template, $template->only(['subject', 'body', 'is_active']), [], 'Email wording reset to standard: '.$template->name);
            $template->delete();
        }

        return redirect()->route('admin.email-templates.edit', $key)->with('success', 'The standard wording is used again.');
    }
}
