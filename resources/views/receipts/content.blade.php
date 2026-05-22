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

    $statusClass = in_array($status, ['failed', 'cancelled', 'reversed'], true)
        ? 'is-danger'
        : (in_array($status, ['pending', 'processing', 'draft', 'issued', 'unpaid', 'partially_paid'], true) ? 'is-warning' : 'is-success');

    $totals = array_filter([
        ['label' => 'Subtotal', 'value' => $receipt['document']['subtotal'] ?? null, 'negative' => false],
        ['label' => 'Discount', 'value' => $receipt['document']['discount'] ?? null, 'negative' => true],
        ['label' => 'Total', 'value' => $receipt['document']['total'] ?? null, 'negative' => false],
        ['label' => 'Amount Paid', 'value' => $receipt['payment']['amount_paid'] ?? null, 'negative' => false],
        ['label' => 'Balance', 'value' => $receipt['payment']['balance'] ?? null, 'negative' => false],
    ], fn ($row) => $row['value'] !== null && $row['value'] !== '');

    $partyMeta = array_filter([
        ['label' => 'Payer', 'value' => $receipt['payer']['name'] ?? $receipt['payment']['payer_name'] ?? $receipt['recipient']['name'] ?? null],
        ['label' => 'Recipient', 'value' => $receipt['recipient']['name'] ?? null],
        ['label' => 'Source', 'value' => $receipt['source']['name'] ?? $receipt['source']['label'] ?? null],
        ['label' => 'Academic', 'value' => trim(($receipt['academic']['term'] ?? '').' '.($receipt['academic']['year'] ?? '')) ?: null],
    ]);

    $detailsMeta = array_filter([
        ['label' => 'Document No', 'value' => $receipt['document']['number'] ?? $receipt['payment']['receipt_number'] ?? null, 'mono' => true],
        ['label' => 'Date', 'value' => $receipt['document']['date'] ?? $receipt['payment']['paid_at'] ?? $receipt['payment']['processed_at'] ?? null],
        ['label' => 'Method', 'value' => $receipt['payment']['method'] ?? null, 'mono' => false],
        ['label' => 'Reference', 'value' => $receipt['payment']['payment_reference'] ?? null, 'mono' => true],
    ], fn ($row) => $row['value'] !== null && $row['value'] !== '');
@endphp

