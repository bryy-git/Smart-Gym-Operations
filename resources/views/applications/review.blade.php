@extends($layout)

@section('title', 'Review online application')

@section('content')
    <div class="page-heading">
        <div>
            <h1>{{ $application->first_name }} {{ $application->last_name }}</h1>
            <p>Online application</p>
        </div>
        <a class="button secondary" href="{{ route($routePrefix.'applications.index') }}">Back to online applications</a>
    </div>

    <section class="card" aria-label="Application details">
        <dl>
            <dt>Sign-in email</dt><dd>{{ $application->email }}</dd>
            <dt>Phone</dt><dd>{{ $application->phone }}</dd>
            <dt>Date of birth</dt><dd>{{ $application->date_of_birth?->format('M j, Y') ?? 'Not provided' }}</dd>
            <dt>Submitted</dt><dd>{{ $application->submitted_at->format('M j, Y') }}</dd>
            <dt>Status</dt><dd>{{ $application->display_status }}</dd>
            @if ($application->reviewed_at)
                <dt>Reviewed</dt><dd>{{ $application->reviewed_at->format('M j, Y') }}</dd>
                <dt>Reviewed by</dt><dd>{{ $application->reviewer?->first_name }} {{ $application->reviewer?->last_name }}</dd>
                @if ($application->decision_reason)
                    <dt>Internal decision notes</dt><dd>{{ $application->decision_reason }}</dd>
                @endif
            @endif
        </dl>
    </section>

    @if ($application->display_status === 'Pending review')
        <form method="post" action="{{ route($routePrefix.'applications.decide', $application) }}" class="card">
            @csrf
            @method('PATCH')
            <h2>Application decision</h2>
            <p>Before approval, confirm the applicant’s identity and ask them to confirm the email they will use to sign in.</p>
            <div class="field">
                <label><input type="checkbox" name="identity_confirmed" value="1" @checked(old('identity_confirmed'))> I confirmed the applicant’s identity and sign-in email.</label>
                @error('identity_confirmed')
                    <p class="field-error">{{ $message }}</p>
                @enderror
            </div>
            <div class="field">
                <label for="decision_reason">Internal decision notes (optional)</label>
                <textarea id="decision_reason" name="decision_reason" maxlength="1000">{{ old('decision_reason') }}</textarea>
                @error('decision_reason')
                    <p class="field-error">{{ $message }}</p>
                @enderror
            </div>
            @error('decision')
                <p class="field-error">{{ $message }}</p>
            @enderror
            <div class="button-row">
                <button type="submit" class="button success" name="decision" value="Approved">Approve application</button>
                <button type="submit" class="button danger" name="decision" value="Rejected">Reject application</button>
            </div>
        </form>
    @endif
@endsection
