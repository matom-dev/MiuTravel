# Tin nhắn trực tiếp

Khách hàng vào **Tin nhắn** trên thanh điều hướng hoặc tài khoản, rồi chọn **Cuộc trò chuyện mới**. Có thể nhắn đại lý hoặc bộ phận hỗ trợ Admin. Các trang tour, hồ sơ đại lý và chi tiết đơn đặt cũng có nút liên hệ tương ứng. Khách chưa đăng nhập được chuyển tới đăng nhập và quay lại bước mở hội thoại.

Đại lý mở **Tin nhắn** trong menu cổng đại lý. Admin mở **Vận hành tour → Tin nhắn**. Mỗi đại lý chỉ đọc và trả lời hội thoại của đại lý mình. Admin có hộp thư hỗ trợ chung, dành cho tài khoản toàn quyền hoặc có quyền `quan-ly-tin-nhan` và quyền truy cập quản trị. Vai trò chăm sóc khách hàng được cấp quyền này khi cập nhật hoặc khởi tạo ACL. Admin không đọc hội thoại riêng giữa khách và đại lý qua hộp thư hỗ trợ.

Một khách có một hội thoại với mỗi đại lý và một hội thoại hỗ trợ Admin. Mở hội thoại chưa gửi tin nhắn. Khi liên hệ từ đơn đặt, đại lý được xác định theo quyền sở hữu đã lưu trên đơn; chuyển quyền quản lý tour không đổi người nhận của đơn cũ. Hội thoại lưu ngữ cảnh tour/đơn được mở gần nhất.

Hộp thư hiển thị 20 hội thoại/trang và 50 tin nhắn gần nhất, có nút xem các tin trước. Nội dung chỉ là văn bản, tối đa 4.000 ký tự/tin. Tin mới cập nhật mỗi 5 giây khi trang đang mở; biểu tượng phong bì cập nhật số chưa đọc mỗi 15 giây. Người nhận xem và trả lời khi truy cập hệ thống; chưa có thông báo đẩy ra thiết bị hoặc email cho chat. Trợ lý AI giữ nguyên chức năng riêng; nội dung chat trực tiếp không được gửi đến AI hay dịch tự động.

Ba cổng dùng phiên và mã CSRF riêng. Quyền truy cập được kiểm tra trên mọi lần tải, gửi và đánh dấu đã đọc. Tin nhắn gửi lại cùng mã yêu cầu không tạo bản trùng. Bộ đếm chưa đọc tách theo người đọc và cổng; tài khoản ngừng hoạt động chỉ cho phép bên còn lại xem lịch sử.

Triển khai trên cơ sở dữ liệu đã có:

```sh
php artisan migrate --path=database/migrations/2026_12_04_000001_create_direct_messaging_tables.php --force
```

Không cần cài thư viện, chạy queue worker hoặc WebSocket cho tính năng này.
