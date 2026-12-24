<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

final class auth_rate_limiter
{
    public function handle(Request $request, Closure $next): Response
    {
        $key = 'medibook:auth:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 20)) {
            return response()->json(['code' => 'TOO_MANY_REQUESTS', 'message' => 'Bạn đã thử quá nhiều lần. Vui lòng thử lại sau 15 phút.'], 429);
        }
        RateLimiter::hit($key, 900);
        return $next($request);
    }
}
