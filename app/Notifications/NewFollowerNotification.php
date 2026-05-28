<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

class NewFollowerNotification extends Notification
{
    public function __construct(private readonly User $follower) {}

    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'new_follower',
            'actor_id' => (int) $this->follower->id,
            'actor_name' => (string) $this->follower->name,
            'actor_avatar' => (string) $this->follower->avatar_url,
            'message' => sprintf('%s started following you', $this->follower->name),
            'url' => route('sellers.show', $this->follower),
        ];
    }

    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        return new BroadcastMessage($this->toArray($notifiable));
    }
}
