# Miu Travel

Nền tảng du lịch Laravel hỗ trợ tư vấn chọn đợt khởi hành, đặt tour, thanh toán VNPay và vận hành theo đại lý.

## Nghiệp vụ chính

- Chọn tour theo điểm đến, thời lượng, ngày đi, nhóm tuổi, số chỗ và ngân sách; giải thích thứ tự gợi ý.
- Lưu nhu cầu theo từng hội thoại, hỏi lại dữ liệu mơ hồ và chuyển lịch/số khách sang biểu mẫu đặt tour.
- Giữ chỗ online 15 phút, thanh toán trực tiếp 24 giờ; giải phóng chỗ hết hạn và đối soát thanh toán đến muộn.
- Kiểm tra trùng hướng dẫn viên theo ngày, gồm nhân sự kế thừa từ tour và phân công riêng theo đợt.
- Phân quyền, giới hạn dữ liệu đại lý, ghi sổ thu/hoàn và doanh thu theo thời điểm ghi nhận.
- [AI hỗ trợ đại lý xây dựng tour](docs/AI_HO_TRO_TAO_TOUR.md): so sánh tour công khai, gợi ý dịch vụ và kiểm tra ưu đãi theo chi phí, phí nền tảng và biên lợi nhuận.

## Chạy ứng dụng

Cài phụ thuộc theo `composer.lock` và `package-lock.json`, cấu hình `.env`, sau đó chạy:

```sh
composer install
php artisan migrate
php artisan storage:link
php artisan serve
```

Migration ngày 30/11/2026 chỉ thêm cột. Đơn cũ có hạn giữ chỗ NULL nên không bị tự hủy do hết hạn giữ chỗ.

Giữ một tiến trình scheduler khi phát triển:

```sh
php artisan schedule:work
```

Khi triển khai, cấu hình cron gọi `php artisan schedule:run` mỗi phút. Các tác vụ `bookings:complete-ended-tours` và `bookings:expire-holds` đã đăng ký trong `app/Console/Kernel.php`. Nếu dùng hàng đợi database, chạy thêm worker theo cấu hình ứng dụng. Giữ nguyên khóa ứng dụng của hệ thống đang có dữ liệu.

Trang Quản lý Đặt Tour có cột STT liên tục qua các trang. Hệ thống tự chuyển mọi đơn chưa hủy sang “Hoàn tất” sau khi hết ngày về theo múi giờ `Asia/Ho_Chi_Minh`, kể cả đơn chưa xác nhận/chưa thanh toán; lưu lịch sử với tác nhân hệ thống, không tạo giao dịch thu tiền. Đơn thiếu ngày hoặc có ngày về trước ngày đi được bỏ qua. Việc kiểm tra chạy mỗi phút qua scheduler và khi mở danh sách, chi tiết hoặc xuất đơn. Có thể chạy ngay bằng `php artisan bookings:complete-ended-tours`.

## Kiểm chứng

```sh
APP_ENV=testing DB_CONNECTION=sqlite DB_DATABASE=:memory: MAIL_MAILER=array QUEUE_CONNECTION=sync PUBLIC_CONTENT_TRANSLATION_ENABLED=false php vendor/bin/phpunit --do-not-cache-result
```

Đọc [quy tắc nghiệp vụ và nghiệm thu](docs/NGHIEP_VU_VA_NGHIEM_THU.md) để chạy bộ 45 câu hỏi, thử đồng thời trên InnoDB và tái lập ảnh minh chứng. Các script thử MariaDB chỉ chấp nhận database riêng có tên bắt đầu bằng `codex_tour_acceptance`.

Minh chứng ở `docs/evidence` gồm kết quả PHPUnit, so sánh truy xuất, thử đồng thời và kiểm tra trình duyệt. Phép đo bộ chọn tour tách khỏi thời gian gọi Gemini và mạng.
