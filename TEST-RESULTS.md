# Kết quả kiểm thử xác thực

Ngày 24/12/2026; PHP 8.5.11, PHPUnit theo `composer.lock`; worktree có code chưa commit tại thời điểm chạy.

- `php vendor/bin/phpunit --fail-on-empty-test-suite --log-junit reports/test-results/auth_local/phpunit.xml`: 11 ca đạt, 0 lỗi, 81 assertion. Bao gồm 6 ca service và 5 ca HTTP dùng repository giả.
- `php artisan route:list --path=api`: hiển thị 4 route đăng ký, đăng nhập, xem phiên và đăng xuất.
- `composer validate --no-check-publish`: hợp lệ.
- Sau bổ sung phân quyền và giao diện: `php vendor/bin/phpunit --fail-on-empty-test-suite --log-junit reports/test-results/release_01_local/phpunit.xml` đạt 15/15 ca, 137 assertion, dùng repository giả; `npm ci` và `npm run build` trong `frontend` đạt.
- Sau bổ sung bảo vệ: `php vendor/bin/phpunit --fail-on-empty-test-suite --log-junit reports/test-results/hardening_local/phpunit.xml` đạt 23/23 ca, 172 assertion; `composer validate --no-check-publish` và `npm run build` đạt. Kiểm tra HTTP cục bộ với cấu hình production thử: origin HTTP và cookie không bảo mật bị từ chối; origin HTTPS và cookie bảo mật khởi tạo được, API không tồn tại trả JSON 404. Các giá trị cấu hình đều là dữ liệu thử.

XML và log gốc được lưu cục bộ trong `reports/test-results/`; không đưa dữ liệu môi trường cục bộ lên Git. Chưa chạy kiểm thử SQL Server đồng thời, kiểm thử giao diện thực tế, CI trên GitHub hoặc CD cho worktree này. Các mục điều hướng khác ở giao diện chỉ hiển thị, chưa có chức năng ở đợt này.
# Kiểm thử SQL bổ sung

Schema `database/schema/01_create_auth.sql` đã áp dụng vào một CSDL SQL Server mới, riêng cho kiểm thử. Ngày 24/12/2026, `tests/integration/auth_sql_test.php` đạt 5/5 bước: schema, đăng ký, email trùng, đăng nhập/đổi vai trò và thu hồi phiên. Dữ liệu là giả; chưa kiểm tra cạnh tranh đồng thời hoặc CI trên GitHub.

