<?php

namespace App\Notifications;

use App\Models\Product;
use App\Models\User;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

class NewSellerProductNotification extends Notification
{
    public function __construct(
        private readonly User $seller,
        private readonly Product $product,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'new_seller_product',
            'actor_id' => (int) $this->seller->id,
            'actor_name' => (string) $this->seller->name,
            'actor_avatar' => (string) $this->seller->avatar_url,
            'message' => sprintf('%s listed a new item: %s', $this->seller->name, $this->product->title),
            'product_id' => (int) $this->product->id,
            'product_title' => (string) $this->product->title,
            'product_price' => (float) $this->product->price,
            'product_currency' => (string) ($this->product->currency ?? 'PHP'),
            'url' => route('product.show', $this->product),
        ];
    }

    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        return new BroadcastMessage($this->toArray($notifiable));
    }
}
