<x-ui.alert type="warning" title="Save your recovery codes now" class="mt-6">
    <p>Each code can be used once to sign in if you lose access to your authenticator app. They will not be shown again.</p>
    <ul role="list" class="mt-3 grid gap-2 font-mono text-sm tracking-wider text-ink-950 sm:grid-cols-2">
        @foreach ($codes as $code)
            <li class="rounded-md bg-white/70 px-3 py-1.5 ring-1 ring-accent-100">{{ $code }}</li>
        @endforeach
    </ul>
</x-ui.alert>
