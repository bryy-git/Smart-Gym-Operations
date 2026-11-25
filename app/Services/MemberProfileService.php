<?php

namespace App\Services;

use App\Models\Member;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class MemberProfileService
{
    /**
     * Persist the user profile and its linked member profile atomically.
     *
     * @param array<string, mixed> $validated
     */
    public function update(User $user, ?Member $member, array $validated): void
    {
        DB::transaction(function () use ($user, $member, $validated): void {
            $lockedUser = User::query()
                ->whereKey($user->user_id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedUser->first_name = $validated['first_name'];
            $lockedUser->last_name = $validated['last_name'];
            $lockedUser->email = trim($validated['email']);
            $lockedUser->save();

            if ($member === null) {
                return;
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
        });
    }

    public function updatePassword(User $user, string $password): void
    {
        $user->password = $password;
        $user->save();
    }
}
