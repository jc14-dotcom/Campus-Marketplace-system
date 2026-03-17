<?php

namespace App\Events;

use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class MessageSent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Message $message,
        public Conversation $conversation,
    ) {
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel('chat.'.$this->conversation->id)];
    }

    public function broadcastAs(): string
    {
        return 'message.sent';
    }

    public function broadcastWith(): array
    {
        return [
            'conversationId' => (int) $this->conversation->id,
            'message' => [
                'id' => (int) $this->message->id,
                'senderId' => (int) $this->message->sender_id,
                'senderName' => $this->message->sender?->name ?? 'User',
                'text' => $this->message->message,
                'status' => 'Delivered',
                'createdAt' => optional($this->message->created_at)->toIso8601String(),
                'avatar' => $this->message->sender?->avatar_url ?? '/images/avatar-default.svg',
                'attachments' => $this->message->attachments->map(fn ($attachment) => [
                    'id' => (int) $attachment->id,
                    'name' => $attachment->original_name,
                    'url' => Storage::url($attachment->file_path),
                    'mimeType' => $attachment->mime_type,
                    'sizeKb' => (int) ceil(((int) $attachment->file_size) / 1024),
                    'isImage' => str_starts_with((string) $attachment->mime_type, 'image/'),
                ])->values()->all(),
            ],
        ];
    }
}
