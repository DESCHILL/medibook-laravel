# Kết quả kiểm thử xác thực

Ngày 24/12/2026; PHP 8.5.11, PHPUnit theo `composer.lock`; worktree có code chưa commit tại thời điểm chạy.

- `php vendor/bin/phpunit --fail-on-empty-test-suite --log-junit reports/test-results/auth_local/phpunit.xml`: 11 ca đạt, 0 lỗi, 81 assertion. Bao gồm 6 ca service và 5 ca HTTP dùng repository giả.
- `php artisan route:list --path=api`: hiển thị 4 route đăng ký, đăng nhập, xem phiên và đăng xuất.
- `composer validate --no-check-publish`: hợp lệ.

XML và log gốc được lưu cục bộ trong `reports/test-results/auth_local/`; không đưa đường dẫn và dữ liệu môi trường cục bộ lên Git. Chưa chạy kiểm thử SQL Server đồng thời, CI trên GitHub hoặc CD cho worktree này. Đây là tiến độ xác thực, chưa phải toàn bộ đợt 1.
