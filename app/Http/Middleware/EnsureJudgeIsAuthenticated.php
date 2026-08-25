<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureJudgeIsAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        $judge = Auth::guard('judge')->user();

        if (! $judge || $judge->status !== 'active' || $judge->event_id !== (int) $request->route('event')?->id) {
            return redirect()->route('judge.login.form', $request->route('event'));
        }

        $request->attributes->set('judge', $judge);

        return $next($request);
    }
}
