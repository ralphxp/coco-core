<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name', 'Coco Core'))</title>
    <style>
        :root { color-scheme: light; }
        body { margin: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; background: #f4f6f9; color: #111827; }
        .page { min-height: 100vh; display: grid; place-items: center; padding: 24px; }
        .card { width: 100%; max-width: 460px; background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; box-shadow: 0 10px 30px rgba(17,24,39,.08); }
        .card-body { padding: 24px; }
        h1 { font-size: 1.25rem; margin: 0 0 8px; }
        p.sub { margin: 0 0 20px; color: #6b7280; font-size: .925rem; }
        label { display: block; font-weight: 600; margin-bottom: 6px; font-size: .9rem; }
        input[type="text"], input[type="email"], input[type="password"] { width: 100%; box-sizing: border-box; padding: 11px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: .95rem; }
        input:focus { outline: 2px solid #0ea5e9; border-color: #0ea5e9; }
        .row { margin-bottom: 14px; }
        .btn { width: 100%; border: 0; background: #0f766e; color: white; padding: 11px 12px; border-radius: 8px; font-weight: 700; cursor: pointer; }
        .btn-secondary { background: #111827; }
        .links { margin-top: 14px; text-align: center; font-size: .9rem; }
        .links a { color: #0f766e; text-decoration: none; }
        .error { color: #b91c1c; font-size: .82rem; margin-top: 4px; }
        .status { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; border-radius: 8px; padding: 9px 10px; font-size: .9rem; margin-bottom: 12px; }
        .split { display: flex; justify-content: space-between; gap: 12px; align-items: center; font-size: .9rem; }
    </style>
</head>
<body>
<div class="page">
    <div class="card">
        <div class="card-body">
            @if (session('status'))
                <div class="status">{{ session('status') }}</div>
            @endif
            @yield('content')
        </div>
    </div>
</div>
<script src="{{ asset('assets/js/lib/sweetalert/sweetalert2.all.min.js') }}"></script>
</body>
</html>
