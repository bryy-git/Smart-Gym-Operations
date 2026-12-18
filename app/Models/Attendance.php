<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\WalkInVisitor;

class Attendance extends Model
{
    public const DISPLAY_TIMEZONE = 'Asia/Manila';

    protected $table = 'attendance';

    protected $primaryKey = 'attendance_id';

    protected $fillable = [
        'member_id',
        'walk_in_id',
        'check_in_at',
        'check_out_at',
        'attendance_source',
    ];

    protected function casts(): array
    {
        return [
            'check_in_at' => 'datetime',
            'check_out_at' => 'datetime',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'member_id', 'member_id');
    }

    public function corrections(): HasMany
    {
        return $this->hasMany(AttendanceCorrection::class, 'attendance_id', 'attendance_id');
    }

    public function walkIn(): BelongsTo { return $this->belongsTo(WalkInVisitor::class, 'walk_in_id', 'walk_in_id'); }
}
