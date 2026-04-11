<?php
namespace Codizium\Core\Controllers\Edu;

use Codizium\Core\Controllers\BaseController;
use Codizium\Core\Models\Organization;
use Codizium\Core\Models\User;
use Illimi\Staff\Models\Staff;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DashboardController extends BaseController
{

    public function index(Organization $org)
    {
        $user = user();

        $payload = $this->buildDashboardPayload($user);

        if ($user->hasAnyRole(['teacher'])) {
            $user->staff = $this->teacher($user);
            $payload['teacherSchedule'] = $this->teacherSchedule($user->staff);
        }

        if ($user->hasAnyRole(['student'])) {
            $user->student = $this->student($user);
            $payload['studentStats'] = $this->studentStats($user->student);
            $payload['studentReports'] = $this->studentReports($user->student);
            $payload['studentSchedule'] = $this->studentSchedule($user->student);
        }

        if ($user->hasAnyRole(['parent'])) {
            $payload['children'] = $this->parentChildren($user);
            $payload['parentStats'] = $this->parentStats($payload['children']);
            $payload['parentReports'] = $this->parentReports($payload['children']);
        }

        return view('codizium-core::dashboard.edu.home', array_merge($payload, ['user' => $user]));
    }

    protected function teacher($user)
    {
        $staff = Staff::where(['user_id' => $user->id])->firstOrFail();

        return $staff->load(['subjects', 'classes', 'attendances', 'leaveRequests']);
    }

    protected function student($user)
    {
        if (!class_exists(\Illimi\Students\Models\Student::class)) {
            return null;
        }

        return \Illimi\Students\Models\Student::query()
            ->with(['class', 'parents'])
            ->where('user_id', $user->id)
            ->first();
    }

    protected function parentChildren($user): Collection
    {
        if (!class_exists(\Illimi\Students\Models\Student::class)) {
            return collect();
        }

        return \Illimi\Students\Models\Student::query()
            ->with(['class', 'parents'])
            ->whereHas('parents', fn ($query) => $query->where('users.id', $user->id))
            ->get();
    }

    protected function teacherSchedule($staff): Collection
    {
        if (!$staff || !class_exists(\Illimi\Operations\Models\TimetableSlot::class)) {
            return collect();
        }

        $query = \Illimi\Operations\Models\TimetableSlot::query()
            ->where('staff_id', $staff->id)
            ->with(['academicClass', 'subject']);

        if (class_exists(\Illimi\Operations\Models\Timetable::class)) {
            $query->whereHas('timetable', function ($builder) {
                $builder->where('status', 'published');
            });
        }

        return $this->orderTimetableQuery($query)
            ->limit(6)
            ->get();
    }

    protected function studentSchedule($student): Collection
    {
        if (!$student || !class_exists(\Illimi\Operations\Models\TimetableSlot::class)) {
            return collect();
        }

        $query = \Illimi\Operations\Models\TimetableSlot::query()
            ->where('class_id', $student->class_id)
            ->with(['academicClass', 'subject', 'staff']);

        if (class_exists(\Illimi\Operations\Models\Timetable::class)) {
            $query->whereHas('timetable', function ($builder) {
                $builder->where('status', 'published');
            });
        }

        return $this->orderTimetableQuery($query)
            ->limit(6)
            ->get();
    }

    protected function orderTimetableQuery($query)
    {
        return $query->orderByRaw("case day_of_week
            when 'mon' then 1
            when 'tue' then 2
            when 'wed' then 3
            when 'thu' then 4
            when 'fri' then 5
            when 'sat' then 6
            when 'sun' then 7
            else 8 end")
            ->orderBy('period_number');
    }

    protected function studentStats($student): array
    {
        if (!$student) {
            return [
                'attendanceTotal' => 0,
                'attendancePresent' => 0,
                'attendanceRate' => 0,
                'outstandingInvoices' => 0,
                'outstandingBalance' => 0,
                'healthVisits' => 0,
                'immunizationsDue' => 0,
                'libraryLoans' => 0,
            ];
        }

        $attendanceTotal = 0;
        $attendancePresent = 0;
        if (class_exists(\Illimi\Attendance\Models\AttendanceRecord::class)) {
            $attendanceTotal = \Illimi\Attendance\Models\AttendanceRecord::query()
                ->where('student_id', $student->id)
                ->whereDate('date', '>=', Carbon::today()->subDays(30))
                ->count();
            $attendancePresent = \Illimi\Attendance\Models\AttendanceRecord::query()
                ->where('student_id', $student->id)
                ->whereDate('date', '>=', Carbon::today()->subDays(30))
                ->where('status', 'present')
                ->count();
        }

        $outstandingInvoices = 0;
        $outstandingBalance = 0;
        if (class_exists(\Illimi\Fees\Models\Invoice::class)) {
            $outstandingInvoices = \Illimi\Fees\Models\Invoice::query()
                ->where('student_id', $student->id)
                ->where('status', '!=', 'paid')
                ->count();
            $outstandingBalance = (float) \Illimi\Fees\Models\Invoice::query()
                ->where('student_id', $student->id)
                ->where('status', '!=', 'paid')
                ->sum('balance');
        }

        $healthVisits = 0;
        if (class_exists(\Illimi\Health\Models\MedicalVisit::class)) {
            $healthVisits = \Illimi\Health\Models\MedicalVisit::query()
                ->where('student_id', $student->id)
                ->whereDate('visit_date', '>=', Carbon::today()->subDays(90))
                ->count();
        }

        $immunizationsDue = 0;
        if (class_exists(\Illimi\Health\Models\Immunization::class)) {
            $immunizationsDue = \Illimi\Health\Models\Immunization::query()
                ->where('student_id', $student->id)
                ->whereDate('due_date', '<=', Carbon::today()->addDays(14))
                ->count();
        }

        $libraryLoans = 0;
        if (class_exists(\Illimi\Operations\Models\LibraryLoan::class)) {
            $libraryLoans = \Illimi\Operations\Models\LibraryLoan::query()
                ->where('borrower_type', 'student')
                ->where('borrower_id', $student->id)
                ->whereIn('status', ['active', 'overdue'])
                ->count();
        }

        $attendanceRate = $attendanceTotal > 0
            ? round(($attendancePresent / $attendanceTotal) * 100, 1)
            : 0;

        return [
            'attendanceTotal' => $attendanceTotal,
            'attendancePresent' => $attendancePresent,
            'attendanceRate' => $attendanceRate,
            'outstandingInvoices' => $outstandingInvoices,
            'outstandingBalance' => $outstandingBalance,
            'healthVisits' => $healthVisits,
            'immunizationsDue' => $immunizationsDue,
            'libraryLoans' => $libraryLoans,
        ];
    }

    protected function parentStats(Collection $children): array
    {
        $childIds = $children->pluck('id')->filter()->values();
        if ($childIds->isEmpty()) {
            return [
                'childrenCount' => 0,
                'outstandingInvoices' => 0,
                'outstandingBalance' => 0,
                'attendanceToday' => 0,
                'healthIncidents' => 0,
            ];
        }

        $outstandingInvoices = 0;
        $outstandingBalance = 0;
        if (class_exists(\Illimi\Fees\Models\Invoice::class)) {
            $outstandingInvoices = \Illimi\Fees\Models\Invoice::query()
                ->whereIn('student_id', $childIds)
                ->where('status', '!=', 'paid')
                ->count();
            $outstandingBalance = (float) \Illimi\Fees\Models\Invoice::query()
                ->whereIn('student_id', $childIds)
                ->where('status', '!=', 'paid')
                ->sum('balance');
        }

        $attendanceToday = 0;
        if (class_exists(\Illimi\Attendance\Models\AttendanceRecord::class)) {
            $attendanceToday = \Illimi\Attendance\Models\AttendanceRecord::query()
                ->whereIn('student_id', $childIds)
                ->whereDate('date', Carbon::today())
                ->where('status', 'present')
                ->count();
        }

        $healthIncidents = 0;
        if (class_exists(\Illimi\Health\Models\HealthIncident::class)) {
            $healthIncidents = \Illimi\Health\Models\HealthIncident::query()
                ->whereIn('student_id', $childIds)
                ->whereDate('incident_date', '>=', Carbon::today()->subDays(30))
                ->count();
        }

        return [
            'childrenCount' => $childIds->count(),
            'outstandingInvoices' => $outstandingInvoices,
            'outstandingBalance' => $outstandingBalance,
            'attendanceToday' => $attendanceToday,
            'healthIncidents' => $healthIncidents,
        ];
    }

    protected function studentReports($student): Collection
    {
        if (!$student || !class_exists(\Illimi\Gradebook\Models\Report::class)) {
            return collect();
        }

        return \Illimi\Gradebook\Models\Report::query()
            ->where('student_id', $student->id)
            ->latest()
            ->limit(5)
            ->get();
    }

    protected function parentReports(Collection $children): Collection
    {
        $childIds = $children->pluck('id')->filter()->values();
        if ($childIds->isEmpty() || !class_exists(\Illimi\Gradebook\Models\Report::class)) {
            return collect();
        }

        return \Illimi\Gradebook\Models\Report::query()
            ->whereIn('student_id', $childIds)
            ->latest()
            ->limit(6)
            ->get();
    }

    protected function buildDashboardPayload(User $user): array
    {
        $stats = [
            'students' => 0,
            'staff' => 0,
            'classes' => 0,
            'subjects' => 0,
            'attendanceToday' => 0,
            'staffAttendanceToday' => 0,
            'feesOutstandingCount' => 0,
            'feesOutstandingBalance' => 0,
            'libraryItems' => 0,
            'libraryOverdue' => 0,
            'transportRoutes' => 0,
            'inventoryLowStock' => 0,
            'healthIncidents' => 0,
            'immunizationsDue' => 0,
            'notices' => 0,
            'events' => 0,
        ];

        $financeSnapshot = [
            'invoiceStatus' => [
                'draft' => 0,
                'issued' => 0,
                'partially_paid' => 0,
                'paid' => 0,
                'overdue' => 0,
                'cancelled' => 0,
            ],
            'invoiceMonthly' => [],
            'incomeMonthly' => [],
            'expenseMonthly' => [],
        ];

        $attendanceHeatmap = [
            'labels' => ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'],
            'series' => [],
        ];

        if (class_exists(\Illimi\Students\Models\Student::class)) {
            $stats['students'] = \Illimi\Students\Models\Student::query()->count();
        }

        if (class_exists(\Illimi\Staff\Models\Staff::class)) {
            $stats['staff'] = \Illimi\Staff\Models\Staff::query()->count();
        }

        if (class_exists(\Illimi\Academics\Models\AcademicClass::class)) {
            $stats['classes'] = \Illimi\Academics\Models\AcademicClass::query()->count();
        }

        if (class_exists(\Illimi\Academics\Models\Subject::class)) {
            $stats['subjects'] = \Illimi\Academics\Models\Subject::query()->count();
        }

        if (class_exists(\Illimi\Attendance\Models\AttendanceRecord::class)) {
            $stats['attendanceToday'] = \Illimi\Attendance\Models\AttendanceRecord::query()
                ->whereDate('date', Carbon::today())
                ->where('status', 'present')
                ->count();
        }

        if (class_exists(\Illimi\Attendance\Models\StaffAttendance::class)) {
            $stats['staffAttendanceToday'] = \Illimi\Attendance\Models\StaffAttendance::query()
                ->whereDate('date', Carbon::today())
                ->where('status', 'present')
                ->count();
        }

        if (class_exists(\Illimi\Fees\Models\Invoice::class)) {
            $stats['feesOutstandingCount'] = \Illimi\Fees\Models\Invoice::query()
                ->where('status', '!=', 'paid')
                ->count();
            $stats['feesOutstandingBalance'] = (float) \Illimi\Fees\Models\Invoice::query()
                ->where('status', '!=', 'paid')
                ->sum('balance');
        }

        if (class_exists(\Illimi\Operations\Models\LibraryItem::class)) {
            $stats['libraryItems'] = \Illimi\Operations\Models\LibraryItem::query()->count();
        }

        if (class_exists(\Illimi\Operations\Models\LibraryLoan::class)) {
            $stats['libraryOverdue'] = \Illimi\Operations\Models\LibraryLoan::query()
                ->where('status', 'overdue')
                ->count();
        }

        if (class_exists(\Illimi\Operations\Models\TransportRoute::class)) {
            $stats['transportRoutes'] = \Illimi\Operations\Models\TransportRoute::query()->count();
        }

        if (class_exists(\Illimi\Operations\Models\InventoryItem::class)) {
            $stats['inventoryLowStock'] = \Illimi\Operations\Models\InventoryItem::query()
                ->whereColumn('quantity', '<=', 'reorder_level')
                ->count();
        }

        if (class_exists(\Illimi\Health\Models\HealthIncident::class)) {
            $stats['healthIncidents'] = \Illimi\Health\Models\HealthIncident::query()
                ->whereDate('incident_date', '>=', Carbon::today()->subDays(7))
                ->count();
        }

        if (class_exists(\Illimi\Health\Models\Immunization::class)) {
            $stats['immunizationsDue'] = \Illimi\Health\Models\Immunization::query()
                ->whereDate('due_date', '<=', Carbon::today()->addDays(14))
                ->count();
        }

        if (class_exists(\Illimi\Communication\Models\NoticePost::class)) {
            $stats['notices'] = \Illimi\Communication\Models\NoticePost::query()->count();
        }

        if (class_exists(\Illimi\Communication\Models\BlogEvent::class)) {
            $stats['events'] = \Illimi\Communication\Models\BlogEvent::query()
                ->whereDate('starts_at', '>=', Carbon::today())
                ->count();
        }

        $monthLabels = [];
        $invoiceMonthly = [];
        $incomeMonthly = [];
        $expenseMonthly = [];
        $months = collect(range(5, 0))->map(function ($offset) {
            return Carbon::today()->startOfMonth()->subMonths($offset);
        });

        foreach ($months as $month) {
            $label = $month->format('M');
            $monthLabels[] = $label;

            if (class_exists(\Illimi\Fees\Models\Invoice::class)) {
                $invoiceMonthly[] = \Illimi\Fees\Models\Invoice::query()
                    ->whereBetween('created_at', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])
                    ->count();
            } else {
                $invoiceMonthly[] = 0;
            }

            if (class_exists(\Illimi\Fees\Models\Income::class)) {
                $incomeMonthly[] = (float) \Illimi\Fees\Models\Income::query()
                    ->whereBetween('transaction_date', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])
                    ->sum('amount');
            } else {
                $incomeMonthly[] = 0;
            }

            if (class_exists(\Illimi\Fees\Models\Expense::class)) {
                $expenseMonthly[] = (float) \Illimi\Fees\Models\Expense::query()
                    ->whereBetween('transaction_date', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])
                    ->sum('amount');
            } else {
                $expenseMonthly[] = 0;
            }
        }

        $financeSnapshot['invoiceMonthly'] = [
            'labels' => $monthLabels,
            'series' => $invoiceMonthly,
        ];
        $financeSnapshot['incomeMonthly'] = [
            'labels' => $monthLabels,
            'series' => $incomeMonthly,
        ];
        $financeSnapshot['expenseMonthly'] = [
            'labels' => $monthLabels,
            'series' => $expenseMonthly,
        ];

        if (class_exists(\Illimi\Fees\Models\Invoice::class)) {
            $invoiceStatuses = \Illimi\Fees\Models\Invoice::query()
                ->select('status', DB::raw('count(*) as aggregate'))
                ->groupBy('status')
                ->pluck('aggregate', 'status')
                ->toArray();

            foreach ($financeSnapshot['invoiceStatus'] as $status => $count) {
                $financeSnapshot['invoiceStatus'][$status] = (int) ($invoiceStatuses[$status] ?? 0);
            }
        }

        if (class_exists(\Illimi\Attendance\Models\AttendanceRecord::class)) {
            $start = Carbon::today()->subDays(27);
            $end = Carbon::today();
            $attendanceMap = \Illimi\Attendance\Models\AttendanceRecord::query()
                ->whereBetween('date', [$start, $end])
                ->where('status', 'present')
                ->select(DB::raw('DATE(date) as day'), DB::raw('count(*) as aggregate'))
                ->groupBy(DB::raw('DATE(date)'))
                ->pluck('aggregate', 'day')
                ->toArray();

            $cursor = $start->copy();
            $weekIndex = 1;
            while ($cursor->lte($end)) {
                $weekLabel = "Week {$weekIndex}";
                $weekData = [];
                for ($i = 0; $i < 7 && $cursor->lte($end); $i++) {
                    $dayKey = $cursor->format('Y-m-d');
                    $weekData[] = [
                        'x' => $cursor->format('D'),
                        'y' => (int) ($attendanceMap[$dayKey] ?? 0),
                        'date' => $dayKey,
                    ];
                    $cursor->addDay();
                }
                $attendanceHeatmap['series'][] = [
                    'name' => $weekLabel,
                    'data' => $weekData,
                ];
                $weekIndex++;
            }
        }

        return [
            'dashboardStats' => $stats,
            'financeSnapshot' => $financeSnapshot,
            'attendanceHeatmap' => $attendanceHeatmap,
            'recentNotices' => class_exists(\Illimi\Communication\Models\NoticePost::class)
                ? \Illimi\Communication\Models\NoticePost::query()->latest()->limit(5)->get()
                : collect(),
            'upcomingEvents' => class_exists(\Illimi\Communication\Models\BlogEvent::class)
                ? \Illimi\Communication\Models\BlogEvent::query()->whereDate('starts_at', '>=', Carbon::today())->orderBy('starts_at')->limit(5)->get()
                : collect(),
        ];
    }

}
