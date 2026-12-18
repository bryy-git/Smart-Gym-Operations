<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class Payment extends Model
{
    public const DISPLAY_TIMEZONE = 'Asia/Manila';

    public $timestamps = false;

    protected $table = 'payments';

    protected $primaryKey = 'payment_id';

    protected $fillable = [
        'membership_id',
        'walk_in_id',
        'amount',
        'payment_method',
        'reference_number',
        'payment_date',
        'received_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'payment_date' => 'datetime',
        ];
    }

    public function localPaymentDate(): Carbon
    {
        return $this->payment_date->setTimezone(self::DISPLAY_TIMEZONE);
    }

    public function membership(): BelongsTo
    {
        return $this->belongsTo(Membership::class, 'membership_id', 'membership_id');
    }

    public function walkIn(): BelongsTo { return $this->belongsTo(WalkInVisitor::class, 'walk_in_id', 'walk_in_id'); }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by', 'user_id');
    }
}
