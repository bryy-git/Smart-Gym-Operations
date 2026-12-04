@extends($routePrefix === 'member.' ? 'layouts.account' : ($routePrefix === 'staff.' ? 'layouts.staff' : 'layouts.admin'))

@use('App\Models\Attendance')

@php($memberView = $routePrefix === 'member.')

@section('title', 'Concern #'.$concern->id)

@section('content')
<x-record-page :title="$concern->subject" :description="'Concern #'.$concern->id.' · '.$concern->category" class="concern-page concern-detail">
    <x-slot:actions>
        <div class="record-directory-actions">
            <a class="record-directory-button" href="{{ route($routePrefix.'concerns.index') }}">Back to {{ $memberView ? 'My Concerns' : 'Concerns' }}</a>
            @if ($memberView && $concern->isResolved() && $concern->rating === null)
                <a class="record-directory-button record-directory-primary" href="#concern-experience">Rate experience</a>
            @endif
        </div>
    </x-slot:actions>

    <div class="concern-detail-layout">
        <section class="record-directory-panel" aria-labelledby="concern-conversation">
            <div class="record-directory-toolbar">
                <div class="record-directory-list-heading"><h2 id="concern-conversation">Conversation</h2></div>
            </div>
            <article class="record-directory-entry">
                <div class="record-directory-list-heading">
                    <h3>{{ $memberView ? 'You' : $concern->member->first_name.' '.$concern->member->last_name }}</h3>
                    <time class="record-directory-meta" datetime="{{ $concern->created_at->toIso8601String() }}">{{ $concern->created_at->setTimezone(Attendance::DISPLAY_TIMEZONE)->format('M j, Y g:i A') }}</time>
                </div>
                <p class="concern-message">{{ $concern->description }}</p>
            </article>
            @foreach ($concern->replies as $reply)
                <article class="record-directory-entry">
                    <div class="record-directory-list-heading">
                        <h3>{{ $reply->author_id === auth()->id() ? 'You' : (trim(($reply->author?->first_name ?? '').' '.($reply->author?->last_name ?? '')) ?: $reply->author?->role ?? 'Former account') }}</h3>
                        <time class="record-directory-meta" datetime="{{ $reply->created_at->toIso8601String() }}">{{ $reply->created_at->setTimezone(Attendance::DISPLAY_TIMEZONE)->format('M j, Y g:i A') }}</time>
                    </div>
                    <p class="concern-message">{{ $reply->message }}</p>
                </article>
            @endforeach

            @unless ($concern->isResolved())
                <form class="record-directory-entry concern-form" method="POST" action="{{ route($routePrefix.($memberView ? 'concerns.reply' : 'concerns.update'), $concern) }}">
                    @csrf
                    @unless ($memberView)
                        @method('PATCH')
                    @endunless
                    <div class="record-directory-fields">
                        @unless ($memberView)
                            <label for="concern-update-status">Status
                                <select id="concern-update-status" name="status">
                                    @foreach ($concern->availableStatuses() as $status)
                                        <option value="{{ $status }}" @selected(old('status', $concern->status) === $status)>{{ $status }}</option>
                                    @endforeach
                                </select>
                            </label>
                        @endunless
                        <label for="concern-message" class="record-directory-field-full">{{ $memberView ? 'Reply' : 'Reply to member (optional)' }}
                            <textarea id="concern-message" name="message" rows="3" maxlength="4000" @required($memberView)>{{ old('message') }}</textarea>
                        </label>
                    </div>
                    <div class="record-directory-actions">
                        <button class="record-directory-button record-directory-primary" type="submit">{{ $memberView ? 'Send reply' : 'Save update' }}</button>
                    </div>
                </form>
            @endunless
        </section>

        <div class="concern-detail-sidebar">
            <section class="record-directory-panel record-directory-toolbar" aria-labelledby="concern-details">
                <div class="record-directory-list-heading"><h2 id="concern-details">Concern details</h2></div>
                <dl class="concern-metadata">
                    <div><dt>Status</dt><dd><span class="record-directory-status">{{ $concern->status }}</span></dd></div>
                    @unless ($memberView)
                        <div><dt>Assigned to</dt><dd>{{ $concern->assignee ? trim($concern->assignee->first_name.' '.$concern->assignee->last_name) ?: $concern->assignee->role : 'Unassigned' }}</dd></div>
                    @endunless
                    @if ($concern->resolved_at)
                        <div><dt>Resolved on</dt><dd><time datetime="{{ $concern->resolved_at->toIso8601String() }}">{{ $concern->resolved_at->setTimezone(Attendance::DISPLAY_TIMEZONE)->format('M j, Y g:i A') }}</time></dd></div>
                    @endif
                    @if ($concern->attendance)
                        <div><dt>Linked visit</dt><dd>
                            @if ($memberView)
                                <a href="{{ route('member.attendance.index') }}#member-attendance-history">{{ $concern->attendance->check_in_at->setTimezone(Attendance::DISPLAY_TIMEZONE)->format('M j, Y g:i A') }}</a>
                            @else
                                <a href="{{ route($routePrefix.'attendance.edit', $concern->attendance) }}">{{ $concern->attendance->check_in_at->setTimezone(Attendance::DISPLAY_TIMEZONE)->format('M j, Y g:i A') }}</a>
                            @endif
                        </dd></div>
                    @endif
                    @if ($concern->payment)
                        <div><dt>Linked payment</dt><dd><a href="{{ route($routePrefix.'payments.show', $concern->payment) }}">Receipt #{{ $concern->payment_id }}</a></dd></div>
                    @endif
                </dl>
            </section>

            @if ($concern->isResolved())
                <section class="record-directory-panel record-directory-toolbar" aria-labelledby="concern-experience">
                    <div class="record-directory-list-heading"><h2 id="concern-experience">{{ $memberView && $concern->rating === null ? 'Rate your experience' : 'Experience rating' }}</h2></div>
                    @if ($concern->rating !== null)
                        <p class="concern-message"><strong>{{ $concern->rating }} out of 5 stars</strong></p>
                        @if (filled($concern->feedback))
                            <p class="concern-message">{{ $concern->feedback }}</p>
                        @endif
                    @elseif ($memberView)
                        <form class="concern-form" action="{{ route('member.concerns.rate', $concern) }}" method="POST">
                            @csrf
                            <fieldset class="concern-rating">
                                <legend>How was your experience getting this concern resolved?</legend>
                                <div class="concern-rating-options">
                                    @foreach (range(1, 5) as $stars)
                                        <label>
                                            <input type="radio" name="rating" value="{{ $stars }}" @checked((int) old('rating') === $stars) required>
                                            <span>{{ $stars }} <span aria-hidden="true">&#9733;</span><span class="visually-hidden">{{ Str::plural('star', $stars) }}</span></span>
                                        </label>
                                    @endforeach
                                </div>
                            </fieldset>
                            <div class="record-directory-fields">
                                <label for="concern-feedback" class="record-directory-field-full">Feedback (optional)
                                    <textarea id="concern-feedback" name="feedback" rows="3" maxlength="1500">{{ old('feedback') }}</textarea>
                                </label>
                            </div>
                            <div class="record-directory-actions">
                                <button class="record-directory-button record-directory-primary" type="submit">Submit rating</button>
                            </div>
                        </form>
                    @else
                        <p class="record-directory-meta">The member has not submitted a rating.</p>
                    @endif
                </section>
            @endif
        </div>
    </div>
</x-record-page>
@endsection
