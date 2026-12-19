@php
    $status = strtolower((string) ($receipt['document']['status'] ?? $receipt['payment']['status'] ?? 'completed'));
    $currency = $receipt['document']['currency'] ?? ($receipt['payment']['currency'] ?? 'NGN');
    $lineItems = $receipt['lines'] ?? ($receipt['source']['items'] ?? []);
    $documentMeta = $receipt['document']['meta'] ?? [];
    $authenticity = $receipt['authenticity'] ?? [];
    $watermark = $receipt['document']['watermark'] ?? 'AUTHENTIC RECEIPT';
    $documentBadges = collect($receipt['document']['badges'] ?? [])->filter()->values();
    $hasQty = collect($lineItems)->contains(fn ($item) => isset($item['quantity']) || isset($item['qty']));
    $hasUnit = collect($lineItems)->contains(fn ($item) => isset($item['unit_price']) || isset($item['rate']));

    // Raw database IDs (UUIDs, or references built from them) mean nothing to the reader: never print them.
    $isOpaqueId = static fn ($value): bool => is_string($value)
        && preg_match('/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}/i', $value) === 1;
    $isShowable = static fn ($value): bool => $value !== null && $value !== '' && ! $isOpaqueId($value);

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

    $headline = collect($totals)->firstWhere('label', 'Amount Paid') ?? collect($totals)->firstWhere('label', 'Total');

    $partyMeta = array_filter([
        ['label' => 'Payer', 'value' => $receipt['payer']['name'] ?? $receipt['payment']['payer_name'] ?? $receipt['recipient']['name'] ?? null],
        ['label' => 'Recipient', 'value' => $receipt['recipient']['name'] ?? null],
        ['label' => 'Source', 'value' => $receipt['source']['name'] ?? $receipt['source']['label'] ?? null],
        ['label' => 'Academic', 'value' => trim(($receipt['academic']['term'] ?? '').' '.($receipt['academic']['year'] ?? '')) ?: null],
    ], fn ($row) => $isShowable($row['value']));

    $documentNumber = $receipt['document']['number'] ?? $receipt['payment']['receipt_number'] ?? null;
    $documentNumber = $isShowable($documentNumber) ? $documentNumber : null;
    $documentDate = $receipt['document']['date'] ?? $receipt['payment']['paid_at'] ?? $receipt['payment']['processed_at'] ?? null;
    $paymentReference = $receipt['payment']['payment_reference'] ?? null;

    $detailsMeta = array_filter([
        ['label' => 'Receipt No', 'value' => $documentNumber, 'mono' => true],
        ['label' => 'Date', 'value' => $documentDate],
        ['label' => 'Method', 'value' => $receipt['payment']['method'] ?? null],
        ['label' => 'Reference', 'value' => $paymentReference !== $documentNumber ? $paymentReference : null, 'mono' => true],
    ], fn ($row) => $isShowable($row['value']));

    $documentMeta = array_filter($documentMeta, fn ($value) => $isShowable($value));

    $authCards = array_filter([
        [$authenticity['kind_label'] ?? 'Collection Type', $authenticity['kind'] ?? null],
        [$authenticity['code_label'] ?? 'Verification Code', $authenticity['code'] ?? null],
        [$authenticity['reference_label'] ?? 'Reference', $authenticity['reference'] ?? null],
        [$authenticity['transaction_label'] ?? 'Transaction', $authenticity['transaction'] ?? null],
        [$authenticity['generated_label'] ?? 'Generated At', $authenticity['generated_at'] ?? null],
    ], fn ($card) => $isShowable($card[1]));
@endphp

