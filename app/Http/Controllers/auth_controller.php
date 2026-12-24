<?php

namespace App\Http\Controllers;

use App\Services\auth_error;
use App\Services\auth_service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class auth_controller
{
    public function __construct(private auth_service $service) {}

    private function execute(callable $action): JsonResponse|Response
    {
        try {
            return $action();
        } catch (auth_error $error) {
            $body = ['code' => $error->error_code, 'message' => $error->getMessage()];
            if ($error->fields !== null) $body['fields'] = $error->fields;
            return response()->json($body, $error->status);
        }
    }

    private function read_body(Request $request): array
    {
        $json = json_decode($request->getContent());
        if (json_last_error() !== JSON_ERROR_NONE) throw new auth_error(400, 'INVALID_JSON', 'Dữ liệu JSON không hợp lệ.');
        if (!$json instanceof \stdClass) throw new auth_error(400, 'INVALID_INPUT', 'Dữ liệu gửi lên không hợp lệ.');
        return (array) $json;
    }

    public function register(Request $request): JsonResponse|Response
    {
        return $this->execute(fn () => response()->json([
            'message' => 'Tài khoản đã được tạo. Bạn có thể đăng nhập ngay.',
            'account' => $this->service->register($this->read_body($request)),
        ], 201));
    }

    public function login(Request $request): JsonResponse|Response
    {
        return $this->execute(function () use ($request): JsonResponse {
            $result = $this->service->login($this->read_body($request));
            if ($previous = $request->cookie('medibook_session')) {
                try {
                    $session = $this->service->authenticate($previous);
                    $this->service->logout($session['session_id']);
                } catch (auth_error $error) {
                    if ($error->status !== 401) throw $error;
                }
            }
            return response()->json(['account' => $result['account'], 'expires_in' => 3600])
                ->cookie('medibook_session', $result['token'], 60, '/api', null, (bool) config('medibook.cookie_secure', false), true, false, 'strict');
        });
    }

    private function authenticate(Request $request): array
    {
        $authorization = $request->header('authorization');
        $token = $authorization !== null
            ? (preg_match('/\ABearer ([^\s]+)\z/', $authorization, $matches) ? $matches[1] : null)
            : $request->cookie('medibook_session');
        if (!$token) throw new auth_error(401, 'UNAUTHENTICATED', 'Vui lòng đăng nhập để tiếp tục.');
        return $this->service->authenticate($token);
    }

    public function current_account(Request $request): JsonResponse|Response
    {
        return $this->execute(fn () => response()->json(['account' => $this->authenticate($request)['account']]));
    }

    public function logout(Request $request): JsonResponse|Response
    {
        return $this->execute(function () use ($request): Response {
            $session = $this->authenticate($request);
            $this->service->logout($session['session_id']);
            return response('', 204)->cookie('medibook_session', '', -2628000, '/api', null, (bool) config('medibook.cookie_secure', false), true, false, 'strict');
        });
    }
}
