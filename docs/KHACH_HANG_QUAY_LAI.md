# Khách hàng quay lại và mã ưu đãi cá nhân

Đại lý vào **Khách hàng quay lại** trong menu để xem các tài khoản đã hoàn tất ít nhất hai chuyến với mình, số chuyến, ngày đi gần nhất và tiến độ nhận ưu đãi tiếp theo. Lọc theo tên, email hoặc khách đã đủ số chuyến. Dữ liệu được giới hạn theo `book_tours.agency_id` tại thời điểm tạo đơn, không lấy lịch sử của đại lý khác.

Trong **Ưu đãi tự động**, chọn bật chương trình, số chuyến cần hoàn tất, mức giảm và hạn dùng rồi lưu. Mặc định chương trình tắt; các giá trị gợi ý là 3 chuyến, 5% và 30 ngày. Hệ thống kiểm tra mỗi 5 phút. Chỉ tính đơn Hoàn tất có ngày về trước hôm nay và ngày đi hợp lệ. Nhiều đơn cùng tài khoản, tour và ngày đi chỉ tính một chuyến. Khách ở đây là tài khoản đặt tour, không phải từng hành khách trong đơn.

Khi đủ số chuyến, hệ thống cấp mã ngẫu nhiên riêng cho khách, tạo thông báo trong hệ thống và đưa email vào hàng đợi. Khách tìm mã tại **Tài khoản → Mã giảm giá của tôi**, chọn tour của đại lý cấp mã và nhập mã ở trang đặt tour. Mã áp dụng cho các đợt còn nhận đặt của đại lý đó, dùng một lần khi tạo đơn, không cộng dồn với mã riêng của đợt. Không hoàn lại mã khi hủy đơn. Mã không dành cho tài khoản khác hoặc tour của đại lý khác. Việc bấm Áp dụng chỉ kiểm tra, chưa sử dụng mã.

Mỗi lần cấp ghi lại tổng số chuyến đã hoàn tất. Mã tiếp theo cần thêm đủ số chuyến theo cấu hình hiện hành kể từ mốc đã cấp gần nhất. Ví dụ khách nhận mã ở mốc 3 chuyến với ngưỡng 3 thì cần đạt 6 chuyến để nhận mã mới. Khi bật chương trình cho khách có lịch sử từ trước, chỉ cấp một mã ở tổng số chuyến hiện tại, không cấp hàng loạt cho các mốc cũ. Tắt chương trình hoặc đổi mức giảm không thu hồi hay sửa mã đã cấp.

`agency_loyalty_settings` lưu cấu hình riêng của đại lý; `agency_loyalty_rewards` lưu mã, người nhận, mốc chuyến, hạn dùng, đơn đã sử dụng và kết quả gửi email. Cấp mã khóa cấu hình và có ràng buộc duy nhất cho mỗi mốc của khách. Đặt tour khóa mã trong cùng giao dịch với tạo đơn, tính giá trên máy chủ, lưu giá và giảm giá vào đơn rồi đánh dấu mã đã dùng. Giao dịch lỗi không sử dụng mã. Mã cá nhân không được sao chép thành mã công khai của đợt.

## Vận hành

- Chạy migration `2026_12_03_000002_create_agency_loyalty_rewards.php` cùng các migration hiện có.
- Với cơ sở dữ liệu đã cài trước bản sửa, chạy thêm `2026_12_03_000003_fix_loyalty_reward_expiry_column.php`. Hạn dùng được lưu bằng `DATETIME`, tránh MariaDB tự gắn `ON UPDATE CURRENT_TIMESTAMP` làm mã hết hạn khi ghi nhận kết quả gửi email. Migration giữ nguyên giá trị đang lưu; mã từng bị ghi đè cần đối chiếu hạn gốc trong thông báo cấp mã trước khi khôi phục.
- Duy trì scheduler Laravel: `php artisan schedule:run` mỗi phút. Lệnh `loyalty:issue-rewards` được đăng ký mỗi 5 phút và chống chạy chồng.
- Với `QUEUE_CONNECTION=database`, duy trì queue worker như hệ thống đặt tour đang dùng. Cấu hình SMTP để gửi email thật. Chương trình không gửi SMS hoặc Zalo.
- `mailhog:1025` là địa chỉ máy chủ thử nghiệm trong mạng Docker. Khi chạy PHP trực tiếp trên máy, cần máy chủ SMTP thực sự hoạt động và cấu hình đúng `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_ENCRYPTION`, `MAIL_FROM_ADDRESS`. MailHog/Mailpit chỉ thu thư thử, không chuyển thư đến hộp thư khách hàng. Với hàng đợi `sync`, nút gửi lại xử lý lỗi SMTP bằng thông báo trên trang và giữ nút thử lại; chỉ báo đã gửi khi máy chủ nhận thư thành công.
- Email thử lại tối đa 3 lần; lịch sử cấp mã phân biệt đang chờ, đã gửi và thất bại. Đại lý có thể **Gửi lại email** cho mã còn hiệu lực sau khi khắc phục lỗi email. Thông báo và mã trong tài khoản vẫn tồn tại nếu gửi email thất bại. Tác vụ định kỳ khôi phục trường hợp cấp mã xong nhưng tiến trình gián đoạn trước khi đưa email vào hàng đợi.
- Việc gửi email và ghi nhận thành công không thể là một giao dịch nguyên tử với nhà cung cấp email. Nếu tiến trình dừng ngay sau khi SMTP nhận email nhưng trước khi ghi nhận kết quả, email có thể được gửi lại; mã và quyền lợi vẫn chỉ được cấp một lần.

## Kiểm tra

`tests/Feature/AgencyLoyaltyTest.php` kiểm tra phân quyền, cách đếm chuyến, cấu hình, cấp lặp, ngừng chương trình, gửi và thử lại email, tính riêng tư của mã, hết hạn, dùng một lần và hoàn tác khi tạo đơn lỗi. Các kiểm thử giảm giá theo đợt tiếp tục áp dụng để bảo đảm hai loại mã dùng chung phép tính giá.

`scripts/verify_loyalty_expiry.php` kiểm tra bổ sung trên MySQL/MariaDB với `explicit_defaults_for_timestamp=0`: tái hiện lỗi cột cũ, nâng cấp không thay đổi hạn đã lưu và kiểm tra mã 60 ngày sau khi gửi email thành công/thất bại. Chỉ chạy với `APP_ENV=testing`, `DB_DATABASE=codex_loyalty_expiry_*`, `MAIL_MAILER=array`, `QUEUE_CONNECTION=sync` trong database nghiệm thu riêng.
