{{-- Success popup after a form is sent. Closes by itself after 4 s (paused while hovered); ✕ closes it now. --}}
@php $toastMessage = session('status') ?? session('footer_status'); @endphp
@if ($toastMessage)
    <div data-toast data-toast-duration="4000" role="status" aria-live="polite"
        class="toast fixed inset-x-4 top-4 z-[60] mx-auto max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl shadow-black/20 ring-1 ring-stone-200 sm:inset-x-auto sm:right-6 sm:top-6 sm:mx-0 sm:w-[26rem]">
        <div class="flex items-start gap-3 p-4 pr-3">
            <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-600">
                <x-heroicon-o-check class="size-5" />
            </span>
            <div class="min-w-0 flex-1 pt-0.5">
                <p class="text-sm font-semibold text-stone-900">Sent successfully</p>
                <p class="mt-0.5 text-sm leading-relaxed text-stone-600">{{ $toastMessage }}</p>
            </div>
            <button type="button" data-toast-close aria-label="Close message"
                class="flex size-8 shrink-0 items-center justify-center rounded-full text-stone-400 transition hover:bg-stone-100 hover:text-stone-700">
                <x-heroicon-o-x-mark class="size-5" />
            </button>
        </div>
        <div class="h-1 bg-emerald-100"><div data-toast-bar class="h-full bg-emerald-500"></div></div>
    </div>
@endif
