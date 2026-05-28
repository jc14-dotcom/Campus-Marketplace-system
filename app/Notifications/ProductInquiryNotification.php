<?php

namespace App\Notifications;

use App\Models\Conversation;
use App\Models\Product;
use App\Models\User;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

class ProductInquiryNotification extends Notification
{
    public function __construct(
        private readonly User $buyer,
        private readonly Conversation $conversation,
        private readonly Product $product,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'product_inquiry',
            'actor_id' => (int) $this->buyer->id,
            'actor_name' => (string) $this->buyer->name,
            'actor_avatar' => (string) $this->buyer->avatar_url,
            'message' => sprintf('%s is interested in your %s', $this->buyer->name, $this->product->title),
            'conversation_id' => (int) $this->conversation->id,
            'product_id' => (int) $this->product->id,
            'product_title' => (string) $this->product->title,
            'url' => route('chat.index', ['conversation' => $this->conversation->id]),
        ];
    }

    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        return new BroadcastMessage($this->toArray($notifiable));
    }
}
