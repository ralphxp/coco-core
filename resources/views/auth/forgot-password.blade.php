@extends('codizium-core::auth.layout')

@section('title', 'Forgot Password')

@section('content')
    <h1>Forgot password</h1>
    <p class="sub">Enter your email and we will send a reset link.</p>

    <form method="POST" action="{{ route('core.auth.password.email') }}">
        @csrf
        <div class="row">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus>
            @error('email')<div class="error">{{ $message }}</div>@enderror
        </div>
        <button class="btn" type="submit">Send reset link</button>
    </form>

    <div class="links">
        <a href="{{ route('core.auth.login') }}">Back to login</a>
    </div>
@endsection
