<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $notifications = $user->notifications()
            ->latest()
            ->paginate(20);

        return response()->json([
            'notifications' => $notifications->map(fn ($n) => [
                'id' => $n->id,
                'type' => $n->data['type'] ?? 'notification',
                'actor_id' => $n->data['actor_id'] ?? null,
                'actor_name' => $n->data['actor_name'] ?? '',
                'actor_avatar' => $n->data['actor_avatar'] ?? '/images/avatar-default.svg',
                'message' => $n->data['message'] ?? '',
                'url' => $n->data['url'] ?? null,
                'product_id' => $n->data['product_id'] ?? null,
                'product_title' => $n->data['product_title'] ?? null,
                'conversation_id' => $n->data['conversation_id'] ?? null,
                'read_at' => $n->read_at?->toIso8601String(),
                'created_at' => $n->created_at->toIso8601String(),
            ])->values(),
            'unread_count' => $user->unreadNotifications()->count(),
            'has_more' => $notifications->hasMorePages(),
        ]);
    }

    public function markRead(Request $request, string $notificationId): JsonResponse
    {
        $notification = $request->user()->notifications()->findOrFail($notificationId);
        $notification->markAsRead();

        return response()->json([
            'id' => $notificationId,
            'unread_count' => $request->user()->unreadNotifications()->count(),
        ]);
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return response()->json([
            'unread_count' => 0,
        ]);
    }

    public function destroy(Request $request, string $notificationId): JsonResponse
    {
        $notification = $request->user()->notifications()->findOrFail($notificationId);
        $notification->delete();

        return response()->json([
            'id' => $notificationId,
            'unread_count' => $request->user()->unreadNotifications()->count(),
        ]);
    }

    public function destroyRead(Request $request): JsonResponse
    {
        $request->user()->notifications()->whereNotNull('read_at')->delete();

        return response()->json([
            'unread_count' => $request->user()->unreadNotifications()->count(),
        ]);
    }
}
