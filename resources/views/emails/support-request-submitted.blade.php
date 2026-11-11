<!DOCTYPE html>
<html>
<body style="font-family: Arial, sans-serif; color: #1e293b;">
    <h2>{{ $heading }}</h2>
    <table cellpadding="6" style="border-collapse: collapse;">
        @foreach ($fields as $label => $value)
            <tr>
                <td style="vertical-align: top; font-weight: bold;">{{ $label }}</td>
                <td style="white-space: pre-line;">{{ $value ?: '—' }}</td>
            </tr>
        @endforeach
    </table>
</body>
</html>
