<?php

namespace App\Services;

use App\Models\Member;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class MemberProfileService
{
    /**
     * Persist the profile atomically and report whether its details changed.
     *
     * @param array<string, mixed> $validated
     */
    public function update(User $user, ?Member $member, array $validated): bool
    {
        return DB::transaction(function () use ($user, $member, $validated): bool {
            $lockedUser = User::query()
                ->whereKey($user->user_id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedUser->first_name = $validated['first_name'];
            $lockedUser->last_name = $validated['last_name'];
            $lockedUser->email = trim($validated['email']);
            $lockedUser->save();
            $userChanged = $lockedUser->wasChanged(['first_name', 'last_name', 'email']);

            if ($member === null) {
                return $userChanged;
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

            return $userChanged || $lockedMember->wasChanged(['first_name', 'last_name', 'phone', 'date_of_birth']);
        });
    }

    public function updatePassword(User $user, string $password): void
    {
        $user->password = $password;
        $user->save();
    }
}
