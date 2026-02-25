@extends('layouts.app')

@section('title', 'Add-ons / Features | '.config('app.name'))

@section('content')
<div class="card border-0 radius-12 shadow-1 mb-24">
    <div class="card-body p-24">
        @include('codizium-core::pages.core.partials.page-header', [
            'title' => 'Add-ons / Features',
            'description' => 'Enable or disable modules and their subfeatures for this organization.',
            'actions' => '<a href="'.route('core.index').'" class="btn btn-outline-primary">Back to Dashboard</a>',
        ])

        @include('codizium-core::pages.core.partials.flash')

        <div class="row g-3 mb-16">
            <div class="col-md-3 col-6">
                <div class="p-12 border radius-8 h-100">
                    <div class="text-secondary-light text-sm">Organization</div>
                    <div class="fw-semibold">{{ $organization->name ?: '-' }}</div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="p-12 border radius-8 h-100">
                    <div class="text-secondary-light text-sm">Features Enabled</div>
                    <div class="fw-semibold">{{ (int) ($summary['enabled_features'] ?? 0) }} / {{ (int) ($summary['total_features'] ?? 0) }}</div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="p-12 border radius-8 h-100">
                    <div class="text-secondary-light text-sm">Subfeatures Enabled</div>
                    <div class="fw-semibold">{{ (int) ($summary['enabled_subfeatures'] ?? 0) }} / {{ (int) ($summary['total_subfeatures'] ?? 0) }}</div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="p-12 border radius-8 h-100">
                    <div class="text-secondary-light text-sm">Last Updated</div>
                    <div class="fw-semibold">{{ now()->format('Y-m-d H:i') }}</div>
                </div>
            </div>
        </div>

        <div id="featureToggleError" class="alert alert-danger d-none mb-16"></div>

        <div class="d-flex flex-column gap-16" id="featureRegistryContainer">
            @forelse ($featureItems as $feature)
                @php
                    $featureKey = (string) ($feature['key'] ?? '');
                    $featureEnabled = (bool) ($feature['enabled'] ?? false);
                    $featureIcon = (string) ($feature['icon'] ?? 'ri-puzzle-line');
                    $subfeatures = collect($feature['subfeatures'] ?? []);
                @endphp

                <div class="card border radius-12 js-feature-card" data-feature-key="{{ $featureKey }}">
                    <div class="card-body p-20">
                        <div class="d-flex align-items-start justify-content-between gap-12 flex-wrap">
                            <div class="d-flex align-items-start gap-12">
                                <span class="d-inline-flex align-items-center justify-content-center radius-8 bg-primary-100 text-primary-600" style="width: 42px; height: 42px;">
                                    <i class="{{ $featureIcon }}"></i>
                                </span>
                                <div>
                                    <div class="d-flex align-items-center gap-8 flex-wrap">
                                        <h6 class="mb-0">{{ $feature['label'] ?? $featureKey }}</h6>
                                        <span class="badge {{ $featureEnabled ? 'bg-success' : 'bg-secondary' }} js-feature-status" data-key="{{ $featureKey }}">
                                            {{ $featureEnabled ? 'Enabled' : 'Disabled' }}
                                        </span>
                                        @if (!empty($feature['default']))
                                            <span class="badge bg-light text-dark border">Default On</span>
                                        @endif
                                    </div>
                                    @if (!empty($feature['description']))
                                        <p class="text-secondary-light text-sm mb-0 mt-4">{{ $feature['description'] }}</p>
                                    @endif
                                </div>
                            </div>

                            <div class="form-check form-switch m-0">
                                <input
                                    class="form-check-input js-feature-toggle"
                                    type="checkbox"
                                    role="switch"
                                    data-key="{{ $featureKey }}"
                                    data-level="feature"
                                    {{ $featureEnabled ? 'checked' : '' }}
                                >
                            </div>
                        </div>

                        @if ($subfeatures->isNotEmpty())
                            <div class="mt-16 pt-12 border-top">
                                <div class="text-secondary-light text-sm mb-8">Subfeatures</div>
                                <div class="row g-3">
                                    @foreach ($subfeatures as $subfeature)
                                        @php
                                            $subKey = (string) ($subfeature['key'] ?? '');
                                            $subEnabled = (bool) ($subfeature['enabled'] ?? false);
                                        @endphp
                                        <div class="col-lg-6">
                                            <div class="p-12 border radius-8 h-100 d-flex align-items-start justify-content-between gap-8">
                                                <div>
                                                    <div class="fw-semibold">{{ $subfeature['label'] ?? $subKey }}</div>
                                                    @if (!empty($subfeature['description']))
                                                        <div class="text-secondary-light text-sm">{{ $subfeature['description'] }}</div>
                                                    @endif
                                                </div>
                                                <div class="form-check form-switch m-0">
                                                    <input
                                                        class="form-check-input js-feature-toggle js-subfeature-toggle"
                                                        type="checkbox"
                                                        role="switch"
                                                        data-key="{{ $subKey }}"
                                                        data-parent-key="{{ $featureKey }}"
                                                        data-level="subfeature"
                                                        {{ $subEnabled ? 'checked' : '' }}
                                                        {{ $featureEnabled ? '' : 'disabled' }}
                                                    >
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            @empty
                <div class="alert alert-info mb-0">No registered feature definitions were found.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const toggleUrl = @json(route('core.features.toggle'));
        const csrfToken = @json(csrf_token());
        const pendingKeys = new Set();
        const $errorBox = $('#featureToggleError');

        function setError(message) {
            if (!message) {
                $errorBox.addClass('d-none').text('');
                return;
            }

            $errorBox.removeClass('d-none').text(String(message));
        }

        function notifySuccess(message) {
            if (window.cocoSwal?.success) {
                window.cocoSwal.success(message);
                return;
            }

            console.log(message);
        }

        function notifyError(message) {
            if (window.cocoSwal?.error) {
                window.cocoSwal.error(message);
                return;
            }

            console.error(message);
        }

        function setStatusBadge(featureKey, enabled) {
            const badge = document.querySelector(`.js-feature-status[data-key="${featureKey}"]`);
            if (!badge) {
                return;
            }

            badge.className = `badge js-feature-status ${enabled ? 'bg-success' : 'bg-secondary'}`;
            badge.textContent = enabled ? 'Enabled' : 'Disabled';
        }

        function applyParentState(featureKey, enabled) {
            setStatusBadge(featureKey, enabled);

            const card = document.querySelector(`.js-feature-card[data-feature-key="${featureKey}"]`);
            if (!card) {
                return;
            }

            const subfeatureToggles = card.querySelectorAll('.js-subfeature-toggle');
            subfeatureToggles.forEach(function (node) {
                node.disabled = !enabled;
                if (!enabled) {
                    node.checked = false;
                }
            });
        }

        function applyAffectedStates(states) {
            Object.keys(states || {}).forEach(function (key) {
                const enabled = Boolean(states[key]);
                const toggle = document.querySelector(`.js-feature-toggle[data-key="${key}"]`);
                if (toggle) {
                    toggle.checked = enabled;
                }

                if (!String(key).includes('.')) {
                    applyParentState(String(key), enabled);
                }
            });
        }

        function toggleFeature(key, enabled) {
            if (!key || pendingKeys.has(key)) {
                return $.Deferred().reject({ message: 'Feature toggle is already in progress.' });
            }

            pendingKeys.add(key);
            setError('');

            return $.ajax({
                url: toggleUrl,
                method: 'POST',
                headers: { Accept: 'application/json' },
                data: {
                    _token: csrfToken,
                    key,
                    enabled: enabled ? 1 : 0,
                },
            }).always(function () {
                pendingKeys.delete(key);
            });
        }

        $(document).on('change', '.js-feature-toggle', function () {
            const $toggle = $(this);
            const key = String($toggle.data('key') || '').trim();
            const level = String($toggle.data('level') || '').trim();
            const parentKey = String($toggle.data('parent-key') || '').trim();
            const enabled = $toggle.is(':checked');
            const previous = !enabled;

            $toggle.prop('disabled', true);

            toggleFeature(key, enabled)
                .done(function (response) {
                    const states = response?.data?.states || response?.data?.affected || {};
                    applyAffectedStates(states);

                    if (level === 'feature') {
                        applyParentState(key, enabled);
                    }

                    if (level === 'subfeature' && parentKey) {
                        const parentToggle = document.querySelector(`.js-feature-toggle[data-key="${parentKey}"]`);
                        if (parentToggle) {
                            applyParentState(parentKey, parentToggle.checked);
                        }
                    }

                    notifySuccess(response?.message || 'Feature updated successfully.');
                })
                .fail(function (xhr) {
                    $toggle.prop('checked', previous);
                    const message = xhr.responseJSON?.message || 'Failed to update feature.';
                    setError(message);
                    notifyError(message);
                })
                .always(function () {
                    $toggle.prop('disabled', false);
                });
        });
    })();
</script>
@endpush
