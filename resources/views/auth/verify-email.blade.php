<x-layouts.auth title="Verify your email address" description="We have sent a verification link to your email address. Please open it to activate your account.">
    @if (session('status') === 'verification-link-sent')
        <x-ui.alert type="success" class="mb-6">A new verification link has been sent to {{ auth()->user()->email }}.</x-ui.alert>
    @endif

    <p class="text-sm leading-6 text-slate-600">
        Verifying your email confirms that requests made with this address belong to you.
        If the email has not arrived, check your spam folder or request a new link.
    </p>

    <div class="mt-6 space-y-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-ui.button block>Resend verification email</x-ui.button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <x-ui.button variant="secondary" block>Sign out</x-ui.button>
        </form>
    </div>
</x-layouts.auth>
