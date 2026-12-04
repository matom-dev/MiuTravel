# AI hỗ trợ đại lý tạo tour

Mở **Phân tích tour**. Đây là trang nghiên cứu riêng tại `/dai-ly/tour-research`, tách khỏi trang tạo/chỉnh sửa tour. Chỉ cần nhập điểm đến (ví dụ Phong Nha) hoặc chọn địa điểm để tham khảo; số ngày/đêm, nơi khởi hành, loại tour, ngày đi và giá dự kiến đều là tùy chọn. Menu đại lý, danh sách tour và trang tạo tour đều có liên kết tới trang phân tích.

Chọn **Tìm tour tương tự** để kiểm tra trên nền tảng đã có sản phẩm liên quan hay chưa. Bước này truy vấn database, chưa gọi Gemini. Kết quả hiển thị tối đa năm tour và liên kết tới thông tin công khai. Đánh dấu những tour cần đối chiếu rồi chọn **Phân tích ưu, nhược điểm với AI**.

Mỗi tour đã chọn có ba phần: **Ưu điểm**, **Hạn chế có căn cứ** và **Thông tin còn thiếu**. Có thể mở căn cứ của từng nhận định để xem lịch trình, hoạt động/dịch vụ, phương tiện, chính sách hoặc phép so sánh giá thực tế. Chưa công bố chính sách không đồng nghĩa không có chính sách, và không được dùng như bằng chứng chất lượng dịch vụ kém. Không có đủ căn cứ thì phần hạn chế ghi rõ chưa thể kết luận.

Từ phân tích đối thủ, AI đề xuất **ưu đãi và chính sách tạo khác biệt cho tour mới**. Mỗi đề xuất có căn cứ cạnh tranh, lợi ích cho khách, điều kiện cần kiểm tra, tour nguồn và nội dung để đại lý tự chỉnh sửa. Đại lý sửa trực tiếp tiêu đề/nội dung rồi chọn **Chọn dịch vụ này** hoặc **Chọn chính sách này**. Có thể sửa tiếp và **Cập nhật đề xuất đã chọn**, bỏ chọn từng dịch vụ hoặc chỉnh chính sách trong phần **Đề xuất đã chọn cho tour mới**.

Đổi lựa chọn đối thủ sẽ xóa nhận định cũ để phân tích lại, nhưng giữ các đề xuất đã chọn. Trước khi gọi AI, backend tìm lại tour, kiểm tra toàn bộ mã đã chọn vẫn thuộc danh sách công khai phù hợp và chỉ gửi dữ liệu của các tour đã chọn. Tour chuyển sang ẩn/tạm ngưng sau bước tìm sẽ bị từ chối thay vì tiếp tục dùng dữ liệu cũ.

Nút **Chọn tiêu chí cho tour mới** đưa các tiêu chí đang tham khảo vào phần ý tưởng, thay thế tiêu chí đã chọn trước đó nhưng giữ dịch vụ/chính sách. Nếu chưa chọn địa điểm nhưng mọi tour tham chiếu thuộc cùng một địa điểm, hệ thống dùng địa điểm đó; không tự chọn khi có nhiều địa điểm. Khi chỉ chọn số ngày, số đêm mặc định là số ngày trừ một để đại lý chỉnh lại. Ngày đi chỉ phục vụ tham khảo, không tự tạo đợt khởi hành.

Bấm **Tạo tour từ đề xuất** để chuyển sang biểu mẫu tạo tour, được điền sẵn tiêu chí, mức giảm, dịch vụ và chính sách đã chọn. Trang tạo/chỉnh sửa tour giữ đúng bốn bước nhập liệu, không chứa bảng phân tích hoặc tải JavaScript phân tích. Có thể chọn **Tạo tour mới** thông thường để bỏ qua bước nghiên cứu.

