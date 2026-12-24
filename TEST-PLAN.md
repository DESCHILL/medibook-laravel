# Kiểm thử xác thực

- Nguồn đối chiếu: mã xác thực MediBook Express và `backend/tests/auth_test.js`. Danh sách ca: `tests/test-cases/auth_cases.md`.
- Kiểm thử tự động: `php vendor/bin/phpunit --fail-on-empty-test-suite`; các test service và HTTP dùng repository giả.
- Ca chính: đăng ký chuẩn hóa email và băm mật khẩu; chặn cấp quyền và mật khẩu quá 72 byte; từ chối token sai; kiểm tra quyền và trạng thái tài khoản hiện tại; cookie HttpOnly, đăng xuất thu hồi phiên; kiểm tra Origin, JSON và giới hạn đăng nhập; thay phiên khi đăng nhập lại.
- Chưa kiểm thử: tích hợp SQL Server với dữ liệu thử độc lập, đăng ký đồng thời, HTTPS production và các API ngoài xác thực. Không coi kiểm thử giả là kết quả SQL Server.
- Các commit test trước code được ghi trong lịch sử Git. Trạng thái CI và CD chỉ được xác nhận khi có kết quả chạy thực tế.
