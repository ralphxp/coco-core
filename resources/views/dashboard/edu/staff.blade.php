@props(['staff'])
@php
    $attendance = $staff->attendances->groupBy('status');
    $presents = $attendance['present'] ?? collect();
    $absents = $attendance['adsent'] ?? collect();
    $lates = $attendance['late'] ?? collect();
    $leaves = $attendance['on_leave'] ?? collect();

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
                                            @php
                                                $total = 0;
                                            @endphp
                                            @foreach ($staff->subjects as $sub)
                                                {{ $total += $sub->syllabi?->count() }}
                                            @endforeach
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
                                            @php
                                                $total = 0;
                                            @endphp
                                            @foreach ($staff->classes as $class)
                                                {{ $total += $class->students?->count() }}
                                            @endforeach
                                        </h5>
                                    </div>
                                </div>
                                <div class="col-sm-6 col-xs-6">
                                    <div class="radius-8 py-24 px-16 text-center bg-info-100">
                                        <span
                                            class="w-48-px h-48-px d-inline-flex justify-content-center align-items-center rounded-circle border border-info-300 bg-info-200">
                                            <img src="assets/images/icons/lms-icon-1.png" alt="User Icon">
                                        </span>
                                        <span class="text-secondary-light fw-medium d-block mt-12">Total
                                            Books</span>
                                        <h5 class="text-primary-light">0</h5>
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
                            <div class="d-flex align-items-start gap-16">
                                Not available
                            </div>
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
                            <div class="d-flex align-items-center justify-content-between gap-16">
                                Not Available
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Upcoming Events End -->

        <!-- Calendar start -->
        <div class="col-xxl-4 col-lg-6">
            <div class="card h-100">
                <div class="card-body p-0">
                    <div
                        class="d-flex flex-wrap align-items-center justify-content-between px-20 py-16 border-bottom border-neutral-200">
                        <h6 class="text-lg mb-0">Calendar</h6>
                    </div>
                    <div class="p-20">
                        <div class="calendar style-big">
                            <div class="calendar__header">
                                <button type="button" class="calendar__arrow left">
                                    <i class="ri-arrow-left-s-line"></i>
                                </button>
                                <p class="display text-md text-secondary-light fw-semibold mb-0">""</p>
                                <button type="button" class="calendar__arrow right">
                                    <i class="ri-arrow-right-s-line"></i>
                                </button>
                            </div>

                            <div class="calendar__week week">
                                <div class="calendar__week-text">Su</div>
                                <div class="calendar__week-text">Mo</div>
                                <div class="calendar__week-text">Tu</div>
                                <div class="calendar__week-text">We</div>
                                <div class="calendar__week-text">Th</div>
                                <div class="calendar__week-text">Fr</div>
                                <div class="calendar__week-text">Sa</div>
                            </div>
                            <div class="days"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Calendar end -->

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
                                        {{ $leave->start_end?->format('d M, Y') }}</span>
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

        // ============================= Calendar Js Start =================================
        let display = document.querySelector(".display");
        let days = document.querySelector(".days");
        let previous = document.querySelector(".left");
        let next = document.querySelector(".right");

        let date = new Date();

        let year = date.getFullYear();
        let month = date.getMonth();

        function displayCalendar() {
            const firstDay = new Date(year, month, 1);

            const lastDay = new Date(year, month + 1, 0);

            const firstDayIndex = firstDay.getDay(); //4

            const numberOfDays = lastDay.getDate(); //31

            let formattedDate = date.toLocaleString("en-US", {
                month: "long",
                year: "numeric"
            });

            display.innerHTML = `${formattedDate}`;

            for (let x = 1; x <= firstDayIndex; x++) {
                const div = document.createElement("div");
                div.innerHTML += "";

                days.appendChild(div);
            }

            for (let i = 1; i <= numberOfDays; i++) {
                let div = document.createElement("div");
                let currentDate = new Date(year, month, i);

                div.dataset.date = currentDate.toDateString();

                div.innerHTML += i;
                days.appendChild(div);
                if (
                    currentDate.getFullYear() === new Date().getFullYear() &&
                    currentDate.getMonth() === new Date().getMonth() &&
                    currentDate.getDate() === new Date().getDate()
                ) {
                    div.classList.add("current-date");
                }
            }
        }

        // Call the function to display the calendar
        displayCalendar();

        previous.addEventListener("click", () => {
            days.innerHTML = "";

            if (month < 0) {
                month = 11;
                year = year - 1;
            }
            month = month - 1;
            date.setMonth(month);
            displayCalendar();
        });

        next.addEventListener("click", () => {
            days.innerHTML = "";

            if (month > 11) {
                month = 0;
                year = year + 1;
            }

            month = month + 1;
            date.setMonth(month);

            displayCalendar();
        });
        // ============================= Calendar Js End =================================
    </script>
@endpush
