<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
</head>
<body style="margin:0;padding:24px;background:#ffffff;color:#1f2328;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Helvetica,Arial,sans-serif;font-size:15px;line-height:1.55;">
    <div style="max-width:640px;margin:0 auto;">
        @if ($downloadUrl !== null)
            <p style="margin:0 0 12px;">{{ $isPersonal ? 'Your data export from' : 'The export of' }} <strong>{{ $stackName }}</strong> is ready.</p>
            <p style="margin:0 0 12px;"><a href="{{ $downloadUrl }}" style="color:#0969da;">Download the zip</a></p>
            <p style="margin:0;color:#656d76;font-size:13px;">The link works until {{ $expiresOn }}, and only while you are signed in to kviqi.</p>
        @else
            <p style="margin:0 0 12px;">{{ $isPersonal ? 'Your data export from' : 'The export of' }} <strong>{{ $stackName }}</strong> failed.</p>
            <p style="margin:0;color:#656d76;font-size:13px;">{{ $error }}</p>
        @endif
    </div>
</body>
</html>
