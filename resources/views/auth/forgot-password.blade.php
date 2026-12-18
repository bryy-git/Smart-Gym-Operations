@extends('layouts.account')

@section('title', 'Forgot password')

@section('content')
    <div class="auth-login-layout">
        <section class="auth-showcase" aria-label="SmartGym account recovery" style="--auth-hero-image: url('{{ asset('images/gym-hero.jpg') }}')">
            <span class="auth-showcase-kicker">SmartGym Operations</span>
            <h1>Reset access.<span>Get back in sync.</span></h1>
        </section>

        <section class="auth-login-panel">
            <div class="auth-login-heading">
                <h2>Forgot your password?</h2>
                <p>Enter your account email. If it is active, we will send you a password reset link.</p>
            </div>
            <form method="post" action="{{ route('password.email') }}" class="auth-login-form js-loading-form" aria-label="Request a password reset link">
                @csrf
                <div class="field">
                    <label for="email">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="190" autocomplete="email" placeholder="name@example.com" @if ($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif>
                    @error('email')<p class="field-error" id="email-error">{{ $message }}</p>@enderror
                </div>
                <button type="submit" data-loading-label="Sending link...">Send reset link</button>
                <p class="auth-help"><a href="{{ route('login') }}">Back to log in</a></p>
            </form>
        </section>
    </div>
@endsection
