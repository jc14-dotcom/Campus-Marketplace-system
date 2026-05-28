<?php

namespace App\Http\Middleware;

use App\Models\Message;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        $unreadMessagesCount = 0;
        if ($user) {
            $userId = (int) $user->id;

            $unreadMessagesCount = Message::query()
                ->where('is_read', false)
                ->where('sender_id', '!=', $userId)
                ->whereHas('conversation', function ($query) use ($userId) {
                    $query->where('buyer_id', $userId)
                        ->orWhere('seller_id', $userId);
                })
                ->count();
        }

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user,
            ],
            'savedCount' => $user ? $user->wishlists()->count() : 0,
            'unreadMessagesCount' => $unreadMessagesCount,
            'unreadNotificationsCount' => $user ? $user->unreadNotifications()->count() : 0,
            'flash' => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
                'info' => $request->session()->get('info'),
            ],
        ];
    }
}
