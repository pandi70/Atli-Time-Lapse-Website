@php($money = fn ($v) => \App\Support\Crm\India::money($v))
<p style="margin:0 0 12px"><strong>Order won.</strong> A customer purchase order has been recorded in the CRM.</p>
<table role="presentation" cellpadding="6" cellspacing="0" style="border-collapse:collapse;font-size:13px;width:100%">
    @foreach ([
        'Lead' => $lead->reference,
        'Customer' => $lead->account?->name ?? $lead->company_name,
        'PO number' => $po->po_number,
        'PO date' => $po->po_date->format('d M Y'),
        'PO value' => $money($po->po_value),
        'Quote' => $quote->label().' — '.$money($quote->grand_total),
        'Variance' => (float) $po->variance !== 0.0 ? $money($po->variance).($po->variance_note ? ' ('.$po->variance_note.')' : '') : null,
        'Billing GSTIN' => $po->billing_gstin,
        'Ship to' => $po->shipping_address,
    ] as $label => $value)
        @if (filled($value))
            <tr>
                <td style="border-bottom:1px solid #eee;color:#78716c;width:120px;vertical-align:top">{{ $label }}</td>
                <td style="border-bottom:1px solid #eee">{{ $value }}</td>
            </tr>
        @endif
    @endforeach
</table>
<p style="margin:18px 0 0"><a href="{{ route('admin.crm.leads.show', $lead) }}" style="display:inline-block;background:#1c1917;color:#fff;padding:10px 18px;border-radius:6px;text-decoration:none">Open {{ $lead->reference }}</a></p>
