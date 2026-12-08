<?php

namespace App\Http\Controllers;

use App\Models\Concern;
use App\Models\Notification;
use App\Models\OnlineApplication;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $focusedNotificationId = $request->integer('notification');
        $notifications = $this->inbox($request)->with('deliveries');
        if ($focusedNotificationId > 0) {
            $notifications->whereKey($focusedNotificationId);
        }

        return view('notifications.index', [
            'routePrefix' => $this->routePrefix($request),
            'notifications' => $notifications->paginate(15),
            'focusedNotificationId' => $focusedNotificationId,
        ]);
    }

    public function preview(Request $request): Response
    {
        return response()->view('notifications.preview', [
            'routePrefix' => $this->routePrefix($request),
            'notifications' => $this->inbox($request)->limit(5)->get(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function open(Request $request, int $notification): RedirectResponse
    {
        $record = $this->ownedNotification($request, $notification);
        $routePrefix = $this->routePrefix($request);
        $relatedId = $this->relatedRecordId($record);

        if ($record->notification_type === 'Member application' && $routePrefix !== 'member.') {
            return $relatedId !== null && OnlineApplication::query()->whereKey($relatedId)->exists()
                ? redirect()->route($routePrefix.'applications.review', $relatedId)
                : redirect()->route($routePrefix.'applications.index');
        }

        if ($record->notification_type === 'Concern update') {
            $concerns = Concern::query()->whereKey($relatedId);
            if ($routePrefix === 'member.') {
                $concerns->whereHas('member', fn ($members) => $members->where('user_id', $request->user()->getKey()));
            }

            return $relatedId !== null && $concerns->exists()
                ? redirect()->route($routePrefix.'concerns.show', $relatedId)
                : redirect()->route($routePrefix.'concerns.index');
        }

        if ($record->notification_type === 'Membership Reminder' && $routePrefix === 'member.') {
            $parameters = $relatedId === null ? [] : ['membership' => $relatedId];

            return redirect()->to(route('member.memberships.index', $parameters).'#membership-history-heading');
        }

        return redirect()->route($routePrefix.'notifications.index', ['notification' => $record->getKey()]);
    }

    private function relatedRecordId(Notification $notification): ?int
    {
        if ($notification->related_record_id !== null) {
            return $notification->related_record_id;
        }

        $legacyTitle = match ($notification->notification_type) {
            'Member application' => '/\ANew member application #([1-9][0-9]*)\z/',
            'Concern update' => '/\AConcern #([1-9][0-9]*) updated\z/',
            default => null,
        };

        return $legacyTitle !== null && preg_match($legacyTitle, $notification->title, $matches) === 1
            ? (int) $matches[1]
            : null;
    }

    private function inbox(Request $request): HasMany
    {
        return $request->user()->notifications()->latest('created_at')->latest('notification_id');
    }

    public function markAsRead(Request $request, int $notification): RedirectResponse
    {
        $record = $this->ownedNotification($request, $notification);
        $record->is_read = true;
        $record->save();

        return redirect()
            ->route($this->routePrefix($request).'notifications.index')
            ->with('success', 'Notification marked as read.');
    }

    public function destroy(Request $request, int $notification): RedirectResponse
    {
        $this->ownedNotification($request, $notification)->delete();

        return redirect()
            ->route($this->routePrefix($request).'notifications.index')
            ->with('success', 'Notification deleted.');
    }

    private function ownedNotification(Request $request, int $notification): Notification
    {
        return Notification::query()
            ->where('user_id', $request->user()->user_id)
            ->whereKey($notification)
            ->firstOrFail();
    }

    private function routePrefix(Request $request): string
    {
        return match ($request->user()->role) {
            'Admin' => 'admin.',
            'Staff' => 'staff.',
            default => 'member.',
        };
    }
}
