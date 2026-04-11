@props(['staff', 'schedule' => collect(), 'recentNotices' => collect(), 'upcomingEvents' => collect()])
@php
    $attendance = $staff->attendances->groupBy('status');
    $presents = $attendance['present'] ?? collect();
    $absents = $attendance['absent'] ?? $attendance['adsent'] ?? collect();
    $lates = $attendance['late'] ?? collect();
    $leaves = $attendance['on_leave'] ?? collect();
    $totalStudents = $staff->classes?->sum(fn ($class) => $class->students?->count() ?? 0) ?? 0;
    $totalSyllabi = $staff->subjects?->sum(fn ($subject) => $subject->syllabi?->count() ?? 0) ?? 0;
    $totalClasses = $staff->classes?->count() ?? 0;
    $formatTime = function ($time) {
        if (!$time) {
            return null;
        }
        try {
            return \Illuminate\Support\Carbon::createFromFormat('H:i', $time)->format('g:i A');
        } catch (\Throwable $e) {
            try {
                return \Illuminate\Support\Carbon::createFromFormat('H:i:s', $time)->format('g:i A');
            } catch (\Throwable $e) {
                return $time;
            }
        }
    };
    $dayLabels = [
        'mon' => 'Monday',
        'tue' => 'Tuesday',
        'wed' => 'Wednesday',
        'thu' => 'Thursday',
        'fri' => 'Friday',
        'sat' => 'Saturday',
        'sun' => 'Sunday',
    ];

    $statusLabel = function ($status) {
        switch ($status) {
            case 'pending':
                return 'warning';
            case 'approved':
                return 'success';
            default:
                return 'danger';
        }
    };
@endphp
<div class="breadcrumb d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
    <div class="">
        <h6 class="fw-semibold mb-0">Dashboard</h6>
        <p class="text-neutral-600 mt-4 mb-0">Teacher -> Manage subjects, students, and assignments efficiently from a
            centralized teacher.</p>
    </div>
    <span class="badge bg-primary-50 text-primary-600" id="eduTeacherRealtimeStatus">Realtime ready</span>
</div>


