{{-- Feedback form (rating 1–5 + comments). $action: URL to post to. --}}
<form method="POST" action="{{ $action }}" class="space-y-5">
    @csrf
    <fieldset>
        <legend class="text-sm font-medium text-ink-900">How would you rate the screening activity? <span class="text-red-700" aria-hidden="true">*</span></legend>
        <div class="mt-3 flex flex-wrap gap-2">
            @foreach ([1 => 'Poor', 2 => 'Fair', 3 => 'Good', 4 => 'Very good', 5 => 'Excellent'] as $value => $label)
                <label class="cursor-pointer">
                    <input type="radio" name="rating" value="{{ $value }}" class="peer sr-only" @checked((int) old('rating') === $value) required>
                    <span class="flex min-w-24 flex-col items-center rounded-xl px-4 py-3 text-center ring-1 ring-slate-300 transition peer-checked:bg-brand-700 peer-checked:text-white peer-checked:ring-brand-700 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand-600 hover:ring-brand-400">
                        <span class="text-lg font-semibold">{{ $value }}</span>
                        <span class="text-xs">{{ $label }}</span>
                    </span>
                </label>
            @endforeach
        </div>
        @error('rating')<p class="mt-2 text-sm font-medium text-red-700">{{ $message }}</p>@enderror
    </fieldset>

    <x-form.textarea name="comments" label="Anything you would like to tell us?" rows="4" hint="Optional. Please do not include anyone's health details." />

    <x-ui.button icon="check-circle">Send feedback</x-ui.button>
</form>
