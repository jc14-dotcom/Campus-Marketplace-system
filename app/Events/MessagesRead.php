<?php

namespace App\Events;

use App\Models\Conversation;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessagesRead implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * @param array<int, int> $messageIds
     */
    public function __construct(
        public Conversation $conversation,
        public array $messageIds,
        public int $readerId,
    ) {
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel('chat.'.$this->conversation->id)];
    }

    public function broadcastAs(): string
    {
        return 'messages.read';
    }

    public function broadcastWith(): array
    {
        return [
            'conversationId' => (int) $this->conversation->id,
            'readerId' => $this->readerId,
            'messageIds' => $this->messageIds,
        ];
    }
}
