@php
    $children = $children ?? collect();
    $stats = $stats ?? [];
    $reports = $reports ?? collect();
    $recentNotices = $recentNotices ?? collect();
    $upcomingEvents = $upcomingEvents ?? collect();
@endphp

<div class="breadcrumb d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
    <div>
        <h6 class="fw-semibold mb-0">Dashboard</h6>
        <p class="text-neutral-600 mt-4 mb-0">Parent -> Track student progress, attendance, and academic performance in one place.</p>
    </div>
    <span class="badge bg-primary-50 text-primary-600" id="eduParentRealtimeStatus">Realtime ready</span>
</div>

<div class="mt-24">
    <div class="row gy-4">
        <div class="col-xxl-3 col-sm-6">
            <div class="card p-3 shadow-2 radius-8 h-100 border-0 gradient-bg-end-12">
                <div class="card-body p-0">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-1">
                        <div class="d-flex align-items-center gap-3">
                            <span class="mb-0 w-48-px h-48-px bg-warning-600 flex-shrink-0 text-white d-flex justify-content-center align-items-center rounded-circle h6 mb-0">
                                <img src="assets/images/icons/parent-widget-icon1.png" alt="Children">
                            </span>
                            <div>
                                <span class="fw-medium text-primary-light text-md">Children</span>
                            </div>
                        </div>
                    </div>
                    <div class="mt-16">
                        <h6 class="fw-semibold mb-0" id="edu-parent-children-count">{{ $stats['childrenCount'] ?? $children->count() }}</h6>
                        <p class="text-sm mb-0 mt-1 text-secondary-light">Linked student profiles</p>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xxl-3 col-sm-6">
            <div class="card p-3 shadow-2 radius-8 h-100 border-0 gradient-bg-end-13">
                <div class="card-body p-0">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-1">
                        <div class="d-flex align-items-center gap-3">
                            <span class="mb-0 w-48-px h-48-px bg-blue-600 flex-shrink-0 text-white d-flex justify-content-center align-items-center rounded-circle h6 mb-0">
                                <img src="assets/images/icons/parent-widget-icon1.png" alt="Attendance">
                            </span>
                            <div>
                                <span class="fw-medium text-primary-light text-md">Attendance Today</span>
                            </div>
                        </div>
                    </div>
                    <div class="mt-16">
                        <h6 class="fw-semibold mb-0" id="edu-parent-attendance">{{ $stats['attendanceToday'] ?? 0 }}</h6>
                        <p class="text-sm mb-0 mt-1 text-secondary-light">Present across children</p>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xxl-3 col-sm-6">
            <div class="card p-3 shadow-2 radius-8 h-100 border-0 gradient-bg-end-14">
                <div class="card-body p-0">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-1">
                        <div class="d-flex align-items-center gap-3">
                            <span class="mb-0 w-48-px h-48-px bg-purple-600 flex-shrink-0 text-white d-flex justify-content-center align-items-center rounded-circle h6 mb-0">
                                <img src="assets/images/icons/parent-widget-icon1.png" alt="Fees">
                            </span>
                            <div>
                                <span class="fw-medium text-primary-light text-md">Outstanding Invoices</span>
                            </div>
                        </div>
                    </div>
                    <div class="mt-16">
                        <h6 class="fw-semibold mb-0" id="edu-parent-invoice-count">{{ $stats['outstandingInvoices'] ?? 0 }}</h6>
                        <p class="text-sm mb-0 mt-1 text-secondary-light">Invoices pending payment</p>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xxl-3 col-sm-6">
            <div class="card p-3 shadow-2 radius-8 h-100 border-0 gradient-bg-end-15">
                <div class="card-body p-0">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-1">
                        <div class="d-flex align-items-center gap-3">
                            <span class="mb-0 w-48-px h-48-px bg-primary-600 flex-shrink-0 text-white d-flex justify-content-center align-items-center rounded-circle h6 mb-0">
                                <img src="assets/images/icons/parent-widget-icon1.png" alt="Health">
                            </span>
                            <div>
                                <span class="fw-medium text-primary-light text-md">Health Incidents</span>
                            </div>
                        </div>
                    </div>
                    <div class="mt-16">
                        <h6 class="fw-semibold mb-0" id="edu-parent-health">{{ $stats['healthIncidents'] ?? 0 }}</h6>
                        <p class="text-sm mb-0 mt-1 text-secondary-light">Last 30 days</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="mt-16">
        <div class="row gy-4">
            <div class="col-xxl-8">
                <div class="card radius-12 border-0 h-100">
                    <div class="d-flex align-items-center flex-wrap gap-2 justify-content-between py-12 px-20 border-bottom border-neutral-200">
                        <h6 class="mb-2 fw-bold text-lg">Children Overview</h6>
                        <span class="text-sm text-secondary-light">{{ $children->count() }} total</span>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive scroll-sm">
                            <table class="table bordered-table table-wrapped table-collapse mb-0">
                                <thead>
                                    <tr>
                                        <th scope="col">Student</th>
                                        <th scope="col">Class</th>
                                        <th scope="col">Admission</th>
                                        <th scope="col">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($children as $child)
                                        <tr>
                                            <td>
                                                <div class="fw-semibold text-primary-light">{{ $child->full_name ?? ($child->first_name.' '.$child->last_name) }}</div>
                                                <div class="text-sm text-secondary-light">{{ $child->email ?? 'No email' }}</div>
                                            </td>
                                            <td>{{ $child->class?->name ?? $child->class_name ?? 'N/A' }} {{ $child->class?->section?->name ?? '' }}</td>
                                            <td>{{ $child->admission_number ?? 'N/A' }}</td>
                                            <td>
                                                <span class="badge bg-success-focus text-success-main">{{ ucfirst($child->status ?? 'active') }}</span>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center text-secondary-light">No students linked yet.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xxl-4">
                <div class="card radius-12 border-0 h-100">
                    <div class="d-flex align-items-center flex-wrap gap-2 justify-content-between py-12 px-20 border-bottom border-neutral-200">
                        <h6 class="mb-2 fw-bold text-lg">Finance Summary</h6>
                    </div>
                    <div class="card-body d-flex flex-column gap-16">
                        <div class="d-flex align-items-center justify-content-between">
                            <span class="text-secondary-light">Outstanding Balance</span>
                            <span class="fw-semibold text-primary-light" id="edu-parent-balance">{{ number_format((float) ($stats['outstandingBalance'] ?? 0), 2) }}</span>
                        </div>
                        <div class="d-flex align-items-center justify-content-between">
                            <span class="text-secondary-light">Invoices Pending</span>
                            <span class="fw-semibold text-primary-light" id="edu-parent-invoice-count-summary">{{ $stats['outstandingInvoices'] ?? 0 }}</span>
                        </div>
                        <div class="d-flex align-items-center justify-content-between">
                            <span class="text-secondary-light">Notices</span>
                            <span class="fw-semibold text-primary-light" id="edu-parent-notices">{{ $recentNotices->count() }}</span>
                        </div>
                        <div class="d-flex align-items-center justify-content-between">
                            <span class="text-secondary-light">Upcoming Events</span>
                            <span class="fw-semibold text-primary-light" id="edu-parent-events">{{ $upcomingEvents->count() }}</span>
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
                    <h6 class="text-lg mb-0">Notice Board</h6>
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
                            <div class="text-secondary-light">No notices yet.</div>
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

