<!DOCTYPE html>
<html>
<body style="font-family: Arial, sans-serif; color: #1e293b;">
    <h2>New partner application</h2>
    <p><strong>Company:</strong> {{ $application->company_name }}</p>
    <p><strong>Contact:</strong> {{ $application->name }} ({{ $application->business_email }})</p>
    @if ($application->phone)<p><strong>Mobile:</strong> {{ $application->phone }}</p>@endif
    @if ($application->website)
        <p><strong>Website:</strong> {{ $application->website }}</p>
    @endif
    <p><strong>Region:</strong> {{ $application->region }}</p>
    <p><strong>Partner type:</strong> {{ $application->partner_type }}</p>
    @if ($application->message)
        <p><strong>Message:</strong></p>
        <p style="white-space: pre-line;">{{ $application->message }}</p>
    @endif
</body>
</html>
