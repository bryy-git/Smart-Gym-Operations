<div class="record-directory-fields">
    <label>First name
        <input name="first_name" maxlength="100" value="{{ $useOld ? old('first_name') : $account?->first_name }}" required>
    </label>
    <label>Last name
        <input name="last_name" maxlength="100" value="{{ $useOld ? old('last_name') : $account?->last_name }}" required>
    </label>
    <label>Email address
        <input name="email" type="email" maxlength="190" value="{{ $useOld ? old('email') : $account?->email }}" required>
    </label>
    <label>Role
        <select name="role">
            @foreach (['Staff', 'Admin'] as $role)
                <option value="{{ $role }}" @selected(($useOld ? old('role') : $account?->role) === $role)>{{ $role }}</option>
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
            <input name="password" type="password" minlength="8" autocomplete="new-password" required>
        </label>
    @endif
</div>