<div class="mt-24">
    <div class="row gy-4">

        <!-- Dashboard widgets start -->
        <div class="col-xxl-7">
            <div class="card radius-12 border-0 h-100">
                <div class="card-body p-24">
                    <div class="row g-3">
                        <div class="col-md-5">
                            <div
                                class="radius-8 overflow-hidden position-relative z-1 h-100 py-32 px-20 text-center d-flex justify-content-center align-items-center">
                                <img src="assets/images/bg/edit-profile-bg.png" alt="BG Image"
                                    class="position-absolute start-0 top-0 w-100 h-100 object-fit-cover z-n1">
                                <div class="">
                                    <span class="mb-12">
                                        <img src="assets/images/thumbs/edit-profile-img.png" alt="BG Image"
                                            class="rounded-circle object-fit-cover">
                                    </span>
                                    <h6 class="text-white">{{ user()->name }}</h6>
                                    <span class="text-white text-lg d-block">Class: @forelse ($staff->classes as $class)
                                            {{ $class->name }} {{ $class->section?->name }},
                                        @empty
                                            {{ _('N/A') }}
                                        @endforelse
                                    </span>
                                    <span
                                        class="text-white text-lg d-block">{{ \Str::plural('Subject', $staff->subjects?->count() ?? 0) }}:
                                        @foreach ($staff->subjects as $subject)
                                            {{ $subject->name }}
                                        @endforeach
                                    </span>
                                    <div class="mt-12">
                                        <a href="{{ route('staff.details', $staff->user_id) }}"
                                            class="px-20 py-8 text-white bg-white bg-opacity-10 radius-6 fw-medium text-lg">
                                            Profile</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-7">
                            <div class="row g-3">
                                <div class="col-sm-6 col-xs-6">
                                    <div class="radius-8 py-24 px-16 text-center bg-purple-100">
                                        <span
                                            class="w-48-px h-48-px d-inline-flex justify-content-center align-items-center rounded-circle border border-purple-300 bg-purple-200">
                                            <img src="assets/images/icons/teacher-widget-icon1.png" alt="User Icon">
                                        </span>
                                        <span class="text-secondary-light fw-medium d-block mt-12">Total
                                            Subjects</span>
                                        <h5 class="text-primary-light">
                                            {{ $staff->subjects?->count() ?? 0 }}
                                        </h5>
                                    </div>
                                </div>
                                <div class="col-sm-6 col-xs-6">
                                    <div class="radius-8 py-24 px-16 text-center bg-success-100">
                                        <span
                                            class="w-48-px h-48-px d-inline-flex justify-content-center align-items-center rounded-circle border border-success-300 bg-success-200">
                                            <img src="assets/images/icons/teacher-widget-icon2.png" alt="User Icon">
                                        </span>
                                        <span class="text-secondary-light fw-medium d-block mt-12">Total
                                            Syllabi</span>
                                        <h5 class="text-primary-light">
                                            {{ $totalSyllabi }}
                                        </h5>
                                    </div>
                                </div>
                                <div class="col-sm-6 col-xs-6">
                                    <div class="radius-8 py-24 px-16 text-center bg-primary-100">
                                        <span
                                            class="w-48-px h-48-px d-inline-flex justify-content-center align-items-center rounded-circle border border-primary-300 bg-primary-200">
                                            <img src="assets/images/icons/teacher-widget-icon3.png" alt="User Icon">
                                        </span>
                                        <span class="text-secondary-light fw-medium d-block mt-12">Total
                                            Students</span>
                                        <h5 class="text-primary-light">
                                            {{ $totalStudents }}
                                        </h5>
                                    </div>
                                </div>
                                <div class="col-sm-6 col-xs-6">
                                    <div class="radius-8 py-24 px-16 text-center bg-info-100">
                                        <span
                                            class="w-48-px h-48-px d-inline-flex justify-content-center align-items-center rounded-circle border border-info-300 bg-info-200">
                                            <img src="assets/images/icons/lms-icon-1.png" alt="User Icon">
                                        </span>
                                        <span class="text-secondary-light fw-medium d-block mt-12">Assigned
                                            Classes</span>
                                        <h5 class="text-primary-light">{{ $totalClasses }}</h5>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Dashboard widgets end -->

        <!-- User activity Start -->
        <div class="col-xxl-5">
            <div class="card radius-12 border-0 h-100">
                <div
                    class="d-flex align-items-center flex-wrap gap-2 justify-content-between py-12 px-20 border-bottom border-neutral-200">
                    <h6 class="mb-2 fw-bold text-lg">Attendance</h6>
                    <select class="form-select bg-base form-select-sm w-auto radius-8">
                        <option>Yearly</option>
                        <option>Monthly</option>
                        <option>Weekly</option>
                        <option>Today</option>
                    </select>
                </div>
                <div class="card-body py-24 d-flex flex-column justify-content-center">
                    <div class="d-flex align-items-center gap-20 flex-sm-nowrap flex-wrap justify-content-around">
                        <div class="d-flex flex-column gap-12">
                            <div class="d-flex align-items-center gap-12">
                                <div class="">
                                    <span class="w-20-px h-20-px bg-primary-600 rounded-circle position-relative">
                                        <span
                                            class="w-10-px h-10-px bg-white rounded-circle position-absolute top-50 start-50 translate-middle"></span>
                                    </span>
                                </div>
                                <div class="">
                                    <h6 class="mb-0">{{ $presents->count() }}</h6>
                                    <p class="text-secondary-light text-sm mb-0">Present</p>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-12">
                                <div class="">
                                    <span class="w-20-px h-20-px bg-warning-600 rounded-circle position-relative">
                                        <span
                                            class="w-10-px h-10-px bg-white rounded-circle position-absolute top-50 start-50 translate-middle"></span>
                                    </span>
                                </div>
                                <div class="">
                                    <h6 class="mb-0">{{ $leaves->count() }}</h6>
                                    <p class="text-secondary-light text-sm mb-0">Leave </p>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-12">
                                <div class="">
                                    <span class="w-20-px h-20-px bg-success rounded-circle position-relative">
                                        <span
                                            class="w-10-px h-10-px bg-white rounded-circle position-absolute top-50 start-50 translate-middle"></span>
                                    </span>
                                </div>
                                <div class="">
                                    <h6 class="mb-0">{{ $lates->count() }}</h6>
                                    <p class="text-secondary-light text-sm mb-0">Late</p>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-12">
                                <div class="">
                                    <span class="w-20-px h-20-px bg-purple rounded-circle position-relative">
                                        <span
                                            class="w-10-px h-10-px bg-white rounded-circle position-absolute top-50 start-50 translate-middle"></span>
                                    </span>
                                </div>
                                <div class="">
                                    <h6 class="mb-0">{{ $absents->count() }}</h6>
                                    <p class="text-secondary-light text-sm mb-0">Absent</p>
                                </div>
                            </div>
                        </div>
                        <div class="text-center">
                            <div id="userOverviewDonutChart" class="apexcharts-tooltip-z-none"></div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
        <!-- User activity End -->

        <!-- Notice Board start -->
        <div class="col-xxl-4 col-lg-6">
            <div class="card h-100">
                <div class="card-body p-0">
                    <div
                        class="d-flex flex-wrap align-items-center justify-content-between px-20 py-16 border-bottom border-neutral-200">
                        <h6 class="text-lg mb-0">Notice Board</h6>
                        <div class="dropdown">
                            <button type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <iconify-icon icon="entypo:dots-three-vertical"
                                    class="icon text-secondary-light"></iconify-icon>
                            </button>
                            <ul class="dropdown-menu p-12 border bg-base shadow">
                                <li>
                                    <button type="button"
                                        class="dropdown-item px-16 py-8 rounded text-secondary-light bg-hover-neutral-200 text-hover-neutral-900 d-flex align-items-center gap-10"
                                        data-bs-toggle="modal" data-bs-target="#exampleModalView">
                                        <iconify-icon icon="hugeicons:view"
                                            class="icon text-lg line-height-1"></iconify-icon>
                                        View
                                    </button>
                                </li>
                                <li>
                                    <button type="button"
                                        class="dropdown-item px-16 py-8 rounded text-secondary-light bg-hover-neutral-200 text-hover-neutral-900 d-flex align-items-center gap-10"
                                        data-bs-toggle="modal" data-bs-target="#exampleModalEdit">
                                        <iconify-icon icon="lucide:edit"
                                            class="icon text-lg line-height-1"></iconify-icon>
                                        Edit
                                    </button>
                                </li>
                                <li>
                                    <button type="button"
                                        class="delete-item dropdown-item px-16 py-8 rounded text-secondary-light bg-hover-danger-100 text-hover-danger-600 d-flex align-items-center gap-10"
                                        data-bs-toggle="modal" data-bs-target="#exampleModalDelete">
                                        <iconify-icon icon="fluent:delete-24-regular"
                                            class="icon text-lg line-height-1"></iconify-icon>
                                        Delete
                                    </button>
                                </li>
                            </ul>
                        </div>
                    </div>
                    <div class="ps-20 pt-20 pb-20">
                        <div class="pe-20 d-flex flex-column gap-20 max-h-462-px overflow-y-auto scroll-sm">
                            @forelse ($recentNotices as $notice)
                                <div class="d-flex align-items-start gap-16 justify-content-between">
                                    <div>
                                        <h6 class="text-md fw-semibold mb-4">{{ $notice->title }}</h6>
                                        <p class="mb-0 text-sm text-secondary-light">
                                            {{ \Illuminate\Support\Str::limit(strip_tags($notice->content ?? ''), 90) }}
                                        </p>
                                    </div>
                                    <span class="text-xs text-secondary-light flex-shrink-0">
                                        {{ optional($notice->created_at)->format('d M') }}
                                    </span>
                                </div>
                            @empty
                                <div class="text-secondary-light">No notices yet.</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Notice Board End -->

        <!-- Upcoming Events start -->
        <div class="col-xxl-4 col-lg-6">
            <div class="card h-100">
                <div class="card-body p-0">
                    <div
                        class="d-flex flex-wrap align-items-center justify-content-between px-20 py-16 border-bottom border-neutral-200">
                        <h6 class="text-lg mb-0">Upcoming Events</h6>
                    </div>
                    <div class="ps-20 pt-20 pb-20">
                        <div class="pe-20 d-flex flex-column gap-20 overflow-y-auto max-h-460-px scroll-sm">
                            @forelse ($upcomingEvents as $event)
                                <div class="d-flex align-items-center justify-content-between gap-16">
                                    <div>
                                        <h6 class="text-md fw-semibold mb-4">{{ $event->title }}</h6>
                                        <p class="mb-0 text-sm text-secondary-light">{{ $event->location ?: 'Campus' }}</p>
                                    </div>
                                    <span class="badge bg-info-focus text-info-main flex-shrink-0">
                                        {{ optional($event->starts_at)->format('d M') }}
                                    </span>
                                </div>
                            @empty
                                <div class="text-secondary-light">No upcoming events.</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Upcoming Events End -->

        <!-- Schedule start -->
        <div class="col-xxl-4 col-lg-6">
            <div class="card h-100">
                <div class="card-body p-0">
                    <div
                        class="d-flex flex-wrap align-items-center justify-content-between px-20 py-16 border-bottom border-neutral-200">
                        <h6 class="text-lg mb-0">Upcoming Periods</h6>
                    </div>
                    <div class="p-20">
                        <div class="d-flex flex-column max-h-390-px overflow-y-auto scroll-sm">
                            @forelse ($schedule as $slot)
                                <div
                                    class="d-flex align-items-center justify-content-between gap-3 py-10 border-bottom">
                                <div class="flex-grow-1">
                                    <h6 class="text-lg mb-4 fw-medium">
                                        {{ $slot->subject?->name ?? 'Subject' }}
                                    </h6>
                                    <div class="d-flex align-items-center gap-8">
                                        <span class="d-flex">
                                            <i class="ri-calendar-event-line"></i>
                                        </span>
                                        <span class="text-sm text-secondary-light fw-medium">
                                            {{ $dayLabels[$slot->day_of_week] ?? ucfirst($slot->day_of_week) }}
                                            @if ($formatTime($slot->start_time) || $formatTime($slot->end_time))
                                                • {{ $formatTime($slot->start_time) ?? '' }}
                                                @if ($formatTime($slot->end_time))
                                                    - {{ $formatTime($slot->end_time) }}
                                                @endif
                                            @endif
                                        </span>
                                    </div>
                                </div>
                                <div class="">
                                    <span
                                        class="bg-primary-100 text-primary-600 px-16 py-4 radius-4 fw-medium text-sm">
                                        {{ $slot->academicClass?->name ?? 'Class' }}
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
        <!-- Schedule end -->

        <!-- Recent Enrolled Courses Start -->
        <div class="col-xxl-8">
            <div class="card radius-12 border-0">
                <div
                    class="d-flex align-items-center flex-wrap gap-2 justify-content-between py-12 px-20 border-bottom border-neutral-200">
                    <h6 class="mb-2 fw-bold text-lg">Subjects</h6>
                    <div class="dropdown">
                        <button type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <iconify-icon icon="entypo:dots-three-vertical"
                                class="icon text-secondary-light"></iconify-icon>
                        </button>
                        <ul class="dropdown-menu p-12 border bg-base shadow">
                            <li>
                                <button type="button"
                                    class="dropdown-item px-16 py-8 rounded text-secondary-light bg-hover-neutral-200 text-hover-neutral-900 d-flex align-items-center gap-10"
                                    data-bs-toggle="modal" data-bs-target="#exampleModalView">
                                    <iconify-icon icon="hugeicons:view"
                                        class="icon text-lg line-height-1"></iconify-icon>
                                    View
                                </button>
                            </li>
                            <li>
                                <button type="button"
                                    class="dropdown-item px-16 py-8 rounded text-secondary-light bg-hover-neutral-200 text-hover-neutral-900 d-flex align-items-center gap-10"
                                    data-bs-toggle="modal" data-bs-target="#exampleModalEdit">
                                    <iconify-icon icon="lucide:edit"
                                        class="icon text-lg line-height-1"></iconify-icon>
                                    Edit
                                </button>
                            </li>
                            <li>
                                <button type="button"
                                    class="delete-item dropdown-item px-16 py-8 rounded text-secondary-light bg-hover-danger-100 text-hover-danger-600 d-flex align-items-center gap-10"
                                    data-bs-toggle="modal" data-bs-target="#exampleModalDelete">
                                    <iconify-icon icon="fluent:delete-24-regular"
                                        class="icon text-lg line-height-1"></iconify-icon>
                                    Delete
                                </button>
                            </li>
                        </ul>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive scroll-sm">
                        <table class="table bordered-table table-wrapped table-collapse mb-0 data-table"
                            id="dataTable" data-page-length='10'>
                            <thead>
                                <tr>
                                    <th scope="col">S/N</th>
                                    <th scope="col">Name</th>
                                    <td scope="col">Syllabus</td>
                                    <th scope="col">Class(s)</th>
                                    <th scope="col">No. Students</th>
                                    <th scope="col">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($staff?->subjects ?? collect() as $subject)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $subject->name }}</td>
                                        <td>
                                            <span class="badge bg-info">
                                                {{ $subject->syllabi?->count() ?? 0 }}
                                                {{ \Str::plural('Syllabus', $subject->syllabi?->count() ?? 0) }}
                                            </span>
                                        </td>
                                        <td>
                                            @foreach ($subject->classes as $class)
                                                <span class="badge bg-success">
                                                    {{ $class->name }} {{ $class->section?->name }}
                                                </span>
                                            @endforeach
                                        </td>
                                        <td>
                                            @php
                                                $total = 0;
                                            @endphp
                                            @foreach ($subject->classes as $class)
                                                @php $total += $class->students->count() @endphp
                                            @endforeach
                                            {{ $total }} {{ \Str::plural('student', $total) }}
                                        </td>
                                        <td>
                                            {{ $subject->status ?? 'active' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <!-- Recent Enrolled Courses End -->

        <!-- Leave Status start -->
        <div class="col-xxl-4">
            <div class="card radius-12 border-0 h-100">
                <div
                    class="d-flex align-items-center flex-wrap gap-2 justify-content-between py-12 px-20 border-bottom border-neutral-200">
                    <h6 class="mb-2 fw-bold text-lg">Leave Status</h6>
                    <select class="form-select bg-base form-select-sm w-auto radius-8">
                        <option>Yearly</option>
                        <option>Monthly</option>
                        <option>Weekly</option>
                        <option>Today</option>
                    </select>
                </div>
                <div class="card-body pe-0">
                    <div class="d-flex flex-column max-h-494-px overflow-y-auto scroll-sm pe-20">
                        @foreach ($staff->leaveRequests as $leave)
                            <div class="d-flex align-items-center justify-content-between gap-3 py-10 border-bottom">
                                <div class="flex-grow-1">
                                    <h6 class="text-lg mb-0 fw-medium">{{ $leave->reason }}</h6>
                                    <span class="text-sm text-secondary-light fw-medium">Date:
                                        {{ $leave->start_date?->format('d M, Y') }} to
                                        {{ $leave->end_date?->format('d M, Y') }}</span>
                                </div>
                                <div class="">
                                    <span
                                        class="bg-{{ $statusLabel($leave->status) }}-100 text-{{ $statusLabel($leave->status) }}-600 px-24 py-4 radius-4 fw-medium text-sm">{{ $leave->status }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
        <!-- Leave Status End -->

    </div>
</div>

@push('scripts')
    <script>
        // ================================ Users Overview Donut chart Start ================================ 
        var options = {
            series: [{{ $presents->count() }}, {{ $absents->count() }}, {{ $leaves->count() }},
                {{ $lates->count() }}
            ],
            colors: ['#487FFF', '#9935FE', '#FF9F29', "#45B369"],
            labels: ['present', 'absent', 'Leaves', 'Late'],
            legend: {
                show: false
            },
            chart: {
                type: 'donut',
                height: 270,
                sparkline: {
                    enabled: true // Remove whitespace
                },
                margin: {
                    top: 0,
                    right: 0,
                    bottom: 0,
                    left: 0
                },
                padding: {
                    top: 0,
                    right: 0,
                    bottom: 0,
                    left: 0
                }
            },
            stroke: {
                width: 0,
            },
            dataLabels: {
                enabled: false
            },
            responsive: [{
                breakpoint: 480,
                options: {
                    chart: {
                        width: 200
                    },
                    legend: {
                        position: 'bottom'
                    }
                }
            }],
        };

        var chart = new ApexCharts(document.querySelector("#userOverviewDonutChart"), options);
        chart.render();
        // ================================ Users Overview Donut chart End ================================ 
    </script>
    <script>
        window.Cocoty = window.Cocoty || {};
        window.Cocoty.eduTeacherDashboard = true;
    </script>
@endpush
