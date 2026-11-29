{{-- Application flash messages set with ->with('success'|'warning'|'error'|'info', '…'). --}}
@foreach (['success', 'warning', 'error', 'info'] as $type)
    @if (session()->has($type))
        <x-ui.alert :type="$type" dismissible {{ $attributes }}>{{ session($type) }}</x-ui.alert>
    @endif
@endforeach
