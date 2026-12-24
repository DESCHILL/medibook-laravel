<?php

use App\Http\Middleware\authenticate_request;
use App\Http\Middleware\require_permissions;
use App\Http\Middleware\require_roles;
use App\Services\auth_service;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

final class rbac_test extends TestCase
{
    private object $repository;
    private string $secret = 'mot_chuoi_khoa_test_dai_hon_32_ky_tu';

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = new class {
            public string $role = 'BENH_NHAN';
            public bool $active = true;
            public bool $session_valid = true;

            public function find_session(string $id, string $account_id): ?array
            {
                if (! $this->session_valid || $id !== '11111111-1111-1111-1111-111111111111' || $account_id !== '1') return null;
                return ['tai_khoan_id' => '1', 'email' => 'a@example.test', 'ho_ten' => 'Tên thử', 'vai_tro' => $this->role, 'hoat_dong' => $this->active];
            }
        };
        $this->app->instance(auth_service::class, new auth_service($this->repository, $this->secret));
        foreach (['admin:manage', 'schedule:manage', 'upload:create', 'doctor:workspace', 'result:write', 'appointment:manage_own', 'profile:manage_own', 'result:read_own'] as $index => $permission) {
            Route::get('/test-permission/'.$index, fn () => response()->json(['allowed' => true]))
                ->middleware([authenticate_request::class, require_permissions::class.':'.$permission]);
        }
        Route::get('/test-empty-permissions', fn () => response()->json(['allowed' => true]))
            ->middleware([authenticate_request::class, require_permissions::class]);
        Route::get('/test-role', fn () => response()->json(['allowed' => true]))
            ->middleware([authenticate_request::class, require_roles::class.':ADMIN']);
        Route::get('/test-unknown-role', fn () => response()->json(['allowed' => true]))
            ->middleware([authenticate_request::class, require_roles::class.':UNKNOWN']);
        Route::get('/test-guard-alone', fn () => response()->json(['allowed' => true]))
            ->middleware(require_permissions::class.':admin:manage');
        Route::get('/test-all-permissions', fn () => response()->json(['allowed' => true]))
            ->middleware([authenticate_request::class, require_permissions::class.':admin:manage,schedule:manage']);
    }

    private function token(): string
    {
        return JWT::encode(['iss' => 'medibook', 'aud' => 'medibook_web', 'sub' => '1', 'jti' => '11111111-1111-1111-1111-111111111111', 'exp' => time() + 3600], $this->secret, 'HS256');
    }

    public function test_permission_matrix_isolated_by_role(): void
    {
        $owners = ['admin:manage' => 'ADMIN', 'schedule:manage' => 'ADMIN', 'upload:create' => 'ADMIN', 'doctor:workspace' => 'BAC_SI', 'result:write' => 'BAC_SI', 'appointment:manage_own' => 'BENH_NHAN', 'profile:manage_own' => 'BENH_NHAN', 'result:read_own' => 'BENH_NHAN'];
        $index = 0;
        foreach ($owners as $permission => $owner) {
            foreach (['ADMIN', 'BAC_SI', 'BENH_NHAN', 'UNKNOWN', '__proto__'] as $role) {
                $this->repository->role = $role;
                $this->withHeader('Authorization', 'Bearer '.$this->token())
                    ->getJson('/test-permission/'.$index)->assertStatus($role === $owner ? 200 : 403);
            }
            $index++;
        }
    }

    public function test_unauthenticated_invalid_token_and_forbidden_role(): void
    {
        $this->getJson('/test-role')->assertStatus(401)->assertJsonPath('code', 'UNAUTHENTICATED');
        $this->withHeader('Authorization', 'Bearer invalid')->getJson('/test-role')->assertStatus(401);
        $this->repository->role = 'BAC_SI';
        $this->withHeader('Authorization', 'Bearer '.$this->token())->getJson('/test-role')->assertStatus(403)->assertJsonPath('code', 'FORBIDDEN');
        $this->repository->role = 'ADMIN';
        $this->withHeader('Authorization', 'Bearer '.$this->token())->getJson('/test-role')->assertOk();
    }

    public function test_empty_permissions_and_unknown_roles_are_denied(): void
    {
        $this->repository->role = 'ADMIN';
        $this->withHeader('Authorization', 'Bearer '.$this->token())->getJson('/test-empty-permissions')->assertStatus(403);
        $this->repository->role = 'UNKNOWN';
        $this->withHeader('Authorization', 'Bearer '.$this->token())->getJson('/test-role')->assertStatus(403);
        $this->withHeader('Authorization', 'Bearer '.$this->token())->getJson('/test-unknown-role')->assertStatus(403);
        $this->getJson('/test-guard-alone')->assertStatus(401);
        $this->repository->role = 'ADMIN';
        $this->withHeader('Authorization', 'Bearer '.$this->token())->getJson('/test-all-permissions')->assertOk();
        $this->repository->role = 'BAC_SI';
        $this->withHeader('Authorization', 'Bearer '.$this->token())->getJson('/test-all-permissions')->assertStatus(403);
    }

    public function test_session_account_status_and_role_are_rechecked_on_each_request(): void
    {
        $token = $this->token();
        $this->repository->role = 'ADMIN';
        $this->withHeader('Authorization', 'Bearer '.$token)->getJson('/test-role')->assertOk();
        $this->repository->role = 'BAC_SI';
        $this->withHeader('Authorization', 'Bearer '.$token)->getJson('/test-role')->assertStatus(403);
        $this->repository->active = false;
        $this->withHeader('Authorization', 'Bearer '.$token)->getJson('/test-role')->assertStatus(401);
        $this->repository->active = true;
        $this->repository->session_valid = false;
        $this->withHeader('Authorization', 'Bearer '.$token)->getJson('/test-role')->assertStatus(401);
    }
}
