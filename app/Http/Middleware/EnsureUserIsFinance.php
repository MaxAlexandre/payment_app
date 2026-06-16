<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsFinance
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->user()?->isFinance()) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Acesso negado.'], 403)
                : abort(403, 'Acesso negado.');
        }

        return $next($request);
    }
}
