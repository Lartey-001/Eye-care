<x-layouts.auth title="Two-factor verification" description="Enter the 6-digit code from your authenticator app to finish signing in.">
    <form
        method="POST"
        action="{{ route('two-factor.login.store') }}"
        class="space-y-5"
        data-module="two-factor-challenge"
        data-initial-panel="{{ $errors->has('recovery_code') ? 'recovery' : 'code' }}"
        novalidate
    >
        @csrf

        <div data-panel="code">
            <x-form.input
                name="code"
                label="Authentication code"
                inputmode="numeric"
                pattern="[0-9]*"
                autocomplete="one-time-code"
                maxlength="6"
                autofocus
            />
        </div>

        <div data-panel="recovery">
            <x-form.input
                name="recovery_code"
                label="Recovery code"
                autocomplete="off"
                hint="Use one of the recovery codes you saved when you set up two-factor authentication. Each code works once."
            />
        </div>

        <x-ui.button block>Verify and sign in</x-ui.button>

        <div class="hidden text-center js:block">
            <button type="button" data-toggle-panel="recovery" class="text-sm font-medium text-brand-700 underline-offset-4 hover:underline">
                Lost access to your device? Use a recovery code
            </button>
            <button type="button" data-toggle-panel="code" hidden class="text-sm font-medium text-brand-700 underline-offset-4 hover:underline">
                Use an authentication code instead
            </button>
        </div>
    </form>

    <x-slot:footer>
        <a href="{{ route('login') }}" class="font-medium text-brand-700 underline-offset-4 hover:underline">Back to sign in</a>
    </x-slot:footer>
</x-layouts.auth>
