<?php

namespace App\Http\Middleware;

use App\Services\UserAgreementService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCurrentAgreement
{
    public function __construct(private readonly UserAgreementService $agreements) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || $request->routeIs('agreements.*', 'logout')) {
            return $next($request);
        }

        // The existing mandatory password update must be completed first.
        if ($user->must_change_password && $request->routeIs('settings.*')) {
            return $next($request);
        }

        if ($this->agreements->hasCurrentAgreement($user)) {
            return $next($request);
        }

        if ($request->isMethod('GET') || $request->isMethod('HEAD')) {
            $request->session()->put('url.intended', $request->fullUrl());
        }

        return redirect()->route('agreements.show');
    }
}
