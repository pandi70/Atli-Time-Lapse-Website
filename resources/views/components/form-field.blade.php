@props(['name', 'label', 'type' => 'text', 'required' => false, 'options' => null, 'hint' => null])

@php
    $inputClass = 'mt-1.5 w-full rounded-lg border border-stone-300 bg-white px-4 py-2.5 text-sm transition focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-400/20';
@endphp

<div {{ $attributes->only('class') }}>
    <label for="{{ $name }}" class="block text-sm font-medium text-stone-700">
        {{ $label }} @if ($required)<span class="text-red-500">*</span>@endif
    </label>
    @if ($options !== null)
        <select name="{{ $name }}" id="{{ $name }}" @required($required) class="{{ $inputClass }}">
            <option value="">Select…</option>
            @foreach ($options as $option)
                <option value="{{ $option }}" @selected(old($name) === $option)>{{ $option }}</option>
            @endforeach
        </select>
    @elseif ($type === 'textarea')
        <textarea name="{{ $name }}" id="{{ $name }}" rows="5" @required($required) class="{{ $inputClass }}">{{ old($name) }}</textarea>
    @else
        <input type="{{ $type }}" name="{{ $name }}" id="{{ $name }}" value="{{ old($name) }}" @required($required) class="{{ $inputClass }}"
            @if ($type === 'date') max="{{ now()->toDateString() }}" @endif>
    @endif
    @if ($hint)
        <p class="mt-1 text-xs text-stone-500">{{ $hint }}</p>
    @endif
    @error($name)
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>
