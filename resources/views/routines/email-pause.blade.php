<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pause routine</title>
</head>
<body style="margin:0;padding:48px 16px;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Helvetica,Arial,sans-serif;color:#1f2328;background:#f6f8fa;">
    <main style="max-width:420px;margin:0 auto;background:#fff;border:1px solid #d0d7de;border-radius:12px;padding:24px;">
        @if ($isPaused)
            <h1 style="font-size:18px;margin:0 0 8px;">“{{ $routineName }}” is paused</h1>
            <p style="margin:0;color:#656d76;">It won't run until you resume it in kviqi.</p>
        @else
            <h1 style="font-size:18px;margin:0 0 8px;">Pause “{{ $routineName }}”?</h1>
            <p style="margin:0 0 16px;color:#656d76;">It won't run, or email you, until you resume it in kviqi.</p>
            <form method="POST" action="{{ $pauseUrl }}">
                @csrf
                <button type="submit" style="font:inherit;padding:8px 14px;border-radius:8px;border:1px solid #1f2328;background:#1f2328;color:#fff;cursor:pointer;">Pause routine</button>
            </form>
        @endif
    </main>
</body>
</html>
