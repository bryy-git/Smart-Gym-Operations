@if ($notifications->isEmpty())
    <p class="portal-notification-state">No notifications yet.</p>
@else
    <ul class="portal-notification-list">
        @foreach ($notifications as $notification)
            <li>
                <div class="portal-notification-row">
                    <strong>{{ $notification->title }}</strong>
                    @unless ($notification->is_read)
                        <span class="portal-notification-unread">Unread</span>
                    @endunless
                </div>
                <p>{{ Str::limit($notification->message, 140) }}</p>
                <div class="portal-notification-row">
                    <time datetime="{{ $notification->created_at->toIso8601String() }}">{{ $notification->created_at->format('M j, Y g:i A') }}</time>
                    <a class="portal-notification-view" href="{{ route($routePrefix.'notifications.open', $notification) }}" aria-label="View {{ $notification->title }}">View</a>
                </div>
            </li>
        @endforeach
    </ul>
@endif
