<?php

namespace App\Notifications;

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

class NewMessageNotification extends Notification
{
    public function __construct(
        private readonly User $sender,
        private readonly Conversation $conversation,
        private readonly string $messagePreview,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'new_message',
            'actor_id' => (int) $this->sender->id,
            'actor_name' => (string) $this->sender->name,
            'actor_avatar' => (string) $this->sender->avatar_url,
            'message' => sprintf('%s sent you a message', $this->sender->name),
            'message_preview' => $this->messagePreview,
            'conversation_id' => (int) $this->conversation->id,
            'product_id' => $this->conversation->product_id ? (int) $this->conversation->product_id : null,
            'url' => route('chat.index', ['conversation' => $this->conversation->id]),
        ];
    }

    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        return new BroadcastMessage($this->toArray($notifiable));
    }
}
