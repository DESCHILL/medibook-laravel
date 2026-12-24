<?php

use App\Services\auth_service;
use PHPUnit\Framework\TestCase;

/** Đối chiếu hành vi xác thực từ backend/tests/auth_test.js của MediBook. */
final class auth_test extends TestCase
{
    private object $repository;
    private auth_service $service;

    protected function setUp(): void
    {
        $this->repository = new class {
            public array $accounts = [];
            public array $sessions = [];

            public function create_patient(array $input): array
            {
                $account = $input + [
                    'tai_khoan_id' => '1',
                    'vai_tro' => 'BENH_NHAN',
                    'hoat_dong' => true,
                ];
                $this->accounts[$input['email']] = $account;
                return $account;
            }

            public function find_by_email(string $email): ?array
            {
                return $this->accounts[$email] ?? null;
            }

            public function create_session(string $id, string $account_id): void
            {
                $this->sessions[$id] = $account_id;
            }

            public function find_session(string $id, string $account_id): ?array
            {
                if (($this->sessions[$id] ?? null) !== $account_id) return null;
                foreach ($this->accounts as $account) {
                    if ($account['tai_khoan_id'] === $account_id) return $account;
                }
                return null;
            }

            public function delete_session(string $id): void
            {
                unset($this->sessions[$id]);
            }
        };
        $this->service = new auth_service($this->repository, 'test_only_secret_with_more_than_32_bytes');
    }

    public function test_registration_normalizes_email_and_never_exposes_password(): void
    {
        $account = $this->service->register([
            'ho_ten' => ' Nguyễn An ', 'email' => ' AN@EXAMPLE.TEST ', 'mat_khau' => 'MatKhau123!',
        ]);
        self::assertSame('an@example.test', $account['email']);
        self::assertSame('Nguyễn An', $account['ho_ten']);
        self::assertSame('BENH_NHAN', $account['vai_tro']);
        self::assertArrayNotHasKey('mat_khau_hash', $account);
        self::assertTrue(password_verify('MatKhau123!', $this->repository->accounts['an@example.test']['mat_khau_hash']));
    }

    public function test_registration_rejects_role_and_password_over_bcrypt_byte_limit(): void
    {
        foreach ([
            ['ho_ten' => 'Nguyễn An', 'email' => 'an@example.test', 'mat_khau' => 'MatKhau123!', 'vai_tro' => 'ADMIN'],
            ['ho_ten' => 'Nguyễn An', 'email' => 'an@example.test', 'mat_khau' => str_repeat('ắ', 25)],
            ['ho_ten' => 'Nguyễn An', 'email' => 'invalid', 'mat_khau' => 'MatKhau123!'],
        ] as $invalid) {
            try {
                $this->service->register($invalid);
                self::fail('Dữ liệu không hợp lệ phải bị từ chối.');
            } catch (\App\Services\auth_error $error) {
                self::assertSame(400, $error->status);
                self::assertSame('INVALID_INPUT', $error->error_code);
            }
        }
        self::assertSame([], $this->repository->accounts);
    }

    public function test_logout_revokes_token_and_disabling_account_takes_effect_immediately(): void
    {
        $this->service->register(['ho_ten' => 'Nguyễn An', 'email' => 'an@example.test', 'mat_khau' => 'MatKhau123!']);
        $login = $this->service->login(['email' => 'an@example.test', 'mat_khau' => 'MatKhau123!']);
        $session = $this->service->authenticate($login['token']);
        self::assertSame('BENH_NHAN', $session['account']['vai_tro']);
        $this->repository->accounts['an@example.test']['vai_tro'] = 'BAC_SI';
        self::assertSame('BAC_SI', $this->service->authenticate($login['token'])['account']['vai_tro']);
        $this->repository->accounts['an@example.test']['hoat_dong'] = false;
        try {
            $this->service->authenticate($login['token']);
            self::fail('Tài khoản bị khóa phải mất quyền truy cập ngay.');
        } catch (\App\Services\auth_error $error) {
            self::assertSame(401, $error->status);
        }
        $this->repository->accounts['an@example.test']['hoat_dong'] = true;
        $this->service->logout($session['session_id']);
        $this->expectException(\App\Services\auth_error::class);
        $this->service->authenticate($login['token']);
    }

    public function test_invalid_token_is_rejected(): void
    {
        $this->expectException(\App\Services\auth_error::class);
        $this->service->authenticate('broken.token.value');
    }

    public function test_expired_wrong_audience_wrong_algorithm_and_wrong_signature_are_rejected(): void
    {
        $secret = 'test_only_secret_with_more_than_32_bytes';
        $claims = ['sub' => '1', 'jti' => 'aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa', 'iss' => 'medibook', 'aud' => 'medibook_web', 'exp' => time() + 3600];
        $tokens = [
            \Firebase\JWT\JWT::encode(array_replace($claims, ['exp' => time() - 10]), $secret, 'HS256'),
            \Firebase\JWT\JWT::encode(array_replace($claims, ['aud' => 'other']), $secret, 'HS256'),
            \Firebase\JWT\JWT::encode($claims, str_repeat('x', 48), 'HS384'),
            \Firebase\JWT\JWT::encode($claims, 'other_secret_with_more_than_32_bytes', 'HS256'),
        ];
        foreach ($tokens as $token) {
            try {
                $this->service->authenticate($token);
                self::fail('Token không hợp lệ phải bị từ chối.');
            } catch (\App\Services\auth_error $error) {
                self::assertSame(401, $error->status);
                self::assertSame('UNAUTHENTICATED', $error->error_code);
            }
        }
    }

    public function test_unknown_account_and_wrong_password_have_identical_errors(): void
    {
        $this->service->register(['ho_ten' => 'Nguyễn An', 'email' => 'an@example.test', 'mat_khau' => 'MatKhau123!']);
        $responses = [];
        foreach ([
            ['email' => 'an@example.test', 'mat_khau' => 'WrongPassword!'],
            ['email' => 'nobody@example.test', 'mat_khau' => 'WrongPassword!'],
        ] as $credentials) {
            try {
                $this->service->login($credentials);
                self::fail('Đăng nhập sai phải bị từ chối.');
            } catch (\App\Services\auth_error $error) {
                $responses[] = [$error->status, $error->error_code, $error->getMessage()];
            }
        }
        self::assertSame($responses[0], $responses[1]);
        self::assertSame(401, $responses[0][0]);
    }
}
