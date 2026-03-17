<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ChatController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('ChatPage', [
            'currentUserId' => (int) $request->user()->id,
            'conversations' => [
                [
                    'id' => 101,
                    'title' => 'Bonnie Green',
                    'lastMessage' => 'Can you share more photos?',
                    'messages' => [
                        [
                            'id' => 1,
                            'senderId' => 2,
                            'senderName' => 'Bonnie Green',
                            'text' => 'Hi! Is this item still available?',
                            'status' => 'Delivered',
                            'createdAt' => '2026-03-16T09:30:00',
                            'avatar' => '/images/avatar-default.svg',
                        ],
                        [
                            'id' => 2,
                            'senderId' => (int) $request->user()->id,
                            'senderName' => 'You',
                            'text' => 'Yes, still available.',
                            'status' => 'Seen',
                            'createdAt' => '2026-03-16T09:31:00',
                            'avatar' => '/images/avatar-default.svg',
                        ],
                    ],
                ],
                [
                    'id' => 102,
                    'title' => 'Mark Seller',
                    'lastMessage' => 'I can ship this tomorrow.',
                    'messages' => [
                        [
                            'id' => 3,
                            'senderId' => 3,
                            'senderName' => 'Mark Seller',
                            'text' => 'I can ship this tomorrow.',
                            'status' => 'Delivered',
                            'createdAt' => '2026-03-16T10:15:00',
                            'avatar' => '/images/avatar-default.svg',
                        ],
                    ],
                ],
            ],
        ]);
    }

    public function send(Request $request): RedirectResponse
    {
        $request->validate([
            'conversationId' => ['required', 'integer'],
            'text' => ['required', 'string', 'max:1000'],
        ]);

        return back()->with('success', 'Message queued successfully.');
    }
}
