@extends('layouts.app')

@section('content')
    @role('teacher')
        @include('codizium-core::dashboard.edu.staff', ['staff' => $user->staff ?? collect()])
    @endrole
@endsection
