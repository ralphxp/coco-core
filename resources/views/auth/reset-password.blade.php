@extends('codizium-core::auth.layout')

@section('title', 'Reset Password')

@section('content')
    <h1>Reset password</h1>
    <p class="sub">Choose a new password for your account.</p>

    <form method="POST" action="{{ route('core.auth.password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div class="row">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required autofocus>
            @error('email')<div class="error">{{ $message }}</div>@enderror
        </div>

        <div class="row">
            <label for="password">New password</label>
            <input id="password" name="password" type="password" required>
            @error('password')<div class="error">{{ $message }}</div>@enderror
        </div>

        <div class="row">
            <label for="password_confirmation">Confirm password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required>
        </div>

        <button class="btn" type="submit">Reset password</button>
    </form>
@endsection
