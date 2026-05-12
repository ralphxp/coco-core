@php
    $status = strtoupper((string) ($receipt['document']['status'] ?? $receipt['payment']['status'] ?? 'COMPLETED'));
    $currency = $receipt['document']['currency'] ?? ($receipt['payment']['currency'] ?? 'NGN');

    $formatMoney = function ($value) {
        $numeric = is_numeric($value) ? (float) $value : 0.0;
        return number_format($numeric, 2);
    };

    $lineItems = $receipt['lines'] ?? ($receipt['source']['items'] ?? []);
    $meta = $receipt['document']['meta'] ?? [];
@endphp

<style>
    .muted { color: #6b7280; }
    .title { font-size: 18px; font-weight: 800; margin: 0; text-transform: uppercase; letter-spacing: 0.02em; }
    .subtitle { margin: 4px 0 0; font-size: 11px; }
    .badge { display: inline-block; padding: 4px 10px; border: 1px solid #cbd5e1; border-radius: 999px; font-size: 10px; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; }
    .grid { width: 100%; border-collapse: collapse; margin-top: 14px; }
    .grid td { vertical-align: top; width: 50%; }
    .card { border: 1px solid #e5e7eb; border-radius: 10px; padding: 10px 12px; }
    .card-title { font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.12em; margin: 0 0 8px; color: #111827; }
    .row { width: 100%; border-collapse: collapse; }
    .row td { padding: 4px 0; border-top: 1px dashed #e5e7eb; }
    .row tr:first-child td { border-top: 0; padding-top: 0; }
    .row td:last-child { text-align: right; font-weight: 700; }
    .mono { font-family: "Courier New", Courier, monospace; }

    .items { width: 100%; border-collapse: collapse; margin-top: 14px; border: 1px solid #e5e7eb; }
    .items th { background: #f8fafc; color: #6b7280; font-size: 10px; text-transform: uppercase; letter-spacing: 0.08em; text-align: left; padding: 9px 10px; border-bottom: 1px solid #e5e7eb; }
    .items td { padding: 9px 10px; border-top: 1px solid #f1f5f9; }
    .text-right { text-align: right; }
    .text-center { text-align: center; }
    .totals { width: 100%; border-collapse: collapse; margin-top: 12px; }
    .totals td { padding: 3px 0; }
    .totals td:last-child { text-align: right; font-weight: 800; }
    .footer { margin-top: 18px; padding-top: 10px; border-top: 1px solid #e5e7eb; font-size: 10px; text-align: center; color: #6b7280; }
    .spacer { height: 10px; }
    .org-name { font-weight: 900; font-size: 14px; margin: 0; }
    .org-meta { margin: 2px 0 0; font-size: 10px; }
    .right { text-align: right; }
    .nowrap { white-space: nowrap; }
</style>

<table style="width: 100%; border-collapse: collapse;">
    <tr>
        <td style="vertical-align: top;">
            <div class="org-name">{{ $receipt['organization']['name'] ?? config('app.name') }}</div>
            @if (!empty($receipt['organization']['address']))
                <div class="org-meta muted">{{ $receipt['organization']['address'] }}</div>
            @endif
            @if (!empty($receipt['organization']['email']) || !empty($receipt['organization']['phone']))
                <div class="org-meta muted">
                    {{ $receipt['organization']['email'] ?? '' }}
                    {{ (!empty($receipt['organization']['email']) && !empty($receipt['organization']['phone'])) ? ' | ' : '' }}
                    {{ $receipt['organization']['phone'] ?? '' }}
                </div>
            @endif
        </td>
        <td class="right" style="vertical-align: top;">
            <div class="title">{{ $receipt['title'] ?? ($receipt['document']['title'] ?? 'Document') }}</div>
            <div class="subtitle muted">
                @if (!empty($receipt['document']['number']))
                    <span class="mono">#{{ $receipt['document']['number'] }}</span>
                @endif
                @if (!empty($receipt['document']['date']))
                    <span class="nowrap"> | {{ $receipt['document']['date'] }}</span>
                @endif
            </div>
            <div style="margin-top: 8px;">
                <span class="badge">{{ $status }}</span>
            </div>
        </td>
    </tr>
</table>

<table class="grid">
    <tr>
        <td style="padding-right: 8px;">
            <div class="card">
                <div class="card-title">Details</div>
                <table class="row">
                    <tr>
                        <td class="muted">Document No</td>
                        <td class="mono">{{ $receipt['document']['number'] ?? $receipt['payment']['receipt_number'] ?? 'N/A' }}</td>
                    </tr>
                    @if (!empty($receipt['document']['date']) || !empty($receipt['payment']['paid_at']) || !empty($receipt['payment']['completed_at']) || !empty($receipt['payment']['processed_at']) || !empty($receipt['payment']['created_at']))
                        <tr>
                            <td class="muted">Date</td>
                            <td>{{ $receipt['document']['date'] ?? $receipt['payment']['paid_at'] ?? $receipt['payment']['completed_at'] ?? $receipt['payment']['processed_at'] ?? $receipt['payment']['created_at'] }}</td>
                        </tr>
                    @endif
                    @if (!empty($receipt['payment']['method']))
                        <tr>
                            <td class="muted">Method</td>
                            <td>{{ $receipt['payment']['method'] }}</td>
                        </tr>
                    @endif
                    @if (!empty($receipt['payment']['payment_reference']))
                        <tr>
                            <td class="muted">Reference</td>
                            <td class="mono">{{ $receipt['payment']['payment_reference'] }}</td>
                        </tr>
                    @endif
                    @foreach ($meta as $label => $value)
                        @if (!is_null($value) && $value !== '')
                            <tr>
                                <td class="muted">{{ $label }}</td>
                                <td>{{ $value }}</td>
                            </tr>
                        @endif
                    @endforeach
                </table>
            </div>
        </td>
        <td style="padding-left: 8px;">
            <div class="card">
                <div class="card-title">Parties</div>
                <table class="row">
                    <tr>
                        <td class="muted">Payer</td>
                        <td>{{ $receipt['payer']['name'] ?? $receipt['payment']['payer_name'] ?? $receipt['recipient']['name'] ?? 'N/A' }}</td>
                    </tr>
                    @if (!empty($receipt['recipient']['name']))
                        <tr>
                            <td class="muted">Recipient</td>
                            <td>{{ $receipt['recipient']['name'] }}</td>
                        </tr>
                    @endif
                    @if (!empty($receipt['source']['name']))
                        <tr>
                            <td class="muted">Source</td>
                            <td>{{ $receipt['source']['name'] }}</td>
                        </tr>
                    @endif
                    @if (!empty($receipt['academic']['term']) || !empty($receipt['academic']['year']))
                        <tr>
                            <td class="muted">Academic</td>
                            <td>{{ trim(($receipt['academic']['term'] ?? '') . ' ' . ($receipt['academic']['year'] ?? '')) }}</td>
                        </tr>
                    @endif
                </table>
            </div>
        </td>
    </tr>
</table>

@if (!empty($lineItems) && count($lineItems) > 0)
    <table class="items">
        <thead>
            <tr>
                <th>Item</th>
                @php
                    $hasQty = collect($lineItems)->contains(fn ($i) => isset($i['quantity']) || isset($i['qty']));
                    $hasUnit = collect($lineItems)->contains(fn ($i) => isset($i['unit_price']) || isset($i['rate']));
                @endphp
                @if ($hasQty)
                    <th class="text-center" style="width: 70px;">Qty</th>
                @endif
                @if ($hasUnit)
                    <th class="text-right" style="width: 110px;">Unit</th>
                @endif
                <th class="text-right" style="width: 130px;">Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($lineItems as $item)
                @php
                    $name = $item['name'] ?? $item['label'] ?? 'Item';
                    $qty = $item['quantity'] ?? $item['qty'] ?? null;
                    $unit = $item['unit_price'] ?? $item['rate'] ?? null;
                    $amount = $item['amount'] ?? $item['total'] ?? null;
                @endphp
                <tr>
                    <td>
                        <div style="font-weight: 700;">{{ $name }}</div>
                        @if (!empty($item['description']))
                            <div class="muted" style="font-size: 10px;">{{ $item['description'] }}</div>
                        @endif
                    </td>
                    @if ($hasQty)
                        <td class="text-center">{{ is_null($qty) ? '-' : $qty }}</td>
                    @endif
                    @if ($hasUnit)
                        <td class="text-right">{{ is_null($unit) ? '-' : $formatMoney($unit) }}</td>
                    @endif
                    <td class="text-right">{{ $currency }} {{ $formatMoney($amount ?? 0) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

<table class="totals">
    @if (isset($receipt['document']['subtotal']))
        <tr>
            <td class="muted">Subtotal</td>
            <td>{{ $currency }} {{ $formatMoney($receipt['document']['subtotal']) }}</td>
        </tr>
    @endif
    @if (isset($receipt['document']['discount']))
        <tr>
            <td class="muted">Discount</td>
            <td>-{{ $currency }} {{ $formatMoney($receipt['document']['discount']) }}</td>
        </tr>
    @endif
    @if (isset($receipt['document']['total']))
        <tr>
            <td class="muted">Total</td>
            <td>{{ $currency }} {{ $formatMoney($receipt['document']['total']) }}</td>
        </tr>
    @endif
    @if (isset($receipt['payment']['amount_paid']))
        <tr>
            <td class="muted">Paid</td>
            <td>{{ $currency }} {{ $formatMoney($receipt['payment']['amount_paid']) }}</td>
        </tr>
    @endif
    @if (isset($receipt['payment']['balance']))
        <tr>
            <td class="muted">Balance</td>
            <td>{{ $currency }} {{ $formatMoney($receipt['payment']['balance']) }}</td>
        </tr>
    @endif
</table>

@if (!empty($receipt['payment']['notes']) || !empty($receipt['document']['notes']))
    <div class="spacer"></div>
    <div class="card">
        <div class="card-title">Notes</div>
        <div style="white-space: pre-wrap;">{{ $receipt['document']['notes'] ?? $receipt['payment']['notes'] }}</div>
    </div>
@endif

<div class="footer">
    <div>This document was generated electronically and is valid without a physical signature.</div>
    <div style="margin-top: 3px;">{{ $receipt['organization']['name'] ?? config('app.name') }}</div>
</div>

