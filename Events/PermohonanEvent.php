<?php

namespace App\Events;

use App\Models\Permohonan\Permohonan;
use App\Models\User;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PermohonanEvent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $user, $permohonan;

    /**
     * Create a new event instance.
     *
     * @return void
     */
    public function __construct(User $user, Permohonan $permohonan)
    {
        $this->user = $user;
        $this->permohonan = $permohonan;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return \Illuminate\Broadcasting\Channel|array
     */
    public function broadcastOn(): Channel
    {
        return new PrivateChannel('permohonan');
    }

    // public function broadcastAs()
    // {
    //     return 'permohonan-monitor';
    // }
}
