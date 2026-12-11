<!DOCTYPE html>
<html>
<body style="font-family: Arial, sans-serif; color: #1e293b;">
    <h2>New contact form message</h2>
    <p><strong>From:</strong> {{ $senderName }} ({{ $senderEmail }})</p>
    @if ($senderPhone)<p><strong>Mobile:</strong> {{ $senderPhone }}</p>@endif
    <p style="white-space: pre-line;">{{ $messageBody }}</p>
</body>
</html>
