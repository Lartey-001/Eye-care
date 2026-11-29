<x-layouts.admin title="Account security">
    <x-ui.page-header
        title="Account security"
        description="Administrator accounts must use two-factor authentication. After entering your password, you will also enter a code from an authenticator app on your phone."
    />

    <div class="mt-8 grid gap-6 lg:grid-cols-3">
        <x-ui.card class="lg:col-span-2" title="Two-factor authentication">
            <x-slot:actions>
                @if ($isEnabled)
                    <x-ui.badge tone="success">Enabled</x-ui.badge>
                @elseif ($pendingConfirmation)
                    <x-ui.badge tone="warning">Awaiting confirmation</x-ui.badge>
                @else
                    <x-ui.badge tone="danger">Not set up</x-ui.badge>
                @endif
            </x-slot:actions>

            @if ($isEnabled)
                <div class="flex gap-4">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700 ring-1 ring-emerald-100">
                        <x-ui.icon name="shield-check" />
                    </span>
                    <div class="text-sm leading-6">
                        <p class="font-medium text-ink-950">Your account is protected.</p>
                        <p class="text-slate-600">You will be asked for a code from your authenticator app each time you sign in.</p>
                    </div>
                </div>

                @if ($showRecoveryCodes)
                    @include('admin.partials.recovery-codes', ['codes' => $user->recoveryCodes()])
                @endif

                <form method="POST" action="{{ route('two-factor.regenerate-recovery-codes') }}" class="mt-6">
                    @csrf
                    <x-ui.button variant="secondary" icon="key">Generate new recovery codes</x-ui.button>
                    <p class="mt-2 text-xs text-slate-500">Generating new codes makes all previous recovery codes unusable.</p>
                </form>
            @elseif ($pendingConfirmation)
                <ol class="space-y-6 text-sm leading-6">
                    <li>
                        <p class="font-medium text-ink-950">1. Scan this QR code with an authenticator app</p>
                        <p class="text-slate-600">For example Google Authenticator, Microsoft Authenticator or 1Password.</p>
                        <div class="mt-4 inline-block rounded-xl bg-white p-3 ring-1 ring-slate-200">
                            {!! $user->twoFactorQrCodeSvg() !!}
                        </div>
                        <p class="mt-3 text-slate-600">
                            Can't scan it? Enter this setup key manually:
                            <code class="ml-1 rounded bg-slate-100 px-2 py-1 font-mono text-xs tracking-wider break-all text-ink-950">{{ decrypt($user->two_factor_secret) }}</code>
                        </p>
                    </li>
                    <li>
                        <p class="font-medium text-ink-950">2. Enter the 6-digit code shown in the app</p>
                        <form method="POST" action="{{ route('two-factor.confirm') }}" class="mt-3 flex max-w-sm flex-col gap-3 sm:flex-row sm:items-start">
                            @csrf
                            <div class="flex-1">
                                <x-form.input
                                    name="code"
                                    label="Authentication code"
                                    error-bag="confirmTwoFactorAuthentication"
                                    inputmode="numeric"
                                    pattern="[0-9]*"
                                    autocomplete="one-time-code"
                                    maxlength="6"
                                    required
                                    autofocus
                                />
                            </div>
                            <x-ui.button class="sm:mt-7">Confirm</x-ui.button>
                        </form>
                    </li>
                </ol>
            @else
                <p class="text-sm leading-6 text-slate-600">
                    You need an authenticator app on your phone. When you continue, you will be asked to confirm your password and then shown a QR code to scan.
                </p>
                <form method="POST" action="{{ route('two-factor.enable') }}" class="mt-6">
                    @csrf
                    <x-ui.button icon="shield-check">Set up two-factor authentication</x-ui.button>
                </form>
            @endif
        </x-ui.card>

        <x-ui.card title="Why this is required">
            <p class="text-sm leading-6 text-slate-600">
                Administrators can see client contact details and change bookings. A second step at sign-in stops someone who learns your password from accessing those records.
            </p>
            <p class="mt-3 text-sm leading-6 text-slate-600">
                Keep your recovery codes somewhere safe and offline. They let you sign in if you lose your phone.
            </p>
        </x-ui.card>
    </div>
</x-layouts.admin>
