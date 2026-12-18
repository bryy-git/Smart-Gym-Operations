@extends('layouts.account')

@section('title', 'Choose a new password')

@section('content')
    <div class="auth-login-layout">
        <section class="auth-showcase" aria-label="SmartGym account recovery" style="--auth-hero-image: url('{{ asset('images/gym-hero.jpg') }}')">
            <span class="auth-showcase-kicker">SmartGym Operations</span>
            <h1>New password.<span>Back in sync.</span></h1>
        </section>

        <section class="auth-login-panel">
            <div class="auth-login-heading">
                <h2>Choose a new password</h2>
                <p>Create a strong password for your account.</p>
            </div>
            <form method="post" action="{{ route('password.update') }}" class="auth-login-form js-loading-form" aria-label="Choose a new password">
                @csrf
                @method('put')
                <input type="hidden" name="email" value="{{ old('email', $email) }}">
                <input type="hidden" name="token" value="{{ old('token', $token) }}">
                @error('token')<p class="field-error" role="alert">{{ $message }}</p>@enderror
                <div class="field">
                    <label for="password">New password</label>
                    <input id="password" name="password" type="password" required minlength="8" maxlength="72" autocomplete="new-password" aria-describedby="password-help{{ $errors->has('password') ? ' password-error' : '' }}" @if ($errors->has('password')) aria-invalid="true" @endif>
                    <p class="auth-help" id="password-help">Use at least 8 characters, including a letter and a number.</p>
                    @error('password')<p class="field-error" id="password-error">{{ $message }}</p>@enderror
                </div>
                <div class="field">
                    <label for="password_confirmation">Confirm new password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" maxlength="72" autocomplete="new-password" @if ($errors->has('password_confirmation')) aria-invalid="true" aria-describedby="password-confirmation-error" @endif>
                    @error('password_confirmation')<p class="field-error" id="password-confirmation-error">{{ $message }}</p>@enderror
                </div>
                <button type="submit" data-loading-label="Resetting password...">Set new password</button>
                <p class="auth-help"><a href="{{ route('login') }}">Back to log in</a></p>
            </form>
        </section>
    </div>
@endsection
