@extends($layout)

@section('title', 'Member password reset')

@section('content')
    <div class="page-heading">
        <div>
            <h1>Reset member password</h1>
            <p>{{ $member->first_name }} {{ $member->last_name }} ({{ $member->user->email }})</p>
        </div>
        <a class="button secondary" href="{{ route($routePrefix.'members.show', $member) }}">Back to member</a>
    </div>

    @if ($resetCode !== null)
        <section class="card" aria-labelledby="reset-code-heading">
            <h2 id="reset-code-heading">One-time reset code</h2>
            <p>Give this code directly to the verified member. It expires in {{ (int) config('auth.passwords.users.expire', 60) }} minutes and is shown only once.</p>
            <div class="field">
                <label for="member_reset_code">Reset code</label>
                <input id="member_reset_code" type="text" value="{{ $resetCode }}" readonly spellcheck="false">
            </div>
            <p>The member can enter their sign-in email and this code on the <a href="{{ route('password.reset') }}">password reset page</a>.</p>
        </section>
    @else
        <form class="card" method="post" action="{{ route($routePrefix.'members.password-reset.issue', $member) }}">
            @csrf
            <p>Confirm the member’s identity in person before issuing a reset code. A new code replaces any previous code for this account.</p>
            <div class="field">
                <label><input type="checkbox" name="identity_confirmed" value="1" required> I confirmed the member’s identity.</label>
                @error('identity_confirmed')
                    <p class="field-error">{{ $message }}</p>
                @enderror
            </div>
            <button type="submit">Issue reset code</button>
        </form>
    @endif
@endsection
