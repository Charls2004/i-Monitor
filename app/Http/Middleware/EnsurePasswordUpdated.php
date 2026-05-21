<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordUpdated
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user?->must_change_password) {
            if (! $request->routeIs('settings.*') && ! $request->routeIs('logout')) {
                return redirect()
                    ->route('settings.index')
                    ->with('error', 'Please update your profile and set a new password before continuing.');
            }
        }

        return $next($request);
    }
}
