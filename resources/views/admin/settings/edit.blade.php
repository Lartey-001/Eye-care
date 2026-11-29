<x-layouts.admin title="Settings">
    <x-ui.page-header title="Settings" description="Details shown on the website and in emails, and the booking rules. Changes apply straight away and are recorded in the audit log." />

    <form method="POST" action="{{ route('admin.settings.update') }}" class="mt-8 max-w-3xl space-y-6">
        @csrf
        @method('PUT')

        @foreach ($groups as $group => $definitions)
            <x-ui.card :title="$group">
                <div class="grid gap-5 sm:grid-cols-2">
                    @foreach ($definitions as $key => $definition)
                        @php
                            $field = \App\Http\Controllers\Admin\SettingsController::field($key);
                            $default = $defaults[$key];
                            $hint = trim(($definition['hint'] ?? '').' '.(in_array($key, $overridden, true) ? 'Default: '.$default.'.' : ''));
                        @endphp
                        <div @class(['sm:col-span-2' => $definition['type'] !== 'number'])>
                            <x-form.input
                                :name="$field"
                                :label="$definition['label']"
                                :type="$definition['type']"
                                :value="$values[$key]"
                                :hint="$hint ?: null"
                                required
                            />
                        </div>
                    @endforeach
                </div>
            </x-ui.card>
        @endforeach

        <div class="flex gap-3">
            <x-ui.button>Save settings</x-ui.button>
        </div>
    </form>

    <p class="mt-6 max-w-3xl text-sm text-slate-500">
        Security and server settings (sign-in protection, email confirmation, request limits, upload limits and the booking reference format) are managed by the technical administrator in the server configuration.
    </p>
</x-layouts.admin>
