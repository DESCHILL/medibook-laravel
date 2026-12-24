# Ca kiểm thử xác thực Laravel

Nguồn: hợp đồng API và kiểm thử xác thực trong code MediBook gốc. Các mã bên dưới được đặt tạm cho bản chuyển đổi. Các kiểm thử tự động dùng repository giả; kết quả không thay thế SQL Server thật.

| Mã | Vai trò và dữ liệu | Bước | Kết quả mong đợi | Test tự động |
|---|---|---|---|---|
| AUTH-L01 | Khách; email chưa tồn tại, mật khẩu hợp lệ | Đăng ký | Tạo tài khoản bệnh nhân; chuẩn hóa email; không trả hash | `tests/Feature/auth_test.php` |
| AUTH-L02 | Khách; trường vai trò hoặc mật khẩu quá 72 byte | Đăng ký | Từ chối 400, không tự cấp quyền | `tests/Feature/auth_test.php` |
| AUTH-L03 | Bệnh nhân; tài khoản và mật khẩu hợp lệ | Đăng nhập, xem phiên, đăng xuất và dùng lại token | Cookie HttpOnly, phiên hợp lệ rồi bị thu hồi | `tests/Feature/auth_http_test.php` |
| AUTH-L04 | Người dùng có phiên; vai trò thay đổi hoặc tài khoản bị khóa | Kiểm tra lại phiên | Dùng vai trò hiện tại hoặc từ chối tài khoản bị khóa | `tests/Feature/auth_test.php`, `tests/Feature/auth_http_test.php` |
| AUTH-L05 | Khách; yêu cầu sai Origin, sai JSON hoặc vượt giới hạn | Gọi API xác thực | Từ chối tương ứng; không lộ dữ liệu | `tests/Feature/auth_http_test.php` |
| AUTH-L06 | Bệnh nhân có phiên | Đăng nhập lại | Thu hồi phiên cũ, tạo phiên mới | `tests/Feature/auth_http_test.php` |
| AUTH-L07 | Hai yêu cầu đăng ký đồng thời trên SQL Server thử riêng | Gửi cùng email | Một đăng ký thành công, một bị từ chối; không có bản ghi thừa | Chờ test đồng thời SQL Server |

Kết quả chạy cục bộ được ghi trong `TEST-RESULTS.md`; ca AUTH-L07 chưa chạy trong worktree này.
