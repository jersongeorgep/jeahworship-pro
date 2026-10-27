<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light">
<title>Your verification code</title>
</head>
<body style="margin:0;padding:0;background:#eef1f5;font-family:'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#1f2937;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="padding:32px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background:#ffffff;border-radius:14px;overflow:hidden;box-shadow:0 2px 10px rgba(15,23,42,0.08);">
                    <tr>
                        <td style="background:#0B5FA8;padding:22px 28px;">
                            <div style="color:#ffffff;font-size:18px;font-weight:700;letter-spacing:0.3px;">JeahWorship</div>
                            <div style="color:#cfe4f7;font-size:12.5px;margin-top:2px;">Service of Songs &middot; Member Services</div>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:28px 28px 8px 28px;">
                            <h1 style="margin:0 0 12px 0;font-size:19px;font-weight:700;color:#111827;">
                                @if (($purpose ?? 'registration') === 'registration')
                                    Verify your email address
                                @else
                                    Your verification code
                                @endif
                            </h1>

                            <p style="margin:0 0 18px 0;font-size:14.5px;line-height:1.6;color:#4b5563;">
                                @if (! empty($name))
                                    Hello {{ $name }},
                                @else
                                    Hello,
                                @endif
                                use the code below to verify your email address and activate your JeahWorship member account.
                            </p>

                            <div style="background:#f4f7fb;border:1px dashed #b9c8dc;border-radius:12px;padding:20px;text-align:center;margin:0 0 18px 0;">
                                <div style="font-size:30px;font-weight:700;letter-spacing:8px;color:#0B5FA8;font-family:'Courier New',monospace;">{{ $code }}</div>
                            </div>

                            <p style="margin:0 0 8px 0;font-size:13px;color:#6b7280;">
                                This code expires in {{ $expiryMinutes ?? 10 }} minutes and can be used only once.
                            </p>
                            <p style="margin:0 0 20px 0;font-size:13px;color:#6b7280;">
                                If you did not request this code you can safely ignore this email.
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:0 28px 24px 28px;border-top:1px solid #eef1f5;">
                            <p style="margin:16px 0 0 0;font-size:12px;line-height:1.6;color:#8b93a1;">
                                You are receiving this message because an account was created for you in the JeahWorship
                                mobile application. We only send a verification code to the address you registered with.
                            </p>
                            <p style="margin:8px 0 0 0;font-size:12px;line-height:1.6;color:#8b93a1;">
                                Questions about your data? Contact our Grievance Officer at
                                <a href="mailto:{{ config('member.grievance.email') }}" style="color:#0B5FA8;">{{ config('member.grievance.email') }}</a>.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
