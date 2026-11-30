<?php

namespace App\Events;

use App\Models\Room;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

class IceCandidate implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(
        public Room $room,
        public string $candidate,
    ) {}

    public function broadcastOn(): Channel
    {
        return new Channel('room.'.$this->room->uuid);
    }

    public function broadcastAs(): string
    {
        return 'IceCandidate';
    }

    public function broadcastWith(): array
    {
        return [
            'candidate' => $this->candidate,
        ];
    }
}
