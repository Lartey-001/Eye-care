{{-- Shared frame for the privacy policy and terms of use. --}}
<x-site.page-hero :eyebrow="$eyebrow" :title="$heading" :description="'Last updated '.\Illuminate\Support\Carbon::parse(config('eyecare.legal.last_updated'))->format('j F Y')" />

<section class="px-4 py-14 sm:px-6 sm:py-16 lg:px-8">
    <div class="mx-auto max-w-3xl">
        @if (config('eyecare.legal.draft'))
            <x-ui.alert type="warning" title="Draft" class="mb-10">
                This page is a draft pending review by {{ config('eyecare.company.name') }} and its legal adviser, and may change before the service launches.
            </x-ui.alert>
        @endif

        <div class="space-y-10 text-base leading-7 text-slate-700 [&_h2]:text-xl [&_h2]:font-semibold [&_li]:mt-1.5 [&_p+p]:mt-3 [&_ul]:mt-3 [&_ul]:list-disc [&_ul]:pl-5">
            {{ $slot }}
        </div>
    </div>
</section>
