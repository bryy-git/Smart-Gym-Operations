@extends('layouts.admin')

@section('title', 'Gym information')

@section('content')
<x-record-page title="Gym information" description="Update the contact details displayed on the public site.">
    <x-slot:actions>
        <div class="record-directory-actions">
            <a class="record-directory-button" href="{{ route('admin.settings.rfid-device') }}">RFID device setup</a>
            <a class="record-directory-button" href="{{ route('admin.settings.team-access.index') }}">Team access</a>
        </div>
    </x-slot:actions>
    <section class="record-directory-panel" aria-labelledby="gym-contact">
        <div class="record-directory-toolbar">
            <div class="record-directory-list-heading"><h2 id="gym-contact">Gym contact details</h2></div>
        </div>
        <form class="record-directory-entry js-loading-form" method="POST" action="{{ route('admin.settings.gym-information.update') }}">
            @csrf
            @method('PUT')
            <div class="record-directory-fields">
                <label class="record-directory-field-full">Gym address
                    <textarea name="gym_address" rows="3" maxlength="500" required>{{ old('gym_address', $settings['gym_address'] ?? '') }}</textarea>
                </label>
                <label>Contact number
                    <input type="tel" name="gym_phone" maxlength="80" autocomplete="tel" value="{{ old('gym_phone', $settings['gym_phone'] ?? '') }}" required>
                </label>
                <label>Gym email
                    <input type="email" name="gym_email" maxlength="190" value="{{ old('gym_email', $settings['gym_email'] ?? '') }}" required>
                </label>
                <label class="record-directory-field-full">Google Maps link
                    <input name="gym_maps_url" type="url" maxlength="1000" value="{{ old('gym_maps_url', $settings['gym_maps_url'] ?? '') }}" required>
                </label>
            </div>
            <div class="record-directory-actions">
                <button class="record-directory-button record-directory-primary" type="submit" data-loading-label="Saving...">Save gym information</button>
            </div>
        </form>
    </section>
    @include('settings.partials.team-accounts')
</x-record-page>
@endsection
