@extends('layouts.account')

@section('title', 'Verify email')

@section('content')
    <section class="application-form" aria-labelledby="verification-title">
        <header class="application-form-intro">
            <h1 id="verification-title">Verify your email</h1>
            <p>Your email link is valid. Confirm below to submit your member application for staff review.</p>
        </header>

        <form method="post" action="{{ route('applications.verification.submit') }}" class="card js-loading-form">
            @csrf
            <input type="hidden" name="email" value="{{ $email }}">
            <input type="hidden" name="token" value="{{ $token }}">
            <button type="submit" data-loading-label="Submitting application...">Verify email and submit application</button>
        </form>
    </section>
@endsection
