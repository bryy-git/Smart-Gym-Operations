<section class="admin-overview-card admin-overview-activity" aria-labelledby="admin-activities-title">
    <div class="admin-activities-panel">
        <div class="admin-section-heading">
            <div>
                <h2 id="admin-activities-title">Recent activity</h2>
            </div>
        </div>
        @if ($activities->isEmpty())
            <p class="admin-empty-state">No activities have been recorded yet.</p>
        @else
            <ol class="admin-activity-list">
                @foreach ($activities as $activity)
                    <li>
                        <span class="admin-activity-marker" aria-hidden="true"></span>
                        <div class="admin-activity-content">
                            <p>{{ $activity->description ?: $activity->action }}</p>
                            <span>
                                {{ $activity->user
                                    ? trim($activity->user->first_name.' '.$activity->user->last_name)
                                    : 'System' }}
                                &middot; {{ $activity->affected_entity }}
                                @if ($activity->affected_record_id)
                                    #{{ $activity->affected_record_id }}
                                @endif
                            </span>
                        </div>
                        <time datetime="{{ $activity->created_at->toIso8601String() }}" title="{{ $activity->created_at->format('M j, Y, g:i A') }}">
                            {{ $activity->created_at->diffForHumans() }}
                        </time>
                    </li>
                @endforeach
            </ol>
        @endif
    </div>
</section>
