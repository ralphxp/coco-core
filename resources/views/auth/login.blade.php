@extends('codizium-core::auth.layout')

@section('title', 'Login')

@section('content')
    <h1>Sign in</h1>
    <p class="sub">Access your Coco Core account.</p>

    <form method="POST" action="{{ route('core.auth.login.submit') }}">
        @csrf
        <div class="row">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus>
            @error('email')<div class="error">{{ $message }}</div>@enderror
        </div>

        <div class="row">
            <label for="password">Password</label>
            <input id="password" name="password" type="password" required>
            @error('password')<div class="error">{{ $message }}</div>@enderror
        </div>

        <div class="row split">
            <label><input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}> Remember me</label>
            <a href="{{ route('core.auth.password.request') }}">Forgot password?</a>
        </div>

        <button class="btn" type="submit">Login</button>
    </form>

    <div class="links">
        No account? <a href="{{ route('core.auth.register') }}">Create one</a>
    </div>
@endsection
