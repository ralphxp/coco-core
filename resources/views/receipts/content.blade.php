@php
    $status = strtolower((string) ($receipt['document']['status'] ?? $receipt['payment']['status'] ?? 'completed'));
    $currency = $receipt['document']['currency'] ?? ($receipt['payment']['currency'] ?? 'NGN');

    $formatMoney = function ($value) {
        $numeric = is_numeric($value) ? (float) $value : 0.0;
        return number_format($numeric, 2);
    };

    $lineItems = $receipt['lines'] ?? ($receipt['source']['items'] ?? []);
@endphp

<style>
    :root {
        --primary: #0f766e;
        --dark: #0f172a;
        --muted: #64748b;
        --bg: #ffffff;
        --panel: #f8fafc;
        --border: rgba(148, 163, 184, 0.4);
    }

    .receipt-wrap {
        background: var(--bg);
        padding: 28px 26px 22px;
    }

    .receipt-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 16px;
        border-bottom: 1px solid var(--border);
        padding-bottom: 16px;
        margin-bottom: 16px;
    }

    .org-block h1 {
        margin: 0;
        font-size: 18px;
        font-weight: 800;
        color: var(--dark);
        letter-spacing: 0.02em;
        text-transform: uppercase;
    }

    .org-block p {
        margin: 4px 0 0;
        color: var(--muted);
        font-size: 12px;
        line-height: 1.35;
    }

    .org-logo {
        width: 64px;
        height: 64px;
        object-fit: contain;
        border-radius: 12px;
        background: #fff;
        border: 1px solid var(--border);
        padding: 8px;
    }

    .receipt-title {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 10px;
    }

    .receipt-title h2 {
        margin: 0;
        font-size: 16px;
        font-weight: 800;
        color: var(--dark);
    }

    .receipt-title p {
        margin: 3px 0 0;
        font-size: 12px;
        color: var(--muted);
    }

    .badge {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 7px 12px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        border: 1px solid rgba(15, 118, 110, 0.2);
        background: rgba(15, 118, 110, 0.08);
        color: var(--primary);
        white-space: nowrap;
    }

    .badge.failed {
        border-color: rgba(225, 29, 72, 0.2);
        background: rgba(225, 29, 72, 0.08);
        color: #e11d48;
    }

    .grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12px;
        margin: 16px 0;
    }

    .meta-card {
        background: var(--panel);
        border: 1px solid var(--border);
        border-radius: 16px;
        padding: 14px 14px 10px;
    }

    .meta-card h3 {
        margin: 0 0 10px;
        font-size: 11px;
        font-weight: 800;
        color: var(--dark);
        text-transform: uppercase;
        letter-spacing: 0.12em;
    }

    .meta-row {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        padding: 6px 0;
        border-top: 1px dashed rgba(148, 163, 184, 0.55);
        font-size: 12px;
        color: var(--dark);
    }

    .meta-row:first-of-type { border-top: 0; padding-top: 0; }
    .meta-row span:last-child { font-weight: 700; color: var(--dark); }
    .mono { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace; }

    table {
        width: 100%;
        border-collapse: collapse;
        border: 1px solid var(--border);
        border-radius: 16px;
        overflow: hidden;
        margin-top: 12px;
    }

    thead th {
        background: rgba(15, 23, 42, 0.04);
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        padding: 10px 12px;
        text-align: left;
        color: var(--muted);
    }

    tbody td {
        padding: 10px 12px;
        border-top: 1px solid rgba(148, 163, 184, 0.25);
        font-size: 12px;
        color: var(--dark);
    }

    .text-right { text-align: right; }

    .totals {
        margin-top: 14px;
        display: grid;
        gap: 6px;
        max-width: 340px;
        margin-left: auto;
    }

    .total-row {
        display: flex;
        justify-content: space-between;
        gap: 10px;
        font-size: 12px;
        color: var(--dark);
    }

    .total-row strong { font-weight: 800; }
    .footer {
        margin-top: 16px;
        padding-top: 14px;
        border-top: 1px solid var(--border);
        color: var(--muted);
        font-size: 11px;
        line-height: 1.45;
        text-align: center;
    }
</style>

