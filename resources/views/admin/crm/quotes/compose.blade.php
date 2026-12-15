@extends('admin.layouts.app')

@section('title', 'Send '.$quote->label())

@php
    use App\Support\Crm\India;
    $active = array_values(array_filter($attachments['pamphlets'], fn ($p) => ! $p['excluded']));
@endphp

@section('content')
    <div class="page-head">
        <div>
            <h1><x-admin.icon name="paper-airplane" class="head-icon" /> Send quote {{ $quote->label() }}</h1>
            <p class="page-sub">{{ $lead->reference }} · {{ $quote->buyer_name }} · Grand total <strong>{{ India::money($quote->grand_total) }}</strong></p>
        </div>
        <div class="page-actions">
            <a href="{{ route('admin.crm.quotes.edit', $quote) }}" class="btn btn-outline"><x-admin.icon name="arrow-left" /> Back to edit</a>
            <a href="{{ route('admin.crm.quotes.pdf', $quote) }}" target="_blank" class="btn btn-light"><x-admin.icon name="printer" /> Preview PDF</a>
        </div>
    </div>

    @if ($needsApproval)
        <div class="crm-alert red">
            <x-admin.icon name="lock-closed" />
            <div class="grow"><strong>Central Admin approval required.</strong> This quote has
                {{ collect([$quote->is_non_standard_terms ? 'non-standard T&Cs' : null, $quote->is_below_floor_price ? 'prices below floor' : null, $quote->has_zero_price ? 'a ₹0 line' : null])->filter()->implode(', ') }},
                so it cannot be sent directly. Submit it with this email: it goes to the customer automatically once approved.</div>
        </div>
    @elseif ($quote->approval_status === 'rejected')
        <div class="crm-alert amber">
            <x-admin.icon name="x-circle" />
            <div class="grow"><strong>Previously rejected</strong> by {{ $quote->approver?->name ?? 'Central Admin' }}: {{ $quote->approval_remarks }}</div>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.crm.quotes.send', $quote) }}" class="detail-grid">
        @csrf
        <div>
            <div class="card">
                <div class="card-header"><h2><x-admin.icon name="envelope" /> Email preview</h2></div>
                <div class="card-body space-y-3">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div><label class="form-label">To <span class="req">*</span></label>
                            <input type="email" name="to" class="form-control" required value="{{ old('to', $lead->email) }}"></div>
                        <div><label class="form-label">CC</label>
                            <input type="text" name="cc" class="form-control" placeholder="Comma-separated" value="{{ old('cc') }}"></div>
                    </div>
                    <div><label class="form-label">BCC (always)</label>
                        <input type="text" class="form-control" disabled value="{{ implode(', ', $bcc) ?: 'Set a central BCC email in CRM Settings' }}"></div>
                    <div><label class="form-label">Subject <span class="req">*</span></label>
                        <input type="text" name="subject" class="form-control" required maxlength="250" value="{{ old('subject', $defaults['subject']) }}">
                        <p class="help">[{{ $lead->reference }}] is added automatically so replies thread back to this lead.</p></div>
                    <div><label class="form-label">Message <span class="req">*</span></label>
                        <textarea name="message" rows="14" class="form-control mail-body" required maxlength="10000">{{ old('message', $defaults['message']) }}</textarea></div>
                </div>
            </div>
        </div>

        <div>
            <div class="card">
                <div class="card-header"><h2><x-admin.icon name="link" /> Attachments</h2></div>
                <div class="card-body small space-y-2">
                    <div><x-admin.icon name="document-currency" /> <strong>{{ $quote->fileName() }}</strong> (generated on send)</div>
                    @foreach ($attachments['custom'] as $file)<div><x-admin.icon name="document-text" /> {{ $file['name'] }}</div>@endforeach
                    @foreach ($active as $p)<div><x-admin.icon name="document-text" /> {{ $p['name'] }} <span class="muted">{{ number_format($p['size'] / 1048576, 1) }} MB</span></div>@endforeach
                    @if ($oversize)
                        <div class="crm-alert amber" style="margin:8px 0 0">Attachments exceed {{ config('crm.max_attachment_mb') }} MB. The quote PDF stays attached; pamphlets will be sent as secure download links in the email.</div>
                    @endif
                    @if ($attachments['missing'])
                        <p class="muted">No pamphlet for {{ implode(', ', $attachments['missing']) }}.</p>
                    @endif
                </div>
            </div>

            @if ($quote->hasDeviation() && ! $needsApproval)
                <div class="card" style="border:2px solid #fecaca">
                    <div class="card-header"><h2 style="color:#b91c1c"><x-admin.icon name="flag" /> Confirm non-standard quote</h2></div>
                    <div class="card-body space-y-2 small">
                        <ul class="list-disc pl-5">
                            @if ($quote->is_non_standard_terms)<li>T&Cs differ from the standard template.</li>@endif
                            @if ($quote->is_below_floor_price)<li>Lines below floor price: {{ $quote->items->where('is_below_floor', true)->pluck('name')->implode(', ') }}.</li>@endif
                            @if ($quote->has_zero_price)<li>A line has a ₹0 price or a 100% discount.</li>@endif
                        </ul>
                        @if ($quote->is_non_standard_terms && $quote->terms_diff)
                            <div class="border rounded max-h-64 overflow-auto">
                                @foreach ($quote->terms_diff['diff'] as $row)
                                    @continue($row['type'] === 'same')
                                    <div class="diff-line {{ $row['type'] === 'added' ? 'diff-added' : 'diff-removed' }}">{{ $row['type'] === 'added' ? '+ ' : '− ' }}{{ $row['text'] }}</div>
                                @endforeach
                            </div>
                        @endif
                        <input type="text" name="deviation_note" class="form-control" maxlength="500" placeholder="Reason (saved in the audit log)" value="{{ old('deviation_note') }}">
                        <label class="form-check"><input type="checkbox" name="confirm_deviation" value="1" required> I confirm this quote should be sent as it is</label>
                    </div>
                </div>
            @endif

            @if ($whatsappAvailable)
                <label class="form-check mb-2"><input type="checkbox" name="whatsapp" value="1" @checked(old('whatsapp'))>
                    Also send the quote PDF on WhatsApp to +91 {{ $lead->mobile }} (approved template)</label>
            @endif
            @if ($needsApproval)
                <button type="submit" class="btn btn-primary w-full" formaction="{{ route('admin.crm.quotes.submit-approval', $quote) }}"><x-admin.icon name="lock-closed" /> Submit for Central Admin approval</button>
                <p class="help mt-2">The lead moves to Pending Approval and Central Admin is alerted with the T&C changes and floor-price variance. The quote stays locked until decided.</p>
            @else
                <button type="submit" class="btn btn-primary w-full"><x-admin.icon name="paper-airplane" /> Send to customer</button>
                <p class="help mt-2">Sending locks this version, stores an immutable snapshot and PDF, marks older versions Superseded and moves the lead to Quote Sent.</p>
            @endif
        </div>
    </form>
@endsection
