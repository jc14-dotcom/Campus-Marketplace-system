<?php

namespace App\Http\Controllers;

use App\Models\User;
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

        $state = $this->followService->follow($request->user(), $seller);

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
