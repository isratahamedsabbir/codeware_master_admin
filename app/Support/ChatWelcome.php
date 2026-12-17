<?php

namespace App\Support;

use App\Events\MessageSent;
use App\Models\ChatMessage;
use App\Models\Setting;

/**
 * The automatic reply a visitor gets after their very first message in a
 * conversation. The text is Settings → `chat_welcome_message` (Theme Settings →
 * Live Chat Widget); empty means no auto-reply. It is posted as the admin the
 * conversation is with, so it looks and persists like any other reply.
 */
class ChatWelcome
{
    public const KEY = 'chat_welcome_message';

    public static function replyTo(ChatMessage $guestMessage): void
    {
        $text = trim((string) Setting::get(self::KEY, ''));

        if ($text === '') {
            return;
        }

        $conversation = $guestMessage->conversation;

        // Only the first message of the conversation triggers it — never a later one.
        if ($conversation->messages()->count() !== 1) {
            return;
        }

        $admin = $conversation->otherUser($guestMessage->sender);

        $reply = $conversation->messages()->create([
            'sender_id' => $admin->id,
            'body' => $text,
        ]);

        $conversation->update(['last_message_at' => $reply->created_at]);

        broadcast(new MessageSent($reply));
    }
}
