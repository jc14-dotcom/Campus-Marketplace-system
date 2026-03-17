<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Conversation extends Model
{
    use HasFactory;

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
}
