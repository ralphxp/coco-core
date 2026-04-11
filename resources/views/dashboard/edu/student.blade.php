@php
    $student = $student ?? null;
    $stats = $stats ?? [];
    $reports = $reports ?? collect();
    $schedule = $schedule ?? collect();
    $recentNotices = $recentNotices ?? collect();
    $upcomingEvents = $upcomingEvents ?? collect();
    $attendanceRate = $stats['attendanceRate'] ?? 0;
    $attendanceTotal = $stats['attendanceTotal'] ?? 0;
    $attendancePresent = $stats['attendancePresent'] ?? 0;
    $studentEditUrl = $student ? route('students.edit', $student->id) : '#';
    $dayLabels = [
        'mon' => 'Monday',
        'tue' => 'Tuesday',
        'wed' => 'Wednesday',
        'thu' => 'Thursday',
        'fri' => 'Friday',
        'sat' => 'Saturday',
        'sun' => 'Sunday',
    ];
@endphp

<div class="breadcrumb d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
    <div>
        <h6 class="fw-semibold mb-0">Dashboard</h6>
        <p class="text-neutral-600 mt-4 mb-0">Student -> Track classes, attendance, fees, and campus updates.</p>
    </div>
    <span class="badge bg-primary-50 text-primary-600" id="eduStudentRealtimeStatus">Realtime ready</span>
</div>

