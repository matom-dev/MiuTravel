# Demo giao diện admin Miu Travel

Mở khi server Laravel hiện tại chạy ở cổng 8000:

http://127.0.0.1:8000/demos/admin-refresh/index.html

Đây là demo HTML/CSS/JS độc lập, dùng font sẵn trong `public/shared`. Không chỉnh view Blade, controller, route hoặc database. Không có lời gọi API hay thao tác ghi dữ liệu nghiệp vụ. Menu ngoài dashboard hiển thị phạm vi chức năng được giữ, chưa dựng lại toàn bộ màn hình nghiệp vụ.

## Thử tương tác

- Đổi tháng 10, 11, 12/2026; chỉ số, biểu đồ, trạng thái, danh sách và xếp hạng đổi theo bộ dữ liệu minh họa.
- Chuyển biểu đồ ngày / tháng (năm 2026), bật tắt doanh thu và lượt khách; rê chuột hoặc dùng Tab để xem số liệu; mở bảng số liệu.
- Biểu đồ dùng hai đường cong liền màu xanh dương / vàng, có chấm dữ liệu như ảnh tham chiếu. Đường cong đi qua số liệu gốc và không vượt cực trị giữa hai mốc.
- Chọn trạng thái trong biểu đồ vòng hoặc chỉ số chính để mở danh sách booking.
- Tìm theo mã, tên khách, tên tour; lọc cần xử lý / sắp khởi hành, phân trang và mở chi tiết.
- Mở KPI bổ sung; đổi xếp hạng tour theo lượt đặt / doanh thu.
- Bảng “Tour được đặt nhiều” hiển thị tối đa 5 tour có nhiều đơn chưa hủy nhất trong tháng, gồm tên đầy đủ, số khách, tổng giá trị booking và số đơn. Bấm tên tour để xem chi tiết và các booking tương ứng. Dữ liệu mẫu hiện có 4 tour phát sinh đơn; không thêm dòng rỗng cho đủ 5.
- Thử thêm tour mẫu (chỉ lưu trong bộ nhớ đến khi tải lại trang).
- Đóng mở menu cha–con, thu gọn menu và kiểm tra màn hình điện thoại.

Đơn vị doanh thu là VNĐ. Doanh thu demo = tổng giá trị các booking đã thanh toán / hoàn tất. Lượt khách trên biểu đồ lấy cùng nhóm booking. Tỷ lệ xác nhận = đã xác nhận + đã thanh toán + hoàn tất / tổng đơn. Dự thu hiệu lực = tổng giá trị booking chưa hủy. Giá trị TB/booking = dự thu hiệu lực / số booking chưa hủy. Khi tích hợp, cần giữ nguyên định nghĩa nghiệp vụ, truy vấn và quyền truy cập thực tế của dự án.

Đây là bản xem trước để duyệt phong cách; chưa triển khai thay thế giao diện admin.

## Luồng mở chức năng như admin hiện tại

- Doanh thu / Xem số liệu: trang báo cáo đầy đủ, gồm tổng doanh thu, bộ lọc và bảng doanh thu theo tour; số liệu theo ngày nằm trong phần mở rộng trên trang.
- Tổng booking / Cần xử lý / từng trạng thái / Xem tất cả: trang Quản lý Đặt Tour, có tìm kiếm, lọc tour và ngày đi, phân trang.
- Sắp khởi hành: trang danh sách riêng, không hiển thị trong popup.
- Xem tour / Quản lý tour: trang danh sách tour.
- Chi tiết booking / tour và Thêm tour: panel bên phải, có nút Đóng panel và Mở riêng.
- Thông báo / tài khoản: menu thả xuống ngay tại thanh trên; Điểm thay đổi mở trang riêng.
- Các mục menu chưa dựng nội dung mẫu dẫn đến đúng URL admin sẵn có, áp dụng đăng nhập và quyền thực tế. Không dùng popup mô tả thay màn hình nghiệp vụ.
- URL demo ghi nhận trang, tháng và bộ lọc; tải lại và nút Back của trình duyệt khôi phục đúng trang.

Chỉ sửa trong thư mục demo. Không sửa controller, route, view Blade hoặc dữ liệu của admin thật.
