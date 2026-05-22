@php
    $status = strtolower((string) ($receipt['document']['status'] ?? $receipt['payment']['status'] ?? 'completed'));
    $currency = $receipt['document']['currency'] ?? ($receipt['payment']['currency'] ?? 'NGN');
    $lineItems = $receipt['lines'] ?? ($receipt['source']['items'] ?? []);
    $documentMeta = $receipt['document']['meta'] ?? [];
    $authenticity = $receipt['authenticity'] ?? [];
    $watermark = $receipt['document']['watermark'] ?? 'AUTHENTIC RECEIPT';
    $watermarkSecondary = $receipt['document']['watermark_secondary'] ?? strtoupper($status);
    $documentBadges = collect($receipt['document']['badges'] ?? [])->filter()->values();
    $hasQty = collect($lineItems)->contains(fn ($item) => isset($item['quantity']) || isset($item['qty']));
    $hasUnit = collect($lineItems)->contains(fn ($item) => isset($item['unit_price']) || isset($item['rate']));

    $formatMoney = static function ($value): string {
        $numeric = is_numeric($value) ? (float) $value : 0.0;
        return number_format($numeric, 2);
    };

    $statusColor = in_array($status, ['failed', 'cancelled', 'reversed'], true)
        ? '#be123c'
        : (in_array($status, ['pending', 'processing', 'draft', 'issued', 'unpaid', 'partially_paid'], true) ? '#b45309' : '#0f766e');

    $detailsRows = array_filter([
        ['label' => 'Document No', 'value' => $receipt['document']['number'] ?? $receipt['payment']['receipt_number'] ?? null, 'mono' => true],
        ['label' => 'Date', 'value' => $receipt['document']['date'] ?? $receipt['payment']['paid_at'] ?? $receipt['payment']['processed_at'] ?? null, 'mono' => false],
        ['label' => 'Method', 'value' => $receipt['payment']['method'] ?? null, 'mono' => false],
        ['label' => 'Reference', 'value' => $receipt['payment']['payment_reference'] ?? null, 'mono' => true],
    ], fn ($row) => $row['value'] !== null && $row['value'] !== '');

    $partyRows = array_filter([
        ['label' => 'Payer', 'value' => $receipt['payer']['name'] ?? $receipt['payment']['payer_name'] ?? $receipt['recipient']['name'] ?? null],
        ['label' => 'Recipient', 'value' => $receipt['recipient']['name'] ?? null],
        ['label' => 'Source', 'value' => $receipt['source']['name'] ?? $receipt['source']['label'] ?? null],
        ['label' => 'Academic', 'value' => trim(($receipt['academic']['term'] ?? '').' '.($receipt['academic']['year'] ?? '')) ?: null],
    ], fn ($row) => $row['value'] !== null && $row['value'] !== '');

    $totals = array_filter([
        ['label' => 'Subtotal', 'value' => $receipt['document']['subtotal'] ?? null, 'negative' => false],
        ['label' => 'Discount', 'value' => $receipt['document']['discount'] ?? null, 'negative' => true],
        ['label' => 'Total', 'value' => $receipt['document']['total'] ?? null, 'negative' => false],
        ['label' => 'Amount Paid', 'value' => $receipt['payment']['amount_paid'] ?? null, 'negative' => false],
        ['label' => 'Balance', 'value' => $receipt['payment']['balance'] ?? null, 'negative' => false],
    ], fn ($row) => $row['value'] !== null && $row['value'] !== '');

    $authRows = array_filter([
        ['label' => $authenticity['kind_label'] ?? 'Collection Type', 'value' => $authenticity['kind'] ?? null],
        ['label' => $authenticity['code_label'] ?? 'Verification Code', 'value' => $authenticity['code'] ?? null],
        ['label' => $authenticity['reference_label'] ?? 'Reference', 'value' => $authenticity['reference'] ?? null],
        ['label' => $authenticity['transaction_label'] ?? 'Transaction', 'value' => $authenticity['transaction'] ?? null],
        ['label' => $authenticity['generated_label'] ?? 'Generated At', 'value' => $authenticity['generated_at'] ?? null],
    ], fn ($row) => $row['value'] !== null && $row['value'] !== '');
@endphp

