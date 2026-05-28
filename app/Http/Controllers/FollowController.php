<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserFollow;
use App\Notifications\NewFollowerNotification;
use App\Services\FollowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FollowController extends Controller
{
    public function __construct(private readonly FollowService $followService)
    {
    }

    public function store(Request $request, User $seller): JsonResponse
    {
        $this->authorize('follow', $seller);

        $isNewFollow = ! UserFollow::query()
            ->where('follower_id', $request->user()->id)
            ->where('following_id', $seller->id)
            ->exists();

        $state = $this->followService->follow($request->user(), $seller);

        if ($isNewFollow && $state['isFollowing']) {
            $seller->notify(new NewFollowerNotification($request->user()));
        }

        return response()->json([
            'sellerId' => (int) $seller->id,
            ...$state,
        ]);
    }

    public function destroy(Request $request, User $seller): JsonResponse
    {
        $this->authorize('unfollow', $seller);

        $state = $this->followService->unfollow($request->user(), $seller);

        return response()->json([
            'sellerId' => (int) $seller->id,
            ...$state,
        ]);
    }
}
