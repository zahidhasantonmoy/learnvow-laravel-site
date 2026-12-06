<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $subjectLine }}</title>
</head>
<body style="margin:0;padding:0;background-color:#FDF8EE;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;color:#14304A;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="padding:28px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:580px;background:#FFFFFF;border:1px solid #E5DCC8;border-radius:14px;overflow:hidden;">
                    <tr>
                        <td style="background:#1B5E3B;padding:20px 26px;color:#FFFFFF;">
                            <div style="font-size:20px;font-weight:700;letter-spacing:0.2px;">LearnVow</div>
                            <div style="font-size:12px;opacity:0.88;margin-top:2px;">শেখার অঙ্গীকার</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:26px;">
                            @if (! empty($recipientName))
                                <p style="margin:0 0 14px;font-size:15px;font-weight:600;color:#14304A;">
                                    Hello {{ $recipientName }},
                                </p>
                            @endif
                            <div style="font-size:15px;line-height:1.7;color:#1F2937;white-space:pre-line;">{{ $bodyText }}</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:16px 26px;background:#FAF5EA;border-top:1px solid #E5DCC8;font-size:12px;color:#5C6B73;">
                            Sent by LearnVow · <a href="{{ config('app.url') }}" style="color:#1B5E3B;text-decoration:none;font-weight:600;">{{ config('app.url') }}</a>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
