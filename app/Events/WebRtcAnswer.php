<?php

namespace App\Events;

use App\Models\Room;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;

class WebRtcAnswer implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(
        public Room $room,
        public string $sdp,
    ) {}

    public function broadcastOn(): Channel
    {
        return new PrivateChannel('room.' . $this->room->slug);
    }

    public function broadcastWith(): array
    {
        return [
            'sdp' => $this->sdp,
        ];
    }
}
