@php
    use App\Support\Crm\India;
    $m = fn ($v) => India::money($v);
    $logo = ! empty($s['seller']['logo_path']) && is_file(storage_path('app/public/'.$s['seller']['logo_path'])) ? storage_path('app/public/'.$s['seller']['logo_path']) : null;
    $inter = $s['tax_type'] === 'inter';
@endphp
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>{{ $s['label'] }}</title>
<style>
    @page { margin: 110px 32px 60px 32px; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 9px; color: #1c1917; }
    header { position: fixed; top: -95px; left: 0; right: 0; height: 85px; border-bottom: 2px solid #b8893a; }
    footer { position: fixed; bottom: -45px; left: 0; right: 0; height: 30px; font-size: 7.5px; color: #78716c; border-top: 1px solid #e7e5e4; padding-top: 4px; }
    footer .page:after { content: counter(page); }
    h1 { font-size: 16px; margin: 0; letter-spacing: 1px; }
    table { width: 100%; border-collapse: collapse; }
    .box td { vertical-align: top; padding: 6px; border: 1px solid #e7e5e4; }
    .lines th { background: #1c1917; color: #fff; padding: 5px 4px; font-size: 8px; text-align: left; }
    .lines td { padding: 5px 4px; border-bottom: 1px solid #e7e5e4; vertical-align: top; }
    .r { text-align: right; }
    .muted { color: #78716c; }
    .totals td { padding: 3px 4px; }
    .grand td { font-size: 11px; font-weight: bold; border-top: 1.5px solid #1c1917; padding-top: 5px; }
    .label { font-size: 7.5px; text-transform: uppercase; color: #78716c; letter-spacing: .5px; }
    .terms { white-space: pre-line; font-size: 8px; line-height: 1.45; }
    .watermark { position: fixed; top: 35%; left: 15%; font-size: 90px; color: rgba(220, 38, 38, .12); transform: rotate(-30deg); }
    .avoid { page-break-inside: avoid; }
</style>
</head>
<body>
@if ($draft)<div class="watermark">DRAFT</div>@endif

<header>
    <table>
        <tr>
            <td style="width:60%">
                @if ($logo)<img src="{{ $logo }}" style="height:38px;margin-bottom:4px">@endif
                @if (! empty($s['seller']['co_brand']['logo_path']) && is_file(storage_path('app/public/'.$s['seller']['co_brand']['logo_path'])))
                    <img src="{{ storage_path('app/public/'.$s['seller']['co_brand']['logo_path']) }}" style="height:30px;margin:0 0 4px 10px" alt="">
                    <span class="muted" style="font-size:7.5px">in association with {{ $s['seller']['co_brand']['name'] }}</span>
                @endif
                @if ($logo || ! empty($s['seller']['co_brand']))<br>@endif
                <strong style="font-size:12px">{{ $s['seller']['name'] }}</strong><br>
                <span class="muted">{{ $s['seller']['address'] }}</span><br>
                @if ($s['seller']['gstin'])GSTIN: <strong>{{ $s['seller']['gstin'] }}</strong> · @endif State: {{ $s['seller']['state'] }} ({{ $s['seller']['state_code'] }})
                @if ($s['seller']['phone']) · {{ $s['seller']['phone'] }}@endif
            </td>
            <td class="r" style="width:40%">
                <h1>QUOTATION</h1>
                <strong>{{ $s['label'] }}</strong><br>
                Date: {{ \Illuminate\Support\Carbon::parse($s['issue_date'])->format('d M Y') }}<br>
                Valid until: <strong>{{ \Illuminate\Support\Carbon::parse($s['valid_until'])->format('d M Y') }}</strong><br>
                Enquiry ref: {{ $s['lead_reference'] }}
            </td>
        </tr>
    </table>
</header>

<footer>
    <table><tr>
        <td>{{ $s['seller']['name'] }} · {{ $s['seller']['email'] }} · All amounts in INR</td>
        <td class="r">{{ $s['label'] }} · Page <span class="page"></span></td>
    </tr></table>
</footer>

<table class="box">
    <tr>
        <td style="width:50%">
            <div class="label">Bill to (place of supply)</div>
            <strong>{{ $s['buyer']['name'] }}</strong><br>
            {{ $s['buyer']['billing_address'] }}<br>
            {{ $s['buyer']['billing_state'] }} (State code {{ $s['buyer']['billing_state_code'] }})<br>
            @if ($s['buyer']['gstin'])GSTIN: <strong>{{ $s['buyer']['gstin'] }}</strong><br>@endif
            Attn: {{ $s['buyer']['contact_name'] }}@if ($s['buyer']['contact_mobile']) · +91 {{ $s['buyer']['contact_mobile'] }}@endif
            @if ($s['buyer']['contact_email'])<br>{{ $s['buyer']['contact_email'] }}@endif
        </td>
        <td style="width:50%">
            <div class="label">Ship to / site</div>
            {{ $s['buyer']['shipping_address'] ?: $s['buyer']['billing_address'] }}<br>
            {{ $s['buyer']['shipping_state'] ?: $s['buyer']['billing_state'] }}
            @if ($s['buyer']['shipping_state_code']) (State code {{ $s['buyer']['shipping_state_code'] }})@endif
            <br><br>
            <div class="label">Tax</div>
            {{ $inter ? 'Inter-state supply: IGST' : 'Intra-state supply: CGST + SGST' }}
        </td>
    </tr>
</table>

<br>
<table class="lines">
    <thead>
        <tr>
            <th style="width:18px">#</th>
            <th>Description</th>
            <th style="width:48px">HSN/SAC</th>
            <th class="r" style="width:28px">Qty</th>
            <th class="r" style="width:62px">Unit price</th>
            <th class="r" style="width:50px">Discount</th>
            <th class="r" style="width:66px">Taxable</th>
            <th class="r" style="width:30px">GST</th>
            <th class="r" style="width:70px">Amount</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($s['items'] as $i => $item)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td><strong>{{ $item['name'] }}</strong>@if ($item['sku_code']) <span class="muted">({{ $item['sku_code'] }})</span>@endif
                    @if ($item['description'])<br><span class="muted">{{ $item['description'] }}</span>@endif</td>
                <td>{{ $item['hsn_sac'] }}</td>
                <td class="r">{{ $item['quantity'] }}</td>
                <td class="r">{{ $m($item['unit_price']) }}</td>
                <td class="r">{{ (float) $item['discount_value'] > 0 ? ($item['discount_type'] === 'percent' ? rtrim(rtrim(number_format($item['discount_value'], 2), '0'), '.').'%' : $m($item['discount_value'])) : '—' }}</td>
                <td class="r">{{ $m($item['taxable_value']) }}</td>
                <td class="r">{{ rtrim(rtrim(number_format($item['gst_rate'], 2), '0'), '.') }}%</td>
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
                        <tr><td>{{ $h['hsn_sac'] }}</td><td class="r">{{ $m($h['taxable_value']) }}</td><td class="r">{{ rtrim(rtrim(number_format($h['gst_rate'], 2), '0'), '.') }}%</td>
                            @if ($inter)<td class="r">{{ $m($h['igst']) }}</td>@else<td class="r">{{ $m($h['cgst']) }}</td><td class="r">{{ $m($h['sgst']) }}</td>@endif</tr>
                    @endforeach
                </tbody>
            </table>
        </td>
        <td style="width:45%;vertical-align:top">
            <table class="totals">
                <tr><td>Subtotal</td><td class="r">{{ $m($s['totals']['subtotal']) }}</td></tr>
                @if ((float) $s['totals']['discount_total'] > 0)<tr><td>Discounts</td><td class="r">−{{ $m($s['totals']['discount_total']) }}</td></tr>@endif
                <tr><td>Taxable value</td><td class="r">{{ $m($s['totals']['taxable_total']) }}</td></tr>
                @if ($inter)
                    <tr><td>IGST</td><td class="r">{{ $m($s['totals']['igst_total']) }}</td></tr>
                @else
                    <tr><td>CGST</td><td class="r">{{ $m($s['totals']['cgst_total']) }}</td></tr>
                    <tr><td>SGST</td><td class="r">{{ $m($s['totals']['sgst_total']) }}</td></tr>
                @endif
                <tr><td>Round off</td><td class="r">{{ $m($s['totals']['round_off']) }}</td></tr>
                <tr class="grand"><td>Grand total</td><td class="r">{{ $m($s['totals']['grand_total']) }}</td></tr>
            </table>
            <div style="margin-top:4px"><em>{{ $s['amount_in_words'] }}</em></div>
        </td>
    </tr>
</table>

@if ($s['notes'])
    <div class="avoid" style="margin-top:10px"><div class="label">Notes</div><div class="terms">{{ $s['notes'] }}</div></div>
@endif

<div style="margin-top:10px"><div class="label">Terms & conditions</div><div class="terms">{{ $s['terms'] }}</div></div>

<table class="avoid" style="margin-top:14px">
    <tr>
        <td style="width:55%;vertical-align:top">
            @if ($s['seller']['bank_details'])
                <div class="label">Bank details (NEFT / RTGS)</div>
                <div class="terms">{{ $s['seller']['bank_details'] }}</div>
            @endif
        </td>
        <td class="r" style="width:45%;vertical-align:bottom">
            For <strong>{{ $s['seller']['name'] }}</strong><br><br><br><br>
            {{ $s['seller']['signatory_name'] ?: 'Authorised Signatory' }}<br>
            <span class="muted">{{ $s['seller']['signatory_designation'] }}</span>
        </td>
    </tr>
</table>
</body>
</html>