<style>
    :root {
        --rc-primary: #0f766e;
        --rc-primary-soft: rgba(15, 118, 110, 0.08);
        --rc-dark: #0f172a;
        --rc-text: #1e293b;
        --rc-muted: #64748b;
        --rc-line: rgba(148, 163, 184, 0.36);
        --rc-surface: #f8fafc;
        --rc-paper: #ffffff;
        --rc-danger: #be123c;
        --rc-danger-soft: rgba(190, 18, 60, 0.08);
        --rc-warning: #b45309;
        --rc-warning-soft: rgba(180, 83, 9, 0.08);
    }

    .receipt-sheet {
        position: relative;
        overflow: hidden;
        background: linear-gradient(180deg, #f9fdfc 0%, var(--rc-paper) 18%);
        padding: 28px 28px 22px;
        color: var(--rc-text);
    }

    .receipt-watermark {
        position: absolute;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        pointer-events: none;
        z-index: 0;
    }

    .receipt-watermark span {
        display: block;
        transform: rotate(-28deg);
        font-size: 72px;
        line-height: 1;
        font-weight: 900;
        letter-spacing: 0.18em;
        color: rgba(15, 118, 110, 0.06);
        text-transform: uppercase;
        text-align: center;
        white-space: nowrap;
    }

    .receipt-watermark small {
        display: block;
        margin-top: 10px;
        font-size: 16px;
        letter-spacing: 0.42em;
    }

    .receipt-main {
        position: relative;
        z-index: 1;
    }

    .receipt-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 18px;
        padding-bottom: 16px;
        border-bottom: 1px solid var(--rc-line);
    }

    .receipt-brand {
        display: flex;
        gap: 14px;
        align-items: flex-start;
    }

    .receipt-logo {
        width: 70px;
        height: 70px;
        object-fit: contain;
        border-radius: 16px;
        border: 1px solid var(--rc-line);
        background: #fff;
        padding: 8px;
    }

    .receipt-brand h1 {
        margin: 0;
        font-size: 20px;
        font-weight: 900;
        letter-spacing: 0.02em;
        color: var(--rc-dark);
        text-transform: uppercase;
    }

    .receipt-brand p,
    .receipt-brand .receipt-subline {
        margin: 4px 0 0;
        font-size: 12px;
        line-height: 1.5;
        color: var(--rc-muted);
    }

    .receipt-titlebox {
        min-width: 280px;
        text-align: right;
    }

    .receipt-titlebox h2 {
        margin: 0;
        font-size: 22px;
        line-height: 1.1;
        font-weight: 900;
        color: var(--rc-dark);
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }

    .receipt-titlebox p {
        margin: 7px 0 0;
        font-size: 12px;
        color: var(--rc-muted);
        line-height: 1.5;
    }

    .receipt-chip-row {
        display: flex;
        justify-content: flex-end;
        gap: 8px;
        flex-wrap: wrap;
        margin-top: 12px;
    }

    .receipt-chip {
        display: inline-flex;
        align-items: center;
        padding: 8px 12px;
        border-radius: 999px;
        border: 1px solid var(--rc-line);
        background: #fff;
        font-size: 11px;
        font-weight: 800;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: var(--rc-dark);
    }

    .receipt-chip.is-success {
        color: var(--rc-primary);
        background: var(--rc-primary-soft);
        border-color: rgba(15, 118, 110, 0.22);
    }

    .receipt-chip.is-warning {
        color: var(--rc-warning);
        background: var(--rc-warning-soft);
        border-color: rgba(180, 83, 9, 0.25);
    }

    .receipt-chip.is-danger {
        color: var(--rc-danger);
        background: var(--rc-danger-soft);
        border-color: rgba(190, 18, 60, 0.22);
    }

    .receipt-grid {
        display: grid;
        grid-template-columns: 1.1fr 0.9fr;
        gap: 14px;
        margin-top: 16px;
    }

    .receipt-panel {
        background: rgba(248, 250, 252, 0.88);
        border: 1px solid var(--rc-line);
        border-radius: 18px;
        padding: 16px;
    }

    .receipt-panel h3 {
        margin: 0 0 12px;
        font-size: 11px;
        font-weight: 900;
        color: var(--rc-dark);
        text-transform: uppercase;
        letter-spacing: 0.14em;
    }

    .receipt-meta-list {
        display: grid;
        gap: 8px;
    }

    .receipt-meta-row {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        padding-top: 8px;
        border-top: 1px dashed rgba(148, 163, 184, 0.48);
    }

    .receipt-meta-row:first-child {
        padding-top: 0;
        border-top: 0;
    }

    .receipt-meta-row span:first-child {
        font-size: 12px;
        color: var(--rc-muted);
        font-weight: 700;
    }

    .receipt-meta-row span:last-child {
        font-size: 12px;
        color: var(--rc-dark);
        font-weight: 800;
        text-align: right;
    }

    .receipt-meta-row .mono {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
    }

    .receipt-table-wrap {
        margin-top: 16px;
        border: 1px solid var(--rc-line);
        border-radius: 20px;
        overflow: hidden;
        background: #fff;
    }

    .receipt-table {
        width: 100%;
        border-collapse: collapse;
    }

    .receipt-table thead th {
        background: rgba(15, 23, 42, 0.04);
        color: var(--rc-muted);
        padding: 11px 12px;
        font-size: 11px;
        font-weight: 900;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        text-align: left;
    }

    .receipt-table tbody td {
        padding: 12px;
        border-top: 1px solid rgba(226, 232, 240, 0.85);
        font-size: 12px;
        color: var(--rc-text);
        vertical-align: top;
    }

    .receipt-table .item-name {
        display: block;
        font-weight: 800;
        color: var(--rc-dark);
    }

    .receipt-table .item-description {
        display: block;
        margin-top: 4px;
        color: var(--rc-muted);
        font-size: 11px;
        line-height: 1.45;
    }

    .text-right { text-align: right; }
    .text-center { text-align: center; }

    .receipt-lower {
        display: grid;
        grid-template-columns: 1.05fr 0.95fr;
        gap: 14px;
        margin-top: 16px;
        align-items: start;
    }

    .receipt-auth-grid {
        display: grid;
        gap: 10px;
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .receipt-auth-card {
        border-radius: 16px;
        border: 1px solid var(--rc-line);
        background: #fff;
        padding: 12px 14px;
    }

    .receipt-auth-card .label {
        display: block;
        font-size: 10px;
        text-transform: uppercase;
        letter-spacing: 0.12em;
        color: var(--rc-muted);
        font-weight: 900;
        margin-bottom: 6px;
    }

    .receipt-auth-card .value {
        display: block;
        font-size: 12px;
        color: var(--rc-dark);
        font-weight: 800;
        line-height: 1.45;
        word-break: break-word;
    }

    .receipt-auth-note {
        margin-top: 12px;
        padding: 12px 14px;
        border-radius: 16px;
        border: 1px solid rgba(15, 118, 110, 0.18);
        background: linear-gradient(180deg, rgba(15, 118, 110, 0.08), rgba(15, 118, 110, 0.02));
        color: var(--rc-dark);
        font-size: 12px;
        line-height: 1.5;
    }

    .receipt-verify-grid {
        display: grid;
        grid-template-columns: 168px 1fr;
        gap: 12px;
        align-items: start;
    }

    .receipt-qr-box {
        border-radius: 16px;
        border: 1px solid var(--rc-line);
        background: #fff;
        padding: 10px;
        text-align: center;
    }

    .receipt-qr-box svg,
    .receipt-qr-box img {
        width: 100%;
        height: auto;
        display: block;
    }

    .receipt-qr-caption {
        margin-top: 8px;
        font-size: 10px;
        font-weight: 900;
        color: var(--rc-muted);
        text-transform: uppercase;
        letter-spacing: 0.12em;
    }

    .receipt-verify-link {
        margin-top: 12px;
        font-size: 11px;
        line-height: 1.5;
        color: var(--rc-muted);
        word-break: break-all;
    }

    .receipt-verify-link strong {
        color: var(--rc-dark);
        display: block;
        margin-bottom: 4px;
    }

    .receipt-totals {
        display: grid;
        gap: 8px;
        margin-top: 2px;
    }

    .receipt-total-row {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        font-size: 13px;
        color: var(--rc-text);
    }

    .receipt-total-row strong {
        font-weight: 900;
        color: var(--rc-dark);
    }

    .receipt-total-row.is-featured {
        padding-top: 8px;
        margin-top: 8px;
        border-top: 1px solid var(--rc-line);
        font-size: 14px;
    }

    .receipt-notes {
        margin-top: 16px;
        padding: 15px 16px;
        border-radius: 18px;
        border: 1px solid var(--rc-line);
        background: rgba(248, 250, 252, 0.7);
    }

    .receipt-notes h3 {
        margin: 0 0 8px;
        font-size: 11px;
        font-weight: 900;
        text-transform: uppercase;
        letter-spacing: 0.14em;
        color: var(--rc-dark);
    }

    .receipt-notes p {
        margin: 0;
        font-size: 12px;
        line-height: 1.6;
        color: var(--rc-text);
        white-space: pre-wrap;
    }

    .receipt-footer {
        margin-top: 16px;
        padding-top: 14px;
        border-top: 1px solid var(--rc-line);
        text-align: center;
        color: var(--rc-muted);
        font-size: 11px;
        line-height: 1.6;
    }

    @media print {
        .receipt-sheet {
            padding: 18px;
            background: #fff;
        }

        .receipt-watermark span {
            font-size: 64px;
        }
    }
</style>

<div class="receipt-sheet">
    <div class="receipt-watermark">
        <span>{{ $watermark }}<small>{{ $watermarkSecondary }}</small></span>
    </div>

    <div class="receipt-main">
        <div class="receipt-header">
            <div class="receipt-brand">
                <img
                    class="receipt-logo"
                    src="{{ $receipt['organization']['logo_url'] ?? '/assets/img/logo.png' }}"
                    alt="Organization logo"
                    onerror="this.style.display='none'"
                >
                <div>
                    <h1>{{ $receipt['organization']['name'] ?? config('app.name') }}</h1>
                    @if (!empty($receipt['organization']['address']))
                        <p>{{ $receipt['organization']['address'] }}</p>
                    @endif
                    @if (!empty($receipt['organization']['email']) || !empty($receipt['organization']['phone']))
                        <div class="receipt-subline">
                            {{ $receipt['organization']['email'] ?? '' }}
                            {{ (!empty($receipt['organization']['email']) && !empty($receipt['organization']['phone'])) ? ' • ' : '' }}
                            {{ $receipt['organization']['phone'] ?? '' }}
                        </div>
                    @endif
                </div>
            </div>

            <div class="receipt-titlebox">
                <h2>{{ $receipt['title'] ?? ($receipt['document']['title'] ?? 'Receipt') }}</h2>
                @if (!empty($receipt['subtitle']))
                    <p>{{ $receipt['subtitle'] }}</p>
                @endif
                <div class="receipt-chip-row">
                    @if (!empty($receipt['document']['number']))
                        <span class="receipt-chip">No: {{ $receipt['document']['number'] }}</span>
                    @endif
                    @foreach ($documentBadges as $badge)
                        <span class="receipt-chip">{{ $badge }}</span>
                    @endforeach
                    <span class="receipt-chip {{ $statusClass }}">{{ strtoupper($status) }}</span>
                </div>
            </div>
        </div>

        <div class="receipt-grid">
            <div class="receipt-panel">
                <h3>Document Details</h3>
                <div class="receipt-meta-list">
                    @foreach ($detailsMeta as $row)
                        <div class="receipt-meta-row">
                            <span>{{ $row['label'] }}</span>
                            <span class="{{ !empty($row['mono']) ? 'mono' : '' }}">{{ $row['value'] }}</span>
                        </div>
                    @endforeach
                    @foreach ($documentMeta as $label => $value)
                        @if ($value !== null && $value !== '')
                            <div class="receipt-meta-row">
                                <span>{{ $label }}</span>
                                <span>{{ $value }}</span>
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>

            <div class="receipt-panel">
                <h3>Parties & Context</h3>
                <div class="receipt-meta-list">
                    @foreach ($partyMeta as $row)
                        <div class="receipt-meta-row">
                            <span>{{ $row['label'] }}</span>
                            <span>{{ $row['value'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        @if (!empty($lineItems))
            <div class="receipt-table-wrap">
                <table class="receipt-table">
                    <thead>
                        <tr>
                            <th>Item Description</th>
                            @if ($hasQty)
                                <th class="text-center" style="width: 84px;">Qty</th>
                            @endif
                            @if ($hasUnit)
                                <th class="text-right" style="width: 140px;">Unit Price</th>
                            @endif
                            <th class="text-right" style="width: 160px;">Amount</th>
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
            </div>
        @endif

        <div class="receipt-lower">
            <div class="receipt-panel">
                <h3>{{ $authenticity['headline'] ?? 'Authenticity Markers' }}</h3>
                <div class="receipt-verify-grid">
                    @if (!empty($authenticity['qr_svg']))
                        <div class="receipt-qr-box">
                            {!! $authenticity['qr_svg'] !!}
                            <div class="receipt-qr-caption">Scan to Verify</div>
                        </div>
                    @endif
                    <div>
                        <div class="receipt-auth-grid">
                            @foreach ([
                                [$authenticity['kind_label'] ?? 'Collection Type', $authenticity['kind'] ?? null],
                                [$authenticity['code_label'] ?? 'Verification Code', $authenticity['code'] ?? null],
                                [$authenticity['reference_label'] ?? 'Reference', $authenticity['reference'] ?? null],
                                [$authenticity['transaction_label'] ?? 'Transaction', $authenticity['transaction'] ?? null],
                                [$authenticity['generated_label'] ?? 'Generated At', $authenticity['generated_at'] ?? null],
                            ] as [$label, $value])
                                @if ($value)
                                    <div class="receipt-auth-card">
                                        <span class="label">{{ $label }}</span>
                                        <span class="value">{{ $value }}</span>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                        {{-- @if (!empty($authenticity['verify_url']))
                            <div class="receipt-verify-link">
                                <strong>Verification URL</strong>
                                {{ $authenticity['verify_url'] }}
                            </div>
                        @endif --}}
                    </div>
                </div>
                {{-- @if (!empty($authenticity['note']))
                    <div class="receipt-auth-note">{{ $authenticity['note'] }}</div>
                @endif --}}
            </div>

            <div class="receipt-panel">
                <h3>Financial Summary</h3>
                <div class="receipt-totals">
                    @foreach ($totals as $row)
                        <div class="receipt-total-row {{ $row['label'] === 'Total' || $row['label'] === 'Amount Paid' ? 'is-featured' : '' }}">
                            <span>{{ $row['label'] }}</span>
                            <strong>
                                {{ $row['negative'] ? '-' : '' }}{{ $currency }} {{ $formatMoney($row['value']) }}
                            </strong>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        @if (!empty($receipt['payment']['notes']) || !empty($receipt['document']['notes']))
            <div class="receipt-notes">
                <h3>Notes</h3>
                <p>{{ $receipt['document']['notes'] ?? $receipt['payment']['notes'] }}</p>
            </div>
        @endif

        <div class="receipt-footer">
            <div>{{ $receipt['organization']['name'] ?? config('app.name') }} • Unified E-Receipt Template</div>
            <div>This document was generated electronically and is valid without a physical signature or stamp.</div>
        </div>
    </div>
</div>
