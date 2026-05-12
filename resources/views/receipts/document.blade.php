<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $receipt['document']['number'] ?? $receipt['payment']['receipt_number'] ?? ($receipt['title'] ?? 'Receipt') }}</title>
    <style>
        body {
            margin: 0;
            background: #edf2f7;
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
            color: #1f2937;
        }

        .toolbar {
            position: sticky;
            top: 0;
            z-index: 10;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            padding: 16px 24px;
            background: rgba(15, 23, 42, 0.92);
            backdrop-filter: blur(10px);
        }

        .toolbar-title {
            color: #fff;
            font-weight: 700;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            max-width: 60vw;
        }

        .toolbar-actions {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            justify-content: flex-end;
        }

        .btn {
            text-decoration: none;
            border: 0;
            border-radius: 10px;
            padding: 10px 16px;
            font-weight: 600;
            cursor: pointer;
            font-size: 14px;
        }

        .btn-light {
            background: #fff;
            color: #0f172a;
        }

        .btn-primary {
            background: #0f766e;
            color: #fff;
        }

        .btn[disabled] {
            opacity: 0.7;
            cursor: wait;
        }

        .frame {
            max-width: 980px;
            margin: 24px auto;
            padding: 0 20px 32px;
        }

        .receipt-shell {
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(15, 23, 42, 0.12);
        }

        @media print {
            .toolbar { display: none; }
            .frame { max-width: none; margin: 0; padding: 0; }
            .receipt-shell { box-shadow: none; border-radius: 0; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div class="toolbar-title">
            {{ $receipt['title'] ?? $receipt['document']['title'] ?? 'Receipt' }}
            @if (!empty($receipt['document']['number']) || !empty($receipt['payment']['receipt_number']))
                — {{ $receipt['document']['number'] ?? $receipt['payment']['receipt_number'] }}
            @endif
        </div>
        <div class="toolbar-actions">
            @if (!empty($backUrl))
                <a href="{{ $backUrl }}" class="btn btn-light">Back</a>
            @endif
            <button type="button" class="btn btn-light" id="downloadReceiptPdfBtn">Export PDF</button>
            <button type="button" class="btn btn-primary" onclick="window.print()">Print</button>
        </div>
    </div>

    <div class="frame">
        <div class="receipt-shell" id="receiptPdfTarget">
            @include('codizium-core::receipts.content', ['receipt' => $receipt])
        </div>
    </div>

    <script src="/assets/vendor/html2pdf/html2pdf.bundle.min.js"></script>
    <script>
        (function() {
            const button = document.getElementById('downloadReceiptPdfBtn');
            const target = document.getElementById('receiptPdfTarget');
            const filename = @json(($filenameBase ?? 'receipt').'-'.($receipt['document']['number'] ?? $receipt['payment']['receipt_number'] ?? 'document').'.pdf');

            if (!button || !target || typeof window.html2pdf !== 'function') {
                return;
            }

            button.addEventListener('click', function() {
                const previousLabel = button.textContent;
                button.disabled = true;
                button.textContent = 'Generating PDF...';

                const options = {
                    margin: [8, 8, 8, 8],
                    filename,
                    image: { type: 'jpeg', quality: 0.98 },
                    html2canvas: {
                        scale: 2,
                        useCORS: true,
                        allowTaint: true,
                        backgroundColor: '#ffffff'
                    },
                    jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
                };

                window.html2pdf()
                    .set(options)
                    .from(target)
                    .save()
                    .catch((error) => {
                        console.error('Receipt PDF export failed', error);
                        window.alert('Unable to export receipt PDF right now.');
                    })
                    .finally(() => {
                        button.disabled = false;
                        button.textContent = previousLabel;
                    });
            });
        })();
    </script>
</body>
</html>

