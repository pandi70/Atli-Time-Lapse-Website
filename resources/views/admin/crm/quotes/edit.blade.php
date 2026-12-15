@extends('admin.layouts.app')

@section('title', 'Quote '.$quote->label())

@php
    use App\Support\Crm\India;
    $lead = $quote->lead;
    $lines = old('items', $quote->items->map(fn ($i) => [
        'product_id' => $i->product_id, 'sku_code' => $i->sku_code, 'name' => $i->name, 'description' => $i->description,
        'hsn_sac' => $i->hsn_sac, 'quantity' => $i->quantity, 'unit_price' => $i->unit_price, 'gst_rate' => (int) $i->gst_rate,
        'discount_type' => $i->discount_type ?? 'percent', 'discount_value' => (float) $i->discount_value, 'floor_price' => $i->floor_price,
    ])->all());
    if (! $lines) {
        $lines = [['product_id' => '', 'sku_code' => '', 'name' => '', 'description' => '', 'hsn_sac' => '', 'quantity' => 1, 'unit_price' => 0, 'gst_rate' => 18, 'discount_type' => 'percent', 'discount_value' => 0, 'floor_price' => null]];
    }
    $stateCodes = $states->pluck('gst_code', 'id');
@endphp

@section('content')
    <div class="page-head">
        <div>
            <h1><x-admin.icon name="document-currency" class="head-icon" /> Quote {{ $quote->label() }} <span class="badge badge-yellow">Draft</span></h1>
            <p class="page-sub">For <a class="link" href="{{ route('admin.crm.leads.show', $lead) }}">{{ $lead->reference }}</a> · {{ $lead->company_name ?: $lead->contact_name }} · seller state {{ $quote->sellerState?->name ?? '—' }}</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('admin.crm.leads.show', $lead) }}" class="btn btn-outline"><x-admin.icon name="arrow-left" /> Lead</a>
            <a href="{{ route('admin.crm.quotes.pdf', $quote) }}" target="_blank" class="btn btn-light"><x-admin.icon name="printer" /> Preview PDF</a>
            <x-admin.delete-button :action="route('admin.crm.quotes.destroy', $quote)" label="Discard draft" message="Discard this draft quote?" />
        </div>
    </div>

    @if ($quote->hasDeviation())
        <div class="crm-alert red">
            <x-admin.icon name="flag" />
            <div><strong>Flagged:</strong>
                {{ collect([$quote->is_non_standard_terms ? 'T&Cs differ from the standard' : null, $quote->is_below_floor_price ? 'a line is priced below its floor price' : null, $quote->has_zero_price ? 'a line has a ₹0 price or 100% discount' : null])->filter()->implode('; ') }}.
                You'll be asked to confirm before sending.</div>
        </div>
    @endif
    @if ($attachments['missing'])
        <div class="crm-alert blue"><x-admin.icon name="information-circle" /> No standard pamphlet configured for {{ implode(', ', $attachments['missing']) }}.</div>
    @endif

    <form method="POST" action="{{ route('admin.crm.quotes.update', $quote) }}" id="quoteForm" class="space-y-4">
        @csrf
        @method('PUT')
        <input type="hidden" name="lock_version" value="{{ $quote->lock_version }}">

        <div class="card">
            <div class="card-header"><h2><x-admin.icon name="building-office" /> Buyer & place of supply</h2></div>
            <div class="card-body grid gap-4 sm:grid-cols-6">
                <div class="sm:col-span-3"><label class="form-label">Buyer (legal name) <span class="req">*</span></label>
                    <input type="text" name="buyer_name" class="form-control" required maxlength="150" value="{{ old('buyer_name', $quote->buyer_name) }}"></div>
                <div class="sm:col-span-3"><label class="form-label">Buyer GSTIN</label>
                    <input type="text" name="buyer_gstin" class="form-control uppercase" maxlength="15" value="{{ old('buyer_gstin', $quote->buyer_gstin) }}"></div>
                <div class="sm:col-span-4"><label class="form-label">Billing address <span class="req">*</span></label>
                    <textarea name="billing_address" rows="2" class="form-control" required maxlength="1000">{{ old('billing_address', $quote->billing_address) }}</textarea></div>
                <div class="sm:col-span-2"><label class="form-label">Billing state = place of supply <span class="req">*</span></label>
                    <select name="billing_state_id" id="billingState" class="form-control" required>
                        @foreach ($states as $state)<option value="{{ $state->id }}" @selected(old('billing_state_id', $quote->billing_state_id) == $state->id)>{{ $state->name }} ({{ $state->gst_code }})</option>@endforeach
                    </select>
                    <p class="help" id="taxMode"></p></div>
                <div class="sm:col-span-4"><label class="form-label">Shipping / site address</label>
                    <textarea name="shipping_address" rows="2" class="form-control" maxlength="1000">{{ old('shipping_address', $quote->shipping_address) }}</textarea></div>
                <div class="sm:col-span-2"><label class="form-label">Shipping state</label>
                    <select name="shipping_state_id" class="form-control">
                        <option value="">Same as billing</option>
                        @foreach ($states as $state)<option value="{{ $state->id }}" @selected(old('shipping_state_id', $quote->shipping_state_id) == $state->id)>{{ $state->name }}</option>@endforeach
                    </select></div>
                <div class="sm:col-span-2"><label class="form-label">Issue date <span class="req">*</span></label>
                    <input type="date" name="issue_date" class="form-control" required value="{{ old('issue_date', $quote->issue_date->toDateString()) }}"></div>
                <div class="sm:col-span-2"><label class="form-label">Valid until <span class="req">*</span></label>
                    <input type="date" name="valid_until" class="form-control" required value="{{ old('valid_until', $quote->valid_until->toDateString()) }}"></div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2><x-admin.icon name="list-bullet" /> Line items</h2>
                <div class="flex gap-2">
                    <select id="addProduct" class="form-control" style="width:auto">
                        <option value="">+ Add from product master…</option>
                        @foreach ($products as $product)<option value="{{ $product->id }}">{{ $product->name }} ({{ \App\Models\Product::CRM_TYPES[$product->crm_type] ?? $product->crm_type }})</option>@endforeach
                    </select>
                    <button type="button" class="btn btn-light btn-sm" id="addBlank"><x-admin.icon name="plus" /> Custom line</button>
                </div>
            </div>
            <div class="table-wrap">
                <table class="qt-lines">
                    <thead><tr><th style="min-width:220px">Item</th><th style="width:90px">HSN/SAC</th><th style="width:70px">Qty</th><th style="width:120px">Unit price ₹</th><th style="width:150px">Discount</th><th style="width:80px">GST %</th><th class="num" style="width:120px">Taxable ₹</th><th></th></tr></thead>
                    <tbody id="lines">
                        @foreach ($lines as $i => $line)
                            <tr data-line data-floor="{{ $line['floor_price'] ?? '' }}">
                                <td>
                                    <input type="hidden" name="items[{{ $i }}][product_id]" value="{{ $line['product_id'] }}" data-f="product_id">
                                    <input type="hidden" name="items[{{ $i }}][sku_code]" value="{{ $line['sku_code'] }}" data-f="sku_code">
                                    <input type="text" name="items[{{ $i }}][name]" class="form-control" required maxlength="150" value="{{ $line['name'] }}" data-f="name" placeholder="Item name">
                                    <input type="text" name="items[{{ $i }}][description]" class="form-control mt-1" maxlength="500" value="{{ $line['description'] }}" data-f="description" placeholder="Description (printed on PDF)">
                                    <div class="small text-red-600 mt-1" data-floor-warn hidden><i class="fas fa-flag"></i> Below floor price</div>
                                </td>
                                <td><input type="text" name="items[{{ $i }}][hsn_sac]" class="form-control" maxlength="8" value="{{ $line['hsn_sac'] }}" data-f="hsn_sac"></td>
                                <td><input type="number" name="items[{{ $i }}][quantity]" class="form-control" min="1" required value="{{ $line['quantity'] }}" data-f="quantity"></td>
                                <td><input type="number" name="items[{{ $i }}][unit_price]" class="form-control" min="0" step="0.01" required value="{{ $line['unit_price'] }}" data-f="unit_price"></td>
                                <td><div class="flex gap-1">
                                    <input type="number" name="items[{{ $i }}][discount_value]" class="form-control" min="0" step="0.01" value="{{ $line['discount_value'] }}" data-f="discount_value">
                                    <select name="items[{{ $i }}][discount_type]" class="form-control" style="width:56px" data-f="discount_type">
                                        <option value="percent" @selected(($line['discount_type'] ?? 'percent') === 'percent')>%</option>
                                        <option value="amount" @selected(($line['discount_type'] ?? '') === 'amount')>₹</option>
                                    </select></div></td>
                                <td><select name="items[{{ $i }}][gst_rate]" class="form-control" data-f="gst_rate">
                                    @foreach ($gstRates as $rate)<option value="{{ $rate }}" @selected((int) $line['gst_rate'] === $rate)>{{ $rate }}</option>@endforeach
                                </select></td>
                                <td class="num" data-taxable>—</td>
                                <td><button type="button" class="btn btn-light btn-sm" data-remove-line title="Remove"><x-admin.icon name="trash" /></button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="card-body">
                <div class="qt-totals">
                    <div><span>Subtotal (after line discounts)</span><span class="num" id="tSubtotal">—</span></div>
                    <div class="items-center"><span>Overall discount</span>
                        <span class="flex gap-1" style="width:170px">
                            <input type="number" name="discount_value" class="form-control" min="0" step="0.01" value="{{ old('discount_value', (float) $quote->discount_value) }}" id="discountValue">
                            <select name="discount_type" class="form-control" style="width:56px" id="discountType">
                                <option value="percent" @selected(old('discount_type', $quote->discount_type ?? 'percent') === 'percent')>%</option>
                                <option value="amount" @selected(old('discount_type', $quote->discount_type) === 'amount')>₹</option>
                            </select>
                        </span></div>
                    <div><span>Taxable value</span><span class="num" id="tTaxable">—</span></div>
                    <div data-intra><span>CGST</span><span class="num" id="tCgst">—</span></div>
                    <div data-intra><span>SGST</span><span class="num" id="tSgst">—</span></div>
                    <div data-inter><span>IGST</span><span class="num" id="tIgst">—</span></div>
                    <div><span>Round off</span><span class="num" id="tRound">—</span></div>
                    <div class="grand"><span>Grand total</span><span class="num" id="tGrand">—</span></div>
                    <p class="help" style="text-align:right">Preview only. Totals are recalculated on the server when you save.</p>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2><x-admin.icon name="document-text" /> Terms & conditions <span class="badge badge-red" id="termsEdited" hidden>Edited: non-standard</span></h2>
                <button type="button" class="btn btn-light btn-sm" id="resetTerms"><x-admin.icon name="arrow-path" /> Reset to standard</button>
            </div>
            <div class="card-body space-y-3">
                <textarea name="terms" id="terms" rows="10" class="form-control mail-body" required maxlength="20000">{{ old('terms', $quote->terms) }}</textarea>
                <textarea id="standardTerms" hidden>{{ $crmSettings->standard_terms }}</textarea>
                @if ($quote->is_non_standard_terms && $quote->terms_diff)
                    <details>
                        <summary class="link small">Show changes vs standard T&Cs (saved version)</summary>
                        <div class="mt-2 border rounded">
                            @foreach ($quote->terms_diff['diff'] as $row)
                                <div class="diff-line {{ $row['type'] === 'added' ? 'diff-added' : ($row['type'] === 'removed' ? 'diff-removed' : '') }}">{{ $row['type'] === 'added' ? '+ ' : ($row['type'] === 'removed' ? '− ' : '  ') }}{{ $row['text'] }}</div>
                            @endforeach
                        </div>
                    </details>
                @endif
                <div><label class="form-label">Notes on the quote (optional)</label>
                    <textarea name="notes" rows="2" class="form-control" maxlength="2000">{{ old('notes', $quote->notes) }}</textarea></div>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h2><x-admin.icon name="paper-airplane" /> Auto-attached pamphlets</h2><span class="muted small">Untick to leave a brochure out (logged)</span></div>
            <div class="card-body space-y-2">
                @forelse ($attachments['pamphlets'] as $p)
                    <label class="form-check">
                        <input type="checkbox" data-attach="{{ $p['key'] }}" @checked(! $p['excluded'])>
                        {{ $p['name'] }} <span class="muted small">{{ $p['product'] ?? 'Company brochure' }} · {{ $p['size'] ? number_format($p['size'] / 1048576, 1).' MB' : 'file missing' }}</span>
                    </label>
                @empty
                    <p class="muted small">No pamphlets linked to these products. Upload datasheets on each product (Catalogue → Products) or company brochures in CRM Settings.</p>
                @endforelse
            </div>
        </div>

        <div class="save-bar flex gap-2">
            <button type="submit" class="btn btn-light" name="action" value="save"><x-admin.icon name="check" /> Save draft</button>
            @can('quotes.send')
                <button type="submit" class="btn btn-primary" name="action" value="send"><x-admin.icon name="paper-airplane" /> Save & review email</button>
            @endcan
        </div>
    </form>

    <div class="card mt-4">
        <div class="card-header"><h2><x-admin.icon name="link" /> Extra attachments</h2></div>
        <div class="card-body space-y-2">
            @foreach ($attachments['custom'] as $i => $file)
                <div class="flex items-center gap-2 small">
                    <x-admin.icon name="document-text" /> {{ $file['name'] }} <span class="muted">{{ number_format($file['size'] / 1048576, 1) }} MB</span>
                    <form method="POST" action="{{ route('admin.crm.quotes.attachments.destroy', [$quote, $i]) }}">@csrf @method('DELETE')<button class="btn btn-light btn-sm"><x-admin.icon name="trash" /></button></form>
                </div>
            @endforeach
            <form method="POST" action="{{ route('admin.crm.quotes.attachments.store', $quote) }}" enctype="multipart/form-data" class="flex gap-2 items-center">
                @csrf
                <input type="file" name="file" accept=".pdf,.jpg,.jpeg,.png" required class="form-control" style="width:auto">
                <button class="btn btn-light btn-sm"><x-admin.icon name="plus" /> Attach</button>
                <span class="help">PDF/JPG/PNG, max 10 MB</span>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