<div class="row gy-4 mt-1">
    <div class="col-12">
        <div class="card h-100">
            <div class="card-body p-0">
                <div class="d-flex flex-wrap align-items-center justify-content-between px-20 py-16 border-bottom border-neutral-200">
                    <h6 class="text-lg mb-0">Reports</h6>
                    <span class="text-sm text-secondary-light" id="edu-parent-report-count">{{ $reports->count() }}</span>
                </div>
                <div class="p-20">
                    <div class="d-flex flex-column gap-16">
                        @forelse ($reports as $report)
                            @php
                                $summary = $report->payload['summary'] ?? [];
                                $averageScore = $summary['average_score'] ?? null;
                                $term = $report->payload['academic_term']['name'] ?? $report->academicTerm?->name;
                                $year = $report->payload['academic_year']['name'] ?? $report->academicYear?->name;
                                $studentName = $report->payload['student']['full_name'] ?? $report->student?->full_name ?? 'Student';
                            @endphp
                            <div class="d-flex align-items-center justify-content-between gap-16">
                                <div>
                                    <h6 class="text-md fw-semibold mb-4">{{ $studentName }}</h6>
                                    <p class="mb-0 text-sm text-secondary-light">
                                        {{ $year ?? 'Academic Year' }} • {{ $term ?? 'Term' }}
                                    </p>
                                </div>
                                <div class="text-end">
                                    <div class="fw-semibold text-primary-light">{{ $averageScore !== null ? number_format((float) $averageScore, 1) : '—' }}</div>
                                    <div class="text-xs text-secondary-light">Avg Score</div>
                                </div>
                            </div>
                        @empty
                            <div class="text-secondary-light">No reports yet.</div>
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
        window.Cocoty.eduParentDashboard = {
            childIds: @json($children->pluck('id')->filter()->values()),
            stats: @json($stats),
        };
    </script>
@endpush
