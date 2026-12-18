@extends('layouts.account')

@section('title', 'Create Account')

@section('content')
    <section class="application-form" aria-labelledby="application-title">
        <header class="application-form-intro">
            <h1 id="application-title">Create Account</h1>
            <p>Enter your details and verify your email using the link we send. You can sign in after gym staff approve your application.</p>
        </header>

        @if (! $pendingEmail)
            <form method="post" action="{{ route('applications.verification.send') }}" class="js-loading-form" aria-label="Member application">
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
                            <label for="email">Email</label>
                            <input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="190" autocomplete="email" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                            @error('email')<p id="email-error" class="field-error">{{ $message }}</p>@enderror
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
                <footer class="application-form-actions">
                    <button type="submit" data-loading-label="Sending link...">Send verification link</button>
                </footer>
            </form>
        @else
            <div class="card">
                <p>If this email can be used, a verification link was sent to <strong>{{ $pendingEmail }}</strong>. The link expires in 10 minutes. Open it and confirm to submit your application.</p>
                <form method="post" action="{{ route('applications.verification.send') }}" class="auth-help">
                    @csrf
                    <input type="hidden" name="email" value="{{ $pendingEmail }}">
                    <input type="hidden" name="resend" value="1">
                    <button type="submit" class="button secondary">Send a new link</button>
                    <a class="button secondary" href="{{ route('applications.create', ['restart' => 1]) }}">Edit application details</a>
                </form>
            </div>
        @endif
    </section>
@endsection
