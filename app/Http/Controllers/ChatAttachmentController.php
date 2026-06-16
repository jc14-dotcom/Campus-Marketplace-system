<?php

namespace App\Http\Controllers;

use App\Models\MessageAttachment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ChatAttachmentController extends Controller
{
    public function download(Request $request, MessageAttachment $attachment): RedirectResponse
    {
        $user = $request->user();

        $conversation = $attachment->message->conversation;

        $isParticipant = (int) $conversation->buyer_id === (int) $user->id
            || (int) $conversation->seller_id === (int) $user->id;

        if (! $isParticipant) {
            abort(403, 'You are not authorized to download this attachment.');
        }

        if (! Storage::disk('chat_attachments')->exists($attachment->file_path)) {
            abort(404, 'Attachment file not found.');
        }

        $temporaryUrl = Storage::disk('chat_attachments')->temporaryUrl(
            $attachment->file_path,
            now()->addMinutes(5)
        );

        return redirect($temporaryUrl);
    }
}
