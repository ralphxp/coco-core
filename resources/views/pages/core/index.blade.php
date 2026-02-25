@extends('layouts.app')

@section('title', 'Core Dashboard | '.config('app.name'))

@section('content')
<div class="card border-0 radius-12 shadow-1 mb-24">
    <div class="card-body p-24">
        @include('codizium-core::pages.core.partials.page-header', [
            'title' => 'Core Dashboard',
            'description' => 'Track users, roles, permissions, and membership flow in real time.'
        ])

        <div class="row g-3 mb-24">
            <div class="col-lg col-md-4 col-6">
                <div class="p-16 border radius-8">
                    <div class="text-secondary-light text-sm">Users</div>
                    <div class="fw-bold" id="core-stat-users-total">{{ $stats['users'] }}</div>
                    <small class="text-success">Active: <span id="core-stat-users-active">{{ $stats['activeUsers'] }}</span></small>
                </div>
            </div>
            <div class="col-lg col-md-4 col-6">
                <div class="p-16 border radius-8">
                    <div class="text-secondary-light text-sm">Deactivated Users</div>
                    <div class="fw-bold" id="core-stat-users-deactivated">{{ $stats['deactivatedUsers'] }}</div>
                    <small class="text-secondary-light">Need review and reactivation checks</small>
                </div>
            </div>
            <div class="col-lg col-md-4 col-6">
                <div class="p-16 border radius-8">
                    <div class="text-secondary-light text-sm">Roles</div>
                    <div class="fw-bold" id="core-stat-roles-total">{{ $stats['roles'] }}</div>
                    <small class="text-secondary-light">Global + organization roles</small>
                </div>
            </div>
            <div class="col-lg col-md-4 col-6">
                <div class="p-16 border radius-8">
                    <div class="text-secondary-light text-sm">Permissions</div>
                    <div class="fw-bold" id="core-stat-permissions-total">{{ $stats['permissions'] }}</div>
                    <small class="text-secondary-light">Assignable permissions</small>
                </div>
            </div>
            <div class="col-lg col-md-4 col-6">
                <div class="p-16 border radius-8">
                    <div class="text-secondary-light text-sm">Member Requests</div>
                    <div class="fw-bold" id="core-stat-member-requests-total">{{ $stats['memberRequests'] }}</div>
                    <small class="text-warning">Pending: <span id="core-stat-member-requests-pending">{{ $stats['pendingMemberRequests'] }}</span></small>
                </div>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-lg-8">
                <div class="border radius-8 p-12">
                    <h6 class="mb-8">New Users (Last 6 Months)</h6>
                    <div id="coreUsersMonthlyChart" style="min-height: 280px;"></div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="border radius-8 p-12">
                    <h6 class="mb-8">Requests by Status</h6>
                    <div id="coreMemberRequestsChart" style="min-height: 280px;"></div>
                </div>
            </div>
            <div class="col-lg-12">
                <div class="border radius-8 p-12">
                    <h6 class="mb-8">Role Ownership</h6>
                    <div id="coreRoleOwnershipChart" style="min-height: 280px;"></div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        window.Cocoty = window.Cocoty || {};
        const stats = @json($stats);
        const analytics = @json($analytics);

        const charts = {};

        charts.usersMonthly = new ApexCharts(document.querySelector('#coreUsersMonthlyChart'), {
            chart: { type: 'area', height: 280, toolbar: { show: false } },
            series: [{
                name: 'Users',
                data: analytics.usersMonthly.map((item) => Number(item.value || 0)),
            }],
            xaxis: {
                categories: analytics.usersMonthly.map((item) => item.label),
            },
            stroke: { curve: 'smooth', width: 3 },
            dataLabels: { enabled: false },
            colors: ['#155eef'],
            fill: {
                type: 'gradient',
                gradient: {
                    opacityFrom: 0.35,
                    opacityTo: 0.06,
                },
            },
        });
        charts.usersMonthly.render();

        charts.memberRequestsByStatus = new ApexCharts(document.querySelector('#coreMemberRequestsChart'), {
            chart: { type: 'donut', height: 280 },
            series: analytics.memberRequestsByStatus.length
                ? analytics.memberRequestsByStatus.map((item) => Number(item.value || 0))
                : [1],
            labels: analytics.memberRequestsByStatus.length
                ? analytics.memberRequestsByStatus.map((item) => item.label)
                : ['No Data'],
            legend: { position: 'bottom' },
            colors: ['#0d9488', '#f59e0b', '#dc2626', '#6366f1', '#64748b'],
        });
        charts.memberRequestsByStatus.render();

        charts.rolesByOwnership = new ApexCharts(document.querySelector('#coreRoleOwnershipChart'), {
            chart: { type: 'bar', height: 280, toolbar: { show: false } },
            series: [{
                name: 'Roles',
                data: analytics.rolesByOwnership.map((item) => Number(item.value || 0)),
            }],
            xaxis: {
                categories: analytics.rolesByOwnership.map((item) => item.label),
            },
            plotOptions: { bar: { borderRadius: 5, columnWidth: '36%' } },
            dataLabels: { enabled: false },
            colors: ['#7c3aed'],
        });
        charts.rolesByOwnership.render();

        window.Cocoty.coreDashboard = {
            stats: { ...stats },
            analytics: {
                usersMonthly: analytics.usersMonthly.map((item) => ({ ...item })),
                memberRequestsByStatus: analytics.memberRequestsByStatus.map((item) => ({ ...item })),
                rolesByOwnership: analytics.rolesByOwnership.map((item) => ({ ...item })),
            },
            charts,
            entityState: {
                user: {},
                role: {},
                permission: {},
                member_request: {},
            },
        };
    })();
</script>
@endpush
