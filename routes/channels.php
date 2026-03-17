<?php

use App\Models\Conversation;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('chat.{conversationId}', function ($user, $conversationId) {
    return Conversation::query()
        ->whereKey((int) $conversationId)
        ->where(function ($query) use ($user) {
            $query->where('buyer_id', (int) $user->id)
                ->orWhere('seller_id', (int) $user->id);
        })
        ->exists();
});

Broadcast::channel('chat.presence.{conversationId}', function ($user, $conversationId) {
    $isParticipant = Conversation::query()
        ->whereKey((int) $conversationId)
        ->where(function ($query) use ($user) {
            $query->where('buyer_id', (int) $user->id)
                ->orWhere('seller_id', (int) $user->id);
        })
        ->exists();

    if (! $isParticipant) {
        return false;
    }

    return [
        'id' => (int) $user->id,
        'name' => $user->name,
    ];
});

Broadcast::channel('online', function ($user) {
    return [
        'id' => (int) $user->id,
        'name' => $user->name,
    ];
});