<div class="mt-24">
    <div class="row gy-4">
        <div class="col-xxl-4">
            <div class="card radius-12 border-0 h-100">
                <div class="card-body p-24 d-flex gap-16 flex-sm-nowrap flex-wrap">
                    <div class="radius-8 overflow-hidden position-relative z-1 py-32 px-20 text-center d-flex justify-content-center align-items-center flex-grow-1">
                        <img src="assets/images/bg/edit-profile-bg.png" alt="BG Image" class="position-absolute start-0 top-0 w-100 h-100 z-n1">
                        <div>
                            <span class="mb-12">
                                <img src="{{ $student?->photo_url ?? 'assets/images/thumbs/studnt-edit-profile-img.png' }}" alt="Profile Photo" class="rounded-circle object-fit-cover">
                            </span>
                            <h6 class="text-white">{{ $student?->full_name ?? user()->name }}</h6>
                            <span class="text-white text-lg d-block">
                                Class:
                                {{ $student?->class?->name ?? $student?->class_name ?? 'N/A' }}
                                {{ $student?->class?->section?->name ?? '' }}
                            </span>
                            <span class="text-white text-lg d-block">Admission: {{ $student?->admission_number ?? 'N/A' }}</span>
                            <div class="mt-12">
                                <a href="{{ $studentEditUrl }}"
                                    class="px-20 py-8 text-white bg-white bg-opacity-10 radius-6 fw-medium text-lg">
                                    Update Profile
                                </a>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex flex-column gap-20 flex-grow-1 justify-content-between">
                        <div class="radius-8 py-24 px-24 text-start d-flex align-items-center gap-12 bg-purple-100">
                            <span class="w-48-px h-48-px d-inline-flex justify-content-center align-items-center rounded-circle border border-purple-300 bg-purple-200">
                                <img src="assets/images/icons/teacher-widget-icon1.png" alt="Events">
                            </span>
                            <div>
                                <span class="text-secondary-light fw-medium d-block">Upcoming Events</span>
                                <h5 class="text-primary-light" id="edu-student-events-count">{{ $upcomingEvents->count() }}</h5>
                            </div>
                        </div>
                        <div class="radius-8 py-24 px-24 text-start d-flex align-items-center gap-12 bg-success-100">
                            <span class="w-48-px h-48-px d-inline-flex justify-content-center align-items-center rounded-circle border border-success-300 bg-success-200">
                                <img src="assets/images/icons/teacher-widget-icon2.png" alt="Notices">
                            </span>
                            <div>
                                <span class="text-secondary-light fw-medium d-block">Notices</span>
                                <h5 class="text-primary-light" id="edu-student-notice-count">{{ $recentNotices->count() }}</h5>
                            </div>
                        </div>
                        <div class="radius-8 py-24 px-24 text-start d-flex align-items-center gap-12 bg-primary-100">
                            <span class="w-48-px h-48-px d-inline-flex justify-content-center align-items-center rounded-circle border border-primary-300 bg-primary-200">
                                <img src="assets/images/icons/teacher-widget-icon3.png" alt="Attendance">
                            </span>
                            <div>
                                <span class="text-secondary-light fw-medium d-block">Attendance Rate</span>
                                <h5 class="text-primary-light" id="edu-student-attendance-rate">{{ $attendanceRate }}%</h5>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xxl-4 col-lg-6">
            <div class="card radius-12 border-0 h-100">
                <div class="d-flex align-items-center flex-wrap gap-2 justify-content-between py-12 px-20 border-bottom border-neutral-200">
                    <h6 class="mb-2 fw-bold text-lg">Attendance (Last 30 Days)</h6>
                </div>
                <div class="card-body py-24">
                    <div class="text-center mb-20">
                        <h4 class="mb-4" id="edu-student-attendance-present">{{ $attendancePresent }}</h4>
                        <p class="text-secondary-light mb-0">Present out of <span id="edu-student-attendance-total">{{ $attendanceTotal }}</span> records</p>
                    </div>
                    <div class="progress radius-4" style="height: 12px;">
                        <div class="progress-bar bg-success" role="progressbar"
                            style="width: {{ $attendanceRate }}%" aria-valuenow="{{ $attendanceRate }}" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                    <div class="d-flex justify-content-between mt-8">
                        <span class="text-sm text-secondary-light">Attendance Rate</span>
                        <span class="text-sm fw-semibold text-primary-light">{{ $attendanceRate }}%</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xxl-4 col-lg-6">
            <div class="card radius-12 border-0 h-100">
                <div class="d-flex align-items-center flex-wrap gap-2 justify-content-between py-12 px-20 border-bottom border-neutral-200">
                    <h6 class="mb-2 fw-bold text-lg">Student Snapshot</h6>
                </div>
                <div class="card-body d-flex flex-column gap-16">
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="text-secondary-light">Outstanding Invoices</span>
                        <span class="fw-semibold text-primary-light" id="edu-student-outstanding-count">{{ $stats['outstandingInvoices'] ?? 0 }}</span>
                    </div>
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="text-secondary-light">Outstanding Balance</span>
                        <span class="fw-semibold text-primary-light" id="edu-student-outstanding-balance">{{ number_format((float) ($stats['outstandingBalance'] ?? 0), 2) }}</span>
                    </div>
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="text-secondary-light">Health Visits (90 days)</span>
                        <span class="fw-semibold text-primary-light" id="edu-student-health-visits">{{ $stats['healthVisits'] ?? 0 }}</span>
                    </div>
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="text-secondary-light">Immunizations Due</span>
                        <span class="fw-semibold text-primary-light" id="edu-student-immunizations">{{ $stats['immunizationsDue'] ?? 0 }}</span>
                    </div>
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="text-secondary-light">Library Loans</span>
                        <span class="fw-semibold text-primary-light" id="edu-student-library">{{ $stats['libraryLoans'] ?? 0 }}</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xxl-4 col-lg-6">
            <div class="card radius-12 border-0 h-100">
                <div class="d-flex align-items-center flex-wrap gap-2 justify-content-between py-12 px-20 border-bottom border-neutral-200">
                    <h6 class="mb-2 fw-bold text-lg">Upcoming Classes</h6>
                </div>
                <div class="card-body pe-0 py-8">
                    <div class="d-flex flex-column max-h-390-px overflow-y-auto scroll-sm pe-20">
                        @forelse ($schedule as $slot)
                            <div class="d-flex align-items-center justify-content-between gap-3 py-10 border-bottom">
                                <div class="flex-grow-1">
                                    <h6 class="text-lg mb-4 fw-medium">{{ $slot->subject?->name ?? 'Subject' }}</h6>
                                    <div class="d-flex align-items-center gap-8">
                                        <span class="d-flex">
                                            <i class="ri-calendar-event-line"></i>
                                        </span>
                                        <span class="text-sm text-secondary-light fw-medium">
                                            {{ $dayLabels[$slot->day_of_week] ?? ucfirst($slot->day_of_week) }}
                                            • {{ \Illuminate\Support\Str::of($slot->start_time)->substr(0, 5) }} -
                                            {{ \Illuminate\Support\Str::of($slot->end_time)->substr(0, 5) }}
                                        </span>
                                    </div>
                                    @if ($slot->staff?->full_name)
                                        <div class="text-sm text-secondary-light">Teacher: {{ $slot->staff->full_name }}</div>
                                    @endif
                                </div>
                                <div>
                                    <span class="bg-primary-100 text-primary-600 px-16 py-4 radius-4 fw-medium text-sm">
                                        Period {{ $slot->period_number }}
                                    </span>
                                </div>
                            </div>
                        @empty
                            <div class="text-secondary-light">No timetable slots yet.</div>
                        @endforelse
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
                    <span class="text-sm text-secondary-light" id="edu-student-report-count">{{ $reports->count() }}</span>
                </div>
                <div class="p-20">
                    <div class="d-flex flex-column gap-16">
                        @forelse ($reports as $report)
                            @php
                                $summary = $report->payload['summary'] ?? [];
                                $averageScore = $summary['average_score'] ?? null;
                                $term = $report->payload['academic_term']['name'] ?? $report->academicTerm?->name;
                                $year = $report->payload['academic_year']['name'] ?? $report->academicYear?->name;
                            @endphp
                            <div class="d-flex align-items-center justify-content-between gap-16">
                                <div>
                                    <h6 class="text-md fw-semibold mb-4">Report Card</h6>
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
        window.Cocoty.eduStudentDashboard = {
            studentId: @json($student?->id),
            stats: @json($stats),
        };
    </script>
@endpush
