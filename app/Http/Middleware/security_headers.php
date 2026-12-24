<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class security_headers
{
    public function handle(Request $request, Closure $next): Response
    {
        $response=$next($request);
        if (!$request->is('api/*') && !$request->is('uploads/*')) return $response;
        foreach ([
            'Content-Security-Policy' => "default-src 'self';base-uri 'self';font-src 'self' https: data:;form-action 'self';frame-ancestors 'self';img-src 'self' data:;object-src 'none';script-src 'self';script-src-attr 'none';style-src 'self' https: 'unsafe-inline';upgrade-insecure-requests",
            'Cross-Origin-Opener-Policy'=>'same-origin', 'Cross-Origin-Resource-Policy'=>'same-origin',
            'Origin-Agent-Cluster'=>'?1', 'Referrer-Policy'=>'no-referrer',
            'Strict-Transport-Security'=>'max-age=31536000; includeSubDomains',
            'X-Content-Type-Options'=>'nosniff', 'X-DNS-Prefetch-Control'=>'off',
            'X-Download-Options'=>'noopen', 'X-Frame-Options'=>'SAMEORIGIN',
            'X-Permitted-Cross-Domain-Policies'=>'none', 'X-XSS-Protection'=>'0',
        ] as $name=>$value) $response->headers->set($name,$value);
        $response->headers->remove('X-Powered-By');
        return $response;
    }
}
