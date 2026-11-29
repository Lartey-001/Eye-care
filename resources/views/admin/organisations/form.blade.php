@php($editing = $organisation->exists)

<x-layouts.admin :title="$editing ? 'Edit '.$organisation->name : 'Add organisation'">
    <a href="{{ $editing ? route('admin.organisations.show', $organisation) : route('admin.organisations.index') }}" class="inline-flex min-h-9 items-center gap-1 text-sm font-medium text-slate-600 hover:text-ink-950">
        <x-ui.icon name="chevron-left" class="size-4" /> {{ $editing ? $organisation->name : 'All organisations' }}
    </a>

    <x-ui.page-header class="mt-4" :title="$editing ? 'Edit organisation' : 'Add organisation'" />

    <x-ui.card class="mt-8 max-w-3xl">
        <form method="POST" action="{{ $editing ? route('admin.organisations.update', $organisation) : route('admin.organisations.store') }}" class="grid gap-5 sm:grid-cols-2">
            @csrf
            @if ($editing)
                @method('PUT')
            @endif
            <div class="sm:col-span-2">
                <x-form.input name="name" label="Organisation name" :value="$organisation->name" required />
            </div>
            <x-form.select name="type" label="Type" :options="$types" :value="$organisation->type?->value" placeholder="Choose a type" required />
            <x-form.input name="email" type="email" label="Email" :value="$organisation->email" />
            <x-form.input name="phone" type="tel" label="Phone" :value="$organisation->phone" />
            <x-form.input name="town_city" label="Town or city" :value="$organisation->town_city" />
            <div class="sm:col-span-2">
                <x-form.input name="address" label="Address" :value="$organisation->address" />
            </div>
            <x-form.input name="region" label="Region" :value="$organisation->region" />
            <div class="flex gap-3 sm:col-span-2">
                <x-ui.button>{{ $editing ? 'Save changes' : 'Add organisation' }}</x-ui.button>
                <x-ui.button :href="$editing ? route('admin.organisations.show', $organisation) : route('admin.organisations.index')" variant="ghost">Cancel</x-ui.button>
            </div>
        </form>
    </x-ui.card>
</x-layouts.admin>
