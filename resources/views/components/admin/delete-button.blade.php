@props(['action', 'label' => null, 'message' => 'Delete this record? This cannot be undone.'])

<form method="POST" action="{{ $action }}" data-confirm="{{ $message }}" {{ $attributes->merge(['class' => 'inline']) }}>
    @csrf
    @method('DELETE')
    <button type="submit" class="btn btn-danger {{ $label ? '' : 'btn-sm' }}" title="Delete">
        <x-admin.icon name="trash" /> {{ $label }}
    </button>
</form>
