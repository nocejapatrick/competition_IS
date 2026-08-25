<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\JudgeLock;
use App\Models\Score;
use App\Services\ScoringTabulationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EventController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Events/Index', [
            'events' => Event::withCount(['contestants', 'judges', 'criteriaGroups'])
                ->latest()
                ->get(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Events/Create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', 'max:255'],
        ]);

        $event = Event::create([
            ...$validated,
            'status' => 'draft',
        ]);

        return redirect()->route('admin.events.show', $event);
    }

    public function show(Event $event, ScoringTabulationService $tabulationService): Response
    {
        $event->load([
            'contestants' => fn ($query) => $query->orderBy('number'),
            'judges',
            'criteriaGroups.criteriaItems',
        ]);

        $contestantCount = $event->contestants->count();

        // Exposed as a per-judge count (not just an all-or-nothing flag) so
        // the admin can see and unlock a judge who has only locked some
        // contestants, not just one who has locked every single one.
        $lockedCounts = JudgeLock::whereIn('judge_id', $event->judges->pluck('id'))
            ->whereIn('contestant_id', $event->contestants->pluck('id'))
            ->whereNotNull('locked_at')
            ->selectRaw('judge_id, COUNT(*) as locked_count')
            ->groupBy('judge_id')
            ->pluck('locked_count', 'judge_id');

        $judgeLockCounts = $event->judges->mapWithKeys(
            fn ($judge) => [$judge->id => $lockedCounts[$judge->id] ?? 0]
        );

        // Per-contestant, per-judge, per-criterion score matrix — powers the
        // admin's score breakdown view (contestant -> judge -> item -> score).
        $scores = Score::whereIn('contestant_id', $event->contestants->pluck('id'))
            ->get(['contestant_id', 'judge_id', 'criteria_item_id', 'score_given'])
            ->groupBy('contestant_id')
            ->map(fn ($rows) => $rows->groupBy('judge_id')
                ->map(fn ($judgeRows) => $judgeRows->pluck('score_given', 'criteria_item_id')));

        return Inertia::render('Admin/Events/Show', [
            'event' => $event,
            'leaderboard' => $tabulationService->leaderboard($event),
            'judgeLockCounts' => $judgeLockCounts,
            'contestantCount' => $contestantCount,
            'hasAnyLockedContestant' => $event->hasAnyLockedContestant(),
            'allRoundsLocked' => $event->allRoundsLocked(),
            'scores' => $scores,
        ]);
    }

    public function results(Event $event, ScoringTabulationService $tabulationService): Response
    {
        $event->load('contestants');

        return Inertia::render('Admin/Events/Results', [
            'event' => $event->only(['id', 'name', 'type']),
            'leaderboard' => $tabulationService->leaderboard($event),
            'allRoundsLocked' => $event->allRoundsLocked(),
        ]);
    }

    public function update(Request $request, Event $event): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'type' => ['sometimes', 'string', 'max:255'],
            'status' => ['sometimes', 'in:draft,active,completed'],
        ]);

        $event->update($validated);

        return back();
    }

    public function destroy(Event $event): RedirectResponse
    {
        $event->delete();

        return redirect()->route('admin.events.index');
    }
}
