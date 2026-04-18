@extends('layouts.app')

@section('content')
    @if ($user->hasOrganization())
        @if (!$organization->hasSubscription())
            @include('platform-manager::shared.organization-subscription')
        {{-- @else --}}
            @role('teacher')
                @include('codizium-core::dashboard.edu.staff', [
                    'staff' => $user->staff ?? collect(),
                    'schedule' => $teacherSchedule ?? collect(),
                    'recentNotices' => $recentNotices ?? collect(),
                    'upcomingEvents' => $upcomingEvents ?? collect(),
                ])
            @endrole

            @role('student')
                @include('codizium-core::dashboard.edu.student', [
                    'student' => $user->student,
                    'stats' => $studentStats ?? [],
                    'reports' => $studentReports ?? collect(),
                    'schedule' => $studentSchedule ?? collect(),
                    'recentNotices' => $recentNotices ?? collect(),
                    'upcomingEvents' => $upcomingEvents ?? collect(),
                ])
            @endrole
            @role('parent')
                @include('codizium-core::dashboard.edu.parent', [
                    'children' => $children ?? collect(),
                    'stats' => $parentStats ?? [],
                    'reports' => $parentReports ?? collect(),
                    'recentNotices' => $recentNotices ?? collect(),
                    'upcomingEvents' => $upcomingEvents ?? collect(),
                ])
            @endrole
            @hasanyrole(['admin', 'hrm'])
                @include('codizium-core::dashboard.edu.admin', [
                    'stats' => $dashboardStats ?? [],
                    'financeSnapshot' => $financeSnapshot ?? [],
                    'attendanceHeatmap' => $attendanceHeatmap ?? [],
                    'recentNotices' => $recentNotices ?? collect(),
                    'upcomingEvents' => $upcomingEvents ?? collect(),
                ])
            @endhasanyrole
        @endif
    @else
        @include('platform-manager::shared.organization-onboard')
    @endif
@endsection
