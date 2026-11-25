<section class="record-directory-panel" aria-labelledby="team-accounts">
    <div class="record-directory-toolbar">
        <div class="record-directory-list-heading">
            <h2 id="team-accounts">Team accounts</h2>
            <span>{{ number_format($team->count()) }} {{ Str::plural('account', $team->count()) }}</span>
        </div>
    </div>
    <details class="record-directory-entry record-directory-disclosure" @if (old('team_action') === 'add') open @endif>
        <summary>Add team account</summary>
        <form class="js-loading-form record-directory-disclosure-content" method="POST" action="{{ route('admin.settings.team-access.store') }}">
            @csrf
            <input type="hidden" name="team_action" value="add">
            @include('settings.partials.team-fields', ['account' => null, 'useOld' => old('team_action') === 'add'])
            <div class="record-directory-actions"><button class="record-directory-button record-directory-primary" type="submit">Add account</button></div>
        </form>
    </details>
    @foreach ($team as $user)
        @php
            $isCurrent = $user->is(auth()->user());
            $useOld = (string) old('team_action') === (string) $user->user_id;
        @endphp
        <article class="record-directory-entry" aria-labelledby="team-account-{{ $user->user_id }}">
            <div class="record-directory-list-heading">
                <div>
                    <h3 id="team-account-{{ $user->user_id }}">{{ $user->first_name }} {{ $user->last_name }}</h3>
                    <p class="record-directory-meta">{{ $user->email }} &middot; {{ $user->role }}{{ $isCurrent ? ' (your account)' : '' }}</p>
                </div>
                <span @class(['record-directory-status', 'record-directory-status-active' => $user->account_status === 'Active'])>{{ $user->account_status }}</span>
            </div>
            <details class="record-directory-disclosure" @if ($useOld) open @endif>
                <summary>Edit account <span class="visually-hidden">{{ $user->first_name }} {{ $user->last_name }}</span></summary>
                <form class="js-loading-form record-directory-disclosure-content" method="POST" action="{{ route('admin.settings.team-access.update', $user) }}">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="team_action" value="{{ $user->user_id }}">
                    @include('settings.partials.team-fields', ['account' => $user, 'useOld' => $useOld])
                    <div class="record-directory-actions"><button class="record-directory-button" type="submit" data-loading-label="Saving...">Save changes</button></div>
                </form>
                @if (! $isCurrent)
                    <form class="record-directory-actions" method="POST" action="{{ route('admin.settings.team-access.destroy', $user) }}"
                        data-confirm="true" data-confirm-title="Delete team account?"
                        data-confirm-message="This account will permanently lose access." data-confirm-label="Delete">
                        @csrf
                        @method('DELETE')
                        <button class="record-directory-button" type="submit">Delete account</button>
                    </form>
                @endif
            </details>
        </article>
    @endforeach
</section>