<div class="receipt-wrap">
    <div class="receipt-header">
        <div class="org-block">
            <h1>{{ $receipt['organization']['name'] ?? config('app.name') }}</h1>
            @if (!empty($receipt['organization']['address']))
                <p>{{ $receipt['organization']['address'] }}</p>
            @endif
            @if (!empty($receipt['organization']['email']) || !empty($receipt['organization']['phone']))
                <p>
                    {{ $receipt['organization']['email'] ?? '' }}
                    {{ (!empty($receipt['organization']['email']) && !empty($receipt['organization']['phone'])) ? ' | ' : '' }}
                    {{ $receipt['organization']['phone'] ?? '' }}
                </p>
            @endif
        </div>
        <img class="org-logo" src="{{ $receipt['organization']['logo_url'] ?? '/assets/img/logo.png' }}" alt="Logo" onerror="this.style.display='none'">
    </div>

    <div class="receipt-title">
        <div>
            <h2>{{ $receipt['title'] ?? ($receipt['document']['title'] ?? 'Receipt') }}</h2>
            <p>
                {{ $receipt['subtitle'] ?? '' }}
            </p>
        </div>
        <span class="badge {{ in_array($status, ['failed', 'cancelled', 'reversed']) ? 'failed' : '' }}">
            {{ strtoupper($status) }}
        </span>
    </div>

    <div class="grid">
        <div class="meta-card">
            <h3>Details</h3>
            <div class="meta-row">
                <span>Document No</span>
                <span class="mono">{{ $receipt['document']['number'] ?? $receipt['payment']['receipt_number'] ?? 'N/A' }}</span>
            </div>
            <div class="meta-row">
                <span>Date</span>
                <span>{{ $receipt['document']['date'] ?? $receipt['payment']['paid_at'] ?? $receipt['payment']['completed_at'] ?? $receipt['payment']['processed_at'] ?? $receipt['payment']['created_at'] ?? 'N/A' }}</span>
            </div>
            @if (!empty($receipt['payment']['method']))
                <div class="meta-row">
                    <span>Method</span>
                    <span style="text-transform: capitalize;">{{ $receipt['payment']['method'] }}</span>
                </div>
            @endif
            @if (!empty($receipt['payment']['payment_reference']))
                <div class="meta-row">
                    <span>Reference</span>
                    <span class="mono">{{ $receipt['payment']['payment_reference'] }}</span>
                </div>
            @endif
        </div>

        <div class="meta-card">
            <h3>Parties</h3>
            <div class="meta-row">
                <span>Payer</span>
                <span>{{ $receipt['payer']['name'] ?? $receipt['payment']['payer_name'] ?? $receipt['recipient']['name'] ?? 'N/A' }}</span>
            </div>
            @if (!empty($receipt['recipient']['name']))
                <div class="meta-row">
                    <span>Recipient</span>
                    <span>{{ $receipt['recipient']['name'] }}</span>
                </div>
            @endif
            @if (!empty($receipt['source']['name']))
                <div class="meta-row">
                    <span>Source</span>
                    <span>{{ $receipt['source']['name'] }}</span>
                </div>
            @endif
            @if (!empty($receipt['academic']['term']) || !empty($receipt['academic']['year']))
                <div class="meta-row">
                    <span>Academic</span>
                    <span>{{ trim(($receipt['academic']['term'] ?? '') . ' ' . ($receipt['academic']['year'] ?? '')) }}</span>
                </div>
            @endif
        </div>
    </div>

    @if (!empty($lineItems) && count($lineItems) > 0)
        <table>
            <thead>
                <tr>
                    <th>Item</th>
                    <th class="text-right">Amount</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($lineItems as $item)
                    <tr>
                        <td>{{ $item['name'] ?? $item['label'] ?? 'Item' }}</td>
                        <td class="text-right">{{ $currency }} {{ $formatMoney($item['amount'] ?? 0) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="totals">
        @if (isset($receipt['payment']['amount']))
            <div class="total-row">
                <span>Amount</span>
                <strong>{{ $currency }} {{ $formatMoney($receipt['payment']['amount']) }}</strong>
            </div>
        @endif
        @if (isset($receipt['payment']['amount_paid']))
            <div class="total-row">
                <span>Paid</span>
                <strong>{{ $currency }} {{ $formatMoney($receipt['payment']['amount_paid']) }}</strong>
            </div>
        @endif
        @if (isset($receipt['payment']['balance']) && (float) ($receipt['payment']['balance'] ?? 0) > 0)
            <div class="total-row">
                <span>Balance</span>
                <strong>{{ $currency }} {{ $formatMoney($receipt['payment']['balance']) }}</strong>
            </div>
        @endif
    </div>

    @if (!empty($receipt['payment']['notes']) || !empty($receipt['document']['notes']))
        <div class="meta-card" style="margin-top: 14px;">
            <h3>Notes</h3>
            <div style="font-size: 12px; color: var(--dark); white-space: pre-wrap;">{{ $receipt['document']['notes'] ?? $receipt['payment']['notes'] }}</div>
        </div>
    @endif

    <div class="footer">
        <div>This receipt was generated electronically and is valid without a physical signature.</div>
        <div style="margin-top: 4px;">{{ $receipt['organization']['name'] ?? config('app.name') }}</div>
    </div>
</div>

