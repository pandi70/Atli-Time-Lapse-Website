@php($ist = fn ($d, $f = 'd M Y, h:i A') => \App\Support\Crm\India::ist($d, $f))
<p style="margin:0 0 12px">
    @if ($audience === 'distributor')
        A new enquiry has arrived in your territory.
    @else
        A new <strong>{{ $lead->sourceLabel() }}</strong> has arrived.
    @endif
    Please respond by <strong>{{ $ist($deadline) }} IST</strong> ({{ $hours }}h SLA).
</p>
<table role="presentation" cellpadding="6" cellspacing="0" style="border-collapse:collapse;font-size:13px;width:100%">
    @foreach ([
        'Reference' => $lead->reference,
        'Contact' => $lead->contact_name.($lead->designation ? ' — '.$lead->designation : ''),
        'Company' => $lead->company_name,
        'Mobile' => $lead->mobile ? '+91 '.$lead->mobile : null,
        'Email' => $lead->email,
        'GSTIN' => $lead->gstin,
        'Location' => collect([$lead->city, $lead->state?->name, $lead->pincode])->filter()->implode(', '),
        'Products' => $lead->itemsSummary(),
        'Est. value' => $lead->estimated_value > 0 ? \App\Support\Crm\India::money($lead->estimated_value) : null,
        'Received' => $ist($lead->created_at).' IST',
    ] as $label => $value)
        @if (filled($value))
            <tr>
                <td style="border-bottom:1px solid #eee;color:#78716c;width:120px;vertical-align:top">{{ $label }}</td>
                <td style="border-bottom:1px solid #eee">{{ $value }}</td>
            </tr>
        @endif
    @endforeach
</table>
@if ($lead->project_notes)
    <p style="margin:14px 0 4px;color:#78716c;font-size:12px">Project notes</p>
    <p style="margin:0;white-space:pre-line">{{ $lead->project_notes }}</p>
@endif
@if ($lead->is_incomplete)
    <p style="margin:14px 0 0;color:#b45309"><strong>Incomplete qualification:</strong> product, state or pincode is missing. Complete these before quoting.</p>
@endif
<p style="margin:18px 0 0">
    <a href="{{ route('admin.crm.leads.show', $lead) }}" style="display:inline-block;background:#1c1917;color:#fff;padding:10px 18px;border-radius:6px;text-decoration:none">Open {{ $lead->reference }} in the CRM</a>
</p>