<style>
    .rc { --rc-ink: #181817; --rc-muted: #6e6e68; --rc-faint: #999992; --rc-line: #e5e5e0; --rc-soft: #f7f7f4; position: relative; overflow: hidden; padding: 34px 34px 26px; background: #fff; color: var(--rc-ink); font-family: Arial, Helvetica, sans-serif; -webkit-font-smoothing: antialiased; }
    .rc * { box-sizing: border-box; }
    .rc h1, .rc h2, .rc h3, .rc p { margin: 0; }
    .rc-watermark { position: absolute; inset: 0; z-index: 0; display: grid; place-items: center; pointer-events: none; }
    .rc-watermark span { transform: rotate(-24deg); color: #f1f1ee; font-size: 64px; font-weight: 700; letter-spacing: .12em; white-space: nowrap; }
    .rc-main { position: relative; z-index: 1; }

    .rc-label { display: block; color: var(--rc-faint); font-size: 9px; font-weight: 700; letter-spacing: 1.4px; text-transform: uppercase; }
    .rc-mono { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; letter-spacing: -.2px; }

    .rc-header { display: flex; justify-content: space-between; align-items: flex-start; gap: 24px; padding-bottom: 24px; border-bottom: 1px solid var(--rc-line); }
    .rc-brand { display: flex; align-items: flex-start; gap: 12px; min-width: 0; }
    .rc-logo { width: 44px; height: 44px; object-fit: contain; border: 1px solid var(--rc-line); border-radius: 9px; background: #fff; padding: 5px; }
    .rc-mark { display: inline-grid; flex: 0 0 auto; width: 40px; height: 40px; place-items: center; border-radius: 10px; background: #151515; color: #fff; font-size: 22px; font-weight: 700; }
    .rc-brand h1 { font-size: 17px; font-weight: 700; letter-spacing: -.5px; }
    .rc-brand p { margin-top: 4px; color: var(--rc-muted); font-size: 11px; line-height: 1.55; }
    .rc-title { text-align: right; }
    .rc-title h2 { margin-top: 6px; font-size: 22px; font-weight: 600; letter-spacing: -.8px; }
    .rc-chips { display: flex; justify-content: flex-end; flex-wrap: wrap; gap: 6px; margin-top: 12px; }
    .rc-chip { display: inline-flex; align-items: center; gap: 6px; padding: 5px 9px; border: 1px solid var(--rc-line); border-radius: 20px; color: #44443f; font-size: 10px; font-weight: 700; letter-spacing: .6px; text-transform: uppercase; }
    .rc-chip::before { content: ""; width: 6px; height: 6px; border-radius: 50%; background: currentColor; opacity: .7; }
    .rc-chip.is-plain::before { display: none; }
    .rc-chip.is-success { border-color: #cfe2d6; color: #26734d; }
    .rc-chip.is-warning { border-color: #ecdcc4; color: #94600f; }
    .rc-chip.is-danger { border-color: #ecd3ce; color: #a33a2b; }

    .rc-hero { display: flex; align-items: flex-end; justify-content: space-between; gap: 20px; padding: 26px 0; border-bottom: 1px solid var(--rc-line); }
    .rc-hero strong { display: block; margin-top: 8px; font-size: 40px; font-weight: 600; letter-spacing: -1.8px; line-height: 1; }
    .rc-hero-side { color: var(--rc-muted); font-size: 12px; line-height: 1.6; text-align: right; }
    .rc-hero-side b { color: var(--rc-ink); font-weight: 600; }

    .rc-grid { display: grid; grid-template-columns: minmax(0, 1.1fr) minmax(0, .9fr); gap: 12px; margin-top: 18px; }
    .rc-panel { border: 1px solid var(--rc-line); border-radius: 8px; background: #fff; padding: 16px 18px; }
    .rc-panel-soft { background: var(--rc-soft); }
    .rc-panel h3 { margin-bottom: 8px; color: var(--rc-faint); font-size: 9px; font-weight: 700; letter-spacing: 1.4px; text-transform: uppercase; }
    .rc-row { display: flex; justify-content: space-between; gap: 14px; padding: 8px 0; font-size: 12px; }
    .rc-row + .rc-row { border-top: 1px solid #f0f0ed; }
    .rc-row > span:first-child { flex: 0 0 auto; color: var(--rc-muted); }
    .rc-row > span:last-child { min-width: 0; overflow-wrap: anywhere; font-weight: 600; text-align: right; }

    .rc-table-wrap { margin-top: 12px; overflow: hidden; border: 1px solid var(--rc-line); border-radius: 8px; }
    .rc-table { width: 100%; border-collapse: collapse; }
    .rc-table th { padding: 11px 16px; background: var(--rc-soft); color: var(--rc-faint); font-size: 9px; font-weight: 700; letter-spacing: 1.2px; text-align: left; text-transform: uppercase; }
    .rc-table td { padding: 13px 16px; border-top: 1px solid #f0f0ed; font-size: 12px; vertical-align: top; }
    .rc-table .is-right { text-align: right; }
    .rc-table .is-center { text-align: center; }
    .rc-table td.is-right { white-space: nowrap; }
    .rc-item { display: block; font-weight: 600; }
    .rc-item-desc { display: block; margin-top: 3px; color: var(--rc-muted); font-size: 11px; line-height: 1.45; }

    .rc-lower { display: grid; grid-template-columns: minmax(0, 1.1fr) minmax(0, .9fr); gap: 12px; margin-top: 12px; align-items: start; }
    .rc-verify { display: grid; grid-template-columns: minmax(0, 1fr); gap: 14px; }
    .rc-verify.has-qr { grid-template-columns: 120px minmax(0, 1fr); }
    .rc-qr { padding: 8px; border: 1px solid var(--rc-line); border-radius: 8px; background: #fff; text-align: center; }
    .rc-qr svg, .rc-qr img { display: block; width: 100%; height: auto; }
    .rc-qr small { display: block; margin-top: 6px; color: var(--rc-faint); font-size: 8px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; }
    .rc-auth { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px 18px; }
    .rc-auth div { min-width: 0; }
    .rc-auth b { display: block; margin-top: 4px; overflow-wrap: anywhere; font-size: 12px; font-weight: 600; line-height: 1.45; }

    .rc-dark { border-color: #20201e; background: #1c1c1a; color: #fff; }
    .rc-dark h3 { color: #8f8f89; }
    .rc-dark .rc-row + .rc-row { border-color: #ffffff1a; }
    .rc-dark .rc-row > span:first-child { color: #a5a59f; }
    .rc-dark .rc-row.is-featured { font-size: 14px; }

    .rc-notes { margin-top: 12px; }
    .rc-notes p { color: #44443f; font-size: 12px; line-height: 1.6; white-space: pre-wrap; }

    .rc-footer { display: flex; justify-content: space-between; gap: 16px; margin-top: 22px; padding-top: 16px; border-top: 1px solid var(--rc-line); color: var(--rc-faint); font-size: 10px; line-height: 1.6; }

    @media (max-width: 720px) {
        .rc { padding: 22px 18px 18px; }
        .rc-header, .rc-hero { flex-direction: column; align-items: flex-start; }
        .rc-title, .rc-hero-side { text-align: left; }
        .rc-chips { justify-content: flex-start; }
        .rc-grid, .rc-lower, .rc-verify.has-qr { grid-template-columns: 1fr; }
        .rc-verify.has-qr .rc-qr { max-width: 140px; }
        .rc-auth { grid-template-columns: 1fr; }
        .rc-table th, .rc-table td { padding-left: 12px; padding-right: 12px; }
        .rc-table .rc-col-unit { display: none; }
        .rc-table th[style] { width: auto !important; }
        .rc-footer { flex-direction: column; }
        .rc-watermark span { font-size: 40px; }
    }

    @media print {
        .rc { padding: 18px; }
    }
</style>

<div class="rc">
    <div class="rc-watermark" aria-hidden="true"><span>{{ $watermark }}</span></div>

    <div class="rc-main">
        <header class="rc-header">
            <div class="rc-brand">
                @if (!empty($receipt['organization']['logo_url']))
                    <img class="rc-logo" src="{{ $receipt['organization']['logo_url'] }}" alt="" onerror="this.style.display='none'">
                @else
                    <span class="rc-mark">{{ strtolower(mb_substr($receipt['organization']['name'] ?? config('app.name', 'i'), 0, 1)) }}</span>
                @endif
                <div>
                    <h1>{{ $receipt['organization']['name'] ?? config('app.name') }}</h1>
                    @if (!empty($receipt['organization']['address']))
                        <p>{{ $receipt['organization']['address'] }}</p>
                    @endif
                    @if (!empty($receipt['organization']['email']) || !empty($receipt['organization']['phone']))
                        <p>
                            {{ $receipt['organization']['email'] ?? '' }}
                            {{ (!empty($receipt['organization']['email']) && !empty($receipt['organization']['phone'])) ? ' · ' : '' }}
                            {{ $receipt['organization']['phone'] ?? '' }}
                        </p>
                    @endif
                </div>
            </div>

            <div class="rc-title">
                <span class="rc-label">Electronic receipt</span>
                <h2>{{ $receipt['title'] ?? ($receipt['document']['title'] ?? 'Receipt') }}</h2>
                <div class="rc-chips">
                    @foreach ($documentBadges as $badge)
                        <span class="rc-chip is-plain">{{ $badge }}</span>
                    @endforeach
                    <span class="rc-chip {{ $statusClass }}">{{ str_replace('_', ' ', $status) }}</span>
                </div>
            </div>
        </header>

        @if ($headline)
            <section class="rc-hero">
                <div>
                    <span class="rc-label">{{ $headline['label'] }}</span>
                    <strong>{{ $currency }} {{ $formatMoney($headline['value']) }}</strong>
                </div>
                <div class="rc-hero-side">
                    @if ($documentNumber)
                        <div>Receipt <b class="rc-mono">{{ $documentNumber }}</b></div>
                    @endif
                    @if ($isShowable($documentDate))
                        <div>{{ $documentDate }}</div>
                    @endif
                </div>
            </section>
        @endif

        <div class="rc-grid">
            <section class="rc-panel">
                <h3>Details</h3>
                @foreach ($detailsMeta as $row)
                    <div class="rc-row">
                        <span>{{ $row['label'] }}</span>
                        <span class="{{ !empty($row['mono']) ? 'rc-mono' : '' }}">{{ $row['value'] }}</span>
                    </div>
                @endforeach
                @foreach ($documentMeta as $label => $value)
                    <div class="rc-row">
                        <span>{{ $label }}</span>
                        <span>{{ $value }}</span>
                    </div>
                @endforeach
            </section>

            <section class="rc-panel rc-panel-soft">
                <h3>Parties</h3>
                @foreach ($partyMeta as $row)
                    <div class="rc-row">
                        <span>{{ $row['label'] }}</span>
                        <span>{{ $row['value'] }}</span>
                    </div>
                @endforeach
            </section>
        </div>

        @if (!empty($lineItems))
            <div class="rc-table-wrap">
                <table class="rc-table">
                    <thead>
                        <tr>
                            <th>Item</th>
                            @if ($hasQty)
                                <th class="is-center" style="width: 70px;">Qty</th>
                            @endif
                            @if ($hasUnit)
                                <th class="is-right rc-col-unit" style="width: 150px;">Unit price</th>
                            @endif
                            <th class="is-right" style="width: 160px;">Amount</th>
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
                                    <span class="rc-item">{{ $item['name'] ?? $item['label'] ?? 'Item' }}</span>
                                    @if (!empty($item['description']))
                                        <span class="rc-item-desc">{{ $item['description'] }}</span>
                                    @endif
                                </td>
                                @if ($hasQty)
                                    <td class="is-center">{{ $qty ?? '—' }}</td>
                                @endif
                                @if ($hasUnit)
                                    <td class="is-right rc-col-unit">{{ $unit === null ? '—' : $currency.' '.$formatMoney($unit) }}</td>
                                @endif
                                <td class="is-right">{{ $currency }} {{ $formatMoney($amount) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <div class="rc-lower">
            @if (!empty($authCards) || !empty($authenticity['qr_svg']))
                <section class="rc-panel">
                    <h3>{{ $authenticity['headline'] ?? 'Verification' }}</h3>
                    <div class="rc-verify {{ !empty($authenticity['qr_svg']) ? 'has-qr' : '' }}">
                        @if (!empty($authenticity['qr_svg']))
                            <div class="rc-qr">
                                {!! $authenticity['qr_svg'] !!}
                                <small>Scan to verify</small>
                            </div>
                        @endif
                        <div class="rc-auth">
                            @foreach ($authCards as [$label, $value])
                                <div>
                                    <span class="rc-label">{{ $label }}</span>
                                    <b>{{ $value }}</b>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </section>
            @else
                <div></div>
            @endif

            <section class="rc-panel rc-dark">
                <h3>Summary</h3>
                @foreach ($totals as $row)
                    <div class="rc-row {{ in_array($row['label'], ['Total', 'Amount Paid'], true) ? 'is-featured' : '' }}">
                        <span>{{ $row['label'] }}</span>
                        <span>{{ $row['negative'] ? '−' : '' }}{{ $currency }} {{ $formatMoney($row['value']) }}</span>
                    </div>
                @endforeach
            </section>
        </div>

        @if (!empty($receipt['payment']['notes']) || !empty($receipt['document']['notes']))
            <section class="rc-panel rc-notes">
                <h3>Notes</h3>
                <p>{{ $receipt['document']['notes'] ?? $receipt['payment']['notes'] }}</p>
            </section>
        @endif

        <footer class="rc-footer">
            <span>{{ $receipt['organization']['name'] ?? config('app.name') }}</span>
            <span>Generated electronically. Valid without a signature or stamp.</span>
        </footer>
    </div>
</div>
