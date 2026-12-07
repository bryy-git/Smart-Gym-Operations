@extends($memberView ? 'layouts.account' : 'layouts.admin')

@php
    $title = $memberView ? 'My Activity Logs' : 'Activity Logs';
    $indexRoute = $memberView ? 'member.activity-logs.index' : 'admin.activity-logs.index';
    $columns = $memberView
        ? ['What happened', 'Description', 'When (Philippine time)']
        : ['What happened', 'Description', 'Who did it', 'When (Philippine time)'];
    $description = $memberView ? 'See what you did in the member portal, with the latest activity first.' : 'See what changed, who did it, and when. Latest activity appears first.';
    $filtered = collect($filters)->contains(fn ($value) => filled($value));
@endphp

@section('title', $title)

@section('content')
<x-record-page :title="$title" :description="$description" class="activity-directory {{ $memberView ? 'member-record-directory member-activity-directory' : '' }}" :data-bs-theme="$memberView ? 'dark' : null">
    <x-record-table id="activity-records" heading="Recorded activity" noun="entry" :records="$activities" :filtered="$filtered"
        :columns="$columns"
        :empty="$filtered ? 'No activity matches these filters.' : 'No activity has been recorded yet.'">
        <x-slot:filters>
            <form class="record-directory-filters" method="GET" action="{{ route($indexRoute) }}">
                <div class="record-directory-search">
                    <label for="activity-search">Search activity</label>
                    <input id="activity-search" type="search" name="search" maxlength="190" value="{{ $filters['search'] ?? '' }}" placeholder="{{ $memberView ? 'Action or reference number' : 'Action, name, or reference number' }}">
                </div>
                <div>
                    <label for="activity-record-type">Activity type</label>
                    <select id="activity-record-type" name="record_type">
                        <option value="">All types</option>
                        @foreach ($recordTypes as $type => $label)
                            <option value="{{ $type }}" @selected(($filters['record_type'] ?? null) === (string) $type)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="activity-date-from">Start date (PHT)</label>
                    <input id="activity-date-from" type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}">
                </div>
                <div>
                    <label for="activity-date-to">End date (PHT)</label>
                    <input id="activity-date-to" type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}">
                </div>
                <div class="record-directory-filter-actions">
                    <button type="submit" class="record-directory-button">Apply filters</button>
                    @if ($filtered)
                        <a href="{{ route($indexRoute) }}">Clear filters</a>
                    @endif
                </div>
            </form>
        </x-slot:filters>
        @foreach ($activities as $activity)
            <tr role="row">
                <th scope="row" role="rowheader" class="record-directory-identity">
                    <strong>{{ $activity->actionLabel() }}</strong>
                </th>
                <x-record-cell label="Description" class="activity-directory-description">
                    {{ $activity->actionDescription() ?? 'No details were recorded.' }}
                </x-record-cell>
                @unless ($memberView)
                    <x-record-cell label="Who did it">{{ $activity->actorName() }}</x-record-cell>
                @endunless
                <x-record-cell label="When (Philippine time)">
                    @php($localDate = $activity->localDate())
                    <time datetime="{{ $localDate->toIso8601String() }}">{{ $localDate->format('M j, Y g:i A') }}</time>
                </x-record-cell>
            </tr>
        @endforeach
    </x-record-table>
</x-record-page>
@endsection
