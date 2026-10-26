<!DOCTYPE html>
<html lang="he" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'ניהול סאבו' }}</title>
    <style>
        body { margin:0; font-family: Arial, sans-serif; background:#fff7eb; color:#1e1e1e; }
        .wrap { max-width:420px; margin:10vh auto; padding:24px; }
        .card { background:#fff; border:1px solid #e8e8e8; border-radius:12px; padding:28px; }
        .brand { font-weight:800; margin-bottom:8px; }
        h1 { font-size:1.35rem; margin:0 0 16px; }
        label { display:block; font-size:.9rem; margin:12px 0 6px; }
        input { width:100%; box-sizing:border-box; padding:10px 12px; border:1px solid #e8e8e8; border-radius:8px; }
        button { margin-top:18px; width:100%; background:#ffc800; color:#1e1e1e; border:0; border-radius:8px; padding:12px; font-weight:700; cursor:pointer; }
        .err { color:#ee2418; font-size:.875rem; margin-top:8px; }
        .ok { color:#2a4e30; font-size:.875rem; margin-bottom:12px; }
        a { color:#2a4e30; }
    </style>
</head>
<body>
<div class="wrap">
    <div class="card">
        <div class="brand">ניהול סאבו</div>
        @yield('content')
    </div>
</div>
</body>
</html>
