@php
    use App\Support\Crm\India;
    $m = fn ($v) => India::money($v);
    $pct = fn ($v) => rtrim(rtrim(number_format((float) $v, 2), '0'), '.').'%';
    $file = fn ($p) => ! empty($p) && is_file(storage_path('app/public/'.$p)) ? storage_path('app/public/'.$p) : null;
    $logo = $file($s['seller']['logo_path'] ?? null);
    $coLogo = $file($s['seller']['co_brand']['logo_path'] ?? null);
    $inter = ($s['tax_type'] ?? 'intra') === 'inter';
    $challan = ! empty($s['challan']);
    $receipt = ! empty($s['receipt']);
@endphp
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>{{ $s['title'] }} {{ $s['number'] }}</title>
<style>
    @page { margin: 110px 32px 60px 32px; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 9px; color: #1c1917; }
    header { position: fixed; top: -95px; left: 0; right: 0; height: 85px; border-bottom: 2px solid #b8893a; }
    footer { position: fixed; bottom: -45px; left: 0; right: 0; height: 30px; font-size: 7.5px; color: #78716c; border-top: 1px solid #e7e5e4; padding-top: 4px; }
    footer .page:after { content: counter(page); }
    h1 { font-size: 15px; margin: 0; letter-spacing: 1px; }
    table { width: 100%; border-collapse: collapse; }
    .box td { vertical-align: top; padding: 6px; border: 1px solid #e7e5e4; }
    .lines th { background: #1c1917; color: #fff; padding: 5px 4px; font-size: 8px; text-align: left; }
    .lines td { padding: 5px 4px; border-bottom: 1px solid #e7e5e4; vertical-align: top; }
    .r { text-align: right; }
    .muted { color: #78716c; }
    .totals td { padding: 3px 4px; }
    .grand td { font-size: 11px; font-weight: bold; border-top: 1.5px solid #1c1917; padding-top: 5px; }
    .label { font-size: 7.5px; text-transform: uppercase; color: #78716c; letter-spacing: .5px; }
    .pre { white-space: pre-line; font-size: 8px; line-height: 1.45; }
    .serials { font-size: 7.5px; color: #44403c; margin-top: 2px; }
    .meta td { padding: 2px 0; }
    .watermark { position: fixed; top: 35%; left: 15%; font-size: 90px; color: rgba(220, 38, 38, .12); transform: rotate(-30deg); }
    .avoid { page-break-inside: avoid; }
    .amount-box { border: 1.5px solid #1c1917; padding: 10px; font-size: 14px; font-weight: bold; text-align: center; }
</style>
</head>
<body>
@if ($draft)<div class="watermark">DRAFT</div>@endif

<header>
    <table>
        <tr>
            <td style="width:58%">
                @if ($logo)<img src="{{ $logo }}" style="height:36px;margin-bottom:4px">@endif
                @if ($coLogo)<img src="{{ $coLogo }}" style="height:28px;margin:0 0 4px 10px"> <span class="muted" style="font-size:7.5px">in association with {{ $s['seller']['co_brand']['name'] }}</span>@endif
                @if ($logo || $coLogo)<br>@endif
                <strong style="font-size:12px">{{ $s['seller']['name'] }}</strong><br>
                <span class="muted">{{ $s['seller']['address'] }}</span><br>
                @if ($s['seller']['gstin'])GSTIN: <strong>{{ $s['seller']['gstin'] }}</strong> · @endif
                @if ($s['seller']['state'])State: {{ $s['seller']['state'] }} ({{ $s['seller']['state_code'] }})@endif
                @if ($s['seller']['phone']) · {{ $s['seller']['phone'] }}@endif
            </td>
            <td class="r" style="width:42%">
                <h1>{{ $s['title'] }}</h1>
                @if (! empty($s['reverse_charge']))<div style="font-size:8px;font-weight:bold">TAX PAYABLE ON REVERSE CHARGE</div>@endif
                <strong>{{ $s['number'] }}</strong>
                <table class="meta" style="margin-top:3px">
                    @foreach (array_filter($s['meta'] ?? []) as $k => $v)
                        <tr><td class="r muted" style="width:45%">{{ $k }}:</td><td class="r">{{ $v }}</td></tr>
                    @endforeach
                </table>
            </td>
        </tr>
    </table>
</header>

<footer>
    <table><tr>
        <td>{{ $s['seller']['name'] }}@if ($s['seller']['email']) · {{ $s['seller']['email'] }}@endif · All amounts in INR</td>
        <td class="r">{{ $s['number'] }} · Page <span class="page"></span></td>
    </tr></table>
</footer>

@if (! empty($s['einvoice']['irn']))
    <table class="box" style="margin-bottom:6px"><tr><td>
        <span class="label">e-Invoice</span> IRN: <strong style="font-size:7.5px">{{ $s['einvoice']['irn'] }}</strong>
        @if (! empty($s['einvoice']['ack_number'])) · Ack No. {{ $s['einvoice']['ack_number'] }}@endif
        @if (! empty($s['einvoice']['ack_date'])) · Ack Date {{ $s['einvoice']['ack_date'] }}@endif
        @if (! empty($s['einvoice']['eway_bill_number'])) · E-way bill {{ $s['einvoice']['eway_bill_number'] }}@endif
    </td></tr></table>
@endif

@if ($receipt)
    <p style="font-size:10px;line-height:1.7;margin-top:10px">
        Received with thanks from <strong>{{ $s['meta']['Received from'] ?? '' }}</strong> the sum of
        <strong>{{ $m($s['amount']) }}</strong> ({{ $s['amount_in_words'] }})
        @if (! empty($s['meta']['Towards'])) towards {{ $s['meta']['Towards'] }}@endif
        by {{ $s['meta']['Mode'] ?? '' }}@if (! empty($s['meta']['UTR / reference'])) (ref. {{ $s['meta']['UTR / reference'] }})@endif.
    </p>
    <table style="margin-top:10px"><tr>
        <td style="width:50%"><div class="amount-box">{{ $m($s['amount']) }}</div></td>
        <td></td>
    </tr></table>
    @if ($s['notes'])<div style="margin-top:10px"><div class="label">Notes</div><div class="pre">{{ $s['notes'] }}</div></div>@endif
@else
    <table class="box">
        <tr>
            <td style="width:50%">
                <div class="label">{{ $challan ? 'Consignee' : 'Bill to (place of supply)' }}</div>
                <strong>{{ $s['buyer']['name'] }}</strong><br>
                {{ $s['buyer']['billing_address'] }}<br>
                @if ($s['buyer']['billing_state']){{ $s['buyer']['billing_state'] }} (State code {{ $s['buyer']['billing_state_code'] }})<br>@endif
                @if ($s['buyer']['gstin'])GSTIN: <strong>{{ $s['buyer']['gstin'] }}</strong><br>@endif
                @if ($s['buyer']['contact_name'])Attn: {{ $s['buyer']['contact_name'] }}@if ($s['buyer']['contact_mobile']) · +91 {{ $s['buyer']['contact_mobile'] }}@endif @endif
            </td>
            <td style="width:50%">
                <div class="label">Ship to / site</div>
                {{ $s['buyer']['shipping_address'] ?: $s['buyer']['billing_address'] }}<br>
                {{ $s['buyer']['shipping_state'] ?: $s['buyer']['billing_state'] }}
                @if ($s['buyer']['shipping_state_code']) (State code {{ $s['buyer']['shipping_state_code'] }})@endif
                @unless ($challan)
                    <br><br><div class="label">Tax</div>
                    {{ $inter ? 'Inter-state supply: IGST' : 'Intra-state supply: CGST + SGST' }}
                @endunless
            </td>
        </tr>
    </table>

    <br>
    @if ($challan)
        <table class="lines">
            <thead><tr><th style="width:18px">#</th><th>Description</th><th style="width:55px">HSN/SAC</th><th class="r" style="width:40px">Qty</th><th class="r" style="width:70px">Pending after</th></tr></thead>
            <tbody>
                @foreach ($s['items'] as $i => $item)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td><strong>{{ $item['name'] }}</strong>@if ($item['sku_code']) <span class="muted">({{ $item['sku_code'] }})</span>@endif
                            @if (! empty($item['serials']))<div class="serials">S/N: {{ implode(', ', $item['serials']) }}</div>@endif</td>
                        <td>{{ $item['hsn_sac'] }}</td>
                        <td class="r">{{ $item['quantity'] }}</td>
                        <td class="r">{{ $item['pending_after'] > 0 ? $item['pending_after'].' backordered' : '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <table class="lines">
            <thead>
                <tr>
                    <th style="width:18px">#</th><th>Description</th><th style="width:48px">HSN/SAC</th><th class="r" style="width:28px">Qty</th>
                    <th class="r" style="width:66px">Rate</th><th class="r" style="width:70px">Taxable</th><th class="r" style="width:32px">GST</th>
                    @if ($inter)<th class="r" style="width:62px">IGST</th>@else<th class="r" style="width:55px">CGST</th><th class="r" style="width:55px">SGST</th>@endif
                    <th class="r" style="width:72px">Amount</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($s['items'] as $i => $item)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td><strong>{{ $item['name'] }}</strong>@if (! empty($item['sku_code'])) <span class="muted">({{ $item['sku_code'] }})</span>@endif
                            @if (! empty($item['description']))<br><span class="muted">{{ $item['description'] }}</span>@endif
                            @if (! empty($item['serials']))<div class="serials">S/N: {{ implode(', ', $item['serials']) }}</div>@endif</td>
                        <td>{{ $item['hsn_sac'] }}</td>
                        <td class="r">{{ $item['quantity'] }}</td>
                        <td class="r">{{ $m($item['unit_price']) }}</td>
                        <td class="r">{{ $m($item['taxable_value']) }}</td>
                        <td class="r">{{ $pct($item['gst_rate']) }}</td>
                        @if ($inter)<td class="r">{{ $m($item['igst']) }}</td>@else<td class="r">{{ $m($item['cgst']) }}</td><td class="r">{{ $m($item['sgst']) }}</td>@endif
                        <td class="r">{{ $m($item['line_total']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <table class="avoid" style="margin-top:8px">
            <tr>
                <td style="width:55%;vertical-align:top">
                    <div class="label">HSN-wise tax summary</div>
                    <table class="lines" style="margin-top:3px">
                        <thead><tr><th>HSN/SAC</th><th class="r">Taxable</th><th class="r">Rate</th>
                            @if ($inter)<th class="r">IGST</th>@else<th class="r">CGST</th><th class="r">SGST</th>@endif</tr></thead>
                        <tbody>
                            @foreach ($s['hsn_summary'] as $h)
                                <tr><td>{{ $h['hsn_sac'] }}</td><td class="r">{{ $m($h['taxable_value']) }}</td><td class="r">{{ $pct($h['gst_rate']) }}</td>
                                    @if ($inter)<td class="r">{{ $m($h['igst']) }}</td>@else<td class="r">{{ $m($h['cgst']) }}</td><td class="r">{{ $m($h['sgst']) }}</td>@endif</tr>
                            @endforeach
                        </tbody>
                    </table>
                </td>
                <td style="width:45%;vertical-align:top">
                    <table class="totals">
                        <tr><td>Taxable value</td><td class="r">{{ $m($s['totals']['taxable_total']) }}</td></tr>
                        @if ($inter)
                            <tr><td>IGST</td><td class="r">{{ $m($s['totals']['igst_total']) }}</td></tr>
                        @else
                            <tr><td>CGST</td><td class="r">{{ $m($s['totals']['cgst_total']) }}</td></tr>
                            <tr><td>SGST</td><td class="r">{{ $m($s['totals']['sgst_total']) }}</td></tr>
                        @endif
                        <tr><td>Round off</td><td class="r">{{ $m($s['totals']['round_off']) }}</td></tr>
                        <tr class="grand"><td>Total</td><td class="r">{{ $m($s['totals']['grand_total']) }}</td></tr>
                    </table>
                    <div style="margin-top:4px"><em>{{ $s['amount_in_words'] }}</em></div>
                </td>
            </tr>
        </table>
    @endif

    @if (! empty($s['notes']))
        <div class="avoid" style="margin-top:10px"><div class="label">Notes</div><div class="pre">{{ $s['notes'] }}</div></div>
    @endif
    @if (! empty($s['warranty_note']))
        <div style="margin-top:6px" class="pre">{{ $s['warranty_note'] }}</div>
    @endif
@endif

<table class="avoid" style="margin-top:14px">
    <tr>
        <td style="width:55%;vertical-align:top">
            @if (! $challan && ! $receipt && ! empty($s['seller']['bank_details']))
                <div class="label">Bank details (NEFT / RTGS)</div>
                <div class="pre">{{ $s['seller']['bank_details'] }}</div>
            @endif
            @if (! empty($s['footer_note']))<div class="pre muted" style="margin-top:6px">{{ $s['footer_note'] }}</div>@endif
            @if ($challan)
                <div style="margin-top:20px">Received the above goods in good condition.<br><br><br>Receiver's signature & seal</div>
            @endif
        </td>
        <td class="r" style="width:45%;vertical-align:bottom">
            For <strong>{{ $s['seller']['name'] }}</strong><br><br><br><br>
            {{ $s['seller']['signatory_name'] ?: 'Authorised Signatory' }}<br>
            <span class="muted">{{ $s['seller']['signatory_designation'] }}</span>
        </td>
    </tr>
</table>
@if (! $draft && ! $challan && ! $receipt)
    <p class="muted" style="font-size:7px;margin-top:8px">This is a computer-generated document.</p>
@endif
</body>
</html>
