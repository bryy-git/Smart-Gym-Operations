@extends('layouts.account')

@use('App\Models\Attendance')

@section('title', 'Report a Concern')

@section('content')
<x-record-page class="concern-page member-record-directory" data-bs-theme="dark" title="Report a Concern">
    <x-slot:actions>
        <a class="record-directory-button" href="{{ route('member.concerns.index') }}">Back to My Concerns</a>
    </x-slot:actions>

    <form class="record-directory-panel record-directory-toolbar concern-form" method="POST" action="{{ route('member.concerns.store') }}">
        @csrf
        @if ($attendance)
            <input type="hidden" name="category" value="Attendance">
            <input type="hidden" name="attendance_id" value="{{ $attendance->attendance_id }}">
            <p class="record-directory-meta">Linked visit on {{ $attendance->check_in_at->setTimezone(Attendance::DISPLAY_TIMEZONE)->format('M j, Y g:i A') }}</p>
        @elseif ($payment)
            <input type="hidden" name="category" value="Payment">
            <input type="hidden" name="payment_id" value="{{ $payment->payment_id }}">
            <p class="record-directory-meta">Linked receipt #{{ $payment->payment_id }}</p>
        @endif

        <div class="record-directory-fields">
            @unless ($attendance || $payment)
                <label for="concern-category">Category
                    <select id="concern-category" name="category" required>
                        <option value="">Select a category</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category }}" @selected(old('category') === $category)>{{ $category }}</option>
                        @endforeach
                    </select>
                </label>
            @endunless
            <label for="concern-subject">Subject
                <input id="concern-subject" name="subject" value="{{ old('subject') }}" maxlength="120" required>
            </label>
            <label class="record-directory-field-full" for="concern-description">What happened?
                <textarea id="concern-description" name="description" rows="5" maxlength="4000" required>{{ old('description') }}</textarea>
            </label>
        </div>
        <div class="record-directory-actions">
            <button class="record-directory-button record-directory-primary" type="submit">Submit concern</button>
        </div>
    </form>
</x-record-page>
@endsection
