<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CriteriaGroup;
use App\Models\CriteriaItem;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CriteriaItemController extends Controller
{
    public function store(Request $request, Event $event, CriteriaGroup $criteriaGroup): RedirectResponse
    {
        abort_if($event->hasAnyLockedContestant(), 423, 'Judging has already started and this round can no longer be edited.');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'max_points' => ['required', 'integer', 'min:1'],
        ]);

        $criteriaGroup->criteriaItems()->create($validated);

        return back();
    }

    public function update(Request $request, Event $event, CriteriaGroup $criteriaGroup, CriteriaItem $criteriaItem): RedirectResponse
    {
        abort_if($event->hasAnyLockedContestant(), 423, 'Judging has already started and this round can no longer be edited.');

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'max_points' => ['sometimes', 'integer', 'min:1'],
        ]);

        $criteriaItem->update($validated);

        return back();
    }

    public function destroy(Event $event, CriteriaGroup $criteriaGroup, CriteriaItem $criteriaItem): RedirectResponse
    {
        abort_if($event->hasAnyLockedContestant(), 423, 'Judging has already started and this round can no longer be edited.');

        $criteriaItem->delete();

        return back();
    }
}
