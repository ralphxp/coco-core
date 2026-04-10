@extends('layouts.app')

@section('content')
    @if ($user->hasOrganization())
        @if (!$organization->hasSubscription())
            @include('platform-manager::shared.organization-subscription')
        @endif
        @role('teacher')
            @include('codizium-core::dashboard.edu.staff', ['staff' => $user->staff ?? collect()])
        @endrole

        @role('student')
            @include('codizium-core::dashboard.edu.student', ['student' => $user->student])
        @endrole
        @hasanyrole(['admin', 'hrm'])
            @include('codizium-core::dashboard.edu.admin', ['staff' => $user->staff ?? collect()])
        @endhasanyrole
    @else
        @include('platform-manager::shared.organization-onboard')
    @endif
@endsection
