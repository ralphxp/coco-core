@php
    $stats = $stats ?? [];
    $financeSnapshot = $financeSnapshot ?? [
        'invoiceStatus' => [
            'draft' => 0,
            'issued' => 0,
            'partially_paid' => 0,
            'paid' => 0,
            'overdue' => 0,
            'cancelled' => 0,
        ],
        'invoiceMonthly' => ['labels' => [], 'series' => []],
        'incomeMonthly' => ['labels' => [], 'series' => []],
        'expenseMonthly' => ['labels' => [], 'series' => []],
    ];
    $attendanceHeatmap = $attendanceHeatmap ?? ['labels' => [], 'series' => []];
    $recentNotices = $recentNotices ?? collect();
    $upcomingEvents = $upcomingEvents ?? collect();
    $money = fn ($value) => number_format((float) $value, 2);
@endphp

<div class="breadcrumb d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
    <div>
        <h6 class="fw-semibold mb-0">Dashboard</h6>
        <p class="text-neutral-600 mt-4 mb-0">Admin overview across academics, operations, health, and fees.</p>
    </div>
    <span class="badge bg-primary-50 text-primary-600" id="eduAdminRealtimeStatus">Realtime ready</span>
</div>

<div class="mt-24">
    <div class="row gy-4">
        <div class="col-xxl-8">
            <div class="row gy-4">
                <div class="col-xxl-4 col-sm-6">
                    <div class="card shadow-1 radius-8 gradient-bg-end-1 h-100">
                        <div class="card-body p-20">
                            <div class="d-flex flex-wrap align-items-center gap-3 mb-16">
                                <div class="w-44-px h-44-px bg-warning-600 rounded-circle d-flex justify-content-center align-items-center">
                                    <img src="assets/images/icons/dashboard-icon1.png" alt="Icon">
                                </div>
                                <p class="fw-medium text-primary-light mb-1">Students</p>
                            </div>
                            <h6 class="mb-0" id="edu-stat-students">{{ $stats['students'] ?? 0 }}</h6>
                            <p class="fw-medium text-sm text-primary-light mt-12 mb-0">Active student records</p>
                        </div>
                    </div>
                </div>
                <div class="col-xxl-4 col-sm-6">
                    <div class="card shadow-1 radius-8 gradient-bg-end-2 h-100">
                        <div class="card-body p-20">
                            <div class="d-flex flex-wrap align-items-center gap-3 mb-16">
                                <div class="w-44-px h-44-px bg-blue-600 rounded-circle d-flex justify-content-center align-items-center">
                                    <img src="assets/images/icons/dashboard-icon2.png" alt="Icon">
                                </div>
                                <p class="fw-medium text-primary-light mb-1">Staff</p>
                            </div>
                            <h6 class="mb-0" id="edu-stat-staff">{{ $stats['staff'] ?? 0 }}</h6>
                            <p class="fw-medium text-sm text-primary-light mt-12 mb-0">Teaching and support staff</p>
                        </div>
                    </div>
                </div>
                <div class="col-xxl-4 col-sm-6">
                    <div class="card shadow-1 radius-8 gradient-bg-end-3 h-100">
                        <div class="card-body p-20">
                            <div class="d-flex flex-wrap align-items-center gap-3 mb-16">
                                <div class="w-44-px h-44-px bg-purple-600 rounded-circle d-flex justify-content-center align-items-center">
                                    <img src="assets/images/icons/dashboard-icon3.png" alt="Icon">
                                </div>
                                <p class="fw-medium text-primary-light mb-1">Classes</p>
                            </div>
                            <h6 class="mb-0" id="edu-stat-classes">{{ $stats['classes'] ?? 0 }}</h6>
                            <p class="fw-medium text-sm text-primary-light mt-12 mb-0">Active academic classes</p>
                        </div>
                    </div>
                </div>
                <div class="col-xxl-4 col-sm-6">
                    <div class="card shadow-1 radius-8 gradient-bg-end-4 h-100">
                        <div class="card-body p-20">
                            <div class="d-flex flex-wrap align-items-center gap-3 mb-16">
                                <div class="w-44-px h-44-px bg-primary-600 rounded-circle d-flex justify-content-center align-items-center">
                                    <img src="assets/images/icons/dashboard-icon4.png" alt="Icon">
                                </div>
                                <p class="fw-medium text-primary-light mb-1">Subjects</p>
                            </div>
                            <h6 class="mb-0" id="edu-stat-subjects">{{ $stats['subjects'] ?? 0 }}</h6>
                            <p class="fw-medium text-sm text-primary-light mt-12 mb-0">Curriculum coverage</p>
                        </div>
                    </div>
                </div>
                <div class="col-xxl-4 col-sm-6">
                    <div class="card shadow-1 radius-8 gradient-bg-end-5 h-100">
                        <div class="card-body p-20">
                            <div class="d-flex flex-wrap align-items-center gap-3 mb-16">
                                <div class="w-44-px h-44-px bg-success-600 rounded-circle d-flex justify-content-center align-items-center">
                                    <img src="assets/images/icons/dashboard-icon5.png" alt="Icon">
                                </div>
                                <p class="fw-medium text-primary-light mb-1">Attendance Today</p>
                            </div>
                            <h6 class="mb-0" id="edu-stat-attendance">{{ $stats['attendanceToday'] ?? 0 }}</h6>
                            <p class="fw-medium text-sm text-primary-light mt-12 mb-0">Student check-ins</p>
                        </div>
                    </div>
                </div>
                <div class="col-xxl-4 col-sm-6">
                    <div class="card shadow-1 radius-8 gradient-bg-end-6 h-100">
                        <div class="card-body p-20">
                            <div class="d-flex flex-wrap align-items-center gap-3 mb-16">
                                <div class="w-44-px h-44-px bg-cyan-600 rounded-circle d-flex justify-content-center align-items-center">
                                    <img src="assets/images/icons/dashboard-icon6.png" alt="Icon">
                                </div>
                                <p class="fw-medium text-primary-light mb-1">Fees Outstanding</p>
                            </div>
                            <h6 class="mb-0" id="edu-stat-fees-count">{{ $stats['feesOutstandingCount'] ?? 0 }}</h6>
                            <p class="fw-medium text-sm text-primary-light mt-12 mb-0">Balance: <span id="edu-stat-fees-balance">{{ $money($stats['feesOutstandingBalance'] ?? 0) }}</span></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xxl-4">
            <div class="card h-100">
                <div class="card-body p-0">
                    <div class="d-flex flex-wrap align-items-center justify-content-between px-20 py-16 border-bottom border-neutral-200">
                        <h6 class="text-lg mb-0">Operations Snapshot</h6>
                    </div>
                    <div class="p-20 d-flex flex-column gap-16">
                        <div class="d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center gap-10">
                                <span class="w-12-px h-12-px radius-2 bg-primary-600"></span>
                                <span class="text-neutral-600">Library Items</span>
                            </div>
                            <span class="fw-semibold text-primary-light" id="edu-stat-library">{{ $stats['libraryItems'] ?? 0 }}</span>
                        </div>
                        <div class="d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center gap-10">
                                <span class="w-12-px h-12-px radius-2 bg-warning-600"></span>
                                <span class="text-neutral-600">Overdue Loans</span>
                            </div>
                            <span class="fw-semibold text-primary-light" id="edu-stat-library-overdue">{{ $stats['libraryOverdue'] ?? 0 }}</span>
                        </div>
                        <div class="d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center gap-10">
                                <span class="w-12-px h-12-px radius-2 bg-success-600"></span>
                                <span class="text-neutral-600">Transport Routes</span>
                            </div>
                            <span class="fw-semibold text-primary-light" id="edu-stat-transport">{{ $stats['transportRoutes'] ?? 0 }}</span>
                        </div>
                        <div class="d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center gap-10">
                                <span class="w-12-px h-12-px radius-2 bg-danger-600"></span>
                                <span class="text-neutral-600">Inventory Low Stock</span>
                            </div>
                            <span class="fw-semibold text-primary-light" id="edu-stat-inventory-low">{{ $stats['inventoryLowStock'] ?? 0 }}</span>
                        </div>
                        <div class="d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center gap-10">
                                <span class="w-12-px h-12-px radius-2 bg-purple-600"></span>
                                <span class="text-neutral-600">Health Incidents</span>
                            </div>
                            <span class="fw-semibold text-primary-light" id="edu-stat-health">{{ $stats['healthIncidents'] ?? 0 }}</span>
                        </div>
                        <div class="d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center gap-10">
                                <span class="w-12-px h-12-px radius-2 bg-info-600"></span>
                                <span class="text-neutral-600">Immunizations Due</span>
                            </div>
                            <span class="fw-semibold text-primary-light" id="edu-stat-immunizations">{{ $stats['immunizationsDue'] ?? 0 }}</span>
                        </div>
                        <div class="d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center gap-10">
                                <span class="w-12-px h-12-px radius-2 bg-neutral-500"></span>
                                <span class="text-neutral-600">Staff Attendance</span>
                            </div>
                            <span class="fw-semibold text-primary-light" id="edu-stat-staff-attendance">{{ $stats['staffAttendanceToday'] ?? 0 }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row gy-4 mt-1">
    <div class="col-xxl-6">
        <div class="card h-100">
            <div class="card-body p-0">
                <div class="d-flex flex-wrap align-items-center justify-content-between px-20 py-16 border-bottom border-neutral-200">
                    <h6 class="text-lg mb-0">Invoice Status Mix</h6>
                    <span class="text-sm text-secondary-light">Fees overview</span>
                </div>
                <div class="p-20">
                    <div id="eduInvoiceStatusPie"></div>
                    <div class="mt-16 d-flex flex-wrap gap-12 justify-content-between">
                        <span class="text-sm text-secondary-light">Draft: <span class="fw-semibold text-primary-light" id="edu-invoice-draft">{{ $financeSnapshot['invoiceStatus']['draft'] ?? 0 }}</span></span>
                        <span class="text-sm text-secondary-light">Issued: <span class="fw-semibold text-primary-light" id="edu-invoice-issued">{{ $financeSnapshot['invoiceStatus']['issued'] ?? 0 }}</span></span>
                        <span class="text-sm text-secondary-light">Partially Paid: <span class="fw-semibold text-primary-light" id="edu-invoice-partial">{{ $financeSnapshot['invoiceStatus']['partially_paid'] ?? 0 }}</span></span>
                        <span class="text-sm text-secondary-light">Paid: <span class="fw-semibold text-primary-light" id="edu-invoice-paid">{{ $financeSnapshot['invoiceStatus']['paid'] ?? 0 }}</span></span>
                        <span class="text-sm text-secondary-light">Overdue: <span class="fw-semibold text-primary-light" id="edu-invoice-overdue">{{ $financeSnapshot['invoiceStatus']['overdue'] ?? 0 }}</span></span>
                        <span class="text-sm text-secondary-light">Cancelled: <span class="fw-semibold text-primary-light" id="edu-invoice-cancelled">{{ $financeSnapshot['invoiceStatus']['cancelled'] ?? 0 }}</span></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xxl-6">
        <div class="card h-100">
            <div class="card-body p-0">
                <div class="d-flex flex-wrap align-items-center justify-content-between px-20 py-16 border-bottom border-neutral-200">
                    <h6 class="text-lg mb-0">Income vs Expenses</h6>
                    <span class="text-sm text-secondary-light">Last 6 months</span>
                </div>
                <div class="p-20">
                    <div id="eduIncomeExpenseBar"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row gy-4 mt-1">
    <div class="col-xxl-6">
        <div class="card h-100">
            <div class="card-body p-0">
                <div class="d-flex flex-wrap align-items-center justify-content-between px-20 py-16 border-bottom border-neutral-200">
                    <h6 class="text-lg mb-0">Invoices Trend</h6>
                    <span class="text-sm text-secondary-light">Monthly volume</span>
                </div>
                <div class="p-20">
                    <div id="eduInvoiceHistogram"></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xxl-6">
        <div class="card h-100">
            <div class="card-body p-0">
                <div class="d-flex flex-wrap align-items-center justify-content-between px-20 py-16 border-bottom border-neutral-200">
                    <h6 class="text-lg mb-0">Attendance Heatmap</h6>
                    <span class="text-sm text-secondary-light">Last 4 weeks</span>
                </div>
                <div class="p-20">
                    <div id="eduAttendanceHeatmap"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row gy-4 mt-1">
    <div class="col-xxl-6">
        <div class="card h-100">
            <div class="card-body p-0">
                <div class="d-flex flex-wrap align-items-center justify-content-between px-20 py-16 border-bottom border-neutral-200">
                    <h6 class="text-lg mb-0">Latest Notices</h6>
                    <span class="text-sm text-secondary-light" id="edu-stat-notices">{{ $stats['notices'] ?? $recentNotices->count() }}</span>
                </div>
                <div class="p-20">
                    <div class="d-flex flex-column gap-16">
                        @forelse ($recentNotices as $notice)
                            <div class="d-flex align-items-start justify-content-between gap-16">
                                <div>
                                    <h6 class="text-md fw-semibold mb-4">{{ $notice->title }}</h6>
                                    <p class="mb-0 text-sm text-secondary-light">{{ \Illuminate\Support\Str::limit(strip_tags($notice->content ?? ''), 100) }}</p>
                                </div>
                                <span class="text-xs text-secondary-light flex-shrink-0">{{ optional($notice->created_at)->format('d M') }}</span>
                            </div>
                        @empty
                            <div class="text-secondary-light">No notices published.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xxl-6">
        <div class="card h-100">
            <div class="card-body p-0">
                <div class="d-flex flex-wrap align-items-center justify-content-between px-20 py-16 border-bottom border-neutral-200">
                    <h6 class="text-lg mb-0">Upcoming Events</h6>
                    <span class="text-sm text-secondary-light" id="edu-stat-events">{{ $stats['events'] ?? $upcomingEvents->count() }}</span>
                </div>
                <div class="p-20">
                    <div class="d-flex flex-column gap-16">
                        @forelse ($upcomingEvents as $event)
                            <div class="d-flex align-items-center justify-content-between gap-16">
                                <div>
                                    <h6 class="text-md fw-semibold mb-4">{{ $event->title }}</h6>
                                    <p class="mb-0 text-sm text-secondary-light">{{ $event->location ?: 'Campus' }}</p>
                                </div>
                                <span class="badge bg-info-focus text-info-main flex-shrink-0">{{ optional($event->starts_at)->format('d M') }}</span>
                            </div>
                        @empty
                            <div class="text-secondary-light">No upcoming events.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
    <script>
        window.Cocoty = window.Cocoty || {};
        window.Cocoty.eduAdminDashboard = {
            stats: @json($stats),
            financeSnapshot: @json($financeSnapshot),
            attendanceHeatmap: @json($attendanceHeatmap),
        };
    </script>
@endpush
