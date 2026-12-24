# Phân quyền MediBook

Ma trận quyền nằm trong `config/role_permissions.php`, đối chiếu `backend/src/config/role_permissions.js` của dự án nguồn. Các middleware `authenticate_request`, `require_permissions` và `require_roles` dành cho những route riêng sẽ bổ sung. Đăng ký middleware xác thực trước middleware phân quyền; phiên hiện hành nằm trong thuộc tính request `medibook_auth`.

Ví dụ khai báo route của bệnh nhân: `->middleware([authenticate_request::class, require_permissions::class.':profile:manage_own'])`. Khi yêu cầu nhiều quyền, phân tách bằng dấu phẩy; tài khoản phải có đủ mọi quyền. Thiếu phiên hợp lệ trả 401; sai quyền, quyền rỗng hoặc vai trò chưa khai báo trả 403. Đây là kiểm tra vai trò; từng nghiệp vụ vẫn phải kiểm tra quyền sở hữu dữ liệu.

Các route riêng cho lịch hẹn, hồ sơ, bác sĩ và quản trị chưa được tích hợp trong nhánh này. Test HTTP hiện dùng repository giả; SQL Server và các luồng đó chưa được kiểm chứng tại đây.
