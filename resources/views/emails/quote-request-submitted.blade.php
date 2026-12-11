<!DOCTYPE html>
<html>
<body style="font-family: Arial, sans-serif; color: #1e293b;">
    <h2>New quote request</h2>
    <p><strong>Contact:</strong> {{ $quoteRequest->first_name }} {{ $quoteRequest->last_name }} ({{ $quoteRequest->business_email }})</p>
    @if ($quoteRequest->phone)<p><strong>Mobile:</strong> {{ $quoteRequest->phone }}</p>@endif
    <p><strong>Company:</strong> {{ $quoteRequest->company_name }}</p>
    @if ($quoteRequest->product)
        <p><strong>Product of interest:</strong> {{ $quoteRequest->product->name }}</p>
    @endif
    @if ($quoteRequest->quantity)
        <p><strong>Estimated quantity:</strong> {{ $quoteRequest->quantity }}</p>
    @endif
    <p><strong>Location:</strong> {{ $quoteRequest->city }}, {{ $quoteRequest->country }} {{ $quoteRequest->postal_code }}</p>
    <p><strong>Project requirements:</strong></p>
    <p style="white-space: pre-line;">{{ $quoteRequest->requirements }}</p>
</body>
</html>
