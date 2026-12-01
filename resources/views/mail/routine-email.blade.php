<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
</head>
<body style="margin:0;padding:24px;background:#ffffff;color:#1f2328;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Helvetica,Arial,sans-serif;font-size:15px;line-height:1.55;">
    <div style="max-width:640px;margin:0 auto;">
        {{ $html }}
        <hr style="border:none;border-top:1px solid #d0d7de;margin:28px 0 12px;">
        <p style="margin:0;color:#656d76;font-size:12px;">
            {{ $footer }}
            @if ($pauseUrl)
                <a href="{{ $pauseUrl }}" style="color:#656d76;">Pause this routine</a>.
            @endif
        </p>
    </div>
</body>
</html>
