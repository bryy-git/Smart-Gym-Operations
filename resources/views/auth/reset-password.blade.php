@extends('layouts.account')

@section('title', 'Choose a new password')

@section('content')
    <h1>Choose a new password</h1>
    <form method="post" action="{{ route('password.update') }}" class="card auth-form js-loading-form" aria-label="Choose a new password">
        @csrf
        @method('put')
        <div class="field">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="190" autocomplete="email" @if ($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif>
            @error('email')
                <p class="field-error" id="email-error">{{ $message }}</p>
            @enderror
        </div>
        <div class="field">
            <label for="token">Reset code</label>
            <input id="token" name="token" type="password" required minlength="64" maxlength="64" autocomplete="one-time-code" @error('token') aria-invalid="true" aria-describedby="reset-code-error" @enderror>
            @error('token')
                <p id="reset-code-error" class="field-error" role="alert">{{ $message }}</p>
            @enderror
        </div>
        <div class="field">
            <label for="password">New password</label>
            <input id="password" name="password" type="password" required minlength="8" maxlength="72" autocomplete="new-password" aria-describedby="password-help{{ $errors->has('password') ? ' password-error' : '' }}" @if ($errors->has('password')) aria-invalid="true" @endif>
            <p class="auth-help" id="password-help">Use at least 8 characters, including a letter and a number.</p>
            @error('password')
                <p class="field-error" id="password-error">{{ $message }}</p>
            @enderror
        </div>
        <div class="field">
            <label for="password_confirmation">Confirm new password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" maxlength="72" autocomplete="new-password" @if ($errors->has('password_confirmation')) aria-invalid="true" aria-describedby="password-confirmation-error" @endif>
            @error('password_confirmation')
                <p class="field-error" id="password-confirmation-error">{{ $message }}</p>
            @enderror
        </div>
        <button type="submit" data-loading-label="Resetting password...">Reset password</button>
        <p class="auth-help"><a href="{{ route('login') }}">Back to log in</a></p>
    </form>
@endsection

