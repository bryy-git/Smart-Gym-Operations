<section class="admin-overview-card admin-overview-activity" aria-labelledby="admin-activities-title">
    <div class="admin-activities-panel">
        <div class="admin-section-heading">
            <div>
                <h2 id="admin-activities-title">Recent activity</h2>
            </div>
            <a href="{{ route('admin.activity-logs.index') }}">View activity logs</a>
        </div>
        @if ($activities->isEmpty())
            <p class="admin-empty-state">No activities have been recorded yet.</p>
        @else
            <ol class="admin-activity-list">
                @foreach ($activities as $activity)
                    <li>
                        <span class="admin-activity-marker" aria-hidden="true"></span>
                        <div class="admin-activity-content">
                            <p>{{ $activity->actionDescription() ?? $activity->actionLabel() }}</p>
                            <span>
                                {{ $activity->actorName() }}
                                &middot; {{ $activity->recordLabel() }}
                            </span>
                        </div>
                        <time datetime="{{ $activity->created_at->toIso8601String() }}" title="{{ $activity->localDate()->format('M j, Y, g:i A') }} PHT">
                            {{ $activity->created_at->diffForHumans() }}
                        </time>
                    </li>
                @endforeach
            </ol>
        @endif
    </div>
</section>
