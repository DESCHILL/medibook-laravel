# Kết quả kiểm thử xác thực

Ngày 24/12/2026; PHP 8.5.11, PHPUnit theo `composer.lock`; worktree có code chưa commit tại thời điểm chạy.

- `php vendor/bin/phpunit --fail-on-empty-test-suite --log-junit reports/test-results/auth_local/phpunit.xml`: 11 ca đạt, 0 lỗi, 81 assertion. Bao gồm 6 ca service và 5 ca HTTP dùng repository giả.
- `php artisan route:list --path=api`: hiển thị 4 route đăng ký, đăng nhập, xem phiên và đăng xuất.
- `composer validate --no-check-publish`: hợp lệ.
- Sau bổ sung phân quyền và giao diện: `php vendor/bin/phpunit --fail-on-empty-test-suite --log-junit reports/test-results/release_01_local/phpunit.xml` đạt 15/15 ca, 137 assertion, dùng repository giả; `npm ci` và `npm run build` trong `frontend` đạt.

XML và log gốc được lưu cục bộ trong `reports/test-results/`; không đưa dữ liệu môi trường cục bộ lên Git. Chưa chạy kiểm thử SQL Server đồng thời, kiểm thử giao diện thực tế, CI trên GitHub hoặc CD cho worktree này. Các mục điều hướng khác ở giao diện chỉ hiển thị, chưa có chức năng ở đợt này.
