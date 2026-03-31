<?php

namespace App\Policies;

use App\Models\User;
use App\Models\UserBlock;

class SellerPolicy
{
    public function viewDirectory(User $user): bool
    {
        return (int) $user->id > 0;
    }

    public function viewProfile(User $user, User $seller): bool
    {
        return (int) $user->id > 0 && (int) $seller->id > 0;
    }

    public function follow(User $user, User $seller): bool
    {
        return (int) $user->id !== (int) $seller->id
            && ! $this->isBlockedBetween((int) $user->id, (int) $seller->id);
    }

    public function unfollow(User $user, User $seller): bool
    {
        return (int) $user->id !== (int) $seller->id;
    }

    private function isBlockedBetween(int $firstUserId, int $secondUserId): bool
    {
        return UserBlock::query()
            ->where(function ($query) use ($firstUserId, $secondUserId) {
                $query->where('blocker_id', $firstUserId)
                    ->where('blocked_id', $secondUserId);
            })
            ->orWhere(function ($query) use ($firstUserId, $secondUserId) {
                $query->where('blocker_id', $secondUserId)
                    ->where('blocked_id', $firstUserId);
            })
            ->exists();
    }
}
