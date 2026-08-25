<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Events\JudgeLockChanged;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Judge;
use App\Models\JudgeLock;
use Illuminate\Http\RedirectResponse;

class JudgeLockController extends Controller
{
    public function unlock(Event $event, Judge $judge): RedirectResponse
    {
        abort_unless($judge->event_id === $event->id, 404);

        JudgeLock::where('judge_id', $judge->id)->update(['locked_at' => null]);

        try {
            // contestant_id null = every contestant's lock for this judge was cleared.
            broadcast(new JudgeLockChanged($event->id, $judge->id, null, false));
        } catch (\Throwable $e) {
            report($e);
        }

        return back();
    }
}
