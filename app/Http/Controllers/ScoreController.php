<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Events\ScoreSubmitted;
use App\Models\Contestant;
use App\Models\CriteriaItem;
use App\Models\Event;
use App\Models\Judge;
use App\Models\JudgeLock;
use App\Models\Score;
use App\Services\ScoringTabulationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ScoreController extends Controller
{
    public function submit(Request $request, Event $event, ScoringTabulationService $tabulationService): JsonResponse
    {
        /** @var Judge $judge */
        $judge = $request->attributes->get('judge');

        $validated = $request->validate([
            'contestant_id' => ['required', 'integer'],
            'criteria_item_id' => ['required', 'integer'],
            'score_given' => ['required', 'numeric', 'min:0'],
        ]);

        $contestant = $this->resolveContestant($event, $validated['contestant_id']);
        $criteriaItem = $this->resolveCriteriaItem($event, $validated['criteria_item_id']);

        if ($validated['score_given'] > $criteriaItem->max_points) {
            throw ValidationException::withMessages([
                'score_given' => "Score cannot exceed {$criteriaItem->max_points} points for this criterion.",
            ]);
        }

        $this->assertContestantNotLocked($judge, $contestant);

        $tabulation = DB::transaction(function () use ($judge, $contestant, $criteriaItem, $validated, $tabulationService) {
            Score::updateOrCreate(
                [
                    'judge_id' => $judge->id,
                    'contestant_id' => $contestant->id,
                    'criteria_item_id' => $criteriaItem->id,
                ],
                [
                    'score_given' => $validated['score_given'],
                ]
            );

            return $tabulationService->tabulateContestant($contestant->fresh());
        });

        $this->broadcastScoreSubmitted($contestant, $tabulation);

        return response()->json([
            'tabulation' => $tabulation,
        ]);
    }

    public function destroy(Request $request, Event $event, Contestant $contestant, CriteriaItem $criteriaItem, ScoringTabulationService $tabulationService): JsonResponse
    {
        /** @var Judge $judge */
        $judge = $request->attributes->get('judge');

        abort_unless($contestant->event_id === $event->id, 404);
        $this->resolveCriteriaItem($event, $criteriaItem->id);

        $this->assertContestantNotLocked($judge, $contestant);

        $tabulation = DB::transaction(function () use ($judge, $contestant, $criteriaItem, $tabulationService) {
            Score::where('judge_id', $judge->id)
                ->where('contestant_id', $contestant->id)
                ->where('criteria_item_id', $criteriaItem->id)
                ->delete();

            return $tabulationService->tabulateContestant($contestant->fresh());
        });

        $this->broadcastScoreSubmitted($contestant, $tabulation);

        return response()->json([
            'tabulation' => $tabulation,
        ]);
    }

    private function resolveContestant(Event $event, int $contestantId): Contestant
    {
        return Contestant::where('event_id', $event->id)->findOrFail($contestantId);
    }

    private function resolveCriteriaItem(Event $event, int $criteriaItemId): CriteriaItem
    {
        return CriteriaItem::whereHas(
            'criteriaGroup',
            fn ($query) => $query->where('event_id', $event->id)
        )->findOrFail($criteriaItemId);
    }

    private function assertContestantNotLocked(Judge $judge, Contestant $contestant): void
    {
        $isLocked = JudgeLock::query()
            ->where('judge_id', $judge->id)
            ->where('contestant_id', $contestant->id)
            ->whereNotNull('locked_at')
            ->exists();

        if ($isLocked) {
            throw new HttpException(423, 'This contestant is locked. Ask the admin to unlock it before making changes.');
        }
    }

    private function broadcastScoreSubmitted(Contestant $contestant, array $tabulation): void
    {
        try {
            broadcast(new ScoreSubmitted($contestant, $tabulation))->toOthers();
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
