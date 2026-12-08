<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Concern;
use App\Models\Member;
use App\Models\Payment;
use App\Services\NotificationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ConcernController extends Controller
{
    public function memberIndex(Request $request): View
    {
        return $this->directory($request, $this->memberConcerns($request));
    }

    public function index(Request $request): View
    {
        $ratingSummary = Concern::query()->where('status', Concern::RESOLVED)
            ->selectRaw('AVG(rating) AS average, COUNT(rating) AS total')
            ->toBase()->first();

        return $this->directory($request, Concern::query()->with(['member', 'assignee'])
            ->orderByRaw('CASE WHEN status = ? THEN 1 ELSE 0 END', [Concern::RESOLVED]))
            ->with('ratingSummary', $ratingSummary);
    }

    public function create(Request $request): View
    {
        $member = $request->user()->member()->firstOrFail();
        $references = $this->references($request);

        return view('concerns.create', [
            'attendance' => isset($references['attendance_id']) ? $member->attendances()->findOrFail($references['attendance_id']) : null,
            'payment' => isset($references['payment_id']) ? $this->memberPayments($member)->findOrFail($references['payment_id']) : null,
            'categories' => Concern::CATEGORIES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $member = $request->user()->member()->firstOrFail();
        $data = $request->validate([
            'category' => ['required', Rule::in(Concern::CATEGORIES)],
            'subject' => 'required|string|max:120',
            'description' => 'required|string|max:4000',
        ]);
        $references = $this->references($request);

        if (isset($references['attendance_id'])) {
            $member->attendances()->findOrFail($references['attendance_id']);
        }
        if (isset($references['payment_id'])) {
            $this->memberPayments($member)->findOrFail($references['payment_id']);
        }

        $concern = DB::transaction(function () use ($request, $member, $data, $references): Concern {
            $concern = Concern::query()->create([...$data, ...$references, 'member_id' => $member->member_id]);
            ActivityLog::record($request, 'Concern submitted', 'Concern', ActivityLog::details([
                'Subject' => $concern->subject,
                'Category' => $concern->category,
                'Status' => $concern->status,
            ]), $concern);

            return $concern;
        });

        return $this->redirectToConcern($request, $concern, 'Concern submitted.');
    }

    public function memberShow(Request $request, int $concern): View
    {
        return $this->detail($request, $this->memberConcerns($request)->findOrFail($concern));
    }

    public function show(Request $request, Concern $concern): View
    {
        return $this->detail($request, $concern);
    }

    public function memberReply(Request $request, int $concern): RedirectResponse
    {
        $query = $this->memberConcerns($request);
        $query->findOrFail($concern);
        $data = $request->validate(['message' => 'required|string|max:4000']);

        $record = DB::transaction(function () use ($request, $query, $concern, $data): Concern {
            $record = $query->lockForUpdate()->findOrFail($concern);
            if ($record->isResolved()) {
                throw ValidationException::withMessages(['message' => 'This concern has already been resolved.']);
            }

            $record->replies()->create(['author_id' => $request->user()->user_id, 'message' => $data['message']]);
            $record->touch();
            ActivityLog::record($request, 'Concern reply sent', 'Concern', 'A reply was added to “'.$record->subject.'”.', $record);

            return $record;
        });

        return $this->redirectToConcern($request, $record, 'Reply sent.');
    }

    public function update(Request $request, Concern $concern, NotificationService $notifications): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(Concern::STATUSES)],
            'message' => 'nullable|string|max:4000',
        ]);

        DB::transaction(function () use ($request, $concern, $data, $notifications): void {
            $record = Concern::query()->lockForUpdate()->findOrFail($concern->id);
            if ($record->isResolved() || ! in_array($data['status'], $record->availableStatuses(), true)) {
                throw ValidationException::withMessages(['status' => 'This status change is no longer available.']);
            }

            $statusChanged = $data['status'] !== $record->status;
            $message = $data['message'] ?? null;
            if (! $statusChanged && $message === null) {
                throw ValidationException::withMessages(['message' => 'Add a reply or change the status.']);
            }

            $record->assigned_to ??= $request->user()->user_id;
            $record->status = $data['status'];
            if ($record->isResolved()) {
                $record->resolved_at = now();
            }
            $record->save();
            if ($message !== null) {
                $record->replies()->create(['author_id' => $request->user()->user_id, 'message' => $message]);
                $record->touch();
            }

            $summary = $statusChanged ? 'is now '.$record->status : 'received a reply';
            $notifications->create($record->member->user, 'Concern update', 'Concern #'.$record->id.' updated',
                'Your concern #'.$record->id.' '.$summary.'. Open My Concerns to view the update.', relatedRecordId: $record->getKey());
            ActivityLog::record($request, $statusChanged ? 'Concern marked '.$record->status : 'Concern reply sent', 'Concern', ActivityLog::details([
                'Subject' => $record->subject,
                'Status' => $record->status,
                ...($message !== null ? ['Reply' => 'Added'] : []),
            ]), $record);
        }, 3);

        return $this->redirectToConcern($request, $concern, 'Concern updated.');
    }

    public function rate(Request $request, int $concern): RedirectResponse
    {
        $query = $this->memberConcerns($request);
        $query->findOrFail($concern);
        $data = $request->validate(['rating' => 'required|integer|between:1,5', 'feedback' => 'nullable|string|max:1500']);

        $record = DB::transaction(function () use ($request, $query, $concern, $data): Concern {
            $record = $query->lockForUpdate()->findOrFail($concern);
            if (! $record->isResolved() || $record->rating !== null) {
                throw ValidationException::withMessages(['rating' => 'A resolved concern can be rated once.']);
            }

            $record->rating = $data['rating'];
            $record->feedback = $data['feedback'] ?? null;
            $record->rated_at = now();
            $record->save();
            ActivityLog::record($request, 'Concern rated', 'Concern', ActivityLog::details([
                'Subject' => $record->subject,
                'Rating' => $record->rating.' out of 5',
                ...($record->feedback !== null ? ['Feedback' => 'Submitted'] : []),
            ]), $record);

            return $record;
        });

        return $this->redirectToConcern($request, $record, 'Rating submitted. Thank you for your feedback.');
    }

    private function directory(Request $request, Builder $query): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(Concern::STATUSES)],
            'category' => ['nullable', Rule::in(Concern::CATEGORIES)],
        ]);
        foreach ($filters as $column => $value) {
            if ($value !== null) {
                $query->where($column, $value);
            }
        }

        return view('concerns.index', [
            'routePrefix' => $this->routePrefix($request),
            'concerns' => $query->latest('updated_at')->latest('id')->paginate(15)->appends($filters),
            'filters' => $filters,
            'statuses' => Concern::STATUSES,
            'categories' => Concern::CATEGORIES,
        ]);
    }

    private function detail(Request $request, Concern $concern): View
    {
        return view('concerns.show', [
            'routePrefix' => $this->routePrefix($request),
            'concern' => $concern->load(['member', 'assignee', 'replies.author', 'attendance', 'payment']),
        ]);
    }

    private function memberConcerns(Request $request): Builder
    {
        $member = $request->user()->member()->firstOrFail();

        return Concern::query()->where('member_id', $member->member_id);
    }

    private function references(Request $request): array
    {
        return $request->validate([
            'attendance_id' => ['nullable', 'integer', 'min:1', Rule::prohibitedIf($request->input('category') !== 'Attendance')],
            'payment_id' => ['nullable', 'integer', 'min:1', Rule::prohibitedIf($request->input('category') !== 'Payment')],
        ]);
    }

    private function memberPayments(Member $member): Builder
    {
        return Payment::query()->whereHas('membership', fn (Builder $membership) => $membership->where('member_id', $member->member_id));
    }

    private function redirectToConcern(Request $request, Concern $concern, string $message): RedirectResponse
    {
        return redirect()->route($this->routePrefix($request).'concerns.show', $concern)->with('success', $message);
    }

    private function routePrefix(Request $request): string
    {
        return strtolower($request->user()->role).'.';
    }
}
