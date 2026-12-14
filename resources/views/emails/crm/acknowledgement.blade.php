<p style="margin:0 0 12px">Dear {{ $lead->contact_name }},</p>
<p style="margin:0 0 12px">
    Thank you for your enquiry. Your reference number is <strong>{{ $lead->reference }}</strong>.
    Please quote it in any correspondence.
</p>
@if ($lead->items->isNotEmpty())
    <p style="margin:0 0 6px">You asked about:</p>
    <ul style="margin:0 0 12px;padding-left:20px">
        @foreach ($lead->items as $item)
            <li>{{ $item->sku_code }} × {{ $item->quantity }}@if ($item->needs_solar) (with solar power kit)@endif</li>
        @endforeach
    </ul>
@endif
<p style="margin:0 0 12px">
    Our team will send you a detailed quotation by
    <strong>{{ $promise->format('l, d M Y') }}</strong>.
</p>
<p style="margin:0 0 12px">If you have site photos, drawings or power / network details, simply reply to this email and they will be added to your enquiry.</p>
<p style="margin:0">Warm regards,<br>{{ $company->company_name }}@if ($company->phone)<br>{{ $company->phone }}@endif</p>
