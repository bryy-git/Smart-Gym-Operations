@extends($routePrefix === 'member.' ? 'layouts.account' : ($routePrefix === 'staff.' ? 'layouts.staff' : 'layouts.admin'))

@section('title', 'Notification History')

@section('content')
@php($memberView = $routePrefix === 'member.')
<x-record-page :class="$memberView ? 'member-record-directory' : null" :data-bs-theme="$memberView ? 'dark' : null" title="Notification History"
    :description="$memberView ? 'Review updates about your membership and the gym.' : 'Review recent messages and check their delivery status.'">
    <x-slot:actions>
        @if ($focusedNotificationId > 0)
            <a class="record-directory-button" href="{{ route($routePrefix.'notifications.index') }}">View all notifications</a>
        @endif
    </x-slot:actions>
    <section class="record-directory-panel" aria-labelledby="notification-records">
        <div class="record-directory-toolbar">
            <div class="record-directory-list-heading">
                <h2 id="notification-records">Notifications</h2>
                <span>{{ number_format($notifications->total()) }} {{ Str::plural('notification', $notifications->total()) }}</span>
            </div>
        </div>
        @forelse ($notifications as $notification)
            <article @class(['record-directory-entry', 'notification-entry', 'member-notification-unread' => $memberView && ! $notification->is_read]) aria-labelledby="notification-{{ $notification->notification_id }}">
                <div class="record-directory-list-heading">
                    <h3 id="notification-{{ $notification->notification_id }}">{{ $notification->title }}</h3>
                    <span @class(['record-directory-status', 'record-directory-status-active' => ! $notification->is_read])>{{ $notification->is_read ? 'Read' : 'Unread' }}</span>
                </div>
                <p class="record-directory-meta">{{ $notification->notification_type }} &middot; <time datetime="{{ $notification->created_at->toIso8601String() }}">{{ $notification->created_at->format('M j, Y g:i A') }}</time></p>
                <p class="notification-message">{{ $notification->message }}</p>
                <details class="record-directory-disclosure">
                    <summary>Delivery status</summary>
                    <ul>
                        @forelse ($notification->deliveries as $delivery)
                            <li>
                                {{ $delivery->delivery_channel }}: {{ $delivery->delivery_status }}
                                @if ($delivery->sent_at)
                                    (<time datetime="{{ $delivery->sent_at->toIso8601String() }}">{{ $delivery->sent_at->format('M j, Y g:i A') }}</time>)
                                @endif
                            </li>
                        @empty
                            <li>Delivery tracking is unavailable for this notification.</li>
                        @endforelse
                    </ul>
                </details>
                <div class="record-directory-actions">
                    @if ($focusedNotificationId === 0)
                        <a class="record-directory-button" href="{{ route($routePrefix.'notifications.open', $notification) }}" aria-label="View {{ $notification->title }}">View</a>
                    @endif
                    @unless ($notification->is_read)
                        <form class="js-loading-form" method="POST" action="{{ route($routePrefix.'notifications.read', $notification) }}">
                            @csrf
                            @method('PATCH')
                            <button class="record-directory-button" type="submit">Mark as read</button>
                        </form>
                    @endunless
                    <form method="POST" action="{{ route($routePrefix.'notifications.destroy', $notification) }}"
                        data-confirm="true" data-confirm-title="Delete notification?"
                        data-confirm-message="This notification will be permanently removed." data-confirm-label="Delete">
                        @csrf
                        @method('DELETE')
                        <button class="record-directory-button" type="submit">Delete notification</button>
                    </form>
                </div>
            </article>
        @empty
            <div class="record-directory-empty">
                @if ($notifications->total() > 0 && $memberView)
                    <p><strong>No notifications on this page.</strong></p>
                    <a href="{{ $notifications->url(1) }}">Go to the first page</a>
                @else
                    <p><strong>No notifications are available.</strong></p>
                @endif
            </div>
        @endforelse
        @if ($notifications->hasPages())
            <div class="record-directory-pagination">{{ $notifications->links($memberView ? 'pagination::bootstrap-5' : null) }}</div>
        @endif
    </section>
</x-record-page>
@endsection
