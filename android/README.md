# GameMate Android

Ứng dụng WebView cho Android 8 trở lên. Cần máy chủ Elgg đang chạy. Dữ liệu và tài khoản nằm trên máy chủ.

## Kết nối qua USB

1. Chạy máy chủ GameMate trên máy tính ở http://127.0.0.1:8087/.
2. Bật gỡ lỗi USB trên điện thoại và cho phép máy tính của bạn kết nối.
3. Chạy lệnh sau từ thư mục android khi ADB đã có trong PATH.

    adb reverse tcp:8087 tcp:8087
    adb install -r build/GameMate.apk

4. Mở GameMate. Chọn Máy chủ rồi Dùng USB nếu đã đổi cấu hình. Chạy lại adb reverse sau khi kết nối lại cáp.

## Máy chủ Internet

Triển khai Elgg ở thư mục gốc của tên miền có HTTPS. Cấu hình wwwroot khớp tên miền. Trong ứng dụng chọn Máy chủ và nhập địa chỉ HTTPS của máy chủ bạn quản lý. Không dùng địa chỉ GitHub làm máy chủ.

## Build trên Windows

Dùng Android SDK Platform 35, Build Tools 36.0.0 và JDK 25. Chạy PowerShell trong thư mục android.

    ./build.ps1 -Sdk 'C:\duong-dan\android-sdk' -Jdk 'C:\duong-dan\jdk'

APK được tạo ở build/GameMate.apk. Khóa ký thử nghiệm và mật khẩu nằm trong build/local.p12 và build/local.pass. Giữ riêng hai tệp để có thể cập nhật cùng chữ ký. Không chia sẻ thư mục build hay sử dụng khóa thử nghiệm cho phát hành chính thức.

## GitHub Actions

Chọn Actions → Build Android APK → Run workflow trên main. Mỗi lần cập nhật mã Android hoặc workflow trên main cũng tự chạy. Sau khi thành công, tải GameMate-apk ở mục Artifacts rồi giải nén lấy GameMate.apk.

Bản thử nghiệm dùng khóa ký mới mỗi lần chạy. Nếu Android báo xung đột chữ ký, cần gỡ bản thử nghiệm cũ trước khi cài lại. Việc gỡ sẽ xóa dữ liệu ứng dụng trên thiết bị. Khóa trên máy cá nhân không được đưa lên GitHub.

## Tải bản thử nghiệm công khai

https://github.com/hungcodon41o205/GameMate/releases/latest/download/GameMate.apk

Workflow trên main xuất bản APK lên Releases. Có thể đặt biến repository GAMEMATE_HOST thành tên miền HTTPS của máy chủ đã xác minh, không kèm giao thức hay đường dẫn, rồi chạy lại Build Android APK. Nếu chưa có tên miền, lần đầu mở ứng dụng sẽ yêu cầu chọn máy chủ.
