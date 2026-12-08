@extends($layout)

@php
    $creating = $mode === 'create';
    $pageTitle = $creating ? 'Add Member' : 'Edit Member';
    $action = $creating
        ? route($routePrefix.'members.store')
        : route($routePrefix.'members.update', $member);
@endphp

@section('title', $pageTitle)

@unless ($creating)
    @section('breadcrumb-parent-label', trim($member->first_name.' '.$member->last_name))
    @section('breadcrumb-parent-url', route($routePrefix.'members.show', $member))
@endunless

@section('content')
<div class="page-heading"><h1>{{ $pageTitle }}</h1></div>
<section class="card">
    <form method="POST" action="{{ $action }}">
        @csrf
        @unless ($creating)
            @method('PUT')
        @endunless
        <div class="field">
            <label for="first_name">First Name</label>
            <input id="first_name" name="first_name" value="{{ old('first_name', $member?->first_name ?? '') }}" maxlength="100" required autocomplete="given-name">
        </div>
        <div class="field">
            <label for="last_name">Last Name</label>
            <input id="last_name" name="last_name" value="{{ old('last_name', $member?->last_name ?? '') }}" maxlength="100" required autocomplete="family-name">
        </div>
        <div class="field">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email', $user?->email ?? '') }}" maxlength="190" required autocomplete="email">
        </div>
        @if ($creating)
            <div class="field">
                <label for="password">Initial Password</label>
                <input id="password" name="password" type="password" minlength="8" required autocomplete="new-password" aria-describedby="initial-password-help">
                <small id="initial-password-help">Use at least 8 characters, including a letter and a number.</small>
            </div>
            <div class="field">
                <label for="password_confirmation">Confirm Password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" minlength="8" required autocomplete="new-password">
            </div>
        @endif
        <div class="field">
            <label for="phone">Phone Number</label>
            <input id="phone" name="phone" type="tel" value="{{ old('phone', $member?->phone ?? '') }}" maxlength="30" required autocomplete="tel">
        </div>
        <div class="field">
            <label for="date_of_birth">Date of Birth (optional)</label>
            <input id="date_of_birth" name="date_of_birth" type="date" value="{{ old('date_of_birth', $member?->date_of_birth?->format('Y-m-d') ?? '') }}" max="{{ now()->toDateString() }}">
        </div>
            <div class="field" data-rfid-enrollment data-enrollment-url="{{ route($routePrefix.'rfid-enrollments.store') }}">
                <label for="rfid_uid">Card UID</label>
                <input id="rfid_uid" name="rfid_uid" type="text" maxlength="29" autocomplete="off"
                    value="{{ is_string(old('rfid_uid', $member?->rfid_uid)) ? old('rfid_uid', $member?->rfid_uid) : '' }}"
                    @readonly($creating)
                    aria-describedby="rfid-feedback{{ $errors->has('rfid_uid') ? ' rfid-uid-error' : '' }}"
                    @error('rfid_uid') aria-invalid="true" @enderror>
                <div class="button-row">
                    <button type="button" class="button secondary" data-scan-rfid>{{ $creating ? 'Add card' : 'Scan card' }}</button>
                </div>
                <p id="rfid-feedback" role="status">{{ $creating ? 'An RFID card is required. Click Add card, then tap the card on the Wi-Fi-connected reader.' : 'Scan over Wi-Fi or paste the card UID.' }}</p>
                @error('rfid_uid')
                    <p id="rfid-uid-error" class="error" role="alert">{{ $message }}</p>
                @enderror
            </div>
        <div class="button-row">
            <button type="submit">{{ $creating ? 'Create Member' : 'Save Changes' }}</button>
            <a class="button secondary" href="{{ $creating ? route($routePrefix.'members.index') : route($routePrefix.'members.show', $member) }}">Cancel</a>
        </div>
    </form>
</section>
@endsection