`POST /dai-ly/tour-research/prepare` kiểm tra dữ liệu được chọn và lưu tạm trong session riêng của đại lý, kèm mã chuyển tiếp dùng một lần. Biểu mẫu tạo tour chỉ nhận dữ liệu khi đại lý và mã chuyển tiếp đều khớp; dữ liệu được dùng trong lần hiển thị đó, không tự điền cho lần tạo tour sau. Không tạo bản ghi tour ở bước chuẩn bị, không chuyển thông tin chi phí hoặc quyền sở hữu từ client, và luôn chuẩn bị trạng thái nháp. Đại lý bổ sung giá trẻ em, lịch trình, ảnh và thông tin còn thiếu, rồi lưu nháp/gửi duyệt theo luồng hiện có. Không tự xuất bản tour hoặc thay đổi tour đang chỉnh sửa.

## Dữ liệu so sánh

- Chỉ tour đang nhận đặt, thuộc nền tảng hoặc đại lý đang hoạt động; loại toàn bộ tour của chính đại lý đang thao tác. Tour ẩn, chờ duyệt và tạm ngưng không tham gia so sánh.
- Giữ nguyên địa điểm, loại tour, số ngày/đêm và nơi khởi hành nếu đã chọn. Chưa xác định thời lượng thì tham khảo nhiều thời lượng, có nhãn riêng từng tour. Từ khóa điểm đến được đối chiếu theo cụm từ, không phân biệt dấu/chữ hoa. Bộ tiêu chí AI không tự lấy tên/giá từ các bước tạo tour.
- Tối đa năm tour, ưu tiên khớp từ khóa tên tour rồi mã tour tăng dần. Duyệt theo lô để không bỏ qua tour cũ chỉ vì nhiều tour mới không liên quan.
- Không chọn ngày: giá gốc người lớn của chương trình, có nhãn rõ chưa phải báo giá theo đợt. Chọn ngày: chỉ đợt đúng ngày, còn hạn đăng ký và còn chỗ; ưu tiên giá gốc riêng của đợt. Giá tham khảo không áp dụng mã giảm giá. Khách nhập đúng mã riêng của đợt khi đặt mới được giảm qua TourPricingService. Đợt còn đơn cũ chưa gắn lịch bị loại để chờ đối soát.
- Hệ thống chưa có dữ liệu cấu trúc về phụ thu bắt buộc và mọi dịch vụ bao gồm. Không khẳng định giá là trọn gói hoặc các tour có chất lượng tương đương. Mỗi tour có liên kết công khai, hoạt động/dịch vụ, chính sách và ngày cập nhật để đại lý kiểm tra.

## Gemini và chế độ dự phòng

`config/tour_insights.php` đọc `GEMINI_API_KEY` hiện có, cùng `GEMINI_TOUR_INSIGHTS_MODEL` (mặc định `gemini-2.5-flash`). Không đưa khóa vào JavaScript hoặc URL. Nếu môi trường có cache cấu hình, chạy `php artisan config:clear` sau khi thay cấu hình.

Chỉ thuộc tính dự kiến công khai của bản nháp và các căn cứ công khai được phép của tour đã chọn được gửi tới Gemini. Không gửi chi phí đại lý, dữ liệu booking, khách hàng, tài khoản, sổ thu/hoàn hoặc biên lợi nhuận. Mô hình phân tích và viết đề xuất; lọc tour, tính căn cứ và giá thực hiện bằng PHP. Mỗi ưu/nhược điểm phải dẫn tới khóa căn cứ có dữ liệu của chính tour đó. Nội dung căn cứ hiển thị được lấy lại từ database, không dùng trích dẫn do AI tự viết. Phản hồi phải bao phủ đúng từng tour đã chọn, không trùng hoặc thiếu tour; các danh sách, độ dài và mã nguồn đề xuất đều được kiểm tra. Backend tự bổ sung các mục còn thiếu dữ liệu dù AI bỏ sót.

Khi chưa có khóa, lỗi kết nối, câu trả lời bị cắt, JSON sai hoặc căn cứ không hợp lệ, giao diện ghi rõ **Phân tích theo quy tắc**. Chế độ này chỉ tổng hợp thông tin đã công bố, các mục còn thiếu và so sánh giá có điều kiện; không tự suy diễn điểm yếu về chất lượng. Không có tour phù hợp thì không gọi Gemini và không tạo phân tích. Endpoint `POST /dai-ly/tours/competitive-analysis` nhận `action=search|analyze` (mặc định analyze để tương thích), `reference_ids` là danh sách 1–5 mã không trùng khi chọn riêng đối thủ. Endpoint yêu cầu quyền đại lý, chống CSRF, giới hạn 12 lượt/phút và trả `Cache-Control: private, no-store`. Mã tour đang chỉnh sửa phải thuộc đại lý hiện tại.

