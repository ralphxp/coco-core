@extends('codizium-core::auth.layout')

@section('title', 'Register')

@section('content')
    <h1>Create account</h1>
    <p class="sub">Register to access Coco Core.</p>

    <form method="POST" action="{{ route('core.auth.register.submit') }}">
        @csrf
        <div class="row">
            <label for="name">Full name</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus>
            @error('name')<div class="error">{{ $message }}</div>@enderror
        </div>

        <div class="row">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required>
            @error('email')<div class="error">{{ $message }}</div>@enderror
        </div>

        <div class="row">
            <label for="password">Password</label>
            <input id="password" name="password" type="password" required>
            @error('password')<div class="error">{{ $message }}</div>@enderror
        </div>

        <div class="row">
            <label for="password_confirmation">Confirm password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required>
        </div>

        <button class="btn" type="submit">Register</button>
    </form>

    <div class="links">
        Already registered? <a href="{{ route('core.auth.login') }}">Sign in</a>
    </div>
@endsection
