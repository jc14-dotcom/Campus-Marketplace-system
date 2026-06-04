<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Review;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ReviewController extends Controller
{
    public function store(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorize('view', $conversation);

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:500'],
        ]);

        $userId = (int) $request->user()->id;
        $sellerId = (int) $conversation->seller_id;

        if ($userId !== (int) $conversation->buyer_id) {
            throw ValidationException::withMessages([
                'conversation' => ['Only the buyer can rate this seller.'],
            ]);
        }

        $existingReview = Review::query()
            ->where('user_id', $userId)
            ->where('seller_id', $sellerId)
            ->first();

        if ($existingReview) {
            throw ValidationException::withMessages([
                'rating' => ['You already rated this seller.'],
            ]);
        }

        $eligibility = $conversation->ratingEligibilityFor($userId, false);
        if (!($eligibility['eligible'] ?? false)) {
            throw ValidationException::withMessages([
                'conversation' => [$this->ratingReasonMessage((string) ($eligibility['reason'] ?? 'not-eligible'))],
            ]);
        }

        $review = Review::query()->create([
            'user_id' => $userId,
            'seller_id' => $sellerId,
            'conversation_id' => (int) $conversation->id,
            'rating' => (int) $validated['rating'],
            'comment' => trim((string) ($validated['comment'] ?? '')) ?: null,
        ]);

        $sellerAverage = round((float) Review::query()
            ->where('seller_id', $sellerId)
            ->avg('rating'), 2);

        $sellerReviewsCount = (int) Review::query()
            ->where('seller_id', $sellerId)
            ->count();

        return response()->json([
            'message' => 'Thanks for rating this seller.',
            'review' => [
                'id' => (int) $review->id,
                'rating' => (int) $review->rating,
                'comment' => (string) ($review->comment ?? ''),
                'createdAt' => optional($review->created_at)->toIso8601String(),
            ],
            'sellerRating' => [
                'average' => $sellerAverage,
                'count' => $sellerReviewsCount,
            ],
        ]);
    }

    private function ratingReasonMessage(string $reason): string
    {
        return match ($reason) {
            'already-rated' => 'You already rated this seller.',
            'only-buyer-can-rate' => 'Only the buyer can rate this seller.',
            'more-exchange-needed' => 'Keep chatting a bit more before rating this seller.',
            'wait-for-inactive-window' => 'Please wait until the conversation has been inactive for at least 48 hours.',
            'no-conversation-activity' => 'You can rate after meaningful conversation activity.',
            default => 'This conversation is not eligible for rating yet.',
        };
    }
}
