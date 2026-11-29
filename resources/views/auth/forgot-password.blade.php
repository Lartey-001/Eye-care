<x-layouts.auth title="Reset your password" description="Enter the email address for your account and we will send you a link to choose a new password.">
    @if (session('status'))
        <x-ui.alert type="success" class="mb-6">{{ session('status') }}</x-ui.alert>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="space-y-5" novalidate>
        @csrf

        <x-form.input name="email" type="email" label="Email address" autocomplete="email" required autofocus />

        <x-ui.button block>Email reset link</x-ui.button>
    </form>

    <x-slot:footer>
        <a href="{{ route('login') }}" class="inline-flex min-h-9 items-center font-medium text-brand-700 underline-offset-4 hover:underline">Back to sign in</a>
    </x-slot:footer>
</x-layouts.auth>
