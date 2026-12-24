<?php

namespace App\Http\Middleware;

use App\Services\auth_error;
use App\Services\auth_service;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class authenticate_request
{
    public function __construct(private auth_service $service) {}

    public function handle(Request $request, Closure $next): Response
    {
        $header = $request->header('authorization');
        $token = $header ? (preg_match('/\ABearer ([^\s]+)\z/', $header, $matches) ? $matches[1] : null)
            : $request->cookie('medibook_session');
        if (!$token) {
            return response()->json(['code' => 'UNAUTHENTICATED', 'message' => 'Vui lòng đăng nhập để tiếp tục.'], 401);
        }
        try {
            $request->attributes->set('medibook_auth', $this->service->authenticate($token));
        } catch (auth_error $error) {
            return response()->json(['code' => $error->error_code, 'message' => $error->getMessage()], $error->status);
        }
        return $next($request);
    }
}
