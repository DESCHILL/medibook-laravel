<?php

namespace App\Services;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

final class auth_error extends RuntimeException
{
    public function __construct(public int $status, public string $error_code, string $message, public ?array $fields = null)
    {
        parent::__construct($message);
    }
}

final class auth_service
{
    private const INVALID_CREDENTIALS = 'Email hoặc mật khẩu không đúng, hoặc tài khoản không được phép truy cập.';
    private const INVALID_SESSION = 'Phiên đăng nhập không hợp lệ hoặc đã hết hạn. Vui lòng đăng nhập lại.';

    public function __construct(private object $repository, private string $jwt_secret)
    {
        if (strlen($jwt_secret) < 32) {
            throw new RuntimeException('JWT_SECRET cần ít nhất 32 byte.');
        }
    }

    private function validate_credentials(mixed $body, bool $registration = false): array
    {
        $allowed = $registration ? ['ho_ten', 'email', 'mat_khau'] : ['email', 'mat_khau'];
        if (!is_array($body) || ($body !== [] && array_is_list($body)) || array_diff(array_keys($body), $allowed)) {
            throw new auth_error(400, 'INVALID_INPUT', 'Dữ liệu gửi lên không hợp lệ.');
        }
        $email = isset($body['email']) && is_string($body['email']) ? mb_strtolower(trim($body['email'])) : '';
        $ho_ten = isset($body['ho_ten']) && is_string($body['ho_ten']) ? trim($body['ho_ten']) : '';
        $mat_khau = isset($body['mat_khau']) && is_string($body['mat_khau']) ? $body['mat_khau'] : '';
        $fields = [];
        if (mb_strlen($email) > 254 || !preg_match('/\A[^\s@]+@[^\s@]+\.[^\s@]+\z/u', $email)) {
            $fields['email'] = 'Vui lòng nhập email hợp lệ.';
        }
        if (strlen(mb_convert_encoding($mat_khau, 'UTF-16LE', 'UTF-8')) / 2 < 8 || strlen($mat_khau) > 72 || str_contains($mat_khau, "\0")) {
            $fields['mat_khau'] = 'Mật khẩu cần ít nhất 8 ký tự và không quá 72 byte UTF-8.';
        }
        $ho_ten_length = strlen(mb_convert_encoding($ho_ten, 'UTF-16LE', 'UTF-8')) / 2;
        if ($registration && ($ho_ten_length < 2 || $ho_ten_length > 150 || preg_match('/[\x00-\x1f]/', $ho_ten))) {
            $fields['ho_ten'] = 'Họ và tên cần từ 2 đến 150 ký tự.';
        }
        if ($fields) throw new auth_error(400, 'INVALID_INPUT', 'Vui lòng kiểm tra thông tin đã nhập.', $fields);
        return compact('email', 'ho_ten', 'mat_khau');
    }

    private function public_account(array $account): array
    {
        return ['tai_khoan_id' => (string) $account['tai_khoan_id'], 'email' => $account['email'], 'ho_ten' => $account['ho_ten'], 'vai_tro' => $account['vai_tro']];
    }

    public function register(mixed $body): array
    {
        $input = $this->validate_credentials($body, true);
        $hash = password_hash($input['mat_khau'], PASSWORD_BCRYPT, ['cost' => 12]);
        try {
            return $this->public_account($this->repository->create_patient(['email' => $input['email'], 'ho_ten' => $input['ho_ten'], 'mat_khau_hash' => $hash]));
        } catch (QueryException $error) {
            if (in_array((int) ($error->errorInfo[1] ?? 0), [2601, 2627], true)) {
                throw new auth_error(409, 'EMAIL_EXISTS', 'Email này đã được đăng ký.', ['email' => 'Email này đã được đăng ký.']);
            }
            throw $error;
        }
    }

    public function login(mixed $body): array
    {
        $input = $this->validate_credentials($body);
        $account = $this->repository->find_by_email($input['email']);
        // Một hash cố định hợp lệ cùng chi phí giúp đường đi tài khoản không tồn tại tương tự.
        $dummy = '$2y$12$LQv3c1yqBWVHxkd0LHAkCOYbW.FwSnHeO4v7DEU8mnMS8iC.R2i8q';
        $matches = password_verify($input['mat_khau'], $account['mat_khau_hash'] ?? $dummy);
        if (!$account || !$matches || !$account['hoat_dong']) throw new auth_error(401, 'INVALID_CREDENTIALS', self::INVALID_CREDENTIALS);
        $session_id = (string) Str::uuid();
        $now = time();
        $token = JWT::encode(['iss' => 'medibook', 'aud' => 'medibook_web', 'sub' => (string) $account['tai_khoan_id'], 'jti' => $session_id, 'iat' => $now, 'exp' => $now + 3600], $this->jwt_secret, 'HS256');
        $this->repository->create_session($session_id, (string) $account['tai_khoan_id']);
        return ['token' => $token, 'account' => $this->public_account($account)];
    }

    public function authenticate(string $token): array
    {
        try {
            $payload = (array) JWT::decode($token, new Key($this->jwt_secret, 'HS256'));
            if (($payload['iss'] ?? null) !== 'medibook' || ($payload['aud'] ?? null) !== 'medibook_web'
                || !is_string($payload['sub'] ?? null) || !preg_match('/\A\d+\z/', $payload['sub'])
                || !is_string($payload['jti'] ?? null) || !preg_match('/\A[0-9a-f-]{36}\z/', $payload['jti'])
                || !is_int($payload['exp'] ?? null)) throw new RuntimeException('Invalid claims.');
        } catch (Throwable) {
            throw new auth_error(401, 'UNAUTHENTICATED', self::INVALID_SESSION);
        }
        $account = $this->repository->find_session($payload['jti'], $payload['sub']);
        if (!$account || !$account['hoat_dong']) throw new auth_error(401, 'UNAUTHENTICATED', 'Phiên đăng nhập đã kết thúc. Vui lòng đăng nhập lại.');
        return ['account' => $this->public_account($account), 'session_id' => $payload['jti']];
    }

    public function logout(string $session_id): void
    {
        $this->repository->delete_session($session_id);
    }
}
