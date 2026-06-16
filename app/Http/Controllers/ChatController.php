<?php

namespace App\Http\Controllers;

use App\Events\MessageDeleted;
use App\Events\MessageReactionUpdated;
use App\Events\MessageSent;
use App\Events\MessagesRead;
use App\Events\UnreadMessagesCountUpdated;
use App\Helpers\SearchHelper;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\MessageAttachment;
use App\Models\MessageReaction;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use App\Models\UserBlock;
use App\Notifications\ProductInquiryNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;
use Inertia\Inertia;
use Inertia\Response;

class ChatController extends Controller
{
    private const INITIAL_MESSAGES_LIMIT = 40;
    private ?bool $messageReactionsTableAvailable = null;

    public function index(Request $request): Response
    {
        $user = $request->user();
        $selectedConversationId = (int) $request->integer('conversation');
        $contextProductId = max(0, (int) $request->integer('contextProductId'));
        $contextProductTitle = trim((string) $request->string('contextProductTitle')->value());

        $conversations = Conversation::query()
            ->where(function ($query) use ($user) {
                $query->where('buyer_id', $user->id)
                    ->orWhere('seller_id', $user->id);
            })
            ->with($this->conversationSummaryRelations())
            ->withCount([
                'messages as unread_count' => fn ($query) => $query
                    ->where('is_read', false)
                    ->where('sender_id', '!=', (int) $user->id),
                'messages',
            ])
            ->withMin('messages as first_message_at', 'created_at')
            ->withMax('messages as latest_message_at', 'created_at')
            ->withMax('messages', 'created_at')
            ->orderByDesc('messages_max_created_at')
            ->orderByDesc('updated_at')
            ->get();

        $blockedByMeIds = UserBlock::query()
            ->where('blocker_id', (int) $user->id)
            ->pluck('blocked_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $blockedMeIds = UserBlock::query()
            ->where('blocked_id', (int) $user->id)
            ->pluck('blocker_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $blockedByMeLookup = array_flip($blockedByMeIds);

        $conversations = $conversations
            ->filter(function (Conversation $conversation) use ($user, $blockedByMeLookup) {
                $partnerId = (int) $conversation->buyer_id === (int) $user->id
                    ? (int) $conversation->seller_id
                    : (int) $conversation->buyer_id;

                return ! isset($blockedByMeLookup[$partnerId]);
            })
            ->values();

        if ($selectedConversationId > 0 && !$conversations->contains(fn (Conversation $conversation) => (int) $conversation->id === $selectedConversationId)) {
            $selectedConversationId = 0;
        }

        $reviewsBySellerId = $this->reviewsBySellerLookup($conversations, (int) $user->id);

        if ($selectedConversationId === 0 && $conversations->isNotEmpty()) {
            $selectedConversationId = (int) $conversations->first()->id;
        }

        $initialMessagesByConversation = [];
        $hasMoreMessagesByConversation = [];
        $oldestLoadedMessageIdsByConversation = [];

        if ($selectedConversationId > 0) {
            $conversation = Conversation::query()
                ->whereKey($selectedConversationId)
                ->where(function ($query) use ($user) {
                    $query->where('buyer_id', $user->id)
                        ->orWhere('seller_id', $user->id);
                })
                ->first();

            if ($conversation) {
                $readIds = $this->markConversationAsRead($conversation, (int) $user->id);
                if ($readIds !== []) {
                    $this->broadcastSafely(fn () => broadcast(new MessagesRead($conversation, $readIds, (int) $user->id))->toOthers());
                }
                $this->markChatNotificationsRead($conversation, $user);

                $batch = $this->loadConversationMessagesBatch($conversation, null, self::INITIAL_MESSAGES_LIMIT);
                $messages = $batch['messages'];

                if ($readIds !== []) {
                    $readLookup = array_flip($readIds);
                    foreach ($messages as $message) {
                        if (isset($readLookup[(int) $message->id])) {
                            $message->is_read = true;
                        }
                    }
                }

                $initialMessagesByConversation[(int) $conversation->id] = $messages;
                $hasMoreMessagesByConversation[(int) $conversation->id] = (bool) $batch['hasMoreMessages'];
                $oldestLoadedMessageIdsByConversation[(int) $conversation->id] = $batch['oldestLoadedMessageId'];

                $selectedConversation = $conversations->first(fn (Conversation $item) => (int) $item->id === $selectedConversationId);
                if ($selectedConversation) {
                    $selectedConversation->unread_count = 0;

                    if ($readIds !== []) {
                        $readIdSet = array_flip($readIds);
                        foreach ($selectedConversation->messages as $message) {
                            if (isset($readIdSet[(int) $message->id])) {
                                $message->is_read = true;
                            }
                        }
                    }
                }
            }
        }

        $this->broadcastUnreadCount((int) $user->id);

        $composerContext = null;
        if ($selectedConversationId > 0 && $contextProductId > 0 && $contextProductTitle !== '') {
            $composerContext = [
                'token' => now()->valueOf(),
                'type' => 'prefill',
                'conversationId' => $selectedConversationId,
                'text' => sprintf('Hi! I am interested in "%s".', $contextProductTitle),
            ];
        }

        return Inertia::render('ChatPage', [
            'currentUserId' => (int) $user->id,
            'initialConversationId' => $selectedConversationId > 0 ? $selectedConversationId : null,
            'composerContext' => $composerContext,
            'conversations' => $this->transformConversations(
                $conversations,
                (int) $user->id,
                $blockedByMeIds,
                $blockedMeIds,
                $initialMessagesByConversation,
                $hasMoreMessagesByConversation,
                $oldestLoadedMessageIdsByConversation,
                $reviewsBySellerId
            ),
        ]);
    }

    public function conversationMessages(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorize('view', $conversation);

        $userId = (int) $request->user()->id;

        $validated = $request->validate([
            'beforeMessageId' => ['nullable', 'integer'],
        ]);

        $beforeMessageId = isset($validated['beforeMessageId'])
            ? max(1, (int) $validated['beforeMessageId'])
            : null;

        if ($beforeMessageId === null) {
            $readIds = $this->markConversationAsRead($conversation, $userId);
            if ($readIds !== []) {
                $this->broadcastSafely(fn () => broadcast(new MessagesRead($conversation, $readIds, $userId))->toOthers());
                $this->broadcastUnreadCount($userId);
            }
            $this->markChatNotificationsRead($conversation, $request->user());
        }

        $batch = $this->loadConversationMessagesBatch($conversation, $beforeMessageId, self::INITIAL_MESSAGES_LIMIT);

        return response()->json([
            'conversationId' => (int) $conversation->id,
            'messages' => $batch['messages']->map(fn (Message $message) => $this->transformMessage($message, $userId))->values()->all(),
            'hasMoreMessages' => (bool) $batch['hasMoreMessages'],
            'oldestLoadedMessageId' => $batch['oldestLoadedMessageId'],
        ]);
    }

    public function conversationSummary(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorize('view', $conversation);

        $userId = (int) $request->user()->id;

        $conversation->load($this->conversationSummaryRelations())->loadCount([
            'messages as unread_count' => fn ($query) => $query
                ->where('is_read', false)
                ->where('sender_id', '!=', $userId),
            'messages',
        ])->loadMin('messages as first_message_at', 'created_at')
            ->loadMax('messages as latest_message_at', 'created_at')
            ->loadMax('messages', 'created_at');

        $partnerId = (int) $conversation->buyer_id === $userId
            ? (int) $conversation->seller_id
            : (int) $conversation->buyer_id;

        $blockedByMeIds = UserBlock::query()
            ->where('blocker_id', $userId)
            ->where('blocked_id', $partnerId)
            ->exists()
            ? [$partnerId]
            : [];

        $blockedMeIds = UserBlock::query()
            ->where('blocked_id', $userId)
            ->where('blocker_id', $partnerId)
            ->exists()
            ? [$partnerId]
            : [];

        $reviewsBySellerId = $this->reviewsBySellerLookup(collect([$conversation]), $userId);

        $conversationPayload = $this->transformConversations(
            collect([$conversation]),
            $userId,
            $blockedByMeIds,
            $blockedMeIds,
            [],
            [],
            [],
            $reviewsBySellerId
        );

        return response()->json([
            'conversation' => $conversationPayload[0] ?? null,
        ]);
    }

    public function storeConversation(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['nullable', 'integer', 'exists:products,id', 'required_without:seller_id'],
            'seller_id' => ['nullable', 'integer', 'exists:users,id', 'required_without:product_id'],
            'inquiry_product_id' => ['nullable', 'integer', 'exists:products,id'],
        ]);

        $user = $request->user();

        $product = null;
        $sellerId = 0;

        if (!empty($validated['product_id'])) {
            $product = Product::query()
                ->select(['id', 'user_id', 'title'])
                ->findOrFail((int) $validated['product_id']);

            $sellerId = (int) $product->user_id;
        } else {
            $seller = User::query()->select(['id'])->findOrFail((int) $validated['seller_id']);
            $sellerId = (int) $seller->id;

            if (!empty($validated['inquiry_product_id'])) {
                $product = Product::query()
                    ->select(['id', 'user_id', 'title'])
                    ->where('user_id', $sellerId)
                    ->find((int) $validated['inquiry_product_id']);
            }

            if (!$product) {
                $product = Product::query()
                    ->select(['id', 'user_id', 'title'])
                    ->where('user_id', $sellerId)
                    ->where('status', 'available')
                    ->latest()
                    ->first();
            }

            if (!$product) {
                $product = Product::query()
                    ->select(['id', 'user_id', 'title'])
                    ->where('user_id', $sellerId)
                    ->latest()
                    ->first();
            }

            if (!$product) {
                return back()->with('error', 'This seller has no listings yet, so chat cannot be opened right now.');
            }
        }

        if ($sellerId === (int) $user->id) {
            return back()->with('error', 'You cannot start a chat with yourself.');
        }

        $currentUserId = (int) $user->id;
        $participantLowId = min($currentUserId, $sellerId);
        $participantHighId = max($currentUserId, $sellerId);

        $conversation = Conversation::query()
            ->where('participant_low_id', $participantLowId)
            ->where('participant_high_id', $participantHighId)
            ->first();

        if ($this->isBlockedBetween($currentUserId, $sellerId)) {
            return back()->with('error', 'You cannot start a conversation because one of you has blocked the other user.');
        }

        if (!$conversation) {
            $conversation = Conversation::query()->create([
                'product_id' => (int) $product->id,
                'buyer_id' => $currentUserId,
                'seller_id' => $sellerId,
                'participant_low_id' => $participantLowId,
                'participant_high_id' => $participantHighId,
            ]);

            $seller = User::query()->find($sellerId);
            if ($seller) {
                $seller->notify(new ProductInquiryNotification($user, $conversation, $product));
            }
        }

        $query = ['conversation' => (int) $conversation->id];

        if ($product) {
            $query['contextProductId'] = (int) $product->id;
            $query['contextProductTitle'] = (string) $product->title;
        }

        return redirect()
            ->route('chat.index', $query)
            ->with('success', 'Conversation opened.');
    }

