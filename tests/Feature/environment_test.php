<?php

use App\Services\environment_validator;
use PHPUnit\Framework\TestCase;

final class environment_test extends TestCase
{
    public function test_rejects_missing_secret_and_invalid_origin(): void
    {
        foreach ([['short','http://127.0.0.1:5173',false,'local'], [str_repeat('x',32),'http://example.test/path',false,'local']] as $config) {
            try { environment_validator::validate(...$config); self::fail('Phải từ chối cấu hình không hợp lệ.'); }
            catch (RuntimeException) { self::assertTrue(true); }
        }
    }
    public function test_production_requires_https_and_secure_cookie(): void
    {
        foreach ([['http://example.test',true], ['https://example.test',false]] as [$origin,$secure]) {
            try { environment_validator::validate(str_repeat('x',32),$origin,$secure,'production'); self::fail('Production phải bảo vệ cookie.'); }
            catch (RuntimeException) { self::assertTrue(true); }
        }
        environment_validator::validate(str_repeat('x',32),'https://example.test',true,'production');
        self::assertTrue(true);
    }
}
