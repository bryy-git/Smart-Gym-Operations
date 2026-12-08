<?php

namespace App\Services;

use App\Jobs\DeliverNotificationEmail;
use App\Models\Notification;
use App\Models\OnlineApplication;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class NotificationService
{
    public function create(
        User $user,
        string $type,
        string $title,
        string $message,
        ?int $membershipId = null,
        bool $sendEmail = true,
        ?int $relatedRecordId = null,
    ): Notification {
        return DB::transaction(function () use ($user, $type, $title, $message, $membershipId, $sendEmail, $relatedRecordId): Notification {
            $notification = Notification::query()->create([
                'user_id' => $user->user_id,
                'notification_type' => $type,
                'title' => $title,
                'message' => $message,
                'related_record_id' => $relatedRecordId ?? $membershipId,
                'is_read' => false,
                'created_at' => now(),
            ]);

            $notification->deliveries()->create([
                'delivery_channel' => 'In-system',
                'delivery_status' => 'Sent',
                'sent_at' => now(),
            ]);

            if ($sendEmail) {
                $notification->deliveries()->create([
                    'delivery_channel' => 'Email',
                    'delivery_status' => 'Pending',
                ]);
                DeliverNotificationEmail::dispatch($notification->notification_id, $membershipId)->afterCommit();
            }

            return $notification;
        });
    }

    public function notifyAdminsOfApplication(OnlineApplication $application): void
    {
        $type = 'Member application';
        $title = 'New member application #'.$application->getKey();
        $name = trim($application->first_name.' '.$application->last_name);
        $message = $name.' submitted an application. Review it under Members → Online applications.';

        $admins = User::query()
            ->where('role', 'Admin')
            ->where('account_status', 'Active')
            ->whereDoesntHave('notifications', fn (Builder $notifications) => $notifications
                ->where('notification_type', $type)->where('title', $title))
            ->get();

        foreach ($admins as $admin) {
            $this->create($admin, $type, $title, $message, sendEmail: false, relatedRecordId: $application->getKey());
        }
    }
}
