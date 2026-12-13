@props(['number', 'title', 'section' => null, 'first' => false, 'cols' => 'sm:grid-cols-6'])

{{-- Numbered section of a long form ("1 · Your details"). Its fields go in the slot. --}}
<fieldset @class(['mt-6 border-t border-stone-100 pt-5' => ! $first]) @if ($section) data-section="{{ $section }}" @endif>
    <legend class="sr-only">{{ $title }}</legend>
    <p class="flex items-center gap-2 text-sm font-semibold text-stone-900" aria-hidden="true">
        <span class="flex size-6 items-center justify-center rounded-full bg-brand-400 text-xs text-ink">{{ $number }}</span> {{ $title }}
    </p>
    <div {{ $attributes->merge(['class' => 'mt-4 grid gap-x-4 gap-y-4 '.$cols]) }}>
        {{ $slot }}
    </div>
</fieldset>
