<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class auth_origin_guard
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)) {
            $origin = $request->header('origin');
            if (($origin && $origin !== config('medibook.app_origin', 'http://127.0.0.1:5173')) || $request->header('sec-fetch-site') === 'cross-site') {
                return response()->json(['code' => 'ORIGIN_NOT_ALLOWED', 'message' => 'Yêu cầu không đến từ giao diện được phép.'], 403)->header('Cache-Control', 'no-store');
            }
            if (!preg_match('/\Aapplication\/json(?:\s*;.*)?\z/i', $request->header('content-type', ''))) {
                return response()->json(['code' => 'JSON_REQUIRED', 'message' => 'Yêu cầu phải sử dụng application/json.'], 415)->header('Cache-Control', 'no-store');
            }
        }
        return $next($request)->header('Cache-Control', 'no-store');
    }
}
