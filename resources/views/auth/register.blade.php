<x-layouts.auth title="Create an account" description="An account lets you follow your screening requests and respond to proposed dates.">
    <form method="POST" action="{{ route('register.store') }}" class="space-y-5" novalidate>
        @csrf

        <x-form.input name="name" label="Full name" autocomplete="name" required autofocus />

        <x-form.input name="email" type="email" label="Email address" autocomplete="email" required />

        <x-form.input
            name="password"
            type="password"
            label="Password"
            autocomplete="new-password"
            hint="At least 10 characters, including letters and numbers."
            required
            revealable
        />

        <x-form.input name="password_confirmation" type="password" label="Confirm password" autocomplete="new-password" required revealable />

        <x-ui.button block>Create account</x-ui.button>
    </form>

    <x-slot:footer>
        Already have an account?
        <a href="{{ route('login') }}" class="font-medium text-brand-700 underline-offset-4 hover:underline">Sign in</a>
    </x-slot:footer>
</x-layouts.auth>
