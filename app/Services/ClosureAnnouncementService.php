<?php

namespace App\Services;

use App\Models\GymClosure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class ClosureAnnouncementService
{
    public function relevant(?Carbon $since = null): Builder
    {
        return GymClosure::query()
            ->where('end_datetime', '>', $since ?? now())
            ->orderBy('start_datetime')
            ->orderBy('closure_id');
    }
}
