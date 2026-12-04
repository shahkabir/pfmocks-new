<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Your {{ $appName }} account is ready</title>
</head>
<body style="margin:0;padding:0;background:#f4f6f9;font-family:Arial,Helvetica,sans-serif;color:#212529;">
    {{-- Preview text shown next to the subject in the inbox --}}
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;">
        Your login details for {{ $appName }}, the online practice platform for IELTS, PTE and Duolingo English Test.
    </div>

    <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="background:#f4f6f9;padding:32px 0;">
        <tr><td align="center">
            <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="560"
                   style="width:560px;max-width:92%;background:#ffffff;border-radius:12px;border:1px solid #e3e7ec;">

                <tr><td style="padding:24px 32px;border-bottom:1px solid #eef1f4;">
                    <span style="font-size:20px;font-weight:700;color:#0d6efd;">Perfect<span style="font-weight:400;">Mocks</span></span>
                </td></tr>

                <tr><td style="padding:28px 32px 8px;font-size:15px;line-height:1.6;">
                    <p style="margin:0 0 14px;font-size:18px;font-weight:700;">Your account is ready</p>

                    <p style="margin:0 0 14px;">Hello {{ $name }},</p>

                    <p style="margin:0 0 14px;">
                        An account has been set up for you on {{ $appName }}, an online platform for
                        IELTS, PTE and Duolingo English Test practice. You can sign in with the details below.
                    </p>

                    <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%"
                           style="background:#f8f9fb;border:1px solid #e3e7ec;border-radius:8px;margin:18px 0;">
                        <tr><td style="padding:16px 18px;font-size:14px;line-height:1.8;">
                            <div><span style="color:#6c757d;display:inline-block;width:80px;">Email</span>
                                <strong>{{ $email }}</strong></div>
                            <div><span style="color:#6c757d;display:inline-block;width:80px;">Password</span>
                                <strong style="font-family:Consolas,Menlo,monospace;font-size:15px;letter-spacing:.5px;">{{ $password }}</strong></div>
                        </td></tr>
                    </table>

                    <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:6px 0 20px;">
                        <tr><td style="border-radius:8px;background:#0d6efd;">
                            <a href="{{ $loginUrl }}"
                               style="display:inline-block;padding:12px 24px;color:#ffffff;text-decoration:none;font-weight:700;font-size:15px;">
                                Sign in to {{ $appName }}
                            </a>
                        </td></tr>
                    </table>

                    <p style="margin:0 0 8px;font-weight:700;">Signing in</p>
                    <ol style="margin:0 0 16px;padding-left:20px;">
                        <li>Open the sign-in page and enter your email and password.</li>
                        <li>We will email you a one-time code. Enter it to finish signing in.</li>
                        <li>Choose a practice test from your dashboard.</li>
                    </ol>

                    <p style="margin:0 0 18px;font-size:13px;color:#6c757d;">
                        Please keep these details private. If the button does not work, copy this address into your browser:<br>
                        <a href="{{ $loginUrl }}" style="color:#0d6efd;word-break:break-all;">{{ $loginUrl }}</a>
                    </p>

                    <p style="margin:0 0 4px;">Best regards,</p>
                    <p style="margin:0 0 20px;">The {{ $appName }} team</p>
                </td></tr>

                <tr><td style="padding:18px 32px;border-top:1px solid #eef1f4;font-size:12px;line-height:1.6;color:#6c757d;">
                    You are receiving this email because an account was created for {{ $email }} on {{ $appName }}.
                    If you did not expect it, you can ignore this message.
                    To stop receiving these emails, <a href="{{ $unsubscribeUrl }}" style="color:#6c757d;">unsubscribe here</a>.
                </td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>
