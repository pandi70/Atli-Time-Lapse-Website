@extends('admin.layouts.app')

@section('title', 'Upload PO — '.$lead->reference)

@php
    use App\Support\Crm\India;
    $active = $quotes->firstWhere('is_active', true) ?? $quotes->first();
@endphp

@section('content')
    <div class="page-head">
        <div>
            <h1><x-admin.icon name="document-check" class="head-icon" /> Mark Order Won / Upload PO</h1>
            <p class="page-sub">{{ $lead->reference }} · {{ $lead->account?->name ?? $lead->company_name }}</p>
        </div>
        <div class="page-actions"><a href="{{ route('admin.crm.leads.show', $lead) }}" class="btn btn-outline"><x-admin.icon name="arrow-left" /> Back</a></div>
    </div>

    <form method="POST" action="{{ route('admin.crm.purchase-orders.store', $lead) }}" enctype="multipart/form-data" class="card card-body max-w-3xl space-y-4" id="poForm">
        @csrf
        <div>
            <label class="form-label">Quote this PO is against <span class="req">*</span></label>
            <select name="quote_id" class="form-control" required id="quoteSelect">
                @foreach ($quotes as $q)
                    <option value="{{ $q->id }}" data-total="{{ $q->grand_total }}" data-label="{{ $q->label() }}" data-active="{{ $q->is_active ? 1 : 0 }}" data-expired="{{ $q->isExpired() ? 1 : 0 }}"
                        @selected(old('quote_id', $active->id) == $q->id)>
                        {{ $q->label() }} — {{ India::money($q->grand_total) }} {{ $q->is_active ? '(active)' : '(superseded)' }}{{ $q->isExpired() ? ' — expired' : '' }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="grid gap-4 sm:grid-cols-3">
            <div><label class="form-label">Customer PO number <span class="req">*</span></label>
                <input type="text" name="po_number" class="form-control" required maxlength="60" value="{{ old('po_number') }}"></div>
            <div><label class="form-label">PO date <span class="req">*</span></label>
                <input type="date" name="po_date" class="form-control" required max="{{ today(config('crm.display_timezone'))->toDateString() }}" value="{{ old('po_date') }}"></div>
            <div><label class="form-label">PO value (₹, incl. GST) <span class="req">*</span></label>
                <input type="number" name="po_value" id="poValue" class="form-control" required min="0.01" step="0.01" value="{{ old('po_value') }}"></div>
        </div>
        <div class="crm-alert amber" id="poWarn" hidden></div>
        <div id="varianceBox" hidden>
            <label class="form-label">Variance / version justification <span class="req">*</span></label>
            <textarea name="variance_note" rows="2" class="form-control" maxlength="1000" placeholder="Why the PO differs from the quote (logged in the audit trail)">{{ old('variance_note') }}</textarea>
        </div>
        <div class="grid gap-4 sm:grid-cols-3">
            <div><label class="form-label">Confirmed billing GSTIN</label>
                <input type="text" name="billing_gstin" class="form-control uppercase" maxlength="15" value="{{ old('billing_gstin', $lead->account?->gstin ?? $lead->gstin) }}"></div>
            <div class="sm:col-span-2"><label class="form-label">Confirmed shipping address <span class="req">*</span></label>
                <textarea name="shipping_address" rows="2" class="form-control" required maxlength="1000">{{ old('shipping_address', $active->shipping_address) }}</textarea></div>
        </div>
        <div>
            <label class="form-label">PO document <span class="req">*</span></label>
            <input type="file" name="po_file" class="form-control" required accept=".pdf,.jpg,.jpeg,.png">
            <p class="help">PDF, JPG or PNG, up to 10 MB. Stored privately.</p>
        </div>
        <div class="flex gap-2">
            <button class="btn btn-primary"><x-admin.icon name="check" /> Record PO & mark Order Won</button>
            <a href="{{ route('admin.crm.leads.show', $lead) }}" class="btn btn-outline">Cancel</a>
        </div>
        <p class="help">This locks the quote as Accepted, promotes the customer to Active Customer and emails an internal order confirmation.</p>
    </form>
@endsection

@push('scripts')
<script>
(function () {
    const select = document.getElementById('quoteSelect'), value = document.getElementById('poValue');
    const warn = document.getElementById('poWarn'), box = document.getElementById('varianceBox');
    const fmt = (n) => '₹' + Number(n).toLocaleString('en-IN', { minimumFractionDigits: 2 });
    function check() {
        const opt = select.selectedOptions[0], msgs = [];
        const diff = (parseFloat(value.value) || 0) - parseFloat(opt.dataset.total);
        if (value.value && Math.abs(diff) > 5) msgs.push(`PO value differs from ${opt.dataset.label} (${fmt(opt.dataset.total)}) by ${fmt(diff)}.`);
        if (opt.dataset.active === '0') msgs.push(`${opt.dataset.label} has been superseded by a newer version.`);
        if (opt.dataset.expired === '1') msgs.push(`${opt.dataset.label} has expired.`);
        warn.hidden = box.hidden = msgs.length === 0;
        warn.textContent = msgs.join(' ') + (msgs.length ? ' Add a justification, or issue a matching revised quote first.' : '');
    }
    select.addEventListener('change', check); value.addEventListener('input', check); check();
})();
</script>
@endpush
