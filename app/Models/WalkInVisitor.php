<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WalkInVisitor extends Model
{
    protected $table = 'walk_in_visitors';
    protected $primaryKey = 'walk_in_id';
    protected $fillable = ['first_name', 'last_name', 'address'];

    public function attendances(): HasMany { return $this->hasMany(Attendance::class, 'walk_in_id', 'walk_in_id'); }
    public function payments(): HasMany { return $this->hasMany(Payment::class, 'walk_in_id', 'walk_in_id'); }
}
