<x-layouts.auth title="Sign in" description="Sign in to view and manage your screening requests.">
    @if (session('status'))
        <x-ui.alert type="success" class="mb-6">{{ session('status') }}</x-ui.alert>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="space-y-5" novalidate>
        @csrf

        <x-form.input name="email" type="email" label="Email address" autocomplete="email" required autofocus />

        <x-form.input name="password" type="password" label="Password" autocomplete="current-password" required revealable />

        <div class="flex items-center justify-between gap-4">
            <label class="flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" name="remember" class="size-4 rounded border-slate-300 accent-brand-700" @checked(old('remember'))>
                Keep me signed in
            </label>

            <a href="{{ route('password.request') }}" class="inline-flex min-h-9 items-center text-sm font-medium text-brand-700 underline-offset-4 hover:underline">
                Forgot password?
            </a>
        </div>

        <x-ui.button block>Sign in</x-ui.button>
    </form>

    <x-slot:footer>
        New here?
        <a href="{{ route('register') }}" class="font-medium text-brand-700 underline-offset-4 hover:underline">Create an account</a>
    </x-slot:footer>
</x-layouts.auth>
