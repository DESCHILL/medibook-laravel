# MediBook Laravel — xác thực

Đây là phạm vi xác thực và phân quyền của MediBook: đăng ký bệnh nhân, đăng nhập, xem phiên và đăng xuất, cùng ma trận quyền ba vai trò. Giao diện React của đợt này chỉ hỗ trợ các thao tác tài khoản. Các nghiệp vụ tra cứu, lịch hẹn, bác sĩ và quản trị chưa có trong nhánh này.

PHP 8.5, Composer, Microsoft ODBC Driver và extension PHP `pdo_sqlsrv` là cần thiết để kết nối SQL Server. Cần cơ sở dữ liệu MediBook đã được chuẩn bị và cấu hình riêng; nhánh này chưa cung cấp script tạo cơ sở dữ liệu. Không sử dụng dữ liệu bệnh nhân thật cho kiểm thử.

Chạy `composer install`, sao chép `.env.example` thành `.env`, thiết lập kết nối SQL Server và đặt `JWT_SECRET` ngẫu nhiên tối thiểu 32 byte. Sau đó chạy `php artisan key:generate` và `php artisan serve`. Tại thư mục `frontend`, chạy `npm ci` rồi `npm run dev` và mở `http://127.0.0.1:5173`. Không đưa `.env` hoặc bí mật vào Git. Không chạy migration lên cơ sở dữ liệu đang sử dụng.

Khi `APP_ENV=production`, `MEDIBOOK_APP_ORIGIN` phải dùng HTTPS và `MEDIBOOK_COOKIE_SECURE=true`; cấu hình không hợp lệ bị từ chối. Cấu hình proxy và TLS tại môi trường triển khai cần được kiểm tra riêng.

Chạy `php vendor/bin/phpunit --fail-on-empty-test-suite` để kiểm thử PHP và `npm run build` trong `frontend` để kiểm tra build. Test PHP hiện sử dụng repository giả, không chứng minh truy vấn hoặc tính đồng thời trên SQL Server. Xem [kế hoạch kiểm thử](TEST-PLAN.md) và [kết quả cục bộ](TEST-RESULTS.md). Chưa có kết quả CI từ GitHub.
