<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class require_permissions
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $auth = $request->attributes->get('medibook_auth');
        if (!is_array($auth)) return response()->json(['code' => 'UNAUTHENTICATED', 'message' => 'Vui lòng đăng nhập để tiếp tục.'], 401);
        $roles = config('role_permissions', []);
        $role = $auth['account']['vai_tro'] ?? null;
        if (!is_string($role) || !array_key_exists($role, $roles) || !$permissions
            || array_diff($permissions, $roles[$role])) {
            return response()->json(['code' => 'FORBIDDEN', 'message' => 'Bạn không có quyền sử dụng chức năng này.'], 403);
        }
        return $next($request);
    }
}
