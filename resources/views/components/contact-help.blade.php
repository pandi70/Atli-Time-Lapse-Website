@props(['title' => 'Prefer to talk?', 'email' => null])

@php
    $settings ??= \App\Models\CompanySetting::current();
    $mail = $email ?? ($settings->support_email ?: $settings->sales_email);
@endphp

{{-- "Prefer to talk?" box: phone, WhatsApp and email, plus optional reassurance bullets in the slot. --}}
<div class="rounded-2xl bg-stone-50 p-5 text-sm">
    <p class="font-semibold text-stone-900">{{ $title }}</p>
    <ul class="mt-3 space-y-2 text-stone-600">
        @if ($settings->phone)
            <li class="flex items-center gap-2"><x-heroicon-o-phone class="size-4 shrink-0 text-brand-700" />
                <a href="tel:{{ $settings->dialNumber() }}" class="hover:text-stone-900">{{ $settings->phone }}</a></li>
        @endif
        @if ($settings->whatsapp)
            <li class="flex items-center gap-2"><x-heroicon-o-chat-bubble-left-right class="size-4 shrink-0 text-brand-700" />
                <a href="https://wa.me/91{{ preg_replace('/\D/', '', $settings->whatsapp) }}" target="_blank" rel="noopener" class="hover:text-stone-900">WhatsApp {{ $settings->whatsapp }}</a></li>
        @endif
        @if ($mail)
            <li class="flex items-center gap-2"><x-heroicon-o-envelope class="size-4 shrink-0 text-brand-700" />
                <a href="mailto:{{ $mail }}" class="break-all hover:text-stone-900">{{ $mail }}</a></li>
        @endif
    </ul>
    @if ($slot->isNotEmpty())
        <ul class="mt-4 space-y-1.5 border-t border-stone-200 pt-4 text-xs text-stone-500">{{ $slot }}</ul>
    @endif
</div>
