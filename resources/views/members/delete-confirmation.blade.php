@extends('layouts.admin')

@section('title', 'Delete member')
@section('breadcrumb-parent-label', trim($member->first_name.' '.$member->last_name))
@section('breadcrumb-parent-url', route('admin.members.show', $member))

@section('content')
<section class="card member-delete-card" aria-labelledby="member-delete-title">
    <header class="member-delete-heading">
        <span class="member-delete-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                <path d="M4 7h16M9 7V4h6v3m3 0-1 13H7L6 7m4 4v5m4-5v5" />
            </svg>
        </span>
        <div>
            <h1 id="member-delete-title">Permanently delete member?</h1>
            <p>This action cannot be undone.</p>
        </div>
    </header>

    <div class="member-delete-identity">
        <strong>{{ $member->first_name }} {{ $member->last_name }}</strong>
        <span>{{ $member->user->email }}</span>
    </div>
    <div class="alert alert-danger member-delete-warning" id="member-delete-warning">
        The login account, memberships, payments, attendance, concerns, and notifications for this member will be permanently deleted.
    </div>

    <form method="POST" action="{{ route('admin.members.destroy', $member) }}">
        @csrf
        @method('DELETE')
        <label class="member-delete-acknowledgment">
            <input type="checkbox" name="confirm_member_deletion" value="1" required aria-describedby="member-delete-warning">
            <span>I understand and want to permanently delete this member.</span>
        </label>
        <div class="button-row member-delete-actions">
            <a class="button secondary" href="{{ route('admin.members.show', $member) }}">Cancel</a>
            <button type="submit" class="button danger" data-turbo-submits-with="Deleting member…">Delete permanently</button>
        </div>
    </form>
</section>
@endsection
