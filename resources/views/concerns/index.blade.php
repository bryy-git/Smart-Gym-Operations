@extends($routePrefix === 'member.' ? 'layouts.account' : ($routePrefix === 'staff.' ? 'layouts.staff' : 'layouts.admin'))

@use('App\Models\Attendance')
@use('App\Models\Concern')

@php
    $memberView = $routePrefix === 'member.';
    $title = $memberView ? 'My Concerns' : 'Concerns';
    $columns = $memberView
        ? ['Concern', 'Status', 'Submitted', 'Rating']
        : ['Concern', 'Member', 'Status', 'Assigned to', 'Submitted', 'Rating'];
@endphp

@section('title', $title)

@section('content')
<x-record-page :title="$title" :class="$memberView ? 'concern-page member-record-directory' : 'concern-page'" :data-bs-theme="$memberView ? 'dark' : null">
    @if ($memberView)
        <x-slot:actions>
            <a class="record-directory-button record-directory-primary" href="{{ route('member.concerns.create') }}">Report a concern</a>
        </x-slot:actions>
    @else
        <section class="record-directory-panel record-directory-toolbar" aria-labelledby="concern-rating-summary">
            <div class="record-directory-list-heading">
                <h2 id="concern-rating-summary">Overall average rating</h2>
                @if ($ratingSummary->total > 0)
                    <span>{{ number_format($ratingSummary->total) }} {{ Str::plural('rating', $ratingSummary->total) }}</span>
                @endif
            </div>
            <p>{{ $ratingSummary->total > 0 ? number_format($ratingSummary->average, 2).' / 5' : 'No ratings yet.' }}</p>
        </section>
    @endif

    <x-record-table id="concern-records" heading="Reported concerns" noun="concern" :records="$concerns" :columns="$columns"
        :filtered="collect($filters)->filter()->isNotEmpty()" empty="No concerns found." pagination-view="pagination::bootstrap-5">
        <x-slot:filters>
            <form class="record-directory-filters concern-filters" method="GET" action="{{ route($routePrefix.'concerns.index') }}">
                <label for="concern-status-filter">Status
                    <select id="concern-status-filter" name="status">
                        <option value="">All statuses</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status }}" @selected(($filters['status'] ?? null) === $status)>{{ $status }}</option>
                        @endforeach
                    </select>
                </label>
                <label for="concern-category-filter">Category
                    <select id="concern-category-filter" name="category">
                        <option value="">All categories</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category }}" @selected(($filters['category'] ?? null) === $category)>{{ $category }}</option>
                        @endforeach
                    </select>
                </label>
                <div class="record-directory-filter-actions">
                    <button class="record-directory-button" type="submit">Apply filters</button>
                    @if (collect($filters)->filter()->isNotEmpty())
                        <a href="{{ route($routePrefix.'concerns.index') }}">Clear</a>
                    @endif
                </div>
            </form>
        </x-slot:filters>

        @foreach ($concerns as $concern)
            <tr role="row">
                <x-record-cell label="Concern">
                    <div class="concern-list-subject">
                        <a href="{{ route($routePrefix.'concerns.show', $concern) }}">{{ $concern->subject }}</a>
                        <span class="record-directory-meta">#{{ $concern->id }} · {{ $concern->category }}</span>
                    </div>
                </x-record-cell>
                @unless ($memberView)
                    <x-record-cell label="Member">{{ $concern->member->first_name }} {{ $concern->member->last_name }}</x-record-cell>
                @endunless
                <x-record-cell label="Status">
                    <span @class(['record-directory-status', 'record-directory-status-active' => $concern->status === Concern::IN_PROGRESS])>{{ $concern->status }}</span>
                </x-record-cell>
                @unless ($memberView)
                    <x-record-cell label="Assigned to">
                        {{ $concern->assignee ? trim($concern->assignee->first_name.' '.$concern->assignee->last_name) ?: $concern->assignee->role : 'Unassigned' }}
                    </x-record-cell>
                @endunless
                <x-record-cell label="Submitted">
                    <time datetime="{{ $concern->created_at->toIso8601String() }}">{{ $concern->created_at->setTimezone(Attendance::DISPLAY_TIMEZONE)->format('M j, Y') }}</time>
                </x-record-cell>
                <x-record-cell label="Rating">
                    @if ($memberView && $concern->isResolved() && $concern->rating === null)
                        <a class="record-directory-button" href="{{ route('member.concerns.show', $concern) }}#concern-experience">Rate experience</a>
                    @else
                        {{ $concern->rating === null ? '—' : $concern->rating.' / 5' }}
                    @endif
                </x-record-cell>
            </tr>
        @endforeach
    </x-record-table>
</x-record-page>
@endsection
