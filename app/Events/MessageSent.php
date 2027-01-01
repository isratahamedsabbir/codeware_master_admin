<?php

namespace App\Events;

use App\Models\ChatMessage;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Support\Facades\Cache;
use Throwable;

class MessageSent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    private const DOWN_KEY = 'chat:push-down';

    public function __construct(public ChatMessage $message)
    {
        $this->message->loadMissing(['sender', 'conversation']);
    }

    /**
     * Push a saved message to the recipient's open chat. The push is only a
     * shortcut: the message is already stored and every chat screen polls, so a
     * websocket server that is down must never fail the send. After a failure
     * the next minute's messages skip the push, as each try waits for a timeout.
     */
    public static function push(ChatMessage $message): void
    {
        if (Cache::has(self::DOWN_KEY)) {
            return;
        }

        try {
            event(new self($message));
        } catch (Throwable $e) {
            Cache::put(self::DOWN_KEY, true, now()->addMinute());
            report($e);
        }
    }

    /**
     * Broadcast only to the recipient's own private channel (the same one Laravel
     * uses for notification broadcasting) — no separate per-conversation channel
     * is needed for 1-on-1 chat.
     *
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        $recipient = $this->message->conversation->otherUser($this->message->sender);

        return [
            new PrivateChannel('App.Models.User.'.$recipient->id),
        ];
    }

    public function broadcastAs(): string
    {
        return 'message.sent';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'id' => $this->message->id,
            'conversation_id' => $this->message->conversation_id,
            'sender_id' => $this->message->sender_id,
            'sender_name' => $this->message->sender->name,
            'body' => $this->message->body,
            'image_url' => $this->message->imageUrl(),
            'created_at' => $this->message->created_at->toIso8601String(),
        ];
    }
}