<style>
    .receipt-page {
        position: relative;
        border: 1px solid #dbe4ea;
        border-radius: 16px;
        padding: 18px 20px 16px;
        overflow: hidden;
        background: #ffffff;
    }

    .receipt-watermark {
        position: absolute;
        top: 44%;
        left: 50%;
        transform: translate(-50%, -50%) rotate(-30deg);
        color: rgba(15, 118, 110, 0.055);
        font-size: 54px;
        line-height: 1;
        font-weight: 900;
        letter-spacing: 0.18em;
        text-align: center;
        text-transform: uppercase;
        z-index: 0;
        white-space: nowrap;
    }

    .receipt-watermark small {
        display: block;
        margin-top: 8px;
        font-size: 14px;
        letter-spacing: 0.36em;
    }

    .receipt-main {
        position: relative;
        z-index: 1;
    }

    .receipt-header {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 14px;
        border-bottom: 1px solid #dbe4ea;
    }

    .receipt-header td {
        vertical-align: top;
        padding-bottom: 12px;
    }

    .brand-name {
        margin: 0;
        font-size: 16px;
        font-weight: 900;
        text-transform: uppercase;
        color: #0f172a;
        letter-spacing: 0.03em;
    }

    .brand-meta {
        margin: 3px 0 0;
        font-size: 10px;
        color: #64748b;
        line-height: 1.5;
    }

    .title {
        margin: 0;
        font-size: 19px;
        font-weight: 900;
        text-transform: uppercase;
        color: #0f172a;
        letter-spacing: 0.05em;
        text-align: right;
    }

    .subtitle {
        margin: 4px 0 0;
        font-size: 10px;
        color: #64748b;
        line-height: 1.5;
        text-align: right;
    }

    .badge-row {
        margin-top: 8px;
        text-align: right;
    }

    .badge {
        display: inline-block;
        padding: 6px 10px;
        border-radius: 999px;
        border: 1px solid #dbe4ea;
        background: #ffffff;
        font-size: 9px;
        font-weight: 900;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #0f172a;
        margin-left: 6px;
    }

    .status-badge {
        color: {{ $statusColor }};
        border-color: {{ $statusColor }}33;
        background: {{ $statusColor }}14;
    }

    .grid {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0 10px;
    }

    .grid td {
        vertical-align: top;
        width: 50%;
    }

    .panel {
        border: 1px solid #dbe4ea;
        border-radius: 12px;
        padding: 12px;
        background: #f8fafc;
    }

    .panel-title {
        margin: 0 0 8px;
        font-size: 9px;
        font-weight: 900;
        color: #0f172a;
        text-transform: uppercase;
        letter-spacing: 0.14em;
    }

    .meta-table {
        width: 100%;
        border-collapse: collapse;
    }

    .meta-table td {
        padding: 5px 0;
        border-top: 1px dashed #dbe4ea;
        font-size: 10px;
        color: #0f172a;
    }

    .meta-table tr:first-child td {
        border-top: 0;
        padding-top: 0;
    }

    .meta-table td:first-child {
        color: #64748b;
        font-weight: 700;
        width: 42%;
    }

    .meta-table td:last-child {
        text-align: right;
        font-weight: 800;
    }

    .mono {
        font-family: "Courier New", Courier, monospace;
    }

    .items {
        width: 100%;
        border-collapse: collapse;
        margin-top: 12px;
        border: 1px solid #dbe4ea;
        border-radius: 14px;
        overflow: hidden;
    }

    .items th {
        background: #f8fafc;
        color: #64748b;
        font-size: 9px;
        font-weight: 900;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        padding: 9px 10px;
        border-bottom: 1px solid #dbe4ea;
        text-align: left;
    }

    .items td {
        padding: 10px;
        border-top: 1px solid #eef2f6;
        font-size: 10px;
        color: #0f172a;
        vertical-align: top;
    }

    .item-name {
        display: block;
        font-weight: 800;
        color: #0f172a;
    }

    .item-description {
        display: block;
        margin-top: 4px;
        font-size: 9px;
        color: #64748b;
        line-height: 1.45;
    }

    .text-right { text-align: right; }
    .text-center { text-align: center; }

    .lower-grid {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0 10px;
        margin-top: 10px;
    }

    .lower-grid td {
        vertical-align: top;
    }

    .auth-grid {
        width: 100%;
        border-collapse: separate;
        border-spacing: 8px 8px;
        margin: -8px;
    }

    .auth-box {
        border: 1px solid #dbe4ea;
        border-radius: 10px;
        padding: 9px 10px;
        background: #ffffff;
    }

    .auth-label {
        display: block;
        font-size: 8px;
        color: #64748b;
        font-weight: 900;
        text-transform: uppercase;
        letter-spacing: 0.12em;
        margin-bottom: 5px;
    }

    .auth-value {
        display: block;
        font-size: 10px;
        color: #0f172a;
        font-weight: 800;
        line-height: 1.45;
        word-wrap: break-word;
    }

    .auth-note {
        margin-top: 10px;
        border: 1px solid rgba(15, 118, 110, 0.18);
        border-radius: 10px;
        padding: 10px 11px;
        background: rgba(15, 118, 110, 0.06);
        color: #0f172a;
        font-size: 10px;
        line-height: 1.5;
    }

    .verify-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
    }

    .verify-table td {
        vertical-align: top;
    }

    .qr-box {
        border: 1px solid #dbe4ea;
        border-radius: 10px;
        background: #ffffff;
        padding: 8px;
        text-align: center;
    }

    .qr-box svg {
        width: 100%;
        height: auto;
        display: block;
    }

    .qr-caption {
        margin-top: 6px;
        font-size: 8px;
        color: #64748b;
        font-weight: 900;
        text-transform: uppercase;
        letter-spacing: 0.12em;
    }

    .verify-link {
        margin-top: 8px;
        font-size: 9px;
        color: #64748b;
        line-height: 1.45;
        word-wrap: break-word;
    }

    .verify-link strong {
        display: block;
        color: #0f172a;
        margin-bottom: 3px;
    }

    .totals {
        width: 100%;
        border-collapse: collapse;
    }

    .totals td {
        padding: 5px 0;
        font-size: 11px;
        color: #0f172a;
    }

    .totals td:last-child {
        text-align: right;
        font-weight: 800;
    }

    .totals tr.featured td {
        padding-top: 8px;
        border-top: 1px solid #dbe4ea;
        font-size: 12px;
    }

    .notes {
        margin-top: 10px;
        border: 1px solid #dbe4ea;
        border-radius: 12px;
        padding: 11px 12px;
        background: #f8fafc;
    }

    .notes-title {
        margin: 0 0 6px;
        font-size: 9px;
        font-weight: 900;
        text-transform: uppercase;
        letter-spacing: 0.14em;
        color: #0f172a;
    }

    .notes-body {
        margin: 0;
        font-size: 10px;
        line-height: 1.55;
        color: #0f172a;
        white-space: pre-wrap;
    }

    .footer {
        margin-top: 12px;
        padding-top: 9px;
        border-top: 1px solid #dbe4ea;
        text-align: center;
        color: #64748b;
        font-size: 9px;
        line-height: 1.55;
    }
