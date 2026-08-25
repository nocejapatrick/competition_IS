<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Events\JudgeLockChanged;
use App\Models\Contestant;
use App\Models\Event;
use App\Models\Judge;
use App\Models\JudgeLock;
use App\Models\Score;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

class JudgeRoundController extends Controller
{
    public function lock(Request $request, Event $event, Contestant $contestant): JsonResponse
    {
        abort_unless($contestant->event_id === $event->id, 404);

        /** @var Judge $judge */
        $judge = $request->attributes->get('judge');

        $criteriaItemIds = $event->criteriaItems()->pluck('criteria_items.id');

        $scoredCount = Score::where('judge_id', $judge->id)
            ->where('contestant_id', $contestant->id)
            ->whereIn('criteria_item_id', $criteriaItemIds)
            ->count();

        if ($scoredCount < $criteriaItemIds->count()) {
            throw new HttpException(422, 'Score every criterion for this contestant before locking.');
        }

        JudgeLock::updateOrCreate(
            ['judge_id' => $judge->id, 'contestant_id' => $contestant->id],
            ['locked_at' => now()],
        );

        try {
            broadcast(new JudgeLockChanged($event->id, $judge->id, $contestant->id, true))->toOthers();
        } catch (\Throwable $e) {
            report($e);
        }

        return response()->json(['locked' => true]);
    }
}
