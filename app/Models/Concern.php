<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Concern extends Model
{
    public const CATEGORIES = ['Attendance', 'Payment', 'Equipment', 'Other'];

    public const OPEN = 'Open';

    public const IN_PROGRESS = 'In Progress';

    public const RESOLVED = 'Resolved';

    public const STATUSES = [self::OPEN, self::IN_PROGRESS, self::RESOLVED];

    protected $fillable = ['member_id', 'category', 'subject', 'description', 'attendance_id', 'payment_id'];

    protected $attributes = ['status' => self::OPEN];

    protected function casts(): array
    {
        return ['resolved_at' => 'datetime', 'rating' => 'integer', 'rated_at' => 'datetime'];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'member_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function attendance(): BelongsTo
    {
        return $this->belongsTo(Attendance::class, 'attendance_id');
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class, 'payment_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(ConcernReply::class)->orderBy('id');
    }

    public function isResolved(): bool
    {
        return $this->status === self::RESOLVED;    
    }

    public function availableStatuses(): array
    {
        return match ($this->status) {
            self::OPEN => self::STATUSES,
            self::IN_PROGRESS => [self::IN_PROGRESS, self::RESOLVED],
            self::RESOLVED => [self::RESOLVED],
        };
    }
}
