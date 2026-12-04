# Miu Travel

Nền tảng du lịch Laravel hỗ trợ tư vấn chọn đợt khởi hành, đặt tour, thanh toán VNPay và vận hành theo đại lý.

## Cổng đăng nhập

| Vai trò | Đăng nhập | Khu vực quản lý |
| --- | --- | --- |
| Khách hàng | `/dang-nhap.html` | Tài khoản và đơn của khách |
| Admin | `/admin/login` | `/admin/home` |
| Đại lý | `/dai-ly/dang-nhap` | `/dai-ly` |

Ba cổng dùng guard và cookie phiên riêng, có thể đăng nhập đồng thời trong cùng trình duyệt. Đăng xuất hoặc đổi mật khẩu tại một cổng chỉ kết thúc phiên tại cổng đó. Giữ nguyên tài khoản, mật khẩu, phân quyền và dữ liệu hiện có; tài khoản đại lý cần hồ sơ đang hoạt động và quyền `quan-ly-dai-ly`. Thông báo đại lý được gửi riêng theo chủ đại lý, không dùng thông báo chung của Admin.

Mỗi trang đăng nhập có liên kết **Quên mật khẩu**: khách hàng tại `/quen-mat-khau.html`, Admin tại `/admin/forgot/password`, đại lý tại `/dai-ly/quen-mat-khau`. Email dẫn về biểu mẫu của đúng cổng; đặt lại thành công đăng nhập vào cổng đó và giữ nguyên các phiên còn lại. Tài khoản bị khóa, đại lý ngừng hoạt động, tài khoản sai quyền hoặc còn chờ lời mời không thể dùng luồng này để đăng nhập. Liên kết khôi phục dùng một lần và hết hạn theo cấu hình password broker. Sau khi kích hoạt qua lời mời, thông báo thành công được chuyển sang cổng đăng nhập bằng URL ký có hạn 5 phút, không chuyển cookie giữa các cổng.

Cookie khách hàng giữ tên `SESSION_COOKIE` hiện tại; Admin thêm hậu tố `_admin`, đại lý thêm `_agency`. Có thể đặt riêng `ADMIN_SESSION_COOKIE` và `AGENCY_SESSION_COOKIE`, nhưng phải dùng ba tên khác nhau. Khi cập nhật, chạy `php artisan optimize:clear` (và tạo lại cache nếu môi trường triển khai sử dụng cache). Admin và đại lý cần đăng nhập lại một lần tại cổng tương ứng. Liên kết GET cũ `/admin/agency/...` tự chuyển sang `/dai-ly/...`; biểu mẫu đang mở từ phiên bản cũ cần tải lại trước khi lưu.

## Nghiệp vụ chính

Trang **Thống kê & tài chính** của đại lý có top 5 tour theo số đơn hợp lệ (theo ngày tạo đơn), chuyến đã xác nhận/thanh toán khởi hành trong 7 ngày từ hôm nay và bảng doanh thu từng tour (theo ngày ghi nhận của đơn hoàn tất). Lịch sắp khởi hành dùng bộ lọc tour/đợt, độc lập với khoảng thời gian báo cáo doanh thu. Đơn hủy và giữ chỗ hết hạn không được tính vào xếp hạng; khoản thu đã ghi nhận vẫn giữ chỗ theo quy tắc booking hiện có. Giá và tỷ lệ phí lấy từ từng đơn đã lưu; tổng doanh thu từng tour khớp tổng doanh thu đại lý. Khi tour đổi chủ, doanh thu và lịch sử đặt vẫn thuộc đại lý cũ; lịch sắp khởi hành chỉ gồm tour đang quản lý và đơn của chính đại lý. Hai bảng phân trang riêng và giữ bộ lọc khi chuyển trang.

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

Mục **Khách hàng quay lại** cho phép đại lý cấu hình tự động tặng mã cá nhân sau mỗi số chuyến hoàn tất. Tác vụ `loyalty:issue-rewards` kiểm tra mỗi 5 phút; mã được gửi qua thông báo và email, đồng thời xuất hiện tại **Mã giảm giá của tôi** của khách. Chương trình mặc định tắt. Xem [hướng dẫn cấu hình và vận hành](docs/KHACH_HANG_QUAY_LAI.md).

Trang Quản lý Đặt Tour có cột STT liên tục qua các trang. Hệ thống tự chuyển mọi đơn chưa hủy sang “Hoàn tất” sau khi hết ngày về theo múi giờ `Asia/Ho_Chi_Minh`, kể cả đơn chưa xác nhận/chưa thanh toán; lưu lịch sử với tác nhân hệ thống, không tạo giao dịch thu tiền. Đơn thiếu ngày hoặc có ngày về trước ngày đi được bỏ qua. Việc kiểm tra chạy mỗi phút qua scheduler và khi mở danh sách, chi tiết hoặc xuất đơn. Có thể chạy ngay bằng `php artisan bookings:complete-ended-tours`.

PDF đặt tour dùng mẫu tiếng Việt và font Be Vietnam Pro nhúng sẵn trong `public/shared/fonts`, không cần tải font từ Internet. Phiếu xác nhận dùng A4 dọc, danh sách theo bộ lọc dùng A4 ngang, tự ngắt trang và lặp tiêu đề bảng. Khi triển khai, chạy `composer install` để cài các thư viện PDF và cho phép ứng dụng ghi vào `storage/framework/cache/pdf` để lưu bộ đệm font. Danh sách được dựng theo từng nhóm 50 đơn rồi ghép thành một file để tiết kiệm bộ nhớ. Với danh sách đến 2.000 đơn, cấu hình thời gian chờ PHP và web server phù hợp; phép thử trên máy phát triển mất khoảng hai phút.

## Kiểm chứng

```sh
APP_ENV=testing DB_CONNECTION=sqlite DB_DATABASE=:memory: MAIL_MAILER=array QUEUE_CONNECTION=sync PUBLIC_CONTENT_TRANSLATION_ENABLED=false php vendor/bin/phpunit --do-not-cache-result
```

Đọc [quy tắc nghiệp vụ và nghiệm thu](docs/NGHIEP_VU_VA_NGHIEM_THU.md) để chạy bộ 45 câu hỏi, thử đồng thời trên InnoDB và tái lập ảnh minh chứng. Các script thử MariaDB chỉ chấp nhận database riêng có tên bắt đầu bằng `codex_tour_acceptance`.

Minh chứng ở `docs/evidence` gồm kết quả PHPUnit, so sánh truy xuất, thử đồng thời và kiểm tra trình duyệt. Phép đo bộ chọn tour tách khỏi thời gian gọi Gemini và mạng.
