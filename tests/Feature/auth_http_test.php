<?php

use App\Services\auth_service;
use Tests\TestCase;

final class auth_http_test extends TestCase
{
    private object $repository;

    protected function setUp(): void
    {
        parent::setUp();
        config(['medibook.app_origin' => 'http://127.0.0.1:5173', 'medibook.cookie_secure' => false]);
        $this->repository = new class {
            public array $accounts = [];
            public array $sessions = [];

            public function create_patient(array $input): array
            {
                return $this->accounts[$input['email']] = $input + ['tai_khoan_id' => '1', 'vai_tro' => 'BENH_NHAN', 'hoat_dong' => true];
            }
            public function find_by_email(string $email): ?array { return $this->accounts[$email] ?? null; }
            public function create_session(string $id, string $account_id): void { $this->sessions[$id] = $account_id; }
            public function find_session(string $id, string $account_id): ?array
            {
                if (($this->sessions[$id] ?? null) !== $account_id) return null;
                foreach ($this->accounts as $account) if ($account['tai_khoan_id'] === $account_id) return $account;
                return null;
            }
            public function delete_session(string $id): void { unset($this->sessions[$id]); }
        };
        $this->app->instance(auth_service::class, new auth_service($this->repository, 'test_only_secret_with_more_than_32_bytes'));
    }

    public function test_cross_site_origin_and_non_json_are_rejected(): void
    {
        $this->withHeader('Origin', 'https://other.example')->postJson('/api/auth/login', [])
            ->assertStatus(403)->assertJsonPath('code', 'ORIGIN_NOT_ALLOWED');
        $this->flushHeaders();
        $this->withHeader('Sec-Fetch-Site', 'cross-site')->postJson('/api/auth/register', [])
            ->assertStatus(403)->assertJsonPath('code', 'ORIGIN_NOT_ALLOWED');
        $this->flushHeaders();
        $this->post('/api/auth/logout', [])->assertStatus(415)->assertJsonPath('code', 'JSON_REQUIRED');
    }

    public function test_cookie_login_me_live_role_and_logout_revoke_token(): void
    {
        $patient = ['ho_ten' => 'Nguyễn An', 'email' => 'an@example.test', 'mat_khau' => 'MatKhau123!'];
        $this->postJson('/api/auth/register', $patient)->assertStatus(201)->assertJsonPath('account.vai_tro', 'BENH_NHAN');
        $response = $this->postJson('/api/auth/login', ['email' => $patient['email'], 'mat_khau' => $patient['mat_khau']]);
        $response->assertOk()->assertJsonPath('expires_in', 3600)->assertDontSee('mat_khau_hash');
        $cookies = $response->headers->getCookies();
        $cookie = collect($cookies)->first(fn ($item) => $item->getName() === 'medibook_session');
        self::assertNotNull($cookie);
        self::assertTrue($cookie->isHttpOnly());
        self::assertSame('strict', strtolower($cookie->getSameSite()));
        self::assertSame('/api', $cookie->getPath());
        $token = $cookie->getValue();
        $this->withCredentials()->withUnencryptedCookie('medibook_session', $token)->getJson('/api/auth/me')->assertOk()->assertJsonPath('account.vai_tro', 'BENH_NHAN');
        $this->repository->accounts['an@example.test']['vai_tro'] = 'BAC_SI';
        $this->getJson('/api/auth/me')->assertOk()->assertJsonPath('account.vai_tro', 'BAC_SI');
        $this->postJson('/api/auth/logout', [])->assertNoContent();
        $this->flushHeaders();
        $this->withHeader('Authorization', 'Bearer '.$token)->getJson('/api/auth/me')
            ->assertStatus(401)->assertJsonPath('code', 'UNAUTHENTICATED');
    }

    public function test_login_and_register_share_twenty_attempt_limit(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $path = $i % 2 ? '/api/auth/register' : '/api/auth/login';
            $this->postJson($path, [])->assertStatus(400);
        }
        $this->postJson('/api/auth/login', [])->assertStatus(429)->assertJsonPath('code', 'TOO_MANY_REQUESTS');
    }

    public function test_login_replaces_existing_session(): void
    {
        $patient = ['ho_ten' => 'Nguyễn An', 'email' => 'an@example.test', 'mat_khau' => 'MatKhau123!'];
        $credentials = ['email' => $patient['email'], 'mat_khau' => $patient['mat_khau']];
        $this->postJson('/api/auth/register', $patient)->assertStatus(201);
        $first = $this->postJson('/api/auth/login', $credentials)->assertOk();
        $old_token = collect($first->headers->getCookies())->first(fn ($item) => $item->getName() === 'medibook_session')->getValue();
        $second = $this->withCredentials()->withUnencryptedCookie('medibook_session', $old_token)
            ->postJson('/api/auth/login', $credentials)->assertOk();
        $new_token = collect($second->headers->getCookies())->first(fn ($item) => $item->getName() === 'medibook_session')->getValue();
        self::assertNotSame($old_token, $new_token);
        self::assertCount(1, $this->repository->sessions);
        $this->withHeader('Authorization', 'Bearer '.$old_token)->getJson('/api/auth/me')->assertStatus(401);
        $this->withHeader('Authorization', 'Bearer '.$new_token)->getJson('/api/auth/me')->assertOk();
    }

    public function test_malformed_json_is_rejected(): void
    {
        $this->call('POST', '/api/auth/login', [], [], [], ['CONTENT_TYPE' => 'application/json'], '{')
            ->assertStatus(400)->assertJsonPath('code', 'INVALID_JSON');
    }
}
