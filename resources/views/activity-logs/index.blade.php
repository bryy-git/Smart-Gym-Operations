@extends('layouts.admin')

@section('title', 'Activity Logs')

@section('content')
<x-record-page title="Activity Logs" description="Review the activity entries recorded by the system.">
    <x-record-table id="activity-records" heading="Recorded activity" noun="entry" :records="$activities"
        :columns="['Action', 'Performed by', 'Record', 'Date']" empty="No activity has been recorded yet.">
        @foreach ($activities as $activity)
            <tr role="row">
                <th scope="row" role="rowheader" class="record-directory-identity">
                    <strong>{{ $activity->action }}</strong>
                    @if (filled($activity->description) && $activity->description !== $activity->action)
                        <span>{{ $activity->description }}</span>
                    @endif
                </th>
                <x-record-cell label="Performed by">{{ $activity->user ? trim($activity->user->first_name.' '.$activity->user->last_name) : 'System' }}</x-record-cell>
                <x-record-cell label="Record">
                    {{ $activity->affected_entity }}
                    @if ($activity->affected_record_id)
                        #{{ $activity->affected_record_id }}
                    @endif
                </x-record-cell>
                <x-record-cell label="Date">
                    <time datetime="{{ $activity->created_at->toIso8601String() }}">{{ $activity->created_at->format('M j, Y g:i A') }}</time>
                </x-record-cell>
            </tr>
        @endforeach
    </x-record-table>
</x-record-page>
@endsection
