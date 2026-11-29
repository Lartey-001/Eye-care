@php
    $formKey = $organisation ? (string) $organisation->id : 'new';
    $prefix = 'org-'.$formKey.'-';
    // Several organisation forms share field names; only the submitted one shows old input and errors.
    $isSubmittedForm = (string) old('_organisation') === $formKey;
@endphp

<form method="POST" action="{{ $action }}" class="grid gap-4 sm:grid-cols-2">
    @csrf
    @if ($method === 'PUT')
        @method('PUT')
    @endif
    <input type="hidden" name="_organisation" value="{{ $formKey }}">
    <div class="sm:col-span-2">
        <x-form.input name="name" :id="$prefix.'name'" label="Organisation name" :value="$organisation?->name" :use-old="$isSubmittedForm" required />
    </div>
    <x-form.select name="type" :id="$prefix.'type'" label="Type" :options="$organisationTypes" :value="$organisation?->type?->value" :use-old="$isSubmittedForm" placeholder="Choose a type" required />
    <x-form.input name="position" :id="$prefix.'position'" label="Your role" :value="$position" :use-old="$isSubmittedForm" hint="For example Head teacher or HR manager." />
    <x-form.input name="email" :id="$prefix.'email'" type="email" label="Organisation email" :value="$organisation?->email" :use-old="$isSubmittedForm" />
    <x-form.input name="phone" :id="$prefix.'phone'" type="tel" label="Organisation phone" :value="$organisation?->phone" :use-old="$isSubmittedForm" />
    <div class="sm:col-span-2">
        <x-form.input name="address" :id="$prefix.'address'" label="Address" :value="$organisation?->address" :use-old="$isSubmittedForm" />
    </div>
    <x-form.input name="town_city" :id="$prefix.'town_city'" label="Town or city" :value="$organisation?->town_city" :use-old="$isSubmittedForm" />
    <x-form.input name="region" :id="$prefix.'region'" label="Region" :value="$organisation?->region" :use-old="$isSubmittedForm" />
    <div class="sm:col-span-2">
        <x-ui.button>{{ $organisation ? 'Save organisation' : 'Add organisation' }}</x-ui.button>
    </div>
</form>
