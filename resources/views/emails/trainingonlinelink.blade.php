<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <title>Training Online Link</title>
</head>

<body style="margin:0; padding:0; font-family:Arial, Helvetica, sans-serif; background-color:#f4f6f9;">

    <table width="100%" cellspacing="0" cellpadding="0" style="background:#f4f6f9;">
        <tr>
            <td align="left" style="margin: 0; padding: 0">
                <table width="100%" cellspacing="0" cellpadding="0"
                    style="background:#ffffff; color:#111827; font-family:Arial, Helvetica, sans-serif; line-height:1.6; border-collapse:collapse;">
                    <tr>
                        <td style="background:#0ea5e9; padding:20px; text-align:center; color:#ffffff;">
                            <h2 style="margin:0; font-size:22px;">{{ $docid }} — Online Link</h2>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:30px; color:#333333; font-size:14px; line-height:1.6;">
                            <p style="margin-top:0;">Hello <strong>{{ $name }}</strong>,</p>
                            <p>Your seat for <strong>{{ $training_name }}</strong> is confirmed. You chose to attend <strong>online</strong>, so please join using the link below.</p>

                            <table cellspacing="0" cellpadding="6" style="width:100%; margin:20px 0;">
                                <tr>
                                    <td style="background:#f9fafb; font-weight:bold; width:30%;">Training</td>
                                    <td>{{ $training_name }}</td>
                                </tr>
                                @if ($schedule_date)
                                <tr>
                                    <td style="background:#f9fafb; font-weight:bold;">Date</td>
                                    <td>{{ \Carbon\Carbon::parse($schedule_date)->format('d M Y') }}{{ $time_label ? ' · '.$time_label : '' }}</td>
                                </tr>
                                @endif
                                @if ($platform)
                                <tr>
                                    <td style="background:#f9fafb; font-weight:bold;">Platform</td>
                                    <td>{{ $platform }}</td>
                                </tr>
                                @endif
                                <tr>
                                    <td style="background:#f9fafb; font-weight:bold;">Link</td>
                                    <td><a href="{{ $meeting_link }}" target="_blank">{{ $meeting_link }}</a></td>
                                </tr>
                            </table>

                            <p style="text-align:center; margin:30px 0;">
                                <a href="{{ $meeting_link }}" target="_blank"
                                    style="background:#0ea5e9; color:#ffffff; text-decoration:none; padding:12px 24px; border-radius:6px; font-weight:bold; display:inline-block;">
                                    Join Online →
                                </a>
                            </p>

                            <p style="text-align:center; font-size:13px;">
                                <a href="{{ $url }}" target="_blank">View my registration</a>
                            </p>

                            <p style="margin-top:30px; font-size:12px; color:#888888; text-align:center;">
                                This email was sent automatically by the Pakuwon system.<br>
                                Please do not reply to this email.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

</body>

</html>
