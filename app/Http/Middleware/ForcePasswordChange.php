<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** A user given a temporary password goes to the password page until he chooses his own. */
class ForcePasswordChange
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check() && Auth::user()->must_change_password
            && ! $request->routeIs('password.first', 'password.first.update', 'logout', 'logout.user')) {
            if ($request->expectsJson() || $request->header('X-Livewire')) {
                abort(403, __('messages.credentials.must_change'));
            }

            return redirect()->route('password.first');
        }

        return $next($request);
    }
}
