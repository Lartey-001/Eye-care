@php($company = config('eyecare.company'))

<x-layouts.public title="Contact us" description="Contact our team with questions about eye-screening services, requests or partnerships.">
    <x-site.page-hero
        eyebrow="Contact"
        title="Get in touch"
        description="Questions about our services, a request you have made, or a programme you would like to plan together? Send us a message."
    />

    <section class="px-4 py-14 sm:px-6 sm:py-20 lg:px-8">
        <div class="mx-auto grid max-w-7xl gap-10 lg:grid-cols-3">
            <aside class="space-y-4">
                @foreach ([
                    ['icon' => 'envelope', 'label' => 'Email', 'value' => $company['email'], 'href' => 'mailto:'.$company['email']],
                    ['icon' => 'phone', 'label' => 'Phone', 'value' => $company['phone'], 'href' => 'tel:'.preg_replace('/[^0-9+]/', '', $company['phone'])],
                    ['icon' => 'map-pin', 'label' => 'Office', 'value' => $company['address'], 'href' => null],
                    ['icon' => 'clock', 'label' => 'Office hours', 'value' => $company['hours'], 'href' => null],
                ] as $item)
                    <div class="flex gap-4 rounded-2xl bg-white p-5 shadow-card ring-1 ring-slate-200/80">
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700 ring-1 ring-brand-100">
                            <x-ui.icon :name="$item['icon']" />
                        </span>
                        <div class="min-w-0">
                            <p class="text-sm text-slate-500">{{ $item['label'] }}</p>
                            @if ($item['href'])
                                <a href="{{ $item['href'] }}" class="mt-0.5 block font-medium break-words text-ink-950 hover:text-brand-700">{{ $item['value'] }}</a>
                            @else
                                <p class="mt-0.5 font-medium text-ink-950">{{ $item['value'] }}</p>
                            @endif
                        </div>
                    </div>
                @endforeach
            </aside>

            <x-ui.card class="lg:col-span-2" title="Send us a message" description="We usually reply within two working days. Fields marked * are required.">
                <x-ui.flash class="mb-6" />

                @if ($errors->any())
                    <x-ui.alert type="error" class="mb-6" title="Please check the form">
                        Some details need your attention. The fields concerned are highlighted below.
                    </x-ui.alert>
                @endif

                <form method="POST" action="{{ route('contact.store') }}" class="grid gap-5 sm:grid-cols-2" novalidate>
                    @csrf

                    <x-form.input name="name" label="Full name" autocomplete="name" required />
                    <x-form.input name="email" type="email" label="Email address" autocomplete="email" required />
                    <x-form.input name="phone" type="tel" label="Phone number" autocomplete="tel" hint="Optional" />
                    <x-form.input name="organisation" label="Organisation" autocomplete="organization" hint="Optional" />

                    <div class="sm:col-span-2">
                        <x-form.select name="subject" label="What is your message about?" :options="$subjects" :value="$selectedSubject" placeholder="Choose a topic" required />
                    </div>

                    <div class="sm:col-span-2">
                        <x-form.textarea name="message" label="Message" rows="6" required />
                    </div>

                    {{-- Honeypot: invisible to people; automated spam often fills it in. --}}
                    <div class="hidden" aria-hidden="true">
                        <label for="website">Leave this field empty</label>
                        <input id="website" name="website" type="text" tabindex="-1" autocomplete="off">
                    </div>

                    <p class="text-sm leading-6 text-slate-600 sm:col-span-2">
                        We use your details only to reply to your message. See our <a href="{{ route('privacy') }}" class="font-medium text-brand-700 underline underline-offset-4">privacy policy</a>.
                    </p>

                    <div class="sm:col-span-2">
                        <x-ui.button size="lg" icon="envelope">Send message</x-ui.button>
                    </div>
                </form>
            </x-ui.card>
        </div>
    </section>
</x-layouts.public>
