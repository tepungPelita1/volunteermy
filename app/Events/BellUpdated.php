<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Illuminate\Foundation\Events\Dispatchable;

// Real-time bell: Laravel sends this to Reverb, and Reverb pushes it to the user's browser over WebSocket.
// ShouldBroadcastNow : send at once, no queue worker needed.
// ShouldRescue       : when Reverb is off, log the error and carry on (the bell then updates on refresh).
class BellUpdated implements ShouldBroadcastNow, ShouldRescue
{
    use Dispatchable;

    // Public properties are what the browser receives, as JSON
    public function __construct(
        private int $userId,
        public string $title,
        public int $unread,
    ) {}

    // One private channel per user. routes/channels.php decides who may listen.
    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel("App.Models.User.{$this->userId}");
    }

    public function broadcastAs(): string
    {
        return 'bell.updated';
    }
}
