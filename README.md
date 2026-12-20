# GameMate

Mạng xã hội cho game thủ Việt Nam trên Elgg 7.2.0. Tìm đồng đội theo game, rank, vị trí và giờ chơi, quản lý quân đoàn, trò chuyện và tổ chức sự kiện.

## Mã nguồn

- Plugin PHP, giao diện và tài nguyên nằm trong `site/mod/gamemate`.
- `migrate-teams.php` tạo các bảng mở rộng trong MariaDB.
- Ứng dụng Android nằm trong `android/`. APK sử dụng máy chủ GameMate để đăng nhập và đồng bộ dữ liệu.

## Cài đặt trên máy mới

1. Chuẩn bị PHP 8.4 với các extension theo yêu cầu của Elgg, MariaDB 11.4 và Composer. Chạy `composer install --no-dev` bên trong `site`. Thư mục này là web root.
2. Tạo cơ sở dữ liệu trống và tài khoản MariaDB cho Elgg. Cài Elgg bằng trình cài đặt của Elgg, tạo thư mục dữ liệu ngoài web root và đặt đúng URL của máy chủ. Tệp `install-config.php` chỉ là cấu hình cục bộ mẫu.
3. Từ thư mục gốc chạy `php migrate-teams.php`. Kích hoạt các plugin bạn bè, tin nhắn, The Wire và GameMate trong quản trị Elgg rồi xóa cache Elgg.
4. Để chạy thử cục bộ với URL đã cài là `http://127.0.0.1:8087/`, chạy `php -S 127.0.0.1:8087 -t site router.php`. Kiểm tra `/login` và `/gamemate/find`.

Các script PowerShell của môi trường phát triển cần bộ PHP và MariaDB portable đã chuẩn bị riêng trong `runtime/`. Không chạy setup trên cơ sở dữ liệu đang dùng. Không đưa khóa ký, mật khẩu, dữ liệu cá nhân hay bản sao cơ sở dữ liệu lên Git.

## Android

Xem [hướng dẫn build và kết nối](android/README.md). Máy chủ phải đang chạy. GitHub chỉ lưu mã nguồn.

## Ghi chú môi trường phát triển


Elgg 7.2.0, PHP 8.4.29 và MariaDB 11.4.14 chạy riêng trong thư mục này. Chỉ dùng cho phát triển cục bộ. Không cần bật XAMPP.

1. Mở PowerShell 7 tại thư mục dự án và chạy `./start.ps1`. Giữ nguyên đường dẫn dự án vì Elgg lưu đường dẫn tuyệt đối.
2. Truy cập http://127.0.0.1:8087/login với tên gmadmin và mật khẩu ban đầu ở dòng ADMIN_PASSWORD trong .env. Email admin@gamemate.test chưa gửi thư được.
3. Chọn Tìm đồng đội tại /gamemate/find. Plugin nằm ở site/mod/gamemate. Dùng thanh điều hướng để truy cập đội, lịch chơi và thông báo.
4. Chạy `./smoke.ps1` để kiểm tra đăng nhập và trang plugin khi chưa thay mật khẩu ban đầu. Chạy `./stop.ps1` để dừng cả hai tiến trình.

Không chạy lại setup.ps1 trên bản đã cài. MariaDB dùng cổng 3317, dữ liệu tại runtime/mysql. Tệp tải lên và bộ nhớ đệm nằm ở elgg-data. Giữ riêng .env, site/elgg-config/settings.php, runtime và elgg-data. Sao lưu cơ sở dữ liệu và tệp người dùng trước khi chuyển máy.

## Đăng ký và hồ sơ game thủ

