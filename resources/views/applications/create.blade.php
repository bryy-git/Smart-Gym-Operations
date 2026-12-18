@extends('layouts.account')

@section('title', 'Create Account')

@section('content')
    <section class="application-form" aria-labelledby="application-title">
        <header class="application-form-intro">
            <h1 id="application-title">Create Account</h1>
            <p>Verify your email first, then submit a member application. You can log in once gym staff approve it.</p>
        </header>

        @if (! $verifiedEmail)
            @if (! $pendingEmail)
                <form method="post" action="{{ route('applications.verification.send') }}" class="card js-loading-form">
                    @csrf
                    <div class="field">
                        <label for="verification_email">Email</label>
                        <input id="verification_email" name="email" type="email" value="{{ old('email') }}" required maxlength="190" autocomplete="email" @if ($errors->has('email')) aria-invalid="true" aria-describedby="verification-email-error" @endif>
                        @error('email')<p id="verification-email-error" class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <button type="submit" data-loading-label="Sending code...">Send verification code</button>
                </form>
            @else
                <form method="post" action="{{ route('applications.verification.confirm') }}" class="card js-loading-form">
                    @csrf
                    <input type="hidden" name="email" value="{{ $pendingEmail }}">
                    <p>Enter the six-digit code sent to <strong>{{ $pendingEmail }}</strong>. It expires in 10 minutes.</p>
                    <div class="field">
                        <label for="verification_code">Verification code</label>
                        <input id="verification_code" name="verification_code" type="text" inputmode="numeric" pattern="[0-9]{6}" minlength="6" maxlength="6" required autocomplete="one-time-code" @if ($errors->has('verification_code')) aria-invalid="true" aria-describedby="verification-code-error" @endif>
                        @error('verification_code')<p id="verification-code-error" class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <button type="submit" data-loading-label="Verifying...">Verify email</button>
                </form>
                <form method="post" action="{{ route('applications.verification.send') }}" class="auth-help">
                    @csrf
                    <input type="hidden" name="email" value="{{ $pendingEmail }}">
                    <button type="submit" class="button secondary">Send a new code</button>
                </form>
            @endif
        @else
            <p class="success-message" role="status">Email verified: <strong>{{ $verifiedEmail }}</strong></p>
            <form method="post" action="{{ route('applications.store') }}" class="js-loading-form" aria-label="Submit member application">
                @csrf
                <div class="application-form-grid">
                    <fieldset>
                        <legend>Personal details</legend>
                        <div class="application-name-fields">
                            <div class="field">
                                <label for="first_name">First name</label>
                                <input id="first_name" name="first_name" value="{{ old('first_name') }}" required maxlength="100" autocomplete="given-name" @error('first_name') aria-invalid="true" aria-describedby="first-name-error" @enderror>
                                @error('first_name')<p id="first-name-error" class="field-error">{{ $message }}</p>@enderror
                            </div>
                            <div class="field">
                                <label for="last_name">Last name</label>
                                <input id="last_name" name="last_name" value="{{ old('last_name') }}" required maxlength="100" autocomplete="family-name" @error('last_name') aria-invalid="true" aria-describedby="last-name-error" @enderror>
                                @error('last_name')<p id="last-name-error" class="field-error">{{ $message }}</p>@enderror
                            </div>
                        </div>
                        <div class="field">
                            <label for="phone">Phone</label>
                            <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" required maxlength="30" autocomplete="tel" @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror>
                            @error('phone')<p id="phone-error" class="field-error">{{ $message }}</p>@enderror
                        </div>
                        <div class="field">
                            <label for="date_of_birth">Date of birth <span>(optional)</span></label>
                            <input id="date_of_birth" name="date_of_birth" type="date" value="{{ old('date_of_birth') }}" max="{{ today()->toDateString() }}" autocomplete="bday" @error('date_of_birth') aria-invalid="true" aria-describedby="date-of-birth-error" @enderror>
                            @error('date_of_birth')<p id="date-of-birth-error" class="field-error">{{ $message }}</p>@enderror
                        </div>
                    </fieldset>
                    <fieldset>
                        <legend>Login details</legend>
                        <div class="field">
                            <label>Email</label>
                            <p>{{ $verifiedEmail }}</p>
                        </div>
                        <div class="field">
                            <label for="password">Password</label>
                            <input id="password" name="password" type="password" required minlength="8" maxlength="72" autocomplete="new-password" aria-describedby="application-password-help{{ $errors->has('password') ? ' application-password-error' : '' }}" @error('password') aria-invalid="true" @enderror>
                            <p class="application-field-help" id="application-password-help">Use at least 8 characters, including a letter and a number.</p>
                            @error('password')<p id="application-password-error" class="field-error">{{ $message }}</p>@enderror
                        </div>
                        <div class="field">
                            <label for="password_confirmation">Confirm password</label>
                            <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" maxlength="72" autocomplete="new-password">
                        </div>
                    </fieldset>
                </div>
                @error('email')<p class="field-error" role="alert">{{ $message }}</p>@enderror
                <footer class="application-form-actions">
                    <button type="submit" data-loading-label="Submitting...">Submit application</button>
                </footer>
            </form>
        @endif
    </section>
@endsection
