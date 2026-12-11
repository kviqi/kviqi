<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
</head>
<body style="margin:0;padding:24px;background:#ffffff;color:#1f2328;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Helvetica,Arial,sans-serif;font-size:15px;line-height:1.55;">
    <div style="max-width:640px;margin:0 auto;">
        <h1 style="margin:0 0 16px;font-size:18px;font-weight:600;">
            @if ($isDigest)
                Your daily {{ config('app.name', 'kviqi') }} digest
            @elseif (count($items) === 1)
                {{ $items[0]['title'] }}
            @else
                {{ count($items) }} new notifications on {{ config('app.name', 'kviqi') }}
            @endif
        </h1>

        @foreach ($items as $item)
            <div style="margin:0 0 14px;padding:14px 16px;border:1px solid #d0d7de;border-radius:10px;">
                <div style="font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:0.04em;color:#656d76;margin-bottom:4px;">
                    {{ $item['kind_label'] }}
                </div>
                <div style="font-weight:600;margin-bottom:4px;">
                    <a href="{{ $item['url'] }}" style="color:#1f2328;text-decoration:none;">{{ $item['title'] }}</a>
                </div>
                @if (! empty($item['body']))
                    <p style="margin:0 0 10px;color:#57606a;font-size:14px;">{{ $item['body'] }}</p>
                @endif
                <a href="{{ $item['url'] }}" style="font-size:13px;font-weight:500;color:#0969da;text-decoration:none;">Open in {{ config('app.name', 'kviqi') }} &rarr;</a>
            </div>
        @endforeach

        <hr style="border:none;border-top:1px solid #d0d7de;margin:24px 0 12px;">
        <p style="margin:0;color:#656d76;font-size:12px;">
            Manage your preferences in <a href="{{ $settingsUrl }}" style="color:#656d76;">Settings &rarr; Notifications</a>
            &middot;
            <a href="{{ $unsubscribeUrl }}" style="color:#656d76;">Unsubscribe from email notifications</a>
        </p>
    </div>
</body>
</html>
