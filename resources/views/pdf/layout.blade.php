<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', config('app.name'))</title>
    <style>
        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 12px;
            color: #111827;
            line-height: 1.4;
            margin: 0;
            padding: 0;
        }

        .page {
            padding: 28px 30px;
        }

        .muted { color: #6b7280; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .font-bold { font-weight: 700; }
        .mono { font-family: "Courier New", Courier, monospace; }

        .header {
            border-bottom: 2px solid #0f766e;
            padding-bottom: 12px;
            margin-bottom: 18px;
        }

        .header table { width: 100%; border-collapse: collapse; }
        .header-title {
            text-align: right;
            text-transform: uppercase;
            font-size: 18px;
            font-weight: 800;
            letter-spacing: 0.02em;
        }

        .section-header {
            background: #f8fafc;
            padding: 8px 12px;
            font-weight: 800;
            text-transform: uppercase;
            font-size: 10px;
            letter-spacing: 0.1em;
            color: #0f172a;
            margin: 18px 0 10px;
            border-left: 4px solid #0f766e;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #e5e7eb;
            margin-bottom: 18px;
        }

        .table th {
            background: #f8fafc;
            text-align: left;
            padding: 10px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #6b7280;
        }

        .table td {
            padding: 10px;
            border-top: 1px solid #f1f5f9;
            vertical-align: top;
        }

        .footer {
            margin-top: 18px;
            text-align: center;
            font-size: 10px;
            color: #6b7280;
            border-top: 1px solid #e5e7eb;
            padding-top: 12px;
        }
    </style>
    @stack('styles')
</head>
<body>
    <div class="page">
        @yield('content')
    </div>
</body>
</html>

