@props(['target', 'picks', 'label' => "Tap what applies, it's added to your message:"])

{{-- Chips that add/remove a "• text" line in the textarea #{{ $target }} (behaviour in app.js). --}}
<div {{ $attributes }}>
    <p class="text-xs text-stone-500" id="{{ $target }}-picks-help">{{ $label }}</p>
    <div class="mt-2 flex flex-wrap gap-1.5" role="group" aria-describedby="{{ $target }}-picks-help">
        @foreach ($picks as $pick)
            <button type="button" data-quick-pick="{{ $pick }}" data-target="{{ $target }}" aria-pressed="false"
                class="rounded-full border border-stone-300 px-3 py-1 text-xs text-stone-700 transition hover:border-brand-400 aria-pressed:border-brand-400 aria-pressed:bg-brand-50 aria-pressed:text-stone-900">
                + {{ $pick }}
            </button>
        @endforeach
    </div>
</div>
