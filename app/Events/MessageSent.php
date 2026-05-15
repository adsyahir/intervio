<?php

namespace App\Events;

use App\Models\Room;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;

class MessageSent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(
        public Room $room,
        public string $senderName,
        public string $senderRole,
        public string $body,
    ) {}

    public function broadcastOn(): Channel
    {
        return new PresenceChannel('room.' . $this->room->slug);
    }

    public function broadcastWith(): array
    {
        return [
            'sender_name' => $this->senderName,
            'sender_role' => $this->senderRole,
            'body' => $this->body,
            'created_at' => now()->toIso8601String(),
        ];
    }
}
