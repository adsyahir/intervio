<?php

namespace App\Events;

use App\Models\Room;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;

class CandidateJoined implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(
        public Room $room,
        public string $name,
    ) {}

    public function broadcastOn(): Channel
    {
        return new Channel('room.'.$this->room->uuid);
    }

    public function broadcastAs(): string
    {
        return 'CandidateJoined';
    }

    public function broadcastWith(): array
    {
        return [
            'name' => $this->name,
            'joined_at' => now()->toIso8601String(),
        ];
    }
}