</style>

<div class="receipt-page">
    <div class="receipt-watermark">
        {{ $watermark }}
        <small>{{ $watermarkSecondary }}</small>
    </div>

    <div class="receipt-main">
        <table class="receipt-header">
            <tr>
                <td>
                    <div class="brand-name">{{ $receipt['organization']['name'] ?? config('app.name') }}</div>
                    @if (!empty($receipt['organization']['address']))
                        <div class="brand-meta">{{ $receipt['organization']['address'] }}</div>
                    @endif
                    @if (!empty($receipt['organization']['email']) || !empty($receipt['organization']['phone']))
                        <div class="brand-meta">
                            {{ $receipt['organization']['email'] ?? '' }}
                            {{ (!empty($receipt['organization']['email']) && !empty($receipt['organization']['phone'])) ? ' • ' : '' }}
                            {{ $receipt['organization']['phone'] ?? '' }}
                        </div>
                    @endif
                </td>
                <td style="text-align:right;">
                    <div class="title">{{ $receipt['title'] ?? ($receipt['document']['title'] ?? 'Receipt') }}</div>
                    @if (!empty($receipt['subtitle']))
                        <div class="subtitle">{{ $receipt['subtitle'] }}</div>
                    @endif
                    <div class="badge-row">
                        @if (!empty($receipt['document']['number']))
                            <span class="badge">No: {{ $receipt['document']['number'] }}</span>
                        @endif
                        @foreach ($documentBadges as $badge)
                            <span class="badge">{{ $badge }}</span>
                        @endforeach
                        <span class="badge status-badge">{{ strtoupper($status) }}</span>
                    </div>
                </td>
            </tr>
        </table>

        <table class="grid">
            <tr>
                <td style="padding-right:6px;">
                    <div class="panel">
                        <div class="panel-title">Document Details</div>
                        <table class="meta-table">
                            @foreach ($detailsRows as $row)
                                <tr>
                                    <td>{{ $row['label'] }}</td>
                                    <td class="{{ !empty($row['mono']) ? 'mono' : '' }}">{{ $row['value'] }}</td>
                                </tr>
                            @endforeach
                            @foreach ($documentMeta as $label => $value)
                                @if ($value !== null && $value !== '')
                                    <tr>
                                        <td>{{ $label }}</td>
                                        <td>{{ $value }}</td>
                                    </tr>
                                @endif
                            @endforeach
                        </table>
                    </div>
                </td>
                <td style="padding-left:6px;">
                    <div class="panel">
                        <div class="panel-title">Parties & Context</div>
                        <table class="meta-table">
                            @foreach ($partyRows as $row)
                                <tr>
                                    <td>{{ $row['label'] }}</td>
                                    <td>{{ $row['value'] }}</td>
                                </tr>
                            @endforeach
                        </table>
                    </div>
                </td>
            </tr>
        </table>

        @if (!empty($lineItems))
            <table class="items">
                <thead>
                    <tr>
                        <th>Item Description</th>
                        @if ($hasQty)
                            <th class="text-center" style="width:60px;">Qty</th>
                        @endif
                        @if ($hasUnit)
                            <th class="text-right" style="width:100px;">Unit Price</th>
                        @endif
                        <th class="text-right" style="width:120px;">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($lineItems as $item)
                        @php
                            $qty = $item['quantity'] ?? $item['qty'] ?? null;
                            $unit = $item['unit_price'] ?? $item['rate'] ?? null;
                            $amount = $item['amount'] ?? $item['total'] ?? 0;
                        @endphp
                        <tr>
                            <td>
                                <span class="item-name">{{ $item['name'] ?? $item['label'] ?? 'Item' }}</span>
                                @if (!empty($item['description']))
                                    <span class="item-description">{{ $item['description'] }}</span>
                                @endif
                            </td>
                            @if ($hasQty)
                                <td class="text-center">{{ $qty ?? '—' }}</td>
                            @endif
                            @if ($hasUnit)
                                <td class="text-right">{{ $unit === null ? '—' : $currency.' '.$formatMoney($unit) }}</td>
                            @endif
                            <td class="text-right">{{ $currency }} {{ $formatMoney($amount) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <table class="lower-grid">
            <tr>
                <td style="padding-right:6px; width:58%;">
                    <div class="panel">
                        <div class="panel-title">{{ $authenticity['headline'] ?? 'Authenticity Markers' }}</div>
                        <table class="verify-table">
                            <tr>
                                @if (!empty($authenticity['qr_svg']))
                                    <td style="width: 132px; padding-right: 8px;">
                                        <div class="qr-box">
                                            {!! $authenticity['qr_svg'] !!}
                                            <div class="qr-caption">Scan to Verify</div>
                                        </div>
                                    </td>
                                @endif
                                <td>
                                    <table class="auth-grid">
                                        @foreach ($authRows as $row)
                                            <tr>
                                                <td class="auth-box">
                                                    <span class="auth-label">{{ $row['label'] }}</span>
                                                    <span class="auth-value">{{ $row['value'] }}</span>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </table>
                                    @if (!empty($authenticity['verify_url']))
                                        <div class="verify-link">
                                            <strong>Verification URL</strong>
                                            {{ $authenticity['verify_url'] }}
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        </table>
                        @if (!empty($authenticity['note']))
                            <div class="auth-note">{{ $authenticity['note'] }}</div>
                        @endif
                    </div>
                </td>
                <td style="padding-left:6px; width:42%;">
                    <div class="panel">
                        <div class="panel-title">Financial Summary</div>
                        <table class="totals">
                            @foreach ($totals as $row)
                                <tr class="{{ $row['label'] === 'Total' || $row['label'] === 'Amount Paid' ? 'featured' : '' }}">
                                    <td>{{ $row['label'] }}</td>
                                    <td>{{ $row['negative'] ? '-' : '' }}{{ $currency }} {{ $formatMoney($row['value']) }}</td>
                                </tr>
                            @endforeach
                        </table>
                    </div>
                </td>
            </tr>
        </table>

        @if (!empty($receipt['payment']['notes']) || !empty($receipt['document']['notes']))
            <div class="notes">
                <div class="notes-title">Notes</div>
                <p class="notes-body">{{ $receipt['document']['notes'] ?? $receipt['payment']['notes'] }}</p>
            </div>
        @endif

        <div class="footer">
            <div>{{ $receipt['organization']['name'] ?? config('app.name') }} • Unified E-Receipt Template</div>
            <div>This document was generated electronically and is valid without a physical signature or stamp.</div>
        </div>
    </div>
</div>
