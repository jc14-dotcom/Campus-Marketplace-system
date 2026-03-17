<?php

namespace App\Http\Controllers;

use App\Events\MessageDeleted;
use App\Events\MessageSent;
use App\Events\MessagesRead;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\MessageAttachment;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Throwable;
use Inertia\Inertia;
use Inertia\Response;

class ChatController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $selectedConversationId = (int) $request->integer('conversation');

        $conversations = Conversation::query()
            ->where(function ($query) use ($user) {
                $query->where('buyer_id', $user->id)
                    ->orWhere('seller_id', $user->id);
            })
            ->with([
                'product:id,title',
                'buyer:id,name,avatar_path',
                'seller:id,name,avatar_path',
                'messages' => fn ($query) => $query
                    ->with(['sender:id,name,avatar_path', 'attachments'])
                    ->latest()
                    ->limit(60),
            ])
            ->withCount([
                'messages as unread_count' => fn ($query) => $query
                    ->where('is_read', false)
                    ->where('sender_id', '!=', (int) $user->id),
            ])
            ->withMax('messages', 'created_at')
            ->orderByDesc('messages_max_created_at')
            ->orderByDesc('updated_at')
            ->get();

        if ($selectedConversationId > 0 && !$conversations->contains(fn (Conversation $conversation) => (int) $conversation->id === $selectedConversationId)) {
            $selectedConversationId = 0;
        }

        if ($selectedConversationId === 0 && $conversations->isNotEmpty()) {
            $selectedConversationId = (int) $conversations->first()->id;
        }

        if ($selectedConversationId > 0) {
            $conversation = Conversation::query()->find($selectedConversationId);
            if ($conversation) {
                $readIds = $this->markConversationAsRead($conversation, (int) $user->id);
                if ($readIds !== []) {
                    $this->broadcastSafely(fn () => broadcast(new MessagesRead($conversation, $readIds, (int) $user->id))->toOthers());
                }
            }
        }

        return Inertia::render('ChatPage', [
            'currentUserId' => (int) $user->id,
            'initialConversationId' => $selectedConversationId > 0 ? $selectedConversationId : null,
            'conversations' => $this->transformConversations($conversations, (int) $user->id),
        ]);
    }

    public function storeConversation(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
        ]);

        $user = $request->user();
        $product = Product::query()->select(['id', 'user_id'])->findOrFail($validated['product_id']);

        if ((int) $product->user_id === (int) $user->id) {
            return back()->with('error', 'You cannot start a chat with yourself.');
        }

        $currentUserId = (int) $user->id;
        $sellerId = (int) $product->user_id;
        $participantLowId = min($currentUserId, $sellerId);
        $participantHighId = max($currentUserId, $sellerId);

        $conversation = Conversation::query()
            ->where('participant_low_id', $participantLowId)
            ->where('participant_high_id', $participantHighId)
            ->first();

        if (!$conversation) {
            $conversation = Conversation::query()->create([
                'product_id' => (int) $product->id,
                'buyer_id' => $currentUserId,
                'seller_id' => $sellerId,
                'participant_low_id' => $participantLowId,
                'participant_high_id' => $participantHighId,
            ]);
        }

        return redirect()
            ->route('chat.index', ['conversation' => $conversation->id])
            ->with('success', 'Conversation opened.');
    }

    public function destroyConversation(Request $request, Conversation $conversation): RedirectResponse
    {
        $userId = (int) $request->user()->id;
        $isParticipant = (int) $conversation->buyer_id === $userId || (int) $conversation->seller_id === $userId;

        abort_unless($isParticipant, 403);

        $conversation->delete();

        $nextConversationId = Conversation::query()
            ->where(function ($query) use ($userId) {
                $query->where('buyer_id', $userId)
                    ->orWhere('seller_id', $userId);
            })
            ->withMax('messages', 'created_at')
            ->orderByDesc('messages_max_created_at')
            ->orderByDesc('updated_at')
            ->value('id');

        return redirect()
            ->route('chat.index', $nextConversationId ? ['conversation' => $nextConversationId] : [])
            ->with('success', 'Conversation deleted.');
    }

    public function send(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'conversationId' => ['required', 'integer'],
            'text' => ['nullable', 'string', 'max:1000', 'required_without:attachments'],
            'attachments' => ['nullable', 'array', 'max:4', 'required_without:text'],
            'attachments.*' => ['file', 'max:5120', 'mimes:jpg,jpeg,png,webp,pdf,txt,doc,docx'],
        ]);

        $user = $request->user();

        $conversation = Conversation::query()
            ->whereKey((int) $validated['conversationId'])
            ->where(function ($query) use ($user) {
                $query->where('buyer_id', $user->id)
                    ->orWhere('seller_id', $user->id);
            })
            ->firstOrFail();

        $message = Message::query()->create([
            'conversation_id' => $conversation->id,
            'sender_id' => (int) $user->id,
            'message' => trim((string) ($validated['text'] ?? '')),
            'is_read' => false,
        ]);

        $files = $request->file('attachments', []);
        foreach ($files as $file) {
            $storedPath = $file->store('chat-attachments', 'public');

            MessageAttachment::query()->create([
                'message_id' => $message->id,
                'original_name' => $file->getClientOriginalName(),
                'file_path' => $storedPath,
                'mime_type' => $file->getClientMimeType() ?: 'application/octet-stream',
                'file_size' => (int) $file->getSize(),
            ]);
        }

        $message = Message::query()
            ->with(['sender:id,name,avatar_path', 'attachments'])
            ->findOrFail($message->id);

        $broadcasted = $this->broadcastSafely(fn () => broadcast(new MessageSent($message, $conversation))->toOthers());

        $conversation->touch();

        return response()->json([
            'conversationId' => (int) $conversation->id,
            'message' => $this->transformMessage($message, (int) $user->id),
            'status' => $broadcasted ? 'Delivered' : 'Sent',
        ]);
    }

    public function markConversationRead(Request $request, Conversation $conversation): JsonResponse
    {
        $userId = (int) $request->user()->id;
        $isParticipant = (int) $conversation->buyer_id === $userId || (int) $conversation->seller_id === $userId;

        abort_unless($isParticipant, 403);

        $validated = $request->validate([
            'messageIds' => ['nullable', 'array'],
            'messageIds.*' => ['integer'],
        ]);

        $readIds = $this->markConversationAsRead($conversation, $userId, $validated['messageIds'] ?? []);

        if ($readIds !== []) {
            $this->broadcastSafely(fn () => broadcast(new MessagesRead($conversation, $readIds, $userId))->toOthers());
        }

        return response()->json([
            'conversationId' => (int) $conversation->id,
            'readMessageIds' => $readIds,
        ]);
    }

    public function destroyMessage(Request $request, Message $message): JsonResponse
    {
        $userId = (int) $request->user()->id;
        $conversation = Conversation::query()->findOrFail((int) $message->conversation_id);
        $isParticipant = (int) $conversation->buyer_id === $userId || (int) $conversation->seller_id === $userId;

        abort_unless($isParticipant, 403);

        $messageId = (int) $message->id;
        $conversationId = (int) $conversation->id;

        $message->delete();

        $this->broadcastSafely(fn () => broadcast(new MessageDeleted($conversationId, $messageId, $userId))->toOthers());

        return response()->json([
            'conversationId' => $conversationId,
            'messageId' => $messageId,
        ]);
    }

    /**
     * @param array<int, int> $messageIds
     * @return array<int, int>
     */
    private function markConversationAsRead(Conversation $conversation, int $viewerId, array $messageIds = []): array
    {
        $query = Message::query()
            ->where('conversation_id', (int) $conversation->id)
            ->where('sender_id', '!=', $viewerId)
            ->where('is_read', false);

        if ($messageIds !== []) {
            $query->whereIn('id', $messageIds);
        }

        $ids = $query->pluck('id')->map(fn ($id) => (int) $id)->all();

        if ($ids !== []) {
            Message::query()->whereIn('id', $ids)->update(['is_read' => true]);
        }

        return $ids;
    }

    private function transformConversations(Collection $conversations, int $currentUserId): array
    {
        return $conversations->map(function (Conversation $conversation) use ($currentUserId) {
            $partner = (int) $conversation->buyer_id === $currentUserId
                ? $conversation->seller
                : $conversation->buyer;

            $messages = $conversation->messages
                ->sortBy('created_at')
                ->values();

            $lastMessage = $messages->last();

            return [
                'id' => (int) $conversation->id,
                'partnerId' => (int) ($partner?->id ?? 0),
                'title' => $partner?->name ?? 'User',
                'partnerEmail' => $partner?->email ?? '',
                'subtitle' => '',
                'lastMessage' => $lastMessage ? $this->summarizeMessageForList($lastMessage) : 'No messages yet.',
                'lastMessageAt' => optional($lastMessage?->created_at)->toIso8601String(),
                'unreadCount' => (int) ($conversation->unread_count ?? 0),
                'avatar' => $partner?->avatar_url ?? '/images/avatar-default.svg',
                'messages' => $messages->map(fn (Message $message) => $this->transformMessage($message, $currentUserId))->values()->all(),
            ];
        })->values()->all();
    }

    private function transformMessage(Message $message, int $currentUserId): array
    {
        return [
            'id' => (int) $message->id,
            'senderId' => (int) $message->sender_id,
            'senderName' => (int) $message->sender_id === $currentUserId
                ? 'You'
                : ($message->sender?->name ?? 'User'),
            'text' => $message->message,
            'status' => (int) $message->sender_id === $currentUserId
                ? ($message->is_read ? 'Seen' : 'Delivered')
                : 'Delivered',
            'createdAt' => optional($message->created_at)->toIso8601String(),
            'avatar' => $message->sender?->avatar_url ?? '/images/avatar-default.svg',
            'attachments' => $message->attachments->map(fn (MessageAttachment $attachment) => [
                'id' => (int) $attachment->id,
                'name' => $attachment->original_name,
                'url' => Storage::url($attachment->file_path),
                'mimeType' => $attachment->mime_type,
                'sizeKb' => (int) ceil(((int) $attachment->file_size) / 1024),
                'isImage' => str_starts_with((string) $attachment->mime_type, 'image/'),
                'isAudio' => str_starts_with((string) $attachment->mime_type, 'audio/'),
            ])->values()->all(),
        ];
    }

    private function summarizeMessageForList(Message $message): string
    {
        $firstAttachment = $message->attachments->first();

        if ($firstAttachment) {
            $mimeType = (string) ($firstAttachment->mime_type ?? '');

            if (str_starts_with($mimeType, 'audio/')) {
                return 'Voice message';
            }

            if (str_starts_with($mimeType, 'image/')) {
                return 'Sent a photo';
            }

            return 'Sent a file';
        }

        return (string) ($message->message ?: 'No messages yet.');
    }

    private function broadcastSafely(callable $callback): bool
    {
        try {
            $callback();
            return true;
        } catch (Throwable $exception) {
            report($exception);
            return false;
        }
    }
}
