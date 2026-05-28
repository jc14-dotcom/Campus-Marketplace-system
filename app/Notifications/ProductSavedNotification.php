<?php

namespace App\Notifications;

use App\Models\Product;
use App\Models\User;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

class ProductSavedNotification extends Notification
{
    public function __construct(
        private readonly User $saver,
        private readonly Product $product,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'product_saved',
            'actor_id' => (int) $this->saver->id,
            'actor_name' => (string) $this->saver->name,
            'actor_avatar' => (string) $this->saver->avatar_url,
            'message' => sprintf('%s saved your %s', $this->saver->name, $this->product->title),
            'product_id' => (int) $this->product->id,
            'product_title' => (string) $this->product->title,
            'url' => route('product.show', $this->product),
        ];
    }

    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        return new BroadcastMessage($this->toArray($notifiable));
    }
}
