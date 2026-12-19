<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @php
        $docNumber = $receipt['document']['number'] ?? $receipt['payment']['receipt_number'] ?? null;
        if (is_string($docNumber) && preg_match('/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}/i', $docNumber)) {
            $docNumber = null;
        }
        $docTitle = $receipt['title'] ?? $receipt['document']['title'] ?? 'Receipt';
    @endphp
    <title>{{ $docNumber ? $docTitle.' · '.$docNumber : $docTitle }}</title>
    <style>
        body { margin: 0; background: #fafaf8; color: #181817; font-family: Arial, Helvetica, sans-serif; -webkit-font-smoothing: antialiased; }
        .toolbar { position: sticky; top: 0; z-index: 10; display: flex; justify-content: space-between; align-items: center; gap: 16px; padding: 14px 28px; background: rgba(250, 250, 248, .88); border-bottom: 1px solid #e5e5e0; backdrop-filter: blur(12px); }
        .toolbar-brand { display: flex; align-items: center; gap: 10px; min-width: 0; }
        .toolbar-mark { display: inline-grid; flex: 0 0 auto; width: 28px; height: 28px; place-items: center; border-radius: 7px; background: #151515; color: #fff; font-size: 16px; font-weight: 700; }
        .toolbar-title { min-width: 0; overflow: hidden; font-size: 14px; font-weight: 600; letter-spacing: -.3px; text-overflow: ellipsis; white-space: nowrap; }
        .toolbar-title span { color: #999992; font-weight: 400; }
        .toolbar-actions { display: flex; gap: 8px; flex-wrap: wrap; justify-content: flex-end; }
        .btn { display: inline-flex; align-items: center; border: 1px solid #181817; border-radius: 7px; padding: 9px 15px; background: #181817; color: #fff; font: 600 13px Arial, Helvetica, sans-serif; text-decoration: none; cursor: pointer; transition: background .2s, color .2s, border-color .2s; }
        .btn:hover { background: #000; }
        .btn-light { border-color: #e5e5e0; background: #fff; color: #181817; }
        .btn-light:hover { border-color: #181817; background: #fff; }
        .btn[disabled] { opacity: .6; cursor: wait; }
        .frame { max-width: 960px; margin: 32px auto; padding: 0 20px 40px; }
        .receipt-shell { overflow: hidden; border: 1px solid #e5e5e0; border-radius: 12px; background: #fff; box-shadow: 0 24px 60px -28px rgba(24, 24, 23, .25); }

        @media (max-width: 640px) {
            .toolbar { padding: 10px 12px; gap: 10px; }
            .toolbar-mark { display: none; }
            .toolbar-title { font-size: 13px; }
            .toolbar-title span { display: none; }
            .toolbar-actions { flex-wrap: nowrap; gap: 6px; }
            .btn { padding: 8px 10px; font-size: 12px; white-space: nowrap; }
            .frame { margin: 12px auto; padding: 0 10px 20px; }
        }

        @media print {
            body { background: #fff; }
            .toolbar { display: none; }
            .frame { max-width: none; margin: 0; padding: 0; }
            .receipt-shell { border: 0; border-radius: 0; box-shadow: none; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div class="toolbar-brand">
            <span class="toolbar-mark">i</span>
            <div class="toolbar-title">{{ $docTitle }}@if ($docNumber) <span>· {{ $docNumber }}</span>@endif</div>
        </div>
        <div class="toolbar-actions">
            @if (!empty($backUrl))
                <a href="{{ $backUrl }}" class="btn btn-light">Back</a>
            @endif
            <button type="button" class="btn btn-light" id="downloadReceiptPdfBtn">Export PDF</button>
            <button type="button" class="btn" onclick="window.print()">Print</button>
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
            const filename = @json(($filenameBase ?? 'receipt').'-'.($docNumber ?? 'document').'.pdf');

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
