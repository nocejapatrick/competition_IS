<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CriteriaGroup;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CriteriaGroupController extends Controller
{
    public function store(Request $request, Event $event): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'weight' => ['required', 'numeric', 'min:0', 'max:100'],
            'calculation_method' => ['required', 'in:total_sum,olympic_average'],
        ]);

        $nextSequence = (int) $event->criteriaGroups()->max('sequence') + 1;

        $event->criteriaGroups()->create([
            ...$validated,
            'sequence' => $nextSequence,
        ]);

        return back();
    }

    public function move(Request $request, Event $event, CriteriaGroup $criteriaGroup): RedirectResponse
    {
        $validated = $request->validate([
            'direction' => ['required', 'in:up,down'],
        ]);

        $siblings = $event->criteriaGroups()->get();
        $index = $siblings->search(fn (CriteriaGroup $group) => $group->id === $criteriaGroup->id);
        $swapIndex = $validated['direction'] === 'up' ? $index - 1 : $index + 1;

        if ($index === false || ! $siblings->has($swapIndex)) {
            return back();
        }

        $neighbor = $siblings->get($swapIndex);

        [$criteriaGroup->sequence, $neighbor->sequence] = [$neighbor->sequence, $criteriaGroup->sequence];

        $criteriaGroup->save();
        $neighbor->save();

        return back();
    }

    public function update(Request $request, Event $event, CriteriaGroup $criteriaGroup): RedirectResponse
    {
        abort_if($event->hasAnyLockedContestant(), 423, 'Judging has already started and this round can no longer be edited.');

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'weight' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'calculation_method' => ['sometimes', 'in:total_sum,olympic_average'],
        ]);

        $criteriaGroup->update($validated);

        return back();
    }

    public function destroy(Event $event, CriteriaGroup $criteriaGroup): RedirectResponse
    {
        abort_if($event->hasAnyLockedContestant(), 423, 'Judging has already started and this round can no longer be deleted.');

        $criteriaGroup->delete();

        return back();
    }
}
