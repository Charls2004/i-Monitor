<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class LogAuthorizationDenials
{
    public function handle(Request $request, Closure $next): Response
    {
        try {
            $response = $next($request);
        } catch (Throwable $exception) {
            if ($exception instanceof HttpExceptionInterface && $exception->getStatusCode() === 403) {
                $this->writeLog($request);
            }

            throw $exception;
        }

        if ($response->getStatusCode() === 403) {
            $this->writeLog($request);
        }

        return $response;
    }

    private function writeLog(Request $request): void
    {
        Log::warning('Authorization denied', [
            'user_id' => $request->user()?->getAuthIdentifier(),
            'method' => $request->method(),
            'route' => $request->route()?->getName(),
            'ip' => $request->ip(),
        ]);
    }
}
