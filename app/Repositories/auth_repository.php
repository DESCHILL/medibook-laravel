<?php

namespace App\Repositories;

use Illuminate\Support\Facades\DB;

final class auth_repository
{
    public function create_patient(array $input): array
    {
        return DB::transaction(function () use ($input): array {
            $id = DB::table('dbo.TaiKhoan')->insertGetId([
                'email' => $input['email'], 'ho_ten' => $input['ho_ten'],
                'mat_khau_hash' => $input['mat_khau_hash'], 'vai_tro' => 'BENH_NHAN',
            ], 'tai_khoan_id');
            DB::table('dbo.BenhNhan')->insert(['tai_khoan_id' => $id]);
            return (array) DB::table('dbo.TaiKhoan')->select('tai_khoan_id', 'email', 'ho_ten', 'vai_tro')->where('tai_khoan_id', $id)->first();
        });
    }

    public function find_by_email(string $email): ?array
    {
        $account = DB::table('dbo.TaiKhoan')->select('tai_khoan_id', 'email', 'ho_ten', 'vai_tro', 'mat_khau_hash', 'hoat_dong', 'email_xac_minh_luc')->where('email', $email)->first();
        return $account ? (array) $account : null;
    }

    public function create_session(string $session_id, string $account_id): void
    {
        DB::transaction(function () use ($session_id, $account_id): void {
            DB::delete('DELETE dbo.PhienDangNhap WHERE tai_khoan_id=? AND het_han_luc<=SYSUTCDATETIME()', [$account_id]);
            DB::insert('INSERT dbo.PhienDangNhap(phien_id,tai_khoan_id,het_han_luc) VALUES(?,?,DATEADD(SECOND,3600,SYSUTCDATETIME()))', [$session_id, $account_id]);
        });
    }

    public function find_session(string $session_id, string $account_id): ?array
    {
        $account = DB::selectOne('SELECT a.tai_khoan_id,a.email,a.ho_ten,a.vai_tro,a.hoat_dong,a.email_xac_minh_luc FROM dbo.PhienDangNhap s INNER JOIN dbo.TaiKhoan a ON a.tai_khoan_id=s.tai_khoan_id WHERE s.phien_id=? AND s.tai_khoan_id=? AND s.het_han_luc>SYSUTCDATETIME()', [$session_id, $account_id]);
        return $account ? (array) $account : null;
    }

    public function delete_session(string $session_id): void
    {
        DB::delete('DELETE dbo.PhienDangNhap WHERE phien_id=?', [$session_id]);
    }
}
