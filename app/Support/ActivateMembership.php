<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ActivateMembership
{
    public function execute(User $user): bool
    {
        return Cache::lock('irdi-charter-member-assignment', 10)->block(5, function () use ($user): bool {
            return DB::transaction(function () use ($user): bool {
                $current = User::query()->lockForUpdate()->findOrFail($user->id);

                if (! $current->hasVerifiedEmail() || in_array($current->membership_status, ['suspended', 'banned'], true)
                    || $current->ethics_agreed_at === null || $current->best_practices_agreed_at === null) {
                    return false;
                }

                if ($current->membership_status === 'active') {
                    return true;
                }

                if (! $current->is_charter_member && User::query()->where('is_charter_member', true)->count() < 1000) {
                    $current->is_charter_member = true;
                }

                $current->membership_status = 'active';
                $current->member_since ??= Carbon::today();
                $current->save();

                return true;
            });
        });
    }
}
