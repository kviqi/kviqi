<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Unsubscribe from email notifications</title>
</head>
<body style="margin:0;padding:48px 16px;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Helvetica,Arial,sans-serif;color:#1f2328;background:#f6f8fa;">
    <main style="max-width:440px;margin:0 auto;background:#fff;border:1px solid #d0d7de;border-radius:12px;padding:24px;">
        @if ($isUnsubscribed)
            <h1 style="font-size:18px;margin:0 0 8px;">Email notifications are off</h1>
            <p style="margin:0 0 16px;color:#656d76;">You won&apos;t receive notification emails from {{ config('app.name', 'kviqi') }} unless you turn them back on in Settings &rarr; Notifications.</p>
            <a href="{{ $settingsUrl }}" style="font-size:14px;color:#0969da;text-decoration:none;">Open notification settings &rarr;</a>
        @else
            <h1 style="font-size:18px;margin:0 0 8px;">Turn off email notifications?</h1>
            <p style="margin:0 0 16px;color:#656d76;">This turns off all assignment, mention, reply and agent-waiting emails for your account. You can change individual categories in <a href="{{ $settingsUrl }}" style="color:#0969da;">Settings &rarr; Notifications</a>.</p>
            <form method="POST" action="{{ $unsubscribeUrl }}">
                @csrf
                <button type="submit" style="font:inherit;padding:8px 14px;border-radius:8px;border:1px solid #1f2328;background:#1f2328;color:#fff;cursor:pointer;">Turn off email notifications</button>
            </form>
        @endif
    </main>
</body>
</html>
