<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Judge;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class JudgeAuthController extends Controller
{
    public function create(Event $event): Response
    {
        return Inertia::render('Judge/Login', [
            'event' => $event->only(['id', 'name', 'type', 'status']),
        ]);
    }

    public function store(Request $request, Event $event): RedirectResponse
    {
        $validated = $request->validate([
            'passkey' => ['required', 'string'],
        ]);

        $judge = $event->judges()
            ->where('status', 'active')
            ->get()
            ->first(fn (Judge $judge) => Hash::check($validated['passkey'], $judge->passkey));

        if (! $judge) {
            throw ValidationException::withMessages([
                'passkey' => 'That pin code was not recognized for this event.',
            ]);
        }

        $request->session()->regenerate();
        Auth::guard('judge')->login($judge);

        return redirect()->route('judge.portal', $event);
    }

    public function destroy(Request $request, Event $event): RedirectResponse
    {
        Auth::guard('judge')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('judge.login.form', $event);
    }
}
