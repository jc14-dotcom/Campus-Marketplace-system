<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

class Conversation extends Model
{
    use HasFactory, SoftDeletes;

    private const RATING_MIN_MESSAGES = 5;
    private const RATING_MIN_AGE_DAYS = 7;
    private const RATING_INACTIVITY_HOURS = 48;

    protected $fillable = [
        'product_id',
        'buyer_id',
        'seller_id',
        'participant_low_id',
        'participant_high_id',
    ];

    protected static function booted(): void
    {
        static::saving(function (Conversation $conversation): void {
            $buyerId = (int) $conversation->buyer_id;
            $sellerId = (int) $conversation->seller_id;

            if ($buyerId > 0 && $sellerId > 0) {
                $conversation->participant_low_id = min($buyerId, $sellerId);
                $conversation->participant_high_id = max($buyerId, $sellerId);
            }
        });
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    /**
     * @return array{eligible: bool, reason: string}
     */
    public function ratingEligibilityFor(int $userId, bool $alreadyRated = false): array
    {
        if ($alreadyRated) {
            return ['eligible' => false, 'reason' => 'already-rated'];
        }

        if ($userId <= 0 || $userId !== (int) $this->buyer_id) {
            return ['eligible' => false, 'reason' => 'only-buyer-can-rate'];
        }

        $messageCount = (int) ($this->messages_count ?? $this->messages()->count());
        $firstMessageAt = $this->resolveFirstMessageAt();
        $latestMessageAt = $this->resolveLatestMessageAt();

        if ($messageCount <= 0 || !($firstMessageAt instanceof Carbon) || !($latestMessageAt instanceof Carbon)) {
            return ['eligible' => false, 'reason' => 'no-conversation-activity'];
        }

        $hasEnoughExchange = $messageCount >= self::RATING_MIN_MESSAGES
            || $firstMessageAt->lte(now()->subDays(self::RATING_MIN_AGE_DAYS));

        if (!$hasEnoughExchange) {
            return ['eligible' => false, 'reason' => 'more-exchange-needed'];
        }

        if ($latestMessageAt->gt(now()->subHours(self::RATING_INACTIVITY_HOURS))) {
            return ['eligible' => false, 'reason' => 'wait-for-inactive-window'];
        }

        return ['eligible' => true, 'reason' => 'eligible'];
    }

    private function resolveFirstMessageAt(): ?Carbon
    {
        $value = $this->getAttribute('first_message_at');

        if ($value) {
            return Carbon::parse($value);
        }

        $firstMessageAt = $this->messages()->oldest('created_at')->value('created_at');
        return $firstMessageAt ? Carbon::parse($firstMessageAt) : null;
    }

    private function resolveLatestMessageAt(): ?Carbon
    {
        $value = $this->getAttribute('latest_message_at')
            ?? $this->getAttribute('messages_max_created_at');

        if ($value) {
            return Carbon::parse($value);
        }

        $latestMessageAt = $this->messages()->latest('created_at')->value('created_at');
        return $latestMessageAt ? Carbon::parse($latestMessageAt) : null;
    }
}
