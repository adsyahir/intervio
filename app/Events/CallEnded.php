<?php

namespace App\Events;

use App\Models\Room;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;

class CallEnded implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(
        public Room $room,
    ) {}

    public function broadcastOn(): Channel
    {
        return new PresenceChannel('room.' . $this->room->slug);
    }

    public function broadcastWith(): array
    {
        return [
            'ended_at' => $this->room->ended_at?->toIso8601String(),
        ];
    }
}
