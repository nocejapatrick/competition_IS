<?php

declare(strict_types=1);

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class JudgeLockChanged implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * @param  int|null  $contestantId  Null means "every contestant for this
     *   judge" — used when an admin bulk-unlocks a judge, since that clears
     *   more than one lock row at once.
     */
    public function __construct(
        public readonly int $eventId,
        public readonly int $judgeId,
        public readonly ?int $contestantId,
        public readonly bool $locked,
    ) {}

    /**
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new PresenceChannel('event.'.$this->eventId),
        ];
    }

    public function broadcastAs(): string
    {
        return 'judge.lock.changed';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'judge_id' => $this->judgeId,
            'contestant_id' => $this->contestantId,
            'locked' => $this->locked,
        ];
    }
}
