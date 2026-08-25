<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Judge;
use App\Models\JudgeLock;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class JudgePortalController extends Controller
{
    public function show(Request $request, Event $event): Response
    {
        /** @var Judge $judge */
        $judge = $request->attributes->get('judge');

        $event->load([
            'contestants' => fn ($query) => $query->orderBy('number'),
            'criteriaGroups.criteriaItems',
        ]);

        $lockedContestantIds = JudgeLock::where('judge_id', $judge->id)
            ->whereNotNull('locked_at')
            ->pluck('contestant_id');

        $existingScores = $judge->scores()
            ->whereIn('contestant_id', $event->contestants->pluck('id'))
            ->get(['contestant_id', 'criteria_item_id', 'score_given'])
            ->groupBy('contestant_id')
            ->map(fn ($scores) => $scores->pluck('score_given', 'criteria_item_id'));

        return Inertia::render('Judge/Portal', [
            'event' => $event->only(['id', 'name', 'type', 'status', 'contestants']),
            'judge' => $judge->only(['id', 'name']),
            'rounds' => $event->criteriaGroups,
            'lockedContestantIds' => $lockedContestantIds,
            'existingScores' => $existingScores,
        ]);
    }
}
