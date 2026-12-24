<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend([\App\Http\Middleware\security_headers::class,\App\Http\Middleware\api_json_guard::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (\Throwable $error, Request $request) {
            if (!$request->is('api/*')) return null;
            if ($error instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface && in_array($error->getStatusCode(),[404,405],true)) return response()->json(['code'=>'NOT_FOUND','message'=>'Không tìm thấy API.'],404);
            if ($error instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface && $error->getStatusCode()<500) return null;
            return response()->json(['code'=>'INTERNAL_ERROR','message'=>'Hệ thống gặp lỗi xử lý.'],500);
        });
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
