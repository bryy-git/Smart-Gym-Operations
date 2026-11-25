<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Contracts\View\View;

class ActivityLogController extends Controller
{
    public function index(): View
    {
        return view('activity-logs.index', [
            'activities' => ActivityLog::query()
                ->select(['activity_id', 'user_id', 'action', 'affected_entity', 'affected_record_id', 'description', 'created_at'])
                ->with('user:user_id,first_name,last_name')
                ->orderByDesc('created_at')
                ->orderByDesc('activity_id')
                ->paginate(20),
        ]);
    }
}