- Trang /register dùng biểu mẫu và action đăng ký của Elgg. Tài khoản được đăng nhập ngay khi tạo thành công trên máy cá nhân.
- local-registration.php chỉ dành cho bản phát triển ở 127.0.0.1:8087. Xác minh qua email đang tắt vì chưa có dịch vụ gửi thư. Trước khi công khai website cần cấu hình gửi thư, bật lại User Validation by Email và kiểm tra luồng xác minh, khôi phục mật khẩu.
- Sau khi đăng nhập, mở /gamemate/profile. Chọn Valorant hoặc Liên Minh Huyền Thoại rồi lưu từng hồ sơ trước khi chuyển game. Thành viên khác xem các thẻ đã lưu trên trang cá nhân. Không hiển thị các thẻ cho khách.
- Hồ sơ dùng ElggObject gm_profile, lấy chủ sở hữu từ phiên đăng nhập. Danh mục hạng và vai trò nằm trong site/mod/gamemate/classes/GameMate/Profiles.php. Unranked được phép, lưu giờ theo UTC+7. Giờ kết thúc nhỏ hơn giờ bắt đầu nghĩa là sang ngày hôm sau.
- Kiểm thử thủ công bằng hai tài khoản. Thử mật khẩu nhập lại sai, trùng email và tên đăng nhập. Lưu hai hồ sơ, sửa một game, tải lại trang và kiểm tra game còn lại. Kiểm tra khung giờ 22:30–01:30 hợp lệ, 13:00–13:00 không hợp lệ. Xem hồ sơ từ tài khoản khác, đăng xuất kiểm tra thẻ bị ẩn, sau đó đăng nhập lại và thử xóa riêng từng game.

## Tin tuyển đồng đội

- Đăng nhập, mở /gamemate/find và nhấn Đăng tin tuyển đồng đội. Đường dẫn trực tiếp là /gamemate/post/add.
- Chọn game, chế độ, khoảng hạng, một hoặc nhiều vị trí, giờ bắt đầu, số người cần thêm (1–4), yêu cầu micro và mô tả. Chỉ chủ tin được sửa hoặc đóng trước giờ chơi.
- Bộ lọc dùng giờ Việt Nam. Chọn ngày để giới hạn trong ngày đó, bỏ ngày để tìm theo khung giờ hằng ngày. Khung 22:00–02:00 gồm cả hai đầu và kéo sang hôm sau. Hạng đã chọn chỉ cần nằm trong khoảng mà đội chấp nhận. Có thể sao chép URL kết quả.
- Mỗi trang hiển thị tối đa 12 tin đang mở, xếp theo giờ chơi gần nhất. Tin đóng hoặc quá giờ không xuất hiện trong kết quả. Số người cần thêm do chủ tin nhập. Số chỗ còn lại tự giảm khi chủ tin duyệt thành viên.
- Plugin lưu tin bằng đối tượng gm_post của Elgg. Trường starts_at là Unix timestamp, accepted_ranks và positions là metadata nhiều giá trị. Hệ thống tính số chỗ còn lại theo các đơn đã duyệt.

## Đơn tham gia và quản lý đội

Trên máy này bảng đơn đã được tạo. Khi cài lại trên cơ sở dữ liệu mới, từ PowerShell tại thư mục dự án, sau khi cài Elgg và bật plugin, chạy các lệnh sau.

~~~powershell
$env:GM_EXT="$PWD\runtime\php\ext"
runtime/php/php.exe migrate-teams.php
runtime/php/php.exe site/vendor/bin/elgg-cli cache:clear
~~~

