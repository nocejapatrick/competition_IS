<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Judge;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class JudgeController extends Controller
{
    public function store(Request $request, Event $event): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $passkey = (string) random_int(100000, 999999);

        $event->judges()->create([
            'name' => $validated['name'],
            'passkey' => $passkey,
            'status' => 'active',
        ]);

        return back()->with('generated_passkey', $passkey);
    }

    public function update(Request $request, Event $event, Judge $judge): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'status' => ['sometimes', 'in:active,inactive'],
        ]);

        $judge->update($validated);

        return back();
    }

    public function destroy(Event $event, Judge $judge): RedirectResponse
    {
        $judge->delete();

        return back();
    }
}
