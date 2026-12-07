<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Member;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class MemberProfileService
{
    /**
     * Persist the profile atomically and return the saved values of the changed fields.
     *
     * @param array<string, mixed> $validated
     */
    public function update(User $user, ?Member $member, array $validated): array
    {
        return DB::transaction(function () use ($user, $member, $validated): array {
            $lockedUser = User::query()
                ->whereKey($user->user_id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedUser->first_name = $validated['first_name'];
            $lockedUser->last_name = $validated['last_name'];
            $lockedUser->email = trim($validated['email']);
            $lockedUser->save();
            $changes = ActivityLog::changedFields($lockedUser, ['first_name' => 'First name', 'last_name' => 'Last name', 'email' => 'Email']);

            if ($member === null) {
                return $changes;
            }

            $lockedMember = Member::query()
                ->whereKey($member->member_id)
                ->where('user_id', $lockedUser->user_id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedMember->first_name = $validated['first_name'];
            $lockedMember->last_name = $validated['last_name'];
            $lockedMember->phone = $validated['phone'];
            $lockedMember->date_of_birth = $validated['date_of_birth'] ?? null;
            $lockedMember->save();

            return [
                ...$changes,
                ...ActivityLog::changedFields($lockedMember, ['first_name' => 'First name', 'last_name' => 'Last name', 'phone' => 'Phone']),
                ...($lockedMember->wasChanged('date_of_birth') ? ['Date of birth' => $lockedMember->date_of_birth?->toDateString()] : []),
            ];
        });
    }

    public function updatePassword(User $user, string $password): void
    {
        $user->password = $password;
        $user->save();
    }
}
