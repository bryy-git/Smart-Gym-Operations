@php
    $key = $account?->user_id ?? 'add';
    $id = 'team-account-'.$key;
    $useOld = (string) old('team_action') === (string) $key;
    $showErrors = $useOld && $errors->any();
    $canDelete = $account && ! $account->is(auth()->user());
@endphp
<dialog class="team-access-dialog" id="{{ $id }}" aria-labelledby="{{ $id }}-title"
    @if ($showErrors) data-team-dialog-reopen @endif>
    <header class="team-access-dialog-header">
        <div>
            <h2 id="{{ $id }}-title">{{ $account ? 'Edit account' : 'Add team account' }}</h2>
            @if ($account)
                <p class="record-directory-meta">{{ $account->first_name }} {{ $account->last_name }}</p>
            @endif
        </div>
        <button class="record-directory-button team-access-close" type="button" data-team-dialog-close aria-label="Close dialog">
            <span aria-hidden="true">&times;</span>
        </button>
    </header>
    <form class="js-loading-form" method="POST"
        action="{{ $account ? route('admin.settings.team-access.update', $account) : route('admin.settings.team-access.store') }}">
        @csrf
        @if ($account)
            @method('PUT')
        @endif
        <input type="hidden" name="team_action" value="{{ $key }}">
        <div class="team-access-dialog-body">
            @if ($showErrors)
                <div class="team-access-errors" role="alert" tabindex="-1" autofocus>
                    <strong>Please correct the following</strong>
                    <ul>
                        @foreach ($errors->getMessages() as $field => $messages)
                            @foreach ($messages as $message)
                                <li @if ($field === 'rfid_uid' && $loop->first) id="team-rfid-{{ $key }}-error" @endif>{{ $message }}</li>
                            @endforeach
                        @endforeach
                    </ul>
                </div>
            @endif
            @include('settings.partials.team-fields')
        </div>
        <footer class="team-access-dialog-footer">
            @if ($canDelete)
                <button class="record-directory-button team-access-delete" type="button" data-team-dialog-open
                    aria-haspopup="dialog" aria-controls="{{ $id }}-delete">Delete account</button>
            @endif
            <button class="record-directory-button" type="button" data-team-dialog-close>Cancel</button>
            <button class="record-directory-button record-directory-primary" type="submit" data-loading-label="Saving&hellip;">
                {{ $account ? 'Save changes' : 'Add account' }}
            </button>
        </footer>
    </form>
</dialog>

@if ($canDelete)
    <dialog class="team-access-dialog team-access-confirm" id="{{ $id }}-delete"
        aria-labelledby="{{ $id }}-delete-title" aria-describedby="{{ $id }}-delete-description">
        <header class="team-access-dialog-header">
            <h2 id="{{ $id }}-delete-title">Delete team account?</h2>
        </header>
        <div class="team-access-dialog-body">
            <p id="{{ $id }}-delete-description">{{ $account->first_name }} {{ $account->last_name }} will permanently lose access.</p>
        </div>
        <form class="team-access-dialog-footer js-loading-form" method="POST" action="{{ route('admin.settings.team-access.destroy', $account) }}">
            @csrf
            @method('DELETE')
            <button class="record-directory-button" type="button" data-team-dialog-close autofocus>Cancel</button>
            <button class="record-directory-button record-directory-primary" type="submit" data-loading-label="Deleting&hellip;">Delete account</button>
        </form>
    </dialog>
@endif
