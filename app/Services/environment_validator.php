<?php

namespace App\Services;

use RuntimeException;

final class environment_validator
{
    public static function validate(string $secret, string $origin, bool $cookie_secure, string $environment): void
    {
        if (strlen($secret)<32) throw new RuntimeException('JWT_SECRET cần ít nhất 32 byte.');
        $parts=parse_url($origin);
        if (!$parts || !in_array($parts['scheme'] ?? '', ['http','https'],true) || empty($parts['host']) || isset($parts['path'],$parts['query']) || isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment'])) throw new RuntimeException('MEDIBOOK_APP_ORIGIN phải là origin hợp lệ.');
        $expected=$parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');
        if ($expected!==$origin) throw new RuntimeException('MEDIBOOK_APP_ORIGIN phải là origin hợp lệ.');
        if ($environment==='production' && (!$cookie_secure || $parts['scheme']!=='https')) throw new RuntimeException('Production yêu cầu HTTPS và cookie bảo mật.');
    }
}
