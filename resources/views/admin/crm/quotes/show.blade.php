@extends('admin.layouts.app')

@section('title', 'Quote '.$quote->label())

@php
    use App\Support\Crm\India;
    $s = $quote->snapshot;
@endphp

@section('content')
    <div class="page-head">
        <div>
            <h1><x-admin.icon name="document-currency" class="head-icon" /> Quote {{ $quote->label() }}
                <span class="badge {{ $quote->statusColor() }}">{{ $quote->statusLabel() }}</span>
                @if ($quote->is_active)<span class="badge badge-green">Active</span>@endif</h1>
            <p class="page-sub"><a class="link" href="{{ route('admin.crm.leads.show', $quote->lead) }}">{{ $quote->lead->reference }}</a>
                · @if ($quote->sent_at) sent {{ India::ist($quote->sent_at) }} by {{ $quote->sender?->name ?? '—' }} @else not sent yet @endif
                · valid until {{ $quote->valid_until->format('d M Y') }}@if ($quote->isExpired()) <span class="badge badge-red">Expired</span>@endif</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('admin.crm.leads.show', $quote->lead) }}" class="btn btn-outline"><x-admin.icon name="arrow-left" /> Lead</a>
            <a href="{{ route('admin.crm.quotes.pdf', $quote) }}" target="_blank" class="btn btn-light"><x-admin.icon name="printer" /> PDF</a>
            <a href="{{ route('admin.crm.quotes.pdf', [$quote, 'download' => 1]) }}" class="btn btn-light"><x-admin.icon name="arrow-down-tray" /> Download</a>
            @can('quotes.edit')
                @if (! $quote->lead->isClosed() && in_array($quote->status, ['sent', 'superseded'], true))
                    <form method="POST" action="{{ route('admin.crm.quotes.revise', $quote) }}" class="inline">@csrf<button class="btn btn-primary"><x-admin.icon name="pencil-square" /> Revise (new version)</button></form>
                @endif
            @endcan
        </div>
    </div>

    @if ($quote->isPendingApproval())
        <div class="crm-alert amber">
            <x-admin.icon name="lock-closed" />
            <div class="grow"><strong>Pending Central Admin approval.</strong>
                {{ collect([$quote->is_non_standard_terms ? 'non-standard T&Cs' : null, $quote->is_below_floor_price ? 'prices below floor' : null, $quote->has_zero_price ? 'a ₹0 line' : null])->filter()->implode(', ') }}</div>
            @role('central_admin')
                <form method="POST" action="{{ route('admin.crm.quotes.decide', $quote) }}" class="flex gap-2 items-center">@csrf
                    <input type="text" name="approval_remarks" maxlength="1000" class="form-control" placeholder="Remarks (required to reject)">
                    <button name="decision" value="approve" class="btn btn-primary btn-sm">Approve</button>
                    <button name="decision" value="reject" class="btn btn-light btn-sm">Reject</button>
                </form>
            @endrole
        </div>
    @elseif (in_array($quote->approval_status, ['approved', 'rejected'], true))
        <div class="crm-alert {{ $quote->approval_status === 'approved' ? 'green' : 'amber' }}">
            <x-admin.icon name="{{ $quote->approval_status === 'approved' ? 'check-circle' : 'x-circle' }}" />
            <div class="grow"><strong>{{ ucfirst($quote->approval_status) }}</strong> by {{ $quote->approver?->name ?? 'Central Admin' }}
                {{ $quote->approved_at ? 'on '.India::ist($quote->approved_at) : '' }}@if ($quote->approval_remarks) — {{ $quote->approval_remarks }}@endif</div>
            @if ($quote->isDraft() && auth()->user()->can('quotes.edit'))
                <a href="{{ route('admin.crm.quotes.edit', $quote) }}" class="btn btn-light btn-sm">Edit draft</a>
                @if ($quote->approval_status === 'approved')<a href="{{ route('admin.crm.quotes.compose', $quote) }}" class="btn btn-primary btn-sm">Send</a>@endif
            @endif
        </div>
    @endif

    <div class="detail-grid">
        <div>
            <div class="card">
                <div class="card-header"><h2><x-admin.icon name="list-bullet" /> Lines {{ $s ? '(issued snapshot)' : '' }}</h2>
                    <span class="badge badge-blue">{{ $quote->tax_type === 'inter' ? 'IGST (inter-state)' : 'CGST + SGST (intra-state)' }}</span></div>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Item</th><th>HSN</th><th class="num">Qty</th><th class="num">Unit</th><th class="num">Net unit</th><th class="num">Taxable</th><th class="num">GST</th><th class="num">Total</th></tr></thead>
                        <tbody>
                            @foreach ($s['items'] ?? $quote->items->toArray() as $item)
                                <tr>
                                    <td>{{ $item['name'] }}<div class="muted small">{{ $item['description'] }}</div></td>
                                    <td class="small">{{ $item['hsn_sac'] }}</td>
                                    <td class="num">{{ $item['quantity'] }}</td>
                                    <td class="num">{{ India::money($item['unit_price']) }}</td>
                                    <td class="num">{{ India::money($item['net_unit_price']) }}</td>
                                    <td class="num">{{ India::money($item['taxable_value']) }}</td>
                                    <td class="num">{{ (float) $item['gst_rate'] }}%</td>
                                    <td class="num">{{ India::money($item['line_total']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="card-body">
                    <div class="qt-totals">
                        <div><span>Taxable value</span><span class="num">{{ India::money($quote->taxable_total) }}</span></div>
                        @if ($quote->tax_type === 'inter')
                            <div><span>IGST</span><span class="num">{{ India::money($quote->igst_total) }}</span></div>
                        @else
                            <div><span>CGST</span><span class="num">{{ India::money($quote->cgst_total) }}</span></div>
                            <div><span>SGST</span><span class="num">{{ India::money($quote->sgst_total) }}</span></div>
                        @endif
                        <div><span>Round off</span><span class="num">{{ India::money($quote->round_off) }}</span></div>
                        <div class="grand"><span>Grand total</span><span class="num">{{ India::money($quote->grand_total) }}</span></div>
                        <p class="help" style="text-align:right">{{ India::amountInWords((float) $quote->grand_total) }}</p>
                    </div>
                </div>
            </div>

            @if ($quote->is_non_standard_terms && $quote->terms_diff)
                <div class="card">
                    <div class="card-header"><h2><x-admin.icon name="flag" /> T&C changes vs standard</h2></div>
                    <div class="grid-2" style="padding:12px">
                        <div><div class="form-label">Standard</div>
                            <div class="border rounded">@foreach (explode("\n", \App\Support\Crm\Terms::normalize($quote->terms_diff['original'])) as $line)<div class="diff-line">{{ $line }}</div>@endforeach</div></div>
                        <div><div class="form-label">Sent (changes highlighted)</div>
                            <div class="border rounded">@foreach ($quote->terms_diff['diff'] as $row)<div class="diff-line {{ $row['type'] === 'added' ? 'diff-added' : ($row['type'] === 'removed' ? 'diff-removed' : '') }}">{{ $row['text'] }}</div>@endforeach</div></div>
                    </div>
                    @if ($quote->deviation_confirmed_note)<div class="card-body small">Sender's note: {{ $quote->deviation_confirmed_note }}</div>@endif
                </div>
            @endif
        </div>

        <div>
            <div class="card">
                <div class="card-header"><h2><x-admin.icon name="building-office" /> Buyer</h2></div>
                <div class="card-body small space-y-1">
                    <strong>{{ $s['buyer']['name'] ?? $quote->buyer_name }}</strong>
                    @if ($g = $s['buyer']['gstin'] ?? $quote->buyer_gstin)<div>GSTIN {{ $g }}</div>@endif
                    <div class="muted">Bill to: {{ $s['buyer']['billing_address'] ?? $quote->billing_address }}, {{ $s['buyer']['billing_state'] ?? $quote->billingState?->name }}</div>
                    <div class="muted">Ship to: {{ $s['buyer']['shipping_address'] ?? $quote->shipping_address }}, {{ $s['buyer']['shipping_state'] ?? $quote->shippingState?->name }}</div>
                </div>
            </div>
            <div class="card">
                <div class="card-header"><h2><x-admin.icon name="list-bullet" /> Versions</h2></div>
                <div class="card-body small space-y-1">
                    @foreach ($versions as $v)
                        <div class="flex justify-between">
                            <a class="link" href="{{ route($v->isDraft() ? 'admin.crm.quotes.edit' : 'admin.crm.quotes.show', $v) }}">{{ $v->label() }}</a>
                            <span><span class="badge {{ $v->statusColor() }}">{{ $v->statusLabel() }}</span> {{ India::money($v->grand_total) }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@endsection
