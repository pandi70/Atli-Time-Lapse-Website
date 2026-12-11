@props(['form', 'steps'])

{{-- Progress list for a long form: each step gets a green tick once its section's required fields are valid.
     $steps = ['sectionKey' => ['Title', 'Subtitle'], …]; the form's sections carry data-section="sectionKey". --}}
<ol class="rounded-2xl border border-stone-200 bg-white p-5" data-form-steps="{{ $form }}">
    @foreach ($steps as $key => [$title, $sub])
        <li class="flex items-start gap-3 {{ $loop->last ? '' : 'pb-4' }}" data-step="{{ $key }}">
            <span class="step-dot flex size-7 shrink-0 items-center justify-center rounded-full border-2 border-stone-300 text-xs font-semibold text-stone-500 transition">
                <span class="step-num">{{ $loop->iteration }}</span>
                <x-heroicon-o-check class="step-check hidden size-4" />
            </span>
            <span>
                <span class="block text-sm font-semibold text-stone-900">{{ $title }}</span>
                <span class="block text-xs text-stone-500">{{ $sub }}</span>
            </span>
        </li>
    @endforeach
</ol>
