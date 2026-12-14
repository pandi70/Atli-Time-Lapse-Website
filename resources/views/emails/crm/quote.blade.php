<p style="margin:0 0 12px">Dear {{ $lead->contact_name }},</p>
<p style="margin:0 0 12px">
    Please find attached our quotation <strong>{{ $quote->label() }}</strong> for your enquiry {{ $lead->reference }},
    valid until {{ $quote->valid_until->format('d M Y') }}. Grand total: <strong>{{ \App\Support\Crm\India::money($quote->grand_total) }}</strong> (incl. GST).
</p>
