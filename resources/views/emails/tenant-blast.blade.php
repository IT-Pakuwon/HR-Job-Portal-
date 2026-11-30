<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $mailSubject }}</title>
</head>
<body style="margin:0; padding:0; background:#f1f5f9; font-family:Arial, Helvetica, sans-serif; color:#1f2937;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;">
        <tr>
            <td align="center" style="padding:24px 12px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:620px; background:#ffffff; border:1px solid #e5e7eb; border-radius:12px;">
                    <tr>
                        <td style="padding:20px 28px; border-bottom:1px solid #f1f5f9; font-size:18px; font-weight:bold;">{{ $mailSubject }}</td>
                    </tr>
                    <tr>
                        <td style="padding:20px 28px; font-size:14px; line-height:1.6;">{!! $content !!}</td>
                    </tr>
                    <tr>
                        <td style="padding:16px 28px; border-top:1px solid #f1f5f9; font-size:12px; color:#9ca3af;">
                            You receive this email because you are registered as a correspondent of one of our tenants.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
