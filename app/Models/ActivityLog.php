<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ActivityLog extends Model
{
    public const DISPLAY_TIMEZONE = 'Asia/Manila';

    public const ACTION_LABELS = [
        'Member created' => 'Member added',
        'Operating interval added' => 'Gym opening hours added',
        'Operating interval updated' => 'Gym hours updated',
        'Weekday schedule updated' => 'Monday to Friday schedule updated',
        'Maximum capacity updated' => 'Gym capacity updated',
    ];

    public const RECORD_LABELS = [
        'Attendance' => 'Gym visit',
        'Operating schedule' => 'Gym hours',
        'User' => 'Team account',
    ];

    public $timestamps = false;

    protected $table = 'activity_logs';

    protected $primaryKey = 'activity_id';

    protected $fillable = [
        'user_id',
        'actor_name',
        'member_visible',
        'action',
        'affected_entity',
        'affected_record_id',
        'old_values',
        'new_values',
        'description',
        'ip_address',
        'created_at',
    ];

    public static function record(Request $request, string $action, string $entity, string $description, ?Model $record = null): void
    {
        $actor = $request->user();

        self::query()->create([
            'user_id' => $actor->getKey(),
            'actor_name' => trim($actor->first_name.' '.$actor->last_name) ?: $actor->role.' #'.$actor->getKey(),
            'member_visible' => $actor->role === 'Member',
            'action' => $action,
            'affected_entity' => $entity,
            'affected_record_id' => $record?->getKey(),
            'description' => $description,
            'ip_address' => $request->ip(),
            'created_at' => now('UTC'),
        ]);
    }

    /** @param array<string, string|int|null> $fields */
    public static function details(array $fields): string
    {
        $details = [];
        foreach ($fields as $label => $value) {
            $details[] = $label.': '.($value ?? 'Cleared');
        }

        return implode(' · ', $details);
    }

    /** @param array<string, string> $labels */
    public static function changedFields(Model $record, array $labels): array
    {
        $fields = [];
        foreach (array_intersect_key($labels, $record->getChanges()) as $attribute => $label) {
            $fields[$label] = $record->getAttributes()[$attribute];
        }

        return $fields;
    }

    public static function localTimestamp(Carbon $timestamp): string
    {
        return $timestamp->copy()->setTimezone(self::DISPLAY_TIMEZONE)->format('M j, Y g:i A').' PHT';
    }

    public function actorName(): string
    {
        return $this->actor_name ?: ($this->user
            ? (trim($this->user->first_name.' '.$this->user->last_name) ?: 'User #'.$this->user_id)
            : 'System');
    }

    public function actionLabel(): string
    {
        return self::ACTION_LABELS[$this->action] ?? $this->action;
    }

    public function actionDescription(): ?string
    {
        $description = trim((string) $this->description);
        if ($description !== '' && ! in_array($description, [$this->action, $this->actionLabel()], true)) {
            return $description;
        }

        if ($this->affected_entity === 'Operating schedule' && str_ends_with($this->action, ' marked closed')) {
            $day = substr($this->action, 0, -strlen(' marked closed'));

            return "The regular gym schedule was set to closed on {$day}.";
        }

        return match ($this->action) {
            'Checked in' => 'You recorded your arrival at the gym.',
            'Checked out' => 'You recorded the end of your gym visit.',
            'Member checked in' => 'A member’s arrival at the gym was recorded.',
            'Member checked out' => 'The end of a member’s gym visit was recorded.',
            'Attendance corrected' => 'The check-in or check-out time was corrected for this visit.',
            'Maximum capacity updated' => 'The limit on how many people can be in the gym at once changed.',
            'Concern submitted' => 'You sent a concern to the gym team for review.',
            'Concern reply sent' => 'A message was added to the concern conversation.',
            'Concern rated' => 'You left a rating for how the gym team handled your concern.',
            'Concern marked In Progress' => 'The gym team started working on this concern.',
            'Concern marked Resolved' => 'The gym team marked this concern as resolved.',
            'Gym information updated' => 'The gym’s information in the portal was edited.',
            'Member created' => 'A new member profile was registered in the system.',
            'Member details updated' => 'Information in this member’s profile was edited.',
            'Member marked Active' => 'The member’s profile was set to active and their login was enabled.',
            'Member marked Inactive' => 'The member’s profile was set to inactive and their login was disabled.',
            'Member permanently deleted' => 'This member’s profile was removed from the system.',
            'RFID card assigned' => 'A scan card was linked to this member for gym attendance.',
            'RFID card removed' => 'The scan card was unlinked from this member’s profile.',
            'Paid membership assigned' => 'A paid membership was added to a member’s account.',
            'Membership purchase requested' => 'You sent a request to buy a membership.',
            'Membership renewal requested' => 'You sent a request to renew your membership.',
            'Membership request approved' => 'The gym team accepted this membership request.',
            'Membership request rejected' => 'The gym team declined this membership request.',
            'Membership plan created' => 'A new plan was added to the list of membership options.',
            'Membership plan updated' => 'The details of this membership plan were edited.',
            'Membership plan marked Active' => 'This plan became available for members to choose.',
            'Membership plan marked Inactive' => 'This plan was taken off the list of available options.',
            'Operating interval added' => 'A new opening and closing time was added to the gym schedule.',
            'Operating interval updated' => 'An existing time slot in the regular gym schedule was edited.',
            'Weekday schedule updated' => 'The regular gym schedule for Monday through Friday changed.',
            'Closure announcement created' => 'An announcement was added to let members know about a gym closure.',
            'Closure announcement updated' => 'The details of a gym closure announcement were edited.',
            'Payment recorded' => 'A membership payment was added to the gym’s records.',
            'Profile updated' => 'Personal details in the account settings were saved.',
            'Password changed' => 'The account’s sign-in password was updated.',
            'Team account created' => 'A new account was set up for a staff member or admin.',
            'Team account updated' => 'The details of a staff or admin account were edited.',
            'Team account deleted' => 'A staff or admin account was removed.',
            default => null,
        };
    }

    public function recordLabel(): string
    {
        $label = self::RECORD_LABELS[$this->affected_entity] ?? $this->affected_entity;

        return $this->affected_record_id === null ? $label : $label.' #'.$this->affected_record_id;
    }

    public function localDate(): Carbon
    {
        return $this->created_at->setTimezone(self::DISPLAY_TIMEZONE);
    }

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }
}
