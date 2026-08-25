<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Contestant;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ScoreSubmitted implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly Contestant $contestant,
        public readonly array $tabulation,
    ) {}

    /**
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new PresenceChannel('event.'.$this->contestant->event_id),
        ];
    }

    public function broadcastAs(): string
    {
        return 'score.submitted';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'contestant_id' => $this->contestant->id,
            'contestant_total' => $this->tabulation['total'],
            'breakdown' => $this->tabulation['breakdown'],
        ];
    }
}
