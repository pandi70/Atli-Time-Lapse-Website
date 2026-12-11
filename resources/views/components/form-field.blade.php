@props(['name', 'label', 'type' => 'text', 'required' => false, 'options' => null, 'hint' => null])

@php
    $inputClass = 'mt-1 w-full rounded-lg border bg-white px-3.5 py-2.5 text-sm transition placeholder:text-stone-400 focus:outline-none focus:ring-2 '
        .($errors->has($name)
            ? 'border-red-400 focus:border-red-400 focus:ring-red-400/20'
            : 'border-stone-300 focus:border-brand-400 focus:ring-brand-400/20');
    // Everything except "class" goes on the control itself (minlength, maxlength, pattern, autocomplete, …).
    $controlAttributes = $attributes->except('class');
@endphp

<div {{ $attributes->only('class') }}>
    <label for="{{ $name }}" class="block text-sm font-medium text-stone-700">
        {{ $label }} @if ($required)<span class="text-red-500">*</span>@elseif ($attributes->has('data-optional'))<span class="font-normal text-stone-400">(optional)</span>@endif
    </label>
    @if ($options !== null)
        <select name="{{ $name }}" id="{{ $name }}" @required($required) {{ $controlAttributes->except('data-optional')->merge(['class' => $inputClass]) }}
            @error($name) aria-invalid="true" @enderror aria-describedby="{{ $name }}-error">
            <option value="">{{ $attributes->get('data-empty', 'Select…') }}</option>
            @foreach ($options as $option)
                <option value="{{ $option }}" @selected(old($name) === $option)>{{ $option }}</option>
            @endforeach
        </select>
    @elseif ($type === 'textarea')
        <textarea name="{{ $name }}" id="{{ $name }}" rows="{{ $attributes->get('rows', 4) }}" @required($required) {{ $controlAttributes->except(['data-optional', 'rows'])->merge(['class' => $inputClass.' resize-none']) }}
            @error($name) aria-invalid="true" @enderror aria-describedby="{{ $name }}-error">{{ old($name) }}</textarea>
    @else
        <input type="{{ $type }}" name="{{ $name }}" id="{{ $name }}" value="{{ old($name) }}" @required($required)
            {{ $controlAttributes->except('data-optional')->merge(['class' => $inputClass]) }}
            @if ($type === 'date' && ! $controlAttributes->has('max')) max="{{ now()->toDateString() }}" @endif
            @error($name) aria-invalid="true" @enderror aria-describedby="{{ $name }}-error">
    @endif
    @if ($hint)
        <p id="{{ $name }}-hint" class="mt-1 text-xs text-stone-500">{{ $hint }}</p>
    @endif
    <p id="{{ $name }}-error" class="field-error mt-1 text-xs text-red-600" @unless ($errors->has($name)) hidden @endunless>{{ $errors->first($name) }}</p>
</div>
