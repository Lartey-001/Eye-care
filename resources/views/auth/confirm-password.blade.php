<x-layouts.auth title="Confirm your password" description="This is a secure area. Please confirm your password before continuing.">
    <form method="POST" action="{{ route('password.confirm.store') }}" class="space-y-5" novalidate>
        @csrf

        <x-form.input name="password" type="password" label="Password" autocomplete="current-password" required autofocus />

        <x-ui.button block>Confirm</x-ui.button>
    </form>
</x-layouts.auth>
