@php
    $selectedRole = $useOld ? old('role') : $account?->role;
    $cardUid = $useOld ? old('rfid_uid') : $account?->rfid_uid;
    $rfidId = 'team-rfid-'.($account?->user_id ?? 'add');
    $cardError = $useOld && $errors->has('rfid_uid');
@endphp
<div class="record-directory-fields">
    <label>First name
        <input name="first_name" maxlength="100" value="{{ $useOld ? old('first_name') : $account?->first_name }}" @if (! $showErrors) autofocus @endif required>
    </label>
    <label>Last name
        <input name="last_name" maxlength="100" value="{{ $useOld ? old('last_name') : $account?->last_name }}" required>
    </label>
    <label class="record-directory-field-full">Email address
        <input name="email" type="email" maxlength="190" value="{{ $useOld ? old('email') : $account?->email }}" required>
    </label>
    <label>Role
        <select name="role">
            @foreach (['Staff', 'Admin'] as $role)
                <option value="{{ $role }}" @selected($selectedRole === $role)>{{ $role }}</option>
            @endforeach
        </select>
    </label>
    @if ($account)
        <label>Account status
            <select name="account_status">
                @foreach (['Active', 'Disabled'] as $status)
                    <option value="{{ $status }}" @selected(($useOld ? old('account_status') : ($account->account_status === 'Inactive' ? 'Disabled' : $account->account_status)) === $status)>{{ $status }}</option>
                @endforeach
            </select>
        </label>
    @else
        <label>Temporary password
            <input name="password" type="password" minlength="8" autocomplete="new-password" required aria-describedby="team-password-help">
            <small id="team-password-help">Use at least 8 characters, including a letter and a number.</small>
        </label>
    @endif
</div>
<fieldset data-rfid-enrollment data-enrollment-url="{{ route('admin.rfid-enrollments.store') }}">
    <legend>RFID card</legend>
    <div class="record-directory-fields team-access-rfid-fields">
        <label for="{{ $rfidId }}">Card UID
            <input id="{{ $rfidId }}" name="rfid_uid" maxlength="29" autocomplete="off"
                value="{{ is_string($cardUid) ? $cardUid : '' }}"
                aria-describedby="{{ $rfidId }}-feedback{{ $cardError ? ' '.$rfidId.'-error' : '' }}"
                @if ($cardError) aria-invalid="true" @endif>
        </label>
        <button type="button" class="record-directory-button" data-scan-rfid>{{ $account ? 'Scan card' : 'Add card' }}</button>
    </div>
    <p id="{{ $rfidId }}-feedback" class="record-directory-meta" data-rfid-feedback role="status">Scan over Wi-Fi or enter the card UID.</p>
</fieldset>
