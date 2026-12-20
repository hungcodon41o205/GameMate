# Cài máy chủ mới

Chạy bash deploy/install.sh từ bản clone trên hosting PHP 8.4 với Composer và một cơ sở dữ liệu MariaDB trống. Chỉ đưa thư mục site vào web root sau khi cài đặt thành công. Bật HTTPS và Apache rewrite. Giữ thư mục elgg-data và cấu hình riêng ngoài phạm vi truy cập công khai. Xác minh các plugin GameMate, Friends, Messages và The Wire trong quản trị Elgg. Kiểm tra gửi thư xác thực trước khi mở đăng ký. Không chạy local-registration.php trên máy chủ Internet.
