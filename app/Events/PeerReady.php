<?php

namespace App\Events;

use App\Models\Room;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

class PeerReady implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(
        public Room $room,
        public string $role,
    ) {}

    public function broadcastOn(): Channel
    {
        return new Channel('room.'.$this->room->uuid);
    }

    public function broadcastAs(): string
    {
        return 'PeerReady';
    }

    public function broadcastWith(): array
    {
        return [
            'role' => $this->role,
        ];
    }
}
