<!DOCTYPE html>
<html>
<body style="margin:0;padding:24px;background:#f5f5f4;font-family:Arial,Helvetica,sans-serif;color:#1c1917;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:620px;margin:0 auto;background:#ffffff;border-radius:10px;overflow:hidden;border:1px solid #e7e5e4;">
        <tr>
            <td style="background:#1c1917;padding:18px 24px;border-bottom:3px solid #b8893a;">
                <strong style="color:#ffffff;font-size:18px;letter-spacing:.5px;">{{ $settings->company_name }}</strong>
                @if ($settings->tagline)
                    <div style="color:#d6c39b;font-size:12px;margin-top:2px;">{{ $settings->tagline }}</div>
                @endif
            </td>
        </tr>
        <tr>
            <td style="padding:24px;font-size:14px;line-height:1.65;white-space:pre-line;">{{ $body }}</td>
        </tr>
        <tr>
            <td style="padding:14px 24px;background:#fafaf9;border-top:1px solid #e7e5e4;font-size:11px;color:#78716c;">
                {{ $settings->company_name }}@if ($settings->address) · {{ $settings->address }}@endif
                @if ($settings->phone) · {{ $settings->phone }}@endif
            </td>
        </tr>
    </table>
</body>
</html>