- Mở /gamemate/find, chọn tin phù hợp và gửi yêu cầu với một vị trí đang tuyển. Phải có hồ sơ đúng game, hạng trong khoảng cho phép và đáp ứng yêu cầu micro. Vị trí được chọn cho buổi chơi có thể khác vị trí sở trường. Lời nhắn tối đa 300 ký tự, chỉ chủ tin và ứng viên được xem.
- Vào /gamemate/teams để kiểm tra đơn đã gửi hoặc chuyển sang Tin tôi đăng. Chủ tin quản lý từng đội trên trang chi tiết, duyệt hoặc từ chối người đang chờ, xem thành viên và mời người ra khỏi đội. Đã có đơn thì chỉ được sửa mô tả. Người rút đơn hoặc tự rời có thể gửi lại. Người bị từ chối hoặc bị loại không thể nộp lại ở cùng tin.
- Chỗ tuyển không tính chủ tin. Đủ người thì ẩn khỏi tìm kiếm chung và giữ đơn dự phòng. Khi có chỗ trước giờ chơi, tin tự mở lại nhưng không tự duyệt đơn chờ. Đóng thủ công kết thúc các đơn chờ và giữ danh sách đã duyệt. Sau giờ bắt đầu không thay đổi đội.
- Bảng gm_applications dùng tiền tố của Elgg. Khóa chính ghép theo tin và người gửi. Mọi thao tác thay đổi thành viên, đóng và sửa tin dùng giao dịch khóa cùng dòng tin tuyển. Không cần thêm bảng giữ bộ đếm chỗ trống.

## Giao diện GameMate theo mẫu NEXUS

Các màn chính nằm trong site/mod/gamemate/views/default. Tệp gamemate/nexus.css bổ sung kiểu hiển thị cho giao diện Elgg. Trang chủ lấy dữ liệu từ bài viết The Wire, tin tuyển và lịch cá nhân. Trên máy tính, /gamemate/find ghép bộ lọc, danh sách kết quả và biểu mẫu đăng nhanh. Màn hình hẹp dùng trang đăng riêng.

- /gamemate/hub/alerts hiển thị thông báo trong web. Số chưa đọc cập nhật khi tải trang. Thông báo đội được ghi cùng giao dịch với thay đổi đơn hoặc hủy buổi.
- /gamemate/hub/schedule hiển thị lịch của chủ đội và thành viên đã duyệt. Đóng tuyển giữ lịch. Hủy buổi trước giờ bắt đầu sẽ bỏ lịch, đóng các đơn đang chờ và đã nhận, gửi thông báo. Buổi đã bắt đầu nằm trong tab lịch sử. Thời lượng mặc định 120 phút cho tin cũ.
- /gamemate/hub/suggestions lọc tin còn chỗ phù hợp hồ sơ, bỏ tin của bản thân hoặc đã có đơn. Ưu tiên giờ chơi (50), vị trí (30), cùng hạng chủ đội (20). Hiện tối đa 12 kết quả.
- Đánh giá sau giờ kết thúc tại chi tiết buổi chơi. Chủ đội và từng thành viên được nhận có thể đánh giá nhau một lần mỗi chiều, từ 1 đến 5 sao. Điểm trung bình hiển thị trên hồ sơ game. Việc tham dự dựa vào danh sách được duyệt, không đồng bộ với máy chủ game.
- migrate-teams.php tạo thêm hai bảng gm_alerts và gm_ratings có tiền tố Elgg. Cần chạy lại script này khi cập nhật từ bản quản lý đội cũ trên máy khác.

## Nhiệm vụ và cửa hàng

Mở /gamemate/rewards từ thanh điều hướng. Cài trên cơ sở dữ liệu cũ bằng cách chạy runtime/php/php.exe migrate-teams.php rồi xóa và làm mới bộ nhớ đệm Elgg. Bảng gm_rewards lưu các lần nhận thưởng, mua, trang bị và giới thiệu theo người dùng.

- Điểm danh bằng nút Nhận thưởng. Nhiệm vụ đổi lúc 0 giờ Việt Nam mỗi ngày hoặc thứ Hai. Tiến độ bài viết tính trên bài cộng đồng còn tồn tại, không tính tin tuyển quân đoàn.
- Thành tích có thể nhận thưởng một lần khi đạt ngưỡng huy hiệu. EXP đã nhận cộng vào xếp hạng. Xu chỉ dùng trong cửa hàng.
- Chọn Tủ đồ để thay khung, danh hiệu, ảnh bìa và giới thiệu. Ảnh bìa trang bị ưu tiên hiển thị tới khi tháo.
