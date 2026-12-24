<?php
declare(strict_types=1);

use App\Repositories\auth_repository;
use App\Services\auth_error;
use App\Services\auth_service;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

$database=getenv('MEDIBOOK_TEST_DATABASE');
$server=getenv('MEDIBOOK_TEST_SERVER');
if (!is_string($database) || !preg_match('/\AMediBook_Laravel_Test_[a-f0-9]{12}\z/',$database) || !$server) throw new RuntimeException('Cần server và tên CSDL thử hợp lệ.');
require __DIR__.'/../../vendor/autoload.php';
$app=require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
config(['database.default'=>'sqlsrv','database.connections.sqlsrv'=>[
    'driver'=>'sqlsrv','host'=>$server,'port'=>null,'database'=>$database,'username'=>null,'password'=>null,
    'charset'=>'utf8','prefix'=>'','prefix_indexes'=>true,'encrypt'=>'yes','trust_server_certificate'=>'yes',
]]);
DB::purge('sqlsrv');
function guard_test_database(): void {
    if ((DB::selectOne('SELECT DB_NAME() AS name')->name ?? null)!==getenv('MEDIBOOK_TEST_DATABASE')) throw new RuntimeException('Sai CSDL thử.');
}
function expect_test(bool $condition): void { if (!$condition) throw new RuntimeException('Kết quả không đúng.'); }
function run_case(string $name, callable $action): bool {
    try { guard_test_database(); $action(); echo "PASS {$name}\n"; return true; }
    catch (Throwable $e) { echo 'FAIL '.$name.' '.get_class($e).' code='.$e->getCode()."\n"; return false; }
}
$service=new auth_service(new auth_repository,'test_only_secret_with_more_than_32_bytes');
$email='auth_'.bin2hex(random_bytes(8)).'@example.test';
$password='FakePassword_123!'; $state=[]; $results=[];
$results[]=run_case('schema',function (): void {
    $row=DB::selectOne("SELECT (SELECT COUNT(*) FROM sys.tables WHERE is_ms_shipped=0) AS total, COL_LENGTH('dbo.TaiKhoan','email_xac_minh_luc') AS verified");
    expect_test((int)$row->total===3 && $row->verified!==null);
});
if (!$results[0]) exit(1);
$results[]=run_case('register',function () use ($service,$email,$password,&$state): void {
    $state['account']=$service->register(['ho_ten'=>'Bệnh nhân thử','email'=>$email,'mat_khau'=>$password]);
    $row=DB::selectOne('SELECT a.vai_tro,a.mat_khau_hash,b.benh_nhan_id FROM dbo.TaiKhoan a JOIN dbo.BenhNhan b ON b.tai_khoan_id=a.tai_khoan_id WHERE a.email=?',[$email]);
    expect_test($row && $row->vai_tro==='BENH_NHAN' && password_verify($password,$row->mat_khau_hash));
});
$results[]=run_case('duplicate_email',function () use ($service,$email,$password): void {
    try { $service->register(['ho_ten'=>'Bệnh nhân thử','email'=>$email,'mat_khau'=>$password]); }
    catch (auth_error $e) { expect_test($e->status===409 && $e->error_code==='EMAIL_EXISTS'); return; }
    throw new RuntimeException('Email trùng không bị từ chối.');
});
$results[]=run_case('login_and_role',function () use ($service,$email,$password,&$state): void {
    $state['session']=$service->login(['email'=>$email,'mat_khau'=>$password]);
    $auth=$service->authenticate($state['session']['token']); expect_test($auth['account']['vai_tro']==='BENH_NHAN');
    $state['session_id']=$auth['session_id'];
});
$results[]=run_case('logout_revokes_session',function () use ($service,&$state): void {
    if (!isset($state['session_id'])) throw new RuntimeException('Chưa tạo phiên.');
    $service->logout($state['session_id']);
    try { $service->authenticate($state['session']['token']); }
    catch (auth_error $e) { expect_test($e->status===401); return; }
    throw new RuntimeException('Phiên vẫn hoạt động.');
});
echo 'PASSED='.count(array_filter($results)).'/'.count($results)."\n";
exit(in_array(false,$results,true)?1:0);
