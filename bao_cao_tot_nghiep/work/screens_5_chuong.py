"""Required interface inventory and real screenshot insertion slots."""

GROUPS = [
 ('runtime', '4.1 Môi trường và kết quả chạy ứng dụng', 'Minh chứng môi trường chạy cần gắn với cùng phiên bản được dùng để chụp giao diện và kiểm thử.', [
  ('Khởi chạy ứng dụng', 'Thể hiện ứng dụng được khởi động và truy cập qua trình duyệt.', 'Chụp trang đã tải cùng địa chỉ truy cập; có thể ghép cửa sổ khởi chạy máy chủ.'),
  ('Cơ sở dữ liệu sau khi triển khai', 'Thể hiện kết nối cơ sở dữ liệu và các bảng của hệ thống.', 'Chụp danh sách bảng hoặc kết quả migration; che mật khẩu và khóa cấu hình.'),
 ]),
 ('public', '4.2 Kết quả giao diện dành cho khách truy cập', 'Nhóm màn hình công khai hỗ trợ người dùng tìm hiểu dịch vụ, lựa chọn tour và liên hệ trước khi tạo booking.', [
  ('Trang chủ', 'Trang chủ giới thiệu tour, điểm đến và các nhóm dịch vụ.', 'Chụp thanh điều hướng, vùng tìm kiếm và danh sách tour nổi bật.'),
  ('Danh sách và tìm kiếm tour', 'Bộ lọc giúp tra cứu tour theo nhu cầu và giữ điều kiện khi chuyển trang.', 'Chụp bộ lọc đang áp dụng, giá, trạng thái nhận đặt và kết quả phân trang.'),
  ('Chi tiết và lịch trình tour', 'Trang chi tiết cung cấp thông tin để khách cân nhắc trước khi đặt.', 'Chụp tên tour, đại lý, lịch trình, phương tiện và chính sách.'),
  ('Lịch khởi hành và giá tour', 'Lịch đi về, giá và khả năng nhận khách được thể hiện theo từng đợt.', 'Chụp ngày khởi hành, giá theo lịch, hạn đăng ký và tình trạng chỗ.'),
  ('Chatbot tư vấn du lịch', 'Khách đặt câu hỏi và đọc gợi ý dựa trên thông tin dịch vụ liên quan.', 'Chụp câu hỏi, câu trả lời và liên kết tour; giữ đủ ngữ cảnh hội thoại.'),
  ('Danh sách khách sạn', 'Khách sạn được giới thiệu để hỗ trợ tìm hiểu dịch vụ tại điểm đến.', 'Chụp bộ lọc, tên khách sạn, vị trí và thông tin công khai.'),
  ('Chi tiết khách sạn', 'Trang chi tiết trình bày hình ảnh, tiện nghi và thông tin liên hệ.', 'Chụp mô tả dịch vụ; không thể hiện như một quy trình đặt phòng đã triển khai.'),
  ('Danh sách dịch vụ thuê xe', 'Danh sách xe hỗ trợ tra cứu loại xe, số chỗ và thông tin dịch vụ.', 'Chụp bộ lọc cùng các xe được công khai và thông tin giá hoặc liên hệ.'),
  ('Chi tiết dịch vụ thuê xe', 'Trang chi tiết mô tả phương tiện và cách liên hệ đơn vị cung cấp.', 'Chụp thông số, hình ảnh, giá tham khảo và liên hệ; không tạo đơn thuê xe.'),
  ('Danh sách tin tức', 'Tin tức được phân nhóm để người đọc tìm cẩm nang và nội dung du lịch.', 'Chụp danh mục, danh sách bài và chức năng chuyển trang.'),
  ('Chi tiết bài viết', 'Trang bài viết trình bày nội dung du lịch và tương tác được công khai.', 'Chụp tiêu đề, nội dung chính và phần bình luận nếu được hiển thị.'),
  ('Hồ sơ đại lý công khai', 'Hồ sơ giúp khách nhận biết đơn vị cung cấp tour.', 'Chụp tên, thông tin liên hệ và các tour công khai của đại lý.'),
  ('Liên hệ và gửi phản hồi', 'Biểu mẫu nhận thông tin liên hệ cùng nội dung khách cần hỗ trợ.', 'Chụp các trường nhập và phản hồi sau khi gửi hoặc lỗi dữ liệu.'),
 ]),
 ('customer', '4.3 Kết quả giao diện dành cho khách hàng', 'Nhóm màn hình tài khoản và giao dịch liên kết các bước đăng nhập, đặt tour, thanh toán và theo dõi booking cá nhân.', [
  ('Đăng ký tài khoản', 'Khách cung cấp thông tin cần thiết để tạo tài khoản.', 'Chụp biểu mẫu và thông báo kiểm tra email hoặc mật khẩu.'),
  ('Đăng nhập khách hàng', 'Khách đăng nhập để sử dụng các chức năng gắn với tài khoản.', 'Chụp biểu mẫu cùng phản hồi lỗi hoặc chuyển đến khu vực cá nhân.'),
  ('Quên và đặt lại mật khẩu', 'Luồng khôi phục tài khoản hỗ trợ người dùng thiết lập mật khẩu mới.', 'Chụp biểu mẫu yêu cầu và biểu mẫu đặt lại; có thể ghép hai ảnh cùng một hình.'),
  ('Hồ sơ cá nhân và đổi mật khẩu', 'Tài khoản được cập nhật thông tin liên hệ và thông tin xác thực của mình.', 'Chụp biểu mẫu hồ sơ, mục đổi mật khẩu và thông báo lưu.'),
  ('Đặt tour', 'Biểu mẫu thu thập lịch đi, số khách, liên hệ và phương thức thanh toán.', 'Chụp tóm tắt tour, đơn giá từng nhóm, tổng tiền và nút xác nhận.'),
  ('Danh sách booking cá nhân', 'Khách theo dõi các đơn thuộc tài khoản đang đăng nhập.', 'Chụp mã đơn, tour, ngày đi, trạng thái và phân trang.'),
  ('Chi tiết booking và lịch sử trạng thái', 'Chi tiết đơn hỗ trợ tra cứu, hủy có điều kiện và tải xác nhận.', 'Chụp mã đơn, lịch sử, tiền, nút hủy có lý do và liên kết PDF nếu có.'),
  ('Cổng thanh toán VNPay', 'Khách tiếp tục thanh toán cho booking đủ điều kiện ở cổng bên ngoài.', 'Chụp màn hình sandbox thể hiện tham chiếu và số tiền; che dữ liệu thanh toán.'),
  ('Kết quả thanh toán', 'Trang kết quả phản ánh payment đã được xác thực và trạng thái booking.', 'Chụp kết quả thành công, thất bại hoặc cần đối soát; có thể ghép các trạng thái.'),
 ]),
 ('agency', '4.4 Kết quả giao diện dành cho đại lý', 'Các màn hình đại lý chỉ hiển thị tour, lịch và booking thuộc phạm vi sở hữu; việc ghi sổ thu hoàn được tách khỏi chuyển tiền thực tế.', [
  ('Hồ sơ và tài khoản đại lý', 'Đại lý cập nhật thông tin tổ chức và tài khoản của mình.', 'Chụp hồ sơ, liên hệ, thông tin xác minh và trạng thái hoạt động.'),
  ('Danh sách tour của đại lý', 'Đại lý theo dõi các tour do mình quản lý và trạng thái công bố.', 'Chụp bộ lọc, danh sách tour và thao tác thêm sửa trong phạm vi sở hữu.'),
  ('Thêm và cập nhật tour đại lý', 'Biểu mẫu quản lý nội dung tour, giá, hình ảnh và chính sách hủy.', 'Chụp các trường chính và album; thể hiện đại lý không tự duyệt xuất bản.'),
  ('Danh sách lịch khởi hành', 'Lịch khởi hành được theo dõi riêng trong từng tour.', 'Chụp ngày đi về, sức chứa, số khách, hạn đăng ký và trạng thái lịch.'),
  ('Thêm và cập nhật lịch khởi hành', 'Đại lý thiết lập thời gian, giá và khả năng nhận khách cho mỗi đợt.', 'Chụp ngày đi về, sức chứa, giá lịch và thông báo kiểm tra dữ liệu.'),
  ('Danh sách booking đại lý', 'Các đơn được lọc theo tour, lịch, thời gian và trạng thái.', 'Chụp bộ lọc, mã đơn, thông tin liên hệ và trạng thái xử lý.'),
  ('Chi tiết và xử lý booking đại lý', 'Chi tiết đơn hỗ trợ xác nhận, hoàn tất hoặc hủy theo điều kiện.', 'Chụp trạng thái, số tiền, lý do thay đổi và lịch sử xử lý.'),
  ('Hành khách và điểm danh', 'Danh sách hành khách hỗ trợ cập nhật thông tin và tình trạng tham gia.', 'Chụp các hành khách của booking và thao tác điểm danh; dùng dữ liệu thử.'),
  ('Ghi nhận thu tiền', 'Khoản thu được ghi cùng chứng từ và người thực hiện trong hạn mức booking.', 'Chụp số tiền, mã tham chiếu, ngày thu và các khoản đã ghi nhận.'),
  ('Ghi nhận hoàn tiền', 'Khoản hoàn được ghi cho đơn đã hủy và không vượt số tiền có thể hoàn.', 'Chụp số dư, số tiền hoàn, tham chiếu và thông báo kết quả ghi sổ.'),
 ]),
 ('admin', '4.5 Kết quả giao diện quản trị', 'Giao diện quản trị được tổ chức theo nhóm dữ liệu và quyền chi tiết. Màn hình danh sách cùng biểu mẫu thêm sửa có thể được chụp ghép nếu chúng nằm ở hai trang khác nhau.', [
  ('Đăng nhập quản trị', 'Quản trị viên và nhân viên được xác thực trước khi vào khu vực điều hành.', 'Chụp biểu mẫu đăng nhập quản trị và phản hồi xác thực.'),
  ('Trang tổng quan quản trị', 'Dashboard cung cấp các chỉ số và lối truy cập chức năng theo quyền.', 'Chụp tổng quan, menu chức năng và phạm vi số liệu đang hiển thị.'),
  ('Quản lý tour và duyệt xuất bản', 'Người có quyền cho phép đặt, tạm dừng, ẩn hoặc đưa tour về chờ duyệt.', 'Chụp danh sách, trạng thái và thao tác xuất bản; không hủy đơn khi tạm dừng tour.'),
  ('Biểu mẫu tour trong quản trị', 'Quản trị cập nhật tour theo quyền được cấp.', 'Chụp thông tin tour, địa điểm, giá, hình ảnh và chính sách.'),
  ('Quản lý địa điểm', 'Địa điểm được tạo và cập nhật để phân loại các tour và dịch vụ.', 'Chụp danh sách cùng biểu mẫu tên, nội dung, hình ảnh và trạng thái.'),
  ('Quản lý danh mục', 'Danh mục tổ chức nội dung và hỗ trợ phân cấp.', 'Chụp danh sách, danh mục cha, đường dẫn và trạng thái hoạt động.'),
  ('Quản lý bài viết', 'Nội dung tin tức được cập nhật trước khi công khai cho khách.', 'Chụp danh sách và biểu mẫu tiêu đề, danh mục, nội dung cùng trạng thái.'),
  ('Quản lý khách sạn', 'Quản trị cập nhật dữ liệu giới thiệu cơ sở lưu trú.', 'Chụp thông tin khách sạn, vị trí, tiện nghi, hình ảnh và trạng thái.'),
  ('Quản lý dịch vụ thuê xe', 'Dữ liệu xe thuê được cập nhật để phục vụ tra cứu.', 'Chụp loại xe, số chỗ, giá tham khảo, hình ảnh và liên hệ.'),
  ('Quản lý và phân công hướng dẫn viên', 'Dữ liệu nhân sự và phân công hỗ trợ tổ chức tour hoặc lịch.', 'Chụp danh sách, hồ sơ và phân công; không trình bày như cổng đăng nhập riêng.'),
  ('Danh sách booking quản trị', 'Người có quyền theo dõi booking theo phạm vi được phân công.', 'Chụp bộ lọc, mã đơn, trạng thái, nhân viên phụ trách và xuất dữ liệu nếu có.'),
  ('Chi tiết booking trong quản trị', 'Trang chi tiết hỗ trợ vận hành, ghi chú nội bộ và phân công nhân viên.', 'Chụp lịch sử, số tiền, người phụ trách, ghi chú và các thao tác hợp lệ.'),
  ('Kiểm duyệt bình luận', 'Bình luận được duyệt hoặc ẩn theo quyền quản lý nội dung.', 'Chụp đối tượng bình luận, nội dung và trạng thái trước hoặc sau duyệt.'),
  ('Quản lý tài khoản', 'Thông tin khách hàng và tài khoản nội bộ được cập nhật theo quyền.', 'Chụp danh sách, vai trò, trạng thái và biểu mẫu thêm sửa; che dữ liệu cá nhân thật.'),
  ('Vai trò và gán quyền', 'Nhóm vai trò được gắn tập quyền phù hợp với trách nhiệm.', 'Chụp danh sách vai trò, ma trận quyền và thao tác lưu.'),
  ('Quản lý nhóm quyền và quyền chi tiết', 'Quyền được tổ chức theo nhóm để cấp và kiểm soát chức năng.', 'Chụp tên quyền, nhóm quyền, mô tả và biểu mẫu cập nhật.'),
  ('Thông báo và dấu vết thao tác', 'Thông báo hỗ trợ xử lý công việc; nhật ký phục vụ tra cứu thay đổi.', 'Chụp danh sách thông báo hoặc dấu vết đã ghi; chỉ chụp chức năng thực tế có hiển thị.'),
 ]),
 ('reports', '4.6 Kết quả thống kê và đối soát', 'Các ảnh thống kê phải kèm bộ lọc thời gian và tên chỉ số để phân biệt giá trị booking, tiền thực thu và doanh thu đã ghi nhận.', [
  ('Thống kê hoạt động của đại lý', 'Đại lý xem số booking, lượng khách, tiền thu hoàn và phần được hưởng.', 'Chụp kỳ báo cáo, chỉ số và biểu đồ trong phạm vi một đại lý.'),
  ('Báo cáo doanh thu theo tháng', 'Quản trị xem báo cáo theo quyền và thời gian ghi nhận được lựa chọn.', 'Chụp tháng năm, bảng hoặc biểu đồ và nhãn chỉ số doanh thu.'),
  ('Đối soát thanh toán và sổ tiền', 'Booking được đối chiếu với các payment và khoản thu hoàn liên quan.', 'Chụp cùng mã booking, tham chiếu payment, chứng từ và trường hợp cần đối soát nếu có.'),
 ]),
]

SCREENS=[]
for group_id,group_title,intro,items in GROUPS:
    for i,(title,purpose,capture) in enumerate(items,1):
        SCREENS.append(dict(id=f'UI{len(SCREENS)+1:02d}',group=group_id,title=title,purpose=purpose,capture=capture,subsection=group_title.split()[0]+'.'+str(i)))

