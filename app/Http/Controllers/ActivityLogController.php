<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        return $this->directory($request, ActivityLog::query()
            ->where('member_visible', false)
            ->with('user:user_id,first_name,last_name'), false);
    }

    public function memberIndex(Request $request): View
    {
        return $this->directory($request, ActivityLog::query()
            ->where('user_id', $request->user()->getKey())
            ->where('member_visible', true), true);
    }

    private function directory(Request $request, Builder $query, bool $memberView): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:190'],
            'record_type' => ['nullable', 'string', 'max:190'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ], [
            'date_to.after_or_equal' => 'Choose an end date on or after the start date.',
        ]);
        $search = $filters['search'] ?? '';
        $recordType = $filters['record_type'] ?? null;
        $recordTypes = (clone $query)->distinct()->pluck('affected_entity')
            ->mapWithKeys(fn (string $type) => [$type => ActivityLog::RECORD_LABELS[$type] ?? $type])
            ->sort(SORT_NATURAL | SORT_FLAG_CASE);

        $query->select(['activity_id', 'user_id', 'actor_name', 'action', 'affected_entity', 'affected_record_id', 'description', 'created_at']);

        if ($recordType !== null) {
            $query->where('affected_entity', $recordType);
        }

        if ($search !== '') {
            $pattern = '%'.$search.'%';
            $recordId = str_starts_with($search, '#') ? substr($search, 1) : $search;
            $actionMatches = array_keys(array_filter(ActivityLog::ACTION_LABELS, fn (string $label) => Str::contains($label, $search, ignoreCase: true)));
            $recordMatches = $recordTypes->filter(fn (string $label) => Str::contains($label, $search, ignoreCase: true))->keys()->all();

            $query->where(function (Builder $activity) use ($pattern, $recordId, $actionMatches, $recordMatches, $memberView): void {
                $activity->whereLike('action', $pattern)
                    ->orWhereLike('affected_entity', $pattern)
                    ->orWhereLike('description', $pattern)
                    ->orWhereIn('action', $actionMatches)
                    ->orWhereIn('affected_entity', $recordMatches);

                if (! $memberView) {
                    $activity->orWhereLike('actor_name', $pattern)
                        ->orWhereHas('user', fn (Builder $user) => $user
                            ->whereLike('first_name', $pattern)->orWhereLike('last_name', $pattern));
                }

                if (ctype_digit($recordId)) {
                    $activity->orWhere('affected_record_id', $recordId);
                }
            });
        }
        if (isset($filters['date_from'])) {
            $query->where('created_at', '>=', Carbon::parse($filters['date_from'], ActivityLog::DISPLAY_TIMEZONE)->startOfDay()->utc());
        }
        if (isset($filters['date_to'])) {
            $query->where('created_at', '<', Carbon::parse($filters['date_to'], ActivityLog::DISPLAY_TIMEZONE)->addDay()->startOfDay()->utc());
        }

        return view('activity-logs.index', [
            'activities' => $query->orderByDesc('created_at')->orderByDesc('activity_id')->paginate(20)->appends($filters),
            'filters' => $filters,
            'memberView' => $memberView,
            'recordTypes' => $recordTypes,
        ]);
    }
}
