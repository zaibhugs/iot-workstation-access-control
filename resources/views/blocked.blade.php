<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>{{ $title }}</title>
    <style>
        :root { color-scheme: light; }
        body { margin: 0; font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif; background: #f8fafc; color: #0f172a; }
        .wrap { min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px; }
        .card { max-width: 640px; width: 100%; background: #fff; border: 1px solid #e2e8f0; border-radius: 20px; padding: 32px; box-shadow: 0 10px 30px rgba(15,23,42,.06); }
        .icon { width: 56px; height: 56px; border-radius: 14px; background: #fff1f2; color: #e11d48; display: flex; align-items: center; justify-content: center; font-size: 28px; font-weight: 700; }
        h1 { margin: 20px 0 10px; font-size: 28px; line-height: 1.2; }
        p { margin: 0; color: #475569; line-height: 1.7; font-size: 15px; }
        .domain { margin-top: 18px; display: inline-block; padding: 8px 12px; border-radius: 10px; background: #f1f5f9; color: #334155; font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 13px; word-break: break-word; }
        .note { margin-top: 22px; font-size: 12px; color: #64748b; }
    </style>
</head>
<body>
    <div class="wrap">
        <div class="card">
            <div class="icon">!</div>
            <h1>{{ $title }}</h1>
            <p>{{ $message }}</p>
            @if (!empty($domain))
                <div class="domain">{{ $domain }}</div>
            @endif
            <p class="note">If you believe this is a mistake, please contact the lab administrator.</p>
        </div>
    </div>
</body>
</html>
