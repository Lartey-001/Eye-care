<x-layouts.admin :title="$definition['name']">
    <a href="{{ route('admin.email-templates.index') }}" class="inline-flex min-h-9 items-center gap-1 text-sm font-medium text-slate-600 hover:text-ink-950">
        <x-ui.icon name="chevron-left" class="size-4" /> All emails
    </a>

    <x-ui.page-header class="mt-4" :title="$definition['name']" :description="$definition['sent']">
        <x-slot:actions>
            @if ($template?->is_active)
                <x-ui.badge tone="success" class="px-3 py-1 text-sm">Custom wording in use</x-ui.badge>
            @elseif ($template)
                <x-ui.badge tone="warning" class="px-3 py-1 text-sm">Draft: standard wording in use</x-ui.badge>
            @else
                <x-ui.badge tone="neutral" class="px-3 py-1 text-sm">Standard wording in use</x-ui.badge>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mt-8 grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-ui.card title="Wording">
                <form method="POST" action="{{ route('admin.email-templates.update', $key) }}" class="space-y-5">
                    @csrf
                    @method('PUT')
                    <x-form.input name="subject" label="Subject line" :value="$template?->subject" required maxlength="200" />
                    <x-form.textarea name="body" label="Opening message" rows="8" :value="$template?->body" hint="Replaces the first paragraph of the standard email. Leave a blank line between paragraphs. **Bold** text is supported." />
                    <x-form.checkbox name="is_active" label="Use this wording for new emails" description="Untick to keep it as a draft while the standard wording is used." :checked="$template?->is_active ?? true" />
                    <div class="flex flex-wrap gap-3">
                        <x-ui.button>Save wording</x-ui.button>
                    </div>
                </form>

                @if ($template)
                    <details class="mt-6 border-t border-slate-100 pt-4 [&_summary::-webkit-details-marker]:hidden">
                        <summary class="cursor-pointer list-none text-sm font-semibold text-red-700 hover:underline">Reset to standard wording…</summary>
                        <form method="POST" action="{{ route('admin.email-templates.destroy', $key) }}" class="mt-3">
                            @csrf
                            @method('DELETE')
                            <p class="text-sm text-slate-600">Your custom wording will be deleted.</p>
                            <x-ui.button variant="danger" size="sm" class="mt-3">Yes, reset</x-ui.button>
                        </form>
                    </details>
                @endif
            </x-ui.card>

            @if ($preview)
                <x-ui.card title="Preview" description="With example booking details. The booking details, links and signature follow below this message in the real email.">
                    <p class="text-sm text-slate-500">Subject</p>
                    <p class="mt-0.5 font-medium text-ink-950">{{ $preview['subject'] }}</p>
                    <p class="mt-5 text-sm text-slate-500">Message</p>
                    <div class="mt-1 space-y-3 rounded-lg bg-slate-50 px-4 py-3 text-sm leading-6 text-ink-950 ring-1 ring-slate-200 [&_a]:text-brand-700 [&_a]:underline">
                        {!! $preview['message'] !!}
                    </div>
                </x-ui.card>
            @endif
        </div>

        <x-ui.card title="Placeholders" description="Type these in the subject or message; they are replaced with the booking's details.">
            <dl class="space-y-3 text-sm">
                @foreach ($placeholders as $name => $description)
                    <div>
                        <dt><code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs font-semibold text-ink-950">{{ '{'.'{ '.$name.' }'.'}' }}</code></dt>
                        <dd class="mt-0.5 text-slate-600">{{ $description }}</dd>
                    </div>
                @endforeach
            </dl>
        </x-ui.card>
    </div>
</x-layouts.admin>
