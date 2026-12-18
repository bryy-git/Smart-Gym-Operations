@extends($routePrefix === 'staff.' ? 'layouts.staff' : 'layouts.admin')

@section('title', 'Staff-assisted Check-in')

@section('content')
<h1>Staff-assisted check-in</h1>
<section class="card">
        <form method="POST" action="{{ route($routePrefix.'attendance.check-in') }}">
            @csrf
            <div class="field"><label for="visitor_type">Visitor type</label><select id="visitor_type" name="visitor_type" required data-visitor-type><option value="member">Member</option><option value="walk_in" @selected(old('visitor_type') === 'walk_in')>Non-member / Walk-in</option></select></div>
            <div data-member-fields>
            <div class="field">
                <label for="member_id">Member</label>
                <select id="member_id" name="member_id" required>
                    <option value="">Select a member</option>
                    @foreach ($members as $member)
                        <option value="{{ $member->member_id }}" @selected((string) old('member_id') === (string) $member->member_id)>
                            {{ $member->first_name }} {{ $member->last_name }} &#8212; {{ $member->user->email }}
                        </option>
                    @endforeach
                </select>
            </div>
            @if ($members->isEmpty())<p>No members with an active account and valid membership are available.</p>@endif
            </div>
            <div data-walk-in-fields hidden>
                <div class="field"><label for="first_name">First name</label><input id="first_name" name="first_name" value="{{ old('first_name') }}" maxlength="100"></div>
                <div class="field"><label for="last_name">Last name</label><input id="last_name" name="last_name" value="{{ old('last_name') }}" maxlength="100"></div>
                <div class="field"><label for="address">Address</label><textarea id="address" name="address" maxlength="500">{{ old('address') }}</textarea></div>
                <div class="field"><label for="amount">Walk-in fee (₱)</label><input id="amount" name="amount" type="number" min="1" step="0.01" value="{{ old('amount', $walkInFee) }}"></div>
                <div class="field"><label for="payment_method">Payment method</label><select id="payment_method" name="payment_method"><option>Cash</option><option>GCash</option><option>Card</option><option>Other</option></select></div>
            </div>
            <div class="button-row">
                <button type="submit">Check in member</button>
                <a class="button secondary" href="{{ route($routePrefix.'attendance.index') }}">Cancel</a>
            </div>
        </form>
</section>
<script>
document.querySelector('[data-visitor-type]')?.addEventListener('change', event => {
 const walkIn = event.target.value === 'walk_in';
 document.querySelector('[data-member-fields]').hidden = walkIn;
 document.querySelector('[data-walk-in-fields]').hidden = !walkIn;
 document.querySelector('#member_id').required = !walkIn;
 for (const id of ['first_name','last_name','address','amount','payment_method']) document.getElementById(id).required = walkIn;
});
document.querySelector('[data-visitor-type]')?.dispatchEvent(new Event('change'));
</script>
@endsection


