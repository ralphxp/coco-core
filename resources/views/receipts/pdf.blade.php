<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $receipt['document']['number'] ?? ($receipt['title'] ?? 'Document') }}</title>
    <style>
        body {
            margin: 0;
            padding: 0;
            font-family: Helvetica, Arial, sans-serif;
            font-size: 12px;
            color: #111827;
            line-height: 1.4;
        }

        .page {
            padding: 28px 30px;
        }
    </style>
</head>
<body>
    <div class="page">
        @include('codizium-core::receipts.pdf-content', ['receipt' => $receipt])
    </div>
</body>
</html>

