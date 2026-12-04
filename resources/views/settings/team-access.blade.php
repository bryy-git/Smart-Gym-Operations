@extends('layouts.admin')

@section('title', 'Team access')

@section('content')
<x-record-page class="team-access" data-team-access title="Team access" description="Manage Admin and Staff accounts.">
    <x-slot:actions>
        <a class="record-directory-button" href="{{ route('admin.settings.gym-information.edit') }}">Gym information</a>
    </x-slot:actions>
    @include('settings.partials.team-accounts')
</x-record-page>
@endsection