Định dạng Gemini tham khảo [tài liệu structured output chính thức](https://ai.google.dev/gemini-api/docs/structured-output).

## Giá và chi phí

Giá dự kiến để phân tích = làm tròn xuống `giá gốc × (100 − t_sale) / 100`. Đây là giả định lập kế hoạch, không tự động áp dụng vào booking. Giá bán chỉ giảm khi khách nhập đúng mã gắn với đợt khởi hành, dùng `discount_percent` của đợt đó.

Lợi nhuận = giá bán − phí nền tảng hiện hành (làm tròn theo quy tắc booking) − chi phí gốc − chi phí ưu đãi do đại lý nhập. Biên lợi nhuận = lợi nhuận / giá bán.

Khi đã chọn số ngày, có đủ chi phí và giá tham chiếu, hệ thống thử mức giảm nguyên phần trăm để tiến gần giá trung vị, giữ mức lợi nhuận tối thiểu. Chưa chọn thời lượng thì không dùng giá của các tour khác thời lượng để đề xuất giảm giá. Chưa có chi phí, không có tour tham chiếu, hoặc không có mức giảm an toàn thì không đưa nút áp dụng giảm giá. Chi phí chỉ dùng trong lần phân tích, chưa lưu xuống database. Phép tính dành cho người lớn; mã của đợt áp dụng cả trẻ em nên cần kiểm tra riêng nhóm trẻ em khi cấu hình mức giảm. Khi chọn áp dụng, giá gốc đang tham khảo được điền cùng mức giảm để tránh áp dụng tỷ lệ cho giá khác. Giá riêng của đợt không bị ghi đè.

Trong phần ưu/nhược điểm của đối thủ, nhận định giá cao/thấp chỉ có căn cứ khi ít nhất hai tour đã chọn cùng số ngày/đêm, điểm khởi hành có công bố, loại tour và cơ sở giá. So sánh này vẫn chưa chứng minh chất lượng hoặc phạm vi dịch vụ tương đương. Bảng giá tham khảo phía trên và phép tính ưu đãi sử dụng danh sách tour tìm được, còn phân tích đối thủ chỉ sử dụng các tour đã chọn.

Sau khi chuyển sang biểu mẫu, dịch vụ đã chọn xuất hiện trong các trường hoạt động để lưu vào `t_activities`, chính sách điền vào `cancellation_policy`, mức giảm dự kiến điền vào `t_sale` để tham khảo. Đại lý phải cấu hình mã và tỷ lệ giảm riêng cho từng đợt nếu muốn mở ưu đãi thực tế. Hệ thống không tự xác nhận nhà cung cấp hoặc cấp ưu đãi nhóm mà cơ chế giá chưa hỗ trợ. Thay đổi điều kiện phân tích sẽ ẩn kết quả cũ; các đề xuất đại lý đã chọn vẫn nằm trong phần ý tưởng trên trang phân tích.

## Kiểm thử

Chạy trên SQLite trong bộ nhớ, không thay đổi database đang dùng:

```sh
APP_ENV=testing DB_CONNECTION=sqlite DB_DATABASE=:memory: MAIL_MAILER=array QUEUE_CONNECTION=sync PUBLIC_CONTENT_TRANSLATION_ENABLED=false php vendor/bin/phpunit tests/Feature/TourCompetitiveInsightTest.php tests/Feature/AgencyPortalTest.php tests/Feature/AdminTourManagementTest.php --do-not-cache-result
```

Các tình huống gồm phân quyền và cách ly đại lý; tìm trước không gọi AI; chỉ phân tích đối thủ đã chọn; trạng thái công khai thay đổi; giá cùng nhóm so sánh; phân biệt thiếu dữ liệu và nhược điểm; từ chối căn cứ giả hoặc thiếu tour; ngày, giá đợt và số chỗ; lợi nhuận sau phí; giới hạn dữ liệu gửi AI; phản hồi AI sai; lưu hoạt động và mức giảm qua luồng hiện có.
