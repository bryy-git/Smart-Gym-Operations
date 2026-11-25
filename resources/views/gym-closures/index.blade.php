@extends('layouts.admin')

@section('title', 'Gym Closures')

@section('content')
<x-record-page title="Gym Closures" description="Schedule closures and review notices already shared with members.">
    <x-slot:actions>
        <div class="record-directory-filter-actions">
            <a class="record-directory-button" href="{{ route('admin.operating-schedules.index') }}">Operating schedule</a>
            <a class="record-directory-button record-directory-primary" href="{{ route('admin.gym-closures.create') }}">Announce a closure</a>
        </div>
    </x-slot:actions>
    <x-record-table id="closure-records" heading="Closure announcements" noun="closure" :records="$closures"
        class="admin-wide-table" :columns="['Closure', 'Starts', 'Ends', 'Status', 'Created by', 'Actions']" empty="No closures have been announced.">
        @foreach ($closures as $closure)
            <tr role="row">
                <th scope="row" role="rowheader" class="record-directory-identity">
                    <strong>{{ $closure->title }}</strong>
                    @if (filled($closure->reason))
                        <span>{{ $closure->reason }}</span>
                    @endif
                </th>
                <x-record-cell label="Starts"><time datetime="{{ $closure->start_datetime->toIso8601String() }}">{{ $closure->start_datetime->format('M j, Y g:i A') }}</time></x-record-cell>
                <x-record-cell label="Ends"><time datetime="{{ $closure->end_datetime->toIso8601String() }}">{{ $closure->end_datetime->format('M j, Y g:i A') }}</time></x-record-cell>
                <x-record-cell label="Status"><span @class(['record-directory-status', 'record-directory-status-active' => $closure->display_status === 'Active'])>{{ $closure->display_status }}</span></x-record-cell>
                <x-record-cell label="Created by">{{ $closure->creator ? trim($closure->creator->first_name.' '.$closure->creator->last_name) : 'N/A' }}</x-record-cell>
                <x-record-cell class="record-directory-row-actions"><div><a href="{{ route('admin.gym-closures.edit', $closure) }}" aria-label="Edit {{ $closure->title }}">Edit</a></div></x-record-cell>
            </tr>
        @endforeach
    </x-record-table>
</x-record-page>
@endsection
