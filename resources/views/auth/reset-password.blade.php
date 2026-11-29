<x-layouts.auth title="Choose a new password">
    <form method="POST" action="{{ route('password.update') }}" class="space-y-5" novalidate>
        @csrf

        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <x-form.input name="email" type="email" label="Email address" :value="$request->email" autocomplete="email" required />

        <x-form.input
            name="password"
            type="password"
            label="New password"
            autocomplete="new-password"
            hint="At least 10 characters, including letters and numbers."
            required
            autofocus
        />

        <x-form.input name="password_confirmation" type="password" label="Confirm new password" autocomplete="new-password" required />

        <x-ui.button block>Reset password</x-ui.button>
    </form>
</x-layouts.auth>
