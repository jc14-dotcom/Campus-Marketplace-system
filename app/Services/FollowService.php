<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserBlock;
use App\Models\UserFollow;
use Illuminate\Auth\Access\AuthorizationException;

class FollowService
{
    /**
     * @return array{isFollowing: bool, followersCount: int}
     */
    public function follow(User $follower, User $seller): array
    {
        $followerId = (int) $follower->id;
        $sellerId = (int) $seller->id;

        if ($followerId === $sellerId) {
            throw new AuthorizationException('You cannot follow yourself.');
        }

        if ($this->isBlockedBetween($followerId, $sellerId)) {
            throw new AuthorizationException('You cannot follow this seller because one of you has blocked the other.');
        }

        UserFollow::query()->firstOrCreate([
            'follower_id' => $followerId,
            'following_id' => $sellerId,
        ]);

        return $this->state($followerId, $sellerId);
    }

    /**
     * @return array{isFollowing: bool, followersCount: int}
     */
    public function unfollow(User $follower, User $seller): array
    {
        $followerId = (int) $follower->id;
        $sellerId = (int) $seller->id;

        if ($followerId === $sellerId) {
            throw new AuthorizationException('You cannot unfollow yourself.');
        }

        UserFollow::query()
            ->where('follower_id', $followerId)
            ->where('following_id', $sellerId)
            ->delete();

        return $this->state($followerId, $sellerId);
    }

    /**
     * @return array{isFollowing: bool, followersCount: int}
     */
    public function state(int $followerId, int $sellerId): array
    {
        $isFollowing = UserFollow::query()
            ->where('follower_id', $followerId)
            ->where('following_id', $sellerId)
            ->exists();

        $followersCount = UserFollow::query()
            ->where('following_id', $sellerId)
            ->count();

        return [
            'isFollowing' => $isFollowing,
            'followersCount' => $followersCount,
        ];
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
