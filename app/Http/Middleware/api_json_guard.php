<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class api_json_guard
{
    public function handle(Request $request, Closure $next): Response
    {
        $type=strtolower(trim(explode(';',$request->header('content-type',''))[0]));
        if ($request->is('api/*') && $type==='application/json') {
            if ((int)$request->header('content-length',0)>32768) return response()->json(['code'=>'PAYLOAD_TOO_LARGE','message'=>'Dữ liệu vượt quá giới hạn.'],413);
            $body=$request->getContent();
            if (strlen($body)>32768) return response()->json(['code'=>'PAYLOAD_TOO_LARGE','message'=>'Dữ liệu vượt quá giới hạn.'],413);
            if ($body!=='') {
                $value=json_decode($body);
                if (json_last_error()!==JSON_ERROR_NONE || (!is_array($value) && !$value instanceof \stdClass)) return response()->json(['code'=>'INVALID_JSON','message'=>'Dữ liệu JSON không hợp lệ.'],400);
            }
        }
        return $next($request);
    }
}