    public function destroyConversation(Request $request, Conversation $conversation): RedirectResponse
    {
        $this->authorize('delete', $conversation);

        $userId = (int) $request->user()->id;

        $conversation->delete();

        $this->broadcastUnreadCount($userId);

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
            'replyToMessageId' => ['nullable', 'integer'],
            'attachments' => ['nullable', 'array', 'max:4', 'required_without:text'],
            'attachments.*' => ['file', 'max:10240', 'mimes:jpg,jpeg,png,webp,pdf,txt,doc,docx,mp3,wav,webm,ogg,m4a,aac'],
        ]);

        $user = $request->user();

        $conversation = Conversation::query()
            ->whereKey((int) $validated['conversationId'])
            ->where(function ($query) use ($user) {
                $query->where('buyer_id', $user->id)
                    ->orWhere('seller_id', $user->id);
            })
            ->firstOrFail();

        $this->authorize('sendMessage', $conversation);

        $senderId = (int) $user->id;
        $recipientId = (int) $conversation->buyer_id === $senderId
            ? (int) $conversation->seller_id
            : (int) $conversation->buyer_id;

        if ($this->isBlockedBetween($senderId, $recipientId)) {
            return response()->json([
                'message' => 'You cannot send a message because one of you has blocked the other user.',
            ], 403);
        }

        $replyToMessageId = isset($validated['replyToMessageId'])
            ? max(1, (int) $validated['replyToMessageId'])
            : null;

        if ($replyToMessageId !== null) {
            $replyTargetExists = Message::query()
                ->where('conversation_id', (int) $conversation->id)
                ->whereKey($replyToMessageId)
                ->exists();

            if (! $replyTargetExists) {
                return response()->json([
                    'message' => 'Reply target was not found in this conversation.',
                    'errors' => [
                        'replyToMessageId' => ['The selected reply target is invalid.'],
                    ],
                ], 422);
            }
        }

        $preReadIds = $this->markConversationAsRead($conversation, $senderId);
        if ($preReadIds !== []) {
            $this->broadcastSafely(fn () => broadcast(new MessagesRead($conversation, $preReadIds, $senderId))->toOthers());
            $this->broadcastUnreadCount($senderId);
        }

        $message = Message::query()->create([
            'conversation_id' => $conversation->id,
            'sender_id' => $senderId,
            'message' => trim((string) ($validated['text'] ?? '')),
            'reply_to_message_id' => $replyToMessageId,
            'is_read' => false,
        ]);

        $files = $request->file('attachments', []);
        foreach ($files as $file) {
            $storedPath = $file->store('chat-attachments', 'chat_attachments');

            MessageAttachment::query()->create([
                'message_id' => $message->id,
                'original_name' => $file->getClientOriginalName(),
                'file_path' => $storedPath,
                'mime_type' => $file->getClientMimeType() ?: 'application/octet-stream',
                'file_size' => (int) $file->getSize(),
            ]);
        }

        $message = Message::query()
            ->with($this->messageQueryRelations())
            ->findOrFail($message->id);

        $broadcasted = $this->broadcastSafely(fn () => broadcast(new MessageSent($message, $conversation))->toOthers());

        $this->broadcastUnreadCount($recipientId);

        $conversation->touch();

        return response()->json([
            'conversationId' => (int) $conversation->id,
            'message' => $this->transformMessage($message, (int) $user->id),
            'status' => $broadcasted ? 'Delivered' : 'Sent',
        ]);
    }

    public function blockConversationUser(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorize('view', $conversation);

        $userId = (int) $request->user()->id;

        $targetUserId = (int) $conversation->buyer_id === $userId
            ? (int) $conversation->seller_id
            : (int) $conversation->buyer_id;

        UserBlock::query()->firstOrCreate([
            'blocker_id' => $userId,
            'blocked_id' => $targetUserId,
        ]);

        return response()->json([
            'conversationId' => (int) $conversation->id,
            'blockedUserId' => $targetUserId,
        ]);
    }

    public function blockedUsers(Request $request): Response
    {
        $userId = (int) $request->user()->id;
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim((string) ($validated['q'] ?? ''));

        $blockedUsers = $this->buildBlockedUsersPage($userId, $search);

        return Inertia::render('BlockedUsers', [
            'blockedUsers' => $blockedUsers,
            'filters' => [
                'q' => $search,
            ],
        ]);
    }

    public function blockedUsersList(Request $request): JsonResponse
    {
        $userId = (int) $request->user()->id;
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim((string) ($validated['q'] ?? ''));

        $blockedUsers = $this->buildBlockedUsersPage($userId, $search);

        return response()->json([
            'blockedUsers' => $this->serializeBlockedUsersPage($blockedUsers),
            'filters' => [
                'q' => $search,
            ],
        ]);
    }

    public function unblockUser(Request $request, User $blockedUser): JsonResponse
    {
        $userId = (int) $request->user()->id;

        UserBlock::query()
            ->where('blocker_id', $userId)
            ->where('blocked_id', (int) $blockedUser->id)
            ->delete();

        return response()->json([
            'unblockedUserId' => (int) $blockedUser->id,
        ]);
    }

    public function markConversationRead(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorize('markRead', $conversation);

        $userId = (int) $request->user()->id;

        $validated = $request->validate([
            'messageIds' => ['nullable', 'array'],
            'messageIds.*' => ['integer'],
        ]);

        $readIds = $this->markConversationAsRead($conversation, $userId, $validated['messageIds'] ?? []);

        if ($readIds !== []) {
            $this->broadcastSafely(fn () => broadcast(new MessagesRead($conversation, $readIds, $userId))->toOthers());
        }

        $this->broadcastUnreadCount($userId);
        $this->markChatNotificationsRead($conversation, $request->user());

        return response()->json([
            'conversationId' => (int) $conversation->id,
            'readMessageIds' => $readIds,
        ]);
    }

    private function markChatNotificationsRead(Conversation $conversation, User $user): void
    {
        $conversationId = (int) $conversation->id;

        $user->unreadNotifications()
            ->where('type', ProductInquiryNotification::class)
            ->get()
            ->each(function ($notification) use ($conversationId) {
                $data = $notification->data;
                if (isset($data['conversation_id']) && (int) $data['conversation_id'] === $conversationId) {
                    $notification->markAsRead();
                }
            });
    }

    private function buildBlockedUsersPage(int $userId, string $search)
    {
        $blockedUsersQuery = UserBlock::query()
            ->where('blocker_id', $userId)
            ->with('blocked:id,name,email,avatar_path');

        if ($search !== '') {
            $blockedUsersQuery->whereHas('blocked', function ($query) use ($search) {
                $safeSearch = SearchHelper::escapeLikeWildcards($search);
                $query->where('name', 'like', '%'.$safeSearch.'%')
                    ->orWhere('email', 'like', '%'.$safeSearch.'%');
            });
        }

        $blockedUsers = $blockedUsersQuery
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $blockedUsers->setCollection(
            $blockedUsers->getCollection()->map(function (UserBlock $block) {
                return [
                    'id' => (int) $block->blocked_id,
                    'name' => (string) ($block->blocked?->name ?? 'User'),
                    'email' => (string) ($block->blocked?->email ?? ''),
                    'avatar' => (string) ($block->blocked?->avatar_url ?? '/images/avatar-default.svg'),
                    'blockedAt' => optional($block->created_at)->toIso8601String(),
                ];
            })->values()
        );

        return $blockedUsers;
    }

    private function serializeBlockedUsersPage($blockedUsers): array
    {
        return [
            'data' => $blockedUsers->items(),
            'current_page' => (int) $blockedUsers->currentPage(),
            'last_page' => (int) $blockedUsers->lastPage(),
            'total' => (int) $blockedUsers->total(),
        ];
    }

    public function destroyMessage(Request $request, Message $message): JsonResponse
    {
        $userId = (int) $request->user()->id;
        $conversation = Conversation::query()->findOrFail((int) $message->conversation_id);
        $this->authorize('view', $conversation);

        if ((int) $message->sender_id !== $userId) {
            return response()->json([
                'message' => 'You can only delete your own messages.',
            ], 403);
        }

        $messageId = (int) $message->id;
        $conversationId = (int) $conversation->id;

        $message->delete();

        $this->broadcastSafely(fn () => broadcast(new MessageDeleted($conversationId, $messageId, $userId))->toOthers());
        $this->broadcastUnreadCount((int) $conversation->buyer_id);
        $this->broadcastUnreadCount((int) $conversation->seller_id);

        return response()->json([
            'conversationId' => $conversationId,
            'messageId' => $messageId,
        ]);
    }

    public function reportMessage(Request $request, Message $message): JsonResponse
    {
        $userId = (int) $request->user()->id;
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $conversation = Conversation::query()->findOrFail((int) $message->conversation_id);
        $this->authorize('view', $conversation);

        Log::warning('chat.message.reported', [
            'reporter_id' => $userId,
            'conversation_id' => (int) $conversation->id,
            'message_id' => (int) $message->id,
            'message_sender_id' => (int) $message->sender_id,
            'reason' => trim((string) ($validated['reason'] ?? '')),
            'reported_at' => now()->toIso8601String(),
        ]);

        return response()->json([
            'reportedMessageId' => (int) $message->id,
        ]);
    }

    public function reactMessage(Request $request, Message $message): JsonResponse
    {
        $userId = (int) $request->user()->id;
        $validated = $request->validate([
            'emoji' => ['nullable', 'string', 'max:16'],
        ]);

        $conversation = Conversation::query()->findOrFail((int) $message->conversation_id);
        $this->authorize('view', $conversation);

        $emoji = trim((string) ($validated['emoji'] ?? ''));

        if ($this->messageReactionsEnabled()) {
            /** @var MessageReaction|null $existingReaction */
            $existingReaction = $message->reactions()
                ->where('user_id', $userId)
                ->first();

            if ($emoji === '') {
                $existingReaction?->delete();
            } elseif ($existingReaction && (string) $existingReaction->emoji === $emoji) {
                $existingReaction->delete();
            } elseif ($existingReaction) {
                $existingReaction->emoji = $emoji;
                $existingReaction->save();
            } else {
                MessageReaction::query()->create([
                    'message_id' => (int) $message->id,
                    'user_id' => $userId,
                    'emoji' => $emoji,
                ]);
            }
        } else {
            // Fallback path for environments where the new table has not been migrated yet.
            if (
                $emoji !== ''
                && (int) ($message->reaction_user_id ?? 0) === $userId
                && (string) ($message->reaction_emoji ?? '') === $emoji
            ) {
                $message->reaction_emoji = null;
                $message->reaction_user_id = null;
            } elseif ($emoji === '') {
                if ((int) ($message->reaction_user_id ?? 0) === $userId) {
                    $message->reaction_emoji = null;
                    $message->reaction_user_id = null;
                }
            } else {
                $message->reaction_emoji = $emoji;
                $message->reaction_user_id = $userId;
            }

            $message->save();
        }

        $message = Message::query()
            ->with($this->messageQueryRelations())
            ->findOrFail((int) $message->id);

        $reactionPayload = $this->buildReactionPayload($message, $userId);

        $this->broadcastSafely(fn () => broadcast(new MessageReactionUpdated(
            (int) $conversation->id,
            (int) $message->id,
            $reactionPayload['reactions'],
            $reactionPayload['reactionEmoji'] !== '' ? $reactionPayload['reactionEmoji'] : null,
        ))->toOthers());

        return response()->json([
            'conversationId' => (int) $conversation->id,
            'message' => $this->transformMessage($message, $userId),
        ]);
    }

    public function forwardMessage(Request $request, Message $message): JsonResponse
    {
        $userId = (int) $request->user()->id;
        $validated = $request->validate([
            'targetConversationId' => ['required', 'integer', 'exists:conversations,id'],
        ]);

        $sourceConversation = Conversation::query()->findOrFail((int) $message->conversation_id);
        $this->authorize('view', $sourceConversation);

        $targetConversation = Conversation::query()->findOrFail((int) $validated['targetConversationId']);
        $this->authorize('view', $targetConversation);

        $recipientId = (int) $targetConversation->buyer_id === $userId
            ? (int) $targetConversation->seller_id
            : (int) $targetConversation->buyer_id;

        if ($this->isBlockedBetween($userId, $recipientId)) {
            return response()->json([
                'message' => 'You cannot forward a message because one of you has blocked the other user.',
            ], 403);
        }

        $sourceMessage = Message::query()
            ->with('attachments')
            ->findOrFail((int) $message->id);

        $forwardedMessage = Message::query()->create([
            'conversation_id' => (int) $targetConversation->id,
            'sender_id' => $userId,
            'message' => trim((string) $sourceMessage->message),
            'is_read' => false,
        ]);

        foreach ($sourceMessage->attachments as $attachment) {
            MessageAttachment::query()->create([
                'message_id' => (int) $forwardedMessage->id,
                'original_name' => (string) $attachment->original_name,
                'file_path' => (string) $attachment->file_path,
                'mime_type' => (string) $attachment->mime_type,
                'file_size' => (int) $attachment->file_size,
            ]);
        }

        $forwardedMessage = Message::query()
            ->with($this->messageQueryRelations())
            ->findOrFail((int) $forwardedMessage->id);

        $broadcasted = $this->broadcastSafely(fn () => broadcast(new MessageSent($forwardedMessage, $targetConversation))->toOthers());

        $this->broadcastUnreadCount($recipientId);
        $targetConversation->touch();

        return response()->json([
            'conversationId' => (int) $targetConversation->id,
            'message' => $this->transformMessage($forwardedMessage, $userId),
            'status' => $broadcasted ? 'Delivered' : 'Sent',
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

    private function transformConversations(
        Collection $conversations,
        int $currentUserId,
        array $blockedByMeIds = [],
        array $blockedMeIds = [],
        array $loadedMessagesByConversation = [],
        array $hasMoreMessagesByConversation = [],
        array $oldestLoadedMessageIdsByConversation = [],
        array $reviewsBySellerId = []
    ): array
    {
        $blockedByMeLookup = array_flip(array_map('intval', $blockedByMeIds));
        $blockedMeLookup = array_flip(array_map('intval', $blockedMeIds));

        return $conversations->map(function (Conversation $conversation) use (
            $currentUserId,
            $blockedByMeLookup,
            $blockedMeLookup,
            $loadedMessagesByConversation,
            $hasMoreMessagesByConversation,
            $oldestLoadedMessageIdsByConversation,
            $reviewsBySellerId
        ) {
            $partner = (int) $conversation->buyer_id === $currentUserId
                ? $conversation->seller
                : $conversation->buyer;

            $sellerId = (int) $conversation->seller_id;
            $existingReview = $reviewsBySellerId[$sellerId] ?? null;
            $alreadyRatedSeller = $existingReview instanceof Review;
            $ratingEligibility = $conversation->ratingEligibilityFor($currentUserId, $alreadyRatedSeller);

            $summaryMessages = $conversation->messages
                ->sortBy('created_at')
                ->values();

            $lastMessage = $summaryMessages->last();
            $conversationId = (int) $conversation->id;
            $loadedMessages = collect($loadedMessagesByConversation[$conversationId] ?? []);
            $loadedMessages = $loadedMessages
                ->sortBy('created_at')
                ->values();
            $isLoaded = array_key_exists($conversationId, $loadedMessagesByConversation);

            return [
                'id' => $conversationId,
                'partnerId' => (int) ($partner?->id ?? 0),
                'title' => $partner?->name ?? 'User',
                'partnerEmail' => $partner?->email ?? '',
                'blockedByMe' => isset($blockedByMeLookup[(int) ($partner?->id ?? 0)]),
                'blockedByOther' => isset($blockedMeLookup[(int) ($partner?->id ?? 0)]),
                'subtitle' => '',
                'lastMessage' => $lastMessage ? $this->summarizeMessageForList($lastMessage) : 'No messages yet.',
                'lastMessageAt' => optional($lastMessage?->created_at)->toIso8601String(),
                'unreadCount' => (int) ($conversation->unread_count ?? 0),
                'avatar' => $partner?->avatar_url ?? '/images/avatar-default.svg',
                'messagesLoaded' => $isLoaded,
                'hasMoreMessages' => (bool) ($hasMoreMessagesByConversation[$conversationId] ?? false),
                'oldestLoadedMessageId' => (int) ($oldestLoadedMessageIdsByConversation[$conversationId] ?? 0),
                'rating' => [
                    'canRateSeller' => (bool) ($ratingEligibility['eligible'] ?? false),
                    'alreadyRated' => $alreadyRatedSeller,
                    'reason' => (string) ($ratingEligibility['reason'] ?? ''),
                    'sellerId' => $sellerId,
                    'sellerAverage' => round((float) ($conversation->seller?->seller_average_rating ?? 0), 2),
                    'sellerReviewsCount' => (int) ($conversation->seller?->seller_reviews_count ?? 0),
                    'userRating' => $existingReview
                        ? [
                            'rating' => (int) $existingReview->rating,
                            'comment' => (string) ($existingReview->comment ?? ''),
                            'createdAt' => optional($existingReview->created_at)->toIso8601String(),
                        ]
                        : null,
                ],
                'messages' => $loadedMessages->map(fn (Message $message) => $this->transformMessage($message, $currentUserId))->values()->all(),
            ];
        })->values()->all();
    }

    private function conversationSummaryRelations(): array
    {
        return [
            'product:id,title',
            'buyer' => fn ($query) => $query
                ->select(['id', 'name', 'email', 'avatar_path'])
                ->withAvg('reviewsReceived as seller_average_rating', 'rating')
                ->withCount('reviewsReceived as seller_reviews_count'),
            'seller' => fn ($query) => $query
                ->select(['id', 'name', 'email', 'avatar_path'])
                ->withAvg('reviewsReceived as seller_average_rating', 'rating')
                ->withCount('reviewsReceived as seller_reviews_count'),
            'messages' => fn ($query) => $query
                ->with($this->messageQueryRelations())
                ->latest()
                ->limit(1),
        ];
    }

    /**
     * @return array<int, Review>
     */
    private function reviewsBySellerLookup(Collection $conversations, int $currentUserId): array
    {
        $sellerIds = $conversations
            ->filter(fn (Conversation $conversation) => (int) $conversation->buyer_id === $currentUserId)
            ->map(fn (Conversation $conversation) => (int) $conversation->seller_id)
            ->filter(fn (int $sellerId) => $sellerId > 0)
            ->unique()
            ->values()
            ->all();

        if ($sellerIds === []) {
            return [];
        }

        return Review::query()
            ->where('user_id', $currentUserId)
            ->whereIn('seller_id', $sellerIds)
            ->get(['id', 'user_id', 'seller_id', 'rating', 'comment', 'created_at'])
            ->keyBy(fn (Review $review) => (int) $review->seller_id)
            ->all();
    }

    /**
     * @return array{messages: Collection<int, Message>, hasMoreMessages: bool, oldestLoadedMessageId: int|null}
     */
    private function loadConversationMessagesBatch(Conversation $conversation, ?int $beforeMessageId, int $limit): array
    {
        $query = Message::query()
            ->where('conversation_id', (int) $conversation->id)
            ->with($this->messageQueryRelations())
            ->latest();

        if ($beforeMessageId !== null) {
            $query->where('id', '<', $beforeMessageId);
        }

        $messages = $query
            ->limit($limit)
            ->get()
            ->sortBy('created_at')
            ->values();

        $oldestLoadedMessageId = $messages->isNotEmpty()
            ? (int) $messages->first()->id
            : null;

        $hasMoreMessages = false;
        if ($oldestLoadedMessageId !== null) {
            $hasMoreMessages = Message::query()
                ->where('conversation_id', (int) $conversation->id)
                ->where('id', '<', $oldestLoadedMessageId)
                ->exists();
        }

        return [
            'messages' => $messages,
            'hasMoreMessages' => $hasMoreMessages,
            'oldestLoadedMessageId' => $oldestLoadedMessageId,
        ];
    }

    private function transformMessage(Message $message, int $currentUserId): array
    {
        $repliedMessage = $message->replyTo;
        $repliedAttachment = $repliedMessage?->attachments?->first();
        $reactionPayload = $this->buildReactionPayload($message, $currentUserId);

        return [
            'id' => (int) $message->id,
            'senderId' => (int) $message->sender_id,
            'senderName' => (int) $message->sender_id === $currentUserId
                ? 'You'
                : ($message->sender?->name ?? 'User'),
            'text' => $message->message,
            'replyToMessageId' => $message->reply_to_message_id ? (int) $message->reply_to_message_id : null,
            'repliedMessage' => $repliedMessage
                ? [
                    'id' => (int) $repliedMessage->id,
                    'senderId' => (int) $repliedMessage->sender_id,
                    'senderName' => (int) $repliedMessage->sender_id === $currentUserId
                        ? 'You'
                        : ($repliedMessage->sender?->name ?? 'User'),
                    'text' => (string) ($repliedMessage->message ?? ''),
                    'hasAttachments' => $repliedMessage->attachments->isNotEmpty(),
                    'attachmentPreview' => $repliedAttachment
                        ? [
                            'name' => (string) ($repliedAttachment->original_name ?? 'Attachment'),
                            'url' => route('chat.attachments.download', $repliedAttachment),
                            'isImage' => str_starts_with((string) ($repliedAttachment->mime_type ?? ''), 'image/'),
                        ]
                        : null,
                ]
                : null,
            'status' => (int) $message->sender_id === $currentUserId
                ? ($message->is_read ? 'Seen' : 'Delivered')
                : 'Delivered',
            'reactionEmoji' => $reactionPayload['reactionEmoji'],
            'reaction' => $reactionPayload['reaction'],
            'reactions' => $reactionPayload['reactions'],
            'createdAt' => optional($message->created_at)->toIso8601String(),
            'avatar' => $message->sender?->avatar_url ?? '/images/avatar-default.svg',
            'attachments' => $message->attachments->map(fn (MessageAttachment $attachment) => [
                'id' => (int) $attachment->id,
                'name' => $attachment->original_name,
                'url' => route('chat.attachments.download', $attachment),
                'mimeType' => $attachment->mime_type,
                'sizeKb' => (int) ceil(((int) $attachment->file_size) / 1024),
                'isImage' => str_starts_with((string) $attachment->mime_type, 'image/'),
                'isAudio' => str_starts_with((string) $attachment->mime_type, 'audio/'),
            ])->values()->all(),
        ];
    }

    private function buildReactionPayload(Message $message, int $currentUserId): array
    {
        if (! $this->messageReactionsEnabled()) {
            $legacyEmoji = trim((string) ($message->reaction_emoji ?? ''));
            $legacyUserId = (int) ($message->reaction_user_id ?? 0);
            $legacyList = ($legacyEmoji !== '' && $legacyUserId > 0)
                ? [[
                    'emoji' => $legacyEmoji,
                    'userId' => $legacyUserId,
                    'userName' => $legacyUserId === $currentUserId ? 'You' : 'User',
                    'userAvatar' => '/images/avatar-default.svg',
                ]]
                : [];

            $legacyFirst = $legacyList[0] ?? null;

            return [
                'reactionEmoji' => (string) ($legacyFirst['emoji'] ?? ''),
                'reaction' => $legacyFirst
                    ? [
                        'emoji' => (string) ($legacyFirst['emoji'] ?? ''),
                        'userId' => (int) ($legacyFirst['userId'] ?? 0),
                    ]
                    : null,
                'reactions' => $legacyList,
            ];
        }

        $reactions = $message->relationLoaded('reactions')
            ? $message->reactions
            : $message->reactions()->with(['user:id,name,avatar_path'])->orderBy('id')->get();

        $list = $reactions
            ->map(function (MessageReaction $reaction) use ($currentUserId) {
                $userId = (int) $reaction->user_id;
                $userName = $userId === $currentUserId
                    ? 'You'
                    : (string) ($reaction->user?->name ?? 'User');

                return [
                    'emoji' => (string) $reaction->emoji,
                    'userId' => $userId,
                    'userName' => $userName,
                    'userAvatar' => $reaction->user?->avatar_url ?? '/images/avatar-default.svg',
                ];
            })
            ->values()
            ->all();

        // Keep legacy single-reaction fields for compatibility with existing clients.
        $first = $list[0] ?? null;

        return [
            'reactionEmoji' => (string) ($first['emoji'] ?? ''),
            'reaction' => $first
                ? [
                    'emoji' => (string) ($first['emoji'] ?? ''),
                    'userId' => (int) ($first['userId'] ?? 0),
                ]
                : null,
            'reactions' => $list,
        ];
    }

    private function messageReactionsEnabled(): bool
    {
        if ($this->messageReactionsTableAvailable !== null) {
            return $this->messageReactionsTableAvailable;
        }

        $this->messageReactionsTableAvailable = Schema::hasTable('message_reactions');

        return $this->messageReactionsTableAvailable;
    }

    private function messageQueryRelations(): array
    {
        $relations = [
            'sender:id,name,avatar_path',
            'attachments',
            'replyTo' => fn ($replyQuery) => $replyQuery
                ->select(['id', 'conversation_id', 'sender_id', 'message'])
                ->with(['sender:id,name,avatar_path', 'attachments']),
        ];

        if ($this->messageReactionsEnabled()) {
            $relations['reactions'] = fn ($reactionQuery) => $reactionQuery
                ->orderBy('id')
                ->with(['user:id,name,avatar_path']);
        }

        return $relations;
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

    private function unreadMessagesCountForUser(int $userId): int
    {
        return Message::query()
            ->where('is_read', false)
            ->where('sender_id', '!=', $userId)
            ->whereHas('conversation', function ($query) use ($userId) {
                $query->where('buyer_id', $userId)
                    ->orWhere('seller_id', $userId);
            })
            ->count();
    }

    private function broadcastUnreadCount(int $userId): void
    {
        $count = $this->unreadMessagesCountForUser($userId);
        $this->broadcastSafely(fn () => broadcast(new UnreadMessagesCountUpdated($userId, $count)));
    }

    private function isBlockedBetween(int $firstUserId, int $secondUserId): bool
    {
        return UserBlock::query()
            ->where(function ($query) use ($firstUserId, $secondUserId) {
                $query->where('blocker_id', $firstUserId)
                    ->where('blocked_id', $secondUserId);
            })
            ->orWhere(function ($query) use ($firstUserId, $secondUserId) {
                $query->where('blocker_id', $secondUserId)
                    ->where('blocked_id', $firstUserId);
            })
            ->exists();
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
