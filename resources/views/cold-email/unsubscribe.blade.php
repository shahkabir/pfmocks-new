<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Email preferences · {{ config('app.name') }}</title>
    <style>
        body { margin:0; background:#f4f6f9; font-family:Arial,Helvetica,sans-serif; color:#212529; }
        .box { max-width:480px; margin:60px auto; background:#fff; border:1px solid #e3e7ec; border-radius:12px; padding:32px; }
        .brand { font-size:20px; font-weight:700; color:#0d6efd; margin-bottom:20px; }
        .brand span { font-weight:400; }
        button { background:#0d6efd; color:#fff; border:0; border-radius:8px; padding:11px 22px; font-size:15px; font-weight:700; cursor:pointer; }
        p { line-height:1.6; }
        .muted { color:#6c757d; font-size:13px; }
    </style>
</head>
<body>
    <div class="box">
        <div class="brand">Perfect<span>Mocks</span></div>

        @if($done)
            <h2 style="margin-top:0;">You are unsubscribed</h2>
            <p>We will not send further emails of this kind to <strong>{{ $recipient->email }}</strong>.</p>
            <p class="muted">Your account is not affected. You can still sign in at any time.</p>
        @else
            <h2 style="margin-top:0;">Unsubscribe?</h2>
            <p>Stop receiving account emails at <strong>{{ $recipient->email }}</strong>.</p>
            <form method="POST" action="{{ route('cold-email.unsubscribe.confirm', $token) }}">
                @csrf
                <button type="submit">Unsubscribe</button>
            </form>
        @endif
    </div>
</body>
</html>