(function () {
    const products = @json($productData);
    const stateCodes = @json($stateCodes);
    const sellerCode = @json($quote->sellerState?->gst_code);
    const lines = document.getElementById('lines');
    const fmt = (n) => '₹' + Number(n).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const r2 = (n) => Math.round((n + Number.EPSILON) * 100) / 100;
    const val = (row, f) => row.querySelector(`[data-f="${f}"]`);

    const renumber = () => lines.querySelectorAll('[data-line]').forEach((row, i) => {
        row.querySelectorAll('[name^="items["]').forEach((el) => { el.name = el.name.replace(/^items\[\d+\]/, `items[${i}]`); });
    });

    function discount(base, type, value) {
        value = Math.max(0, parseFloat(value) || 0);
        if (base <= 0 || value <= 0) return 0;
        return type === 'percent' ? r2(base * Math.min(value, 100) / 100) : r2(Math.min(value, base));
    }

    function recalc() {
        const rows = [...lines.querySelectorAll('[data-line]')];
        const data = rows.map((row) => {
            const qty = Math.max(0, parseInt(val(row, 'quantity').value) || 0);
            const gross = r2(qty * (parseFloat(val(row, 'unit_price').value) || 0));
            const after = r2(gross - discount(gross, val(row, 'discount_type').value, val(row, 'discount_value').value));
            return { row, qty, after, rate: parseFloat(val(row, 'gst_rate').value) || 0, floor: parseFloat(row.dataset.floor) };
        });
        const subtotal = r2(data.reduce((s, d) => s + d.after, 0));
        const overall = discount(subtotal, document.getElementById('discountType').value, document.getElementById('discountValue').value);
        const inter = sellerCode && stateCodes[document.getElementById('billingState').value] && sellerCode !== stateCodes[document.getElementById('billingState').value];
        let remaining = overall, taxable = 0, cgst = 0, sgst = 0, igst = 0;
        data.forEach((d, i) => {
            let share = i === data.length - 1 ? remaining : (subtotal > 0 ? r2(overall * d.after / subtotal) : 0);
            share = Math.min(share, d.after);
            remaining = r2(remaining - share);
            const t = r2(d.after - share);
            const tax = r2(t * d.rate / 100);
            if (inter) { igst += tax; } else { const c = r2(tax / 2); cgst += c; sgst += r2(tax - c); }
            taxable += t;
            d.row.querySelector('[data-taxable]').textContent = fmt(t);
            const net = d.qty ? r2(t / d.qty) : 0;
            d.row.querySelector('[data-floor-warn]').hidden = !(d.floor >= 0 && !isNaN(d.floor) && net < d.floor);
        });
        const before = r2(taxable + cgst + sgst + igst);
        const grand = Math.round(before);
        document.getElementById('tSubtotal').textContent = fmt(subtotal);
        document.getElementById('tTaxable').textContent = fmt(taxable);
        document.getElementById('tCgst').textContent = fmt(cgst);
        document.getElementById('tSgst').textContent = fmt(sgst);
        document.getElementById('tIgst').textContent = fmt(igst);
        document.getElementById('tRound').textContent = fmt(r2(grand - before));
        document.getElementById('tGrand').textContent = fmt(grand);
        document.querySelectorAll('[data-intra]').forEach((el) => { el.hidden = inter; });
        document.querySelectorAll('[data-inter]').forEach((el) => { el.hidden = !inter; });
        document.getElementById('taxMode').textContent = inter ? 'Inter-state supply: IGST' : 'Intra-state supply: CGST + SGST';
    }

    function addLine(data) {
        const template = lines.querySelector('[data-line]');
        const row = template.cloneNode(true);
        row.dataset.floor = data.floor_price ?? '';
        ['product_id', 'sku_code', 'name', 'description', 'hsn_sac', 'quantity', 'unit_price', 'discount_value'].forEach((f) => {
            val(row, f).value = data[f] ?? (f === 'quantity' ? 1 : (f === 'unit_price' || f === 'discount_value' ? 0 : ''));
        });
        val(row, 'gst_rate').value = String(parseInt(data.gst_rate ?? 18));
        val(row, 'discount_type').value = 'percent';
        lines.appendChild(row);
        renumber();
        recalc();
    }

    document.getElementById('addProduct').addEventListener('change', (e) => {
        if (products[e.target.value]) addLine(products[e.target.value]);
        e.target.value = '';
    });
    document.getElementById('addBlank').addEventListener('click', () => addLine({}));
    lines.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-remove-line]');
        if (btn && lines.querySelectorAll('[data-line]').length > 1) { btn.closest('[data-line]').remove(); renumber(); recalc(); }
    });
    document.getElementById('quoteForm').addEventListener('input', recalc);
    document.getElementById('quoteForm').addEventListener('change', recalc);

    // T&C edited indicator (same normalisation idea as the server: whitespace-insensitive).
    const norm = (t) => t.split('\n').map((l) => l.replace(/[ \t]+/g, ' ').trim()).filter(Boolean).join('\n');
    const terms = document.getElementById('terms');
    const standard = document.getElementById('standardTerms').value;
    const flagTerms = () => { document.getElementById('termsEdited').hidden = norm(terms.value) === norm(standard); };
    terms.addEventListener('input', flagTerms);
    document.getElementById('resetTerms').addEventListener('click', () => { terms.value = standard; flagTerms(); });
    flagTerms();

    // Unticked pamphlets are sent as excluded_attachments[].
    document.getElementById('quoteForm').addEventListener('submit', (e) => {
        document.querySelectorAll('[data-attach]').forEach((box) => {
            if (!box.checked) {
                const input = document.createElement('input');
                input.type = 'hidden'; input.name = 'excluded_attachments[]'; input.value = box.dataset.attach;
                e.target.appendChild(input);
            }
        });
    });

    recalc();
})();
</script>
@endpush
