<section class="record-directory-panel team-access" aria-labelledby="team-accounts" data-team-access>
    <div class="record-directory-toolbar team-access-toolbar">
        <div>
            <h2 id="team-accounts">Team accounts</h2>
            <p class="record-directory-meta">{{ number_format($team->count()) }} {{ Str::plural('account', $team->count()) }}</p>
        </div>
        <button class="record-directory-button record-directory-primary" type="button"
            data-team-dialog-open aria-haspopup="dialog" aria-controls="team-account-add">Add team account</button>
    </div>

    @if ($team->isEmpty())
        <div class="record-directory-empty"><p>No team accounts yet.</p></div>
    @else
        <table class="team-access-table" role="table" aria-labelledby="team-accounts">
            <thead role="rowgroup">
                <tr role="row">
                    <th scope="col" role="columnheader">Account</th>
                    <th scope="col" role="columnheader">Role</th>
                    <th scope="col" role="columnheader">Status</th>
                    <th scope="col" role="columnheader">Actions</th>
                </tr>
            </thead>
            <tbody role="rowgroup">
                @foreach ($team as $user)
                    @php($status = $user->account_status === 'Inactive' ? 'Disabled' : $user->account_status)
                    <tr role="row">
                        <th scope="row" role="rowheader" class="team-access-identity">
                            <strong>{{ $user->first_name }} {{ $user->last_name }}</strong>
                            @if ($user->is(auth()->user()))
                                <span class="record-directory-meta"> (you)</span>
                            @endif
                            <span class="team-access-email record-directory-meta">{{ $user->email }}</span>
                        </th>
                        <td role="cell"><span class="team-access-mobile-label">Role</span>{{ $user->role }}</td>
                        <td role="cell">
                            <span class="team-access-mobile-label">Status</span>
                            <span @class(['record-directory-status', 'record-directory-status-active' => $status === 'Active'])>{{ $status }}</span>
                        </td>
                        <td role="cell" class="team-access-actions">
                            <button class="record-directory-button" type="button" data-team-dialog-open
                                aria-haspopup="dialog" aria-controls="team-account-{{ $user->user_id }}"
                                aria-label="Edit account for {{ $user->first_name }} {{ $user->last_name }}">Edit</button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @include('settings.partials.team-account-dialog', ['account' => null])
    @foreach ($team as $user)
        @include('settings.partials.team-account-dialog', ['account' => $user])
    @endforeach
</section>
