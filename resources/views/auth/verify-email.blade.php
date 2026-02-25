@extends('codizium-core::auth.layout')

@section('title', 'Verify Email')

@section('content')
    <h1>Verify your email</h1>
    <p class="sub">Please check your inbox for a verification link before continuing.</p>

    <form method="POST" action="{{ route('core.auth.verification.send') }}">
        @csrf
        <button class="btn btn-secondary" type="submit">Resend verification email</button>
    </form>

    <div class="links" style="margin-top: 10px;">
        <form method="POST" action="{{ route('core.auth.logout') }}">
            @csrf
            <button type="submit" style="border:0;background:none;color:#0f766e;cursor:pointer;">Sign out</button>
        </form>
    </div>
@endsection
