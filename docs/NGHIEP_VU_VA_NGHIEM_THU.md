# Quy tắc nghiệp vụ và nghiệm thu Miu Travel

Các thay đổi tập trung vào chọn tour đúng nhu cầu, bảo vệ chỗ khi có yêu cầu đồng thời và tránh phân công nhân sự trùng ngày. Giá trong tư vấn và khi tạo đơn cùng đi qua TourPricingService.

## Chọn tour theo nhu cầu

TravelIntentService chuẩn hóa câu hỏi tiếng Việt có dấu hoặc không dấu và lưu nhu cầu vào chat_messages.travel_context. Ngữ cảnh được giới hạn theo tài khoản khách hàng hoặc cookie khách; tài khoản khác không kế thừa nhu cầu đó. Câu tiếp nối cập nhật thông tin vừa thay đổi. Câu hỏi du lịch tổng quát tiếp tục đi qua Gemini và không xóa nhu cầu chọn tour đã có.

Điều kiện được kiểm tra trước khi xếp hạng: tour đang nhận đặt, đại lý hoạt động, lịch mở và chưa quá hạn, đúng điểm đến/thời lượng/ngày đã nêu, đủ chỗ cho mọi nhóm tuổi và không vượt ngân sách. Đợt còn đơn cũ chưa gắn lịch được chặn để đối soát. Tour tạm ngưng, ẩn, hết chỗ hoặc đóng đăng ký không được đề xuất như một lựa chọn đặt được.

Ngân sách có hai cách hiểu: tổng cả nhóm hoặc bình quân mỗi người. Chưa rõ cách tính thì hỏi lại. Ngân sách bình quân được nhân với tổng khách để so với tổng tiền nhóm; giá từng người có thể khác do nhóm tuổi. Khi thiếu ngày hoặc thời lượng, hệ thống nói rõ điều kiện đó chưa được giới hạn. Ngày tương đối dùng múi giờ Asia/Ho_Chi_Minh. Ngày sai hoặc mốc như Tết/cuối tuần chưa rõ được yêu cầu nhập lại. Bộ phân tích hiện dùng quy tắc tiếng Việt, chưa phải mô hình embedding hay bộ hiểu mọi cách diễn đạt.

| Nhóm | Tuổi được dùng để tư vấn | Đơn giá |
|---|---|---|
| Người lớn | Trên 12 tuổi | Giá người lớn của đợt |
| Trẻ em | Từ 6 đến hết 12 tuổi | Giá trẻ em của đợt |
| Trẻ nhỏ | Từ 2 đến dưới 6 tuổi | 50% giá trẻ em, làm tròn xuống từng đơn giá |
| Sơ sinh | Dưới 2 tuổi | 25% giá trẻ em, làm tròn xuống từng đơn giá |

Mọi hành khách chiếm một chỗ. Khi người dùng nói một số người mà không nêu trẻ em, số đó được ghi vào nhóm người lớn và được trình bày lại trong báo giá. Nhắc trẻ em chưa có tuổi thì phải hỏi lại. Giá gốc riêng của đợt được ưu tiên; nếu chưa có thì dùng giá gốc của tour. Mỗi đợt có tối đa một `discount_code` và `discount_percent` riêng (1–100%); mã không phân biệt chữ hoa/thường, duy nhất giữa các đợt. Không nhập mã thì dùng giá gốc. Khách phải nhập đúng mã của đợt đã chọn và bấm Áp dụng; máy chủ kiểm tra mã, lịch và tình trạng nhận đặt. Đổi lịch sẽ kiểm tra lại mã. Mã sai đợt, bị xóa hoặc đợt đóng đăng ký không được giảm. `t_sale` chỉ còn là mức dự kiến để lập kế hoạch, không áp dụng vào giá bán. Giá sau mã làm tròn xuống từng đơn giá trước khi tính giá trẻ nhỏ và sơ sinh. Trang chi tiết, lịch khởi hành, biểu mẫu đặt, tư vấn và tạo đơn cùng dùng TourPricingService. Khi tạo đơn, máy chủ kiểm tra lại mã dưới khóa đợt, bỏ qua đơn giá và mức giảm do client gửi. Đơn lưu mã, tỷ lệ, số tiền giảm và đơn giá sau giảm; thanh toán dùng tổng tiền của đơn. Đơn đã tạo giữ nguyên giá và ưu đãi đã lưu khi cấu hình đợt thay đổi. Tổng tiền là tổng số lượng nhân đơn giá nguyên của từng nhóm, không lấy giá người lớn nhân toàn bộ khách.

Ngoài mã riêng của đợt, đại lý có thể bật chương trình **Khách hàng quay lại** để tự động cấp mã cá nhân sau mỗi số chuyến hoàn tất. Mã chỉ dành cho tài khoản nhận, dùng một lần cho tour của đại lý cấp mã, còn hạn và không cộng dồn. Khách xem mã trong thông báo, email hoặc **Mã giảm giá của tôi**. Cấp mã và sử dụng mã được chống lặp; việc áp dụng thử không tiêu thụ mã, tạo đơn lỗi không làm mất mã. Xem [cấu hình, cách đếm chuyến và vận hành](KHACH_HANG_QUAY_LAI.md).

Thống kê trạng thái của đại lý đếm riêng Chờ xử lý, Đã xác nhận, Đã thanh toán, Hoàn tất và Đã hủy; không gộp đơn hoàn tất vào Đã xác nhận. Phạm vi đại lý dựa trên `book_tours.agency_id` lưu khi đặt, không dựa trên chủ sở hữu hiện tại của tour. Trang admin hiển thị đối chiếu tổng đơn hoàn tất bằng tổng theo từng đại lý, đơn chưa gắn đại lý trên đơn nhưng tour hiện thuộc đại lý, và đơn nền tảng. Bộ lọc **Đơn vị của đơn đặt** trong Quản lý Đặt Tour và nhãn trên từng đơn giúp kiểm tra phần chênh lệch. Việc đối chiếu không thay đổi đại lý, phí, doanh thu, quyền xem hay quyền lợi khách hàng của các đơn cũ. Chuyển tour sang đại lý khác không tự chuyển lịch sử đơn đặt.

Sau khi lọc, điểm là `60 × khớp sở thích + 25 × tỷ lệ ngân sách còn dư + 15 / (1 + số ngày tới khởi hành)`. Không nêu ngân sách thì thành phần ngân sách bằng 0. Bằng điểm thì ưu tiên tổng giá thấp rồi mã đợt nhỏ hơn. Đây là tiêu chí minh bạch để thử nghiệm, chưa tối ưu bằng hành vi khách hàng. Mỗi gợi ý có lý do, ngày đi/về, tổng tiền và liên kết mang lịch cùng số khách. Khi tạo đơn, toàn bộ điều kiện được đọc lại. Lịch sử gợi ý được dựng theo dữ liệu hiện hành để không giữ thẻ giá/chỗ đã hết hiệu lực.

```mermaid
flowchart LR
    A[Câu hỏi và ngữ cảnh riêng] --> B[Chuẩn hóa nhu cầu]
    B --> C{Thông tin rõ?}
    C -- Chưa --> D[Hỏi lại]
    D --> B
    C -- Rồi --> E[Lọc điều kiện và tính giá nhóm]
    E --> F[Xếp hạng và giải thích]
    F --> G[Biểu mẫu có lịch và số khách]
    G --> H[Khóa và kiểm tra lại khi đặt]
```

## Giữ chỗ và thanh toán

payment_method, hold_expires_at và hold_expired_at được thêm vào booking. Đơn online mới giữ chỗ 15 phút, đơn thanh toán sau 24 giờ. Xác nhận một đơn thanh toán sau còn hạn bắt đầu lại thời hạn xử lý 24 giờ. Xác nhận đơn online không kéo dài hạn 15 phút. Các giá trị ở config/booking.php.

Đơn đã thanh toán/hoàn tất luôn chiếm chỗ. Đơn chờ chỉ chiếm chỗ khi hạn còn hiệu lực hoặc thuộc dữ liệu cũ có hạn NULL. Ghi thành công một khoản thu trực tiếp sẽ bỏ thời hạn tự hủy để nhân viên xử lý; tác vụ cũng bảo vệ đơn đã có khoản thu. Hết hạn nhưng tác vụ chưa chạy vẫn phải trả chỗ trong mọi phép tính khả dụng.

Tác vụ bookings:expire-holds chạy mỗi phút, khóa lại dữ liệu, kiểm tra tiền/trạng thái rồi hủy đơn và ghi lịch sử. Chạy lặp không thêm lịch sử. Thứ tự khóa cho thao tác chỗ/tiền là tour, booking rồi payment. Mở thanh toán online không đặt hạn vượt hạn giữ chỗ; bấm lại không gia hạn. Đơn có khoản thu trực tiếp được hướng tới nhân viên thay vì thu lại toàn bộ qua VNPay.

Kết quả thanh toán sau khi chỗ được giải phóng vào review, không tự mở lại đơn. VNPay return và IPN kiểm tra chữ ký, tham chiếu, số tiền và chống ghi nhận lặp. Giao dịch thật và hoàn tiền ngân hàng được người vận hành đối soát; ghi sổ không phát lệnh chuyển tiền.

## Phân công hướng dẫn viên

GuideSchedulingService kiểm tra vai trò, hoạt động và khoảng ngày. Hai khoảng giao nhau khi `ngày_đi_A <= ngày_về_B` và `ngày_về_A >= ngày_đi_B`. Ngày chung tính là trùng do hệ thống quản lý theo ngày. Tạm ẩn lịch bán không giải phóng nhân sự.

Phân công riêng được ưu tiên; để trống toàn bộ sẽ kế thừa nhân sự chung của tour. Kiểm tra chạy khi thêm/sửa lịch, đổi nhân sự riêng và đổi nhân sự mặc định. Hướng dẫn viên được khóa theo mã tăng dần; xung đột được kiểm tra bằng phép đọc có khóa trong cùng giao dịch. Giao dịch hỗ trợ thử lại khi deadlock. Khi lỗi, dữ liệu cũ được giữ và thông báo gắn với biểu mẫu, không tiết lộ tour hoặc hành khách của đại lý khác.

## Tái lập kiểm chứng

```sh
APP_ENV=testing DB_CONNECTION=sqlite DB_DATABASE=:memory: MAIL_MAILER=array QUEUE_CONNECTION=sync PUBLIC_CONTENT_TRANSLATION_ENABLED=false TRAVEL_EVIDENCE_PATH=docs/evidence/travel-evaluation.json php vendor/bin/phpunit --do-not-cache-result --log-junit docs/evidence/phpunit.xml
```

Bộ tests/Fixtures/travel_queries.json có 45 tình huống gán nhãn: câu tiếp nối, trẻ em, ngân sách, ngày sai và không có tour. Bộ đánh giá dùng mốc 30/11/2026 và catalog 13 tour. Precision so sánh ba kết quả đầu ở các câu có lựa chọn phù hợp. Baseline là findSuggestions bằng từ khóa của phiên bản trước, lấy ba tour mới nhất; không đo năng lực sinh câu trả lời của Gemini.

Để thử InnoDB, tạo database rỗng riêng tên codex_tour_acceptance_<tên_lần_chạy>, đặt biến kết nối theo máy, rồi chạy:

```sh
APP_ENV=testing DB_CONNECTION=mysql DB_DATABASE=codex_tour_acceptance_example MAIL_MAILER=array QUEUE_CONNECTION=sync PUBLIC_CONTENT_TRANSLATION_ENABLED=false php artisan migrate --force
APP_ENV=testing DB_CONNECTION=mysql DB_DATABASE=codex_tour_acceptance_example MAIL_MAILER=array QUEUE_CONNECTION=sync PUBLIC_CONTENT_TRANSLATION_ENABLED=false php scripts/verify_travel_workflows.php
```

Script dùng 20 tiến trình tranh một chỗ, hai tiến trình phân công cùng hướng dẫn viên, 10 callback cho một thanh toán, hai tiến trình tranh giữa hết hạn và callback, rồi 20 tiến trình truy xuất mỗi tiến trình năm lần sau một lần làm nóng. Nó tạo dữ liệu trong database riêng, không xóa bảng. Kết quả có phiên bản máy chủ, kích thước dữ liệu, số yêu cầu thành công, p50/p95 và lỗi. Phép đo chỉ gồm bộ chọn và truy vấn DB, không gồm HTTP, dựng giao diện, Gemini hoặc mạng; không suy rộng ra toàn website.

Ảnh trình duyệt tái lập bằng scripts/prepare_travel_preview.php, server riêng ở cổng 8877 dùng database nghiệm thu, và scripts/capture_travel_preview.cjs với Playwright. Script không dùng tài khoản thật. Mật khẩu ngẫu nhiên nằm trong storage/app/travel-preview.json có quyền 0600. Ảnh ở bao_cao_tot_nghiep/work/travel-preview. Kiểm tra gồm thẻ gợi ý, câu tiếp nối, hỏi tuổi, di động, giữ tham số qua đăng nhập và lỗi trùng hướng dẫn viên.

## Kịch bản trình diễn

1. Hỏi “Hai người lớn đi Huế 3 ngày, tổng ngân sách 6 triệu”; giải thích lọc và xếp hạng.
2. Nhắn “đổi thành 3 người”; đối chiếu tổng 6 triệu của tour mẫu phù hợp.
3. Nhắc thêm trẻ em chưa rõ tuổi để thấy hệ thống hỏi lại trước khi báo giá.
4. Mở gợi ý, đăng nhập và kiểm tra lịch/số khách còn nguyên. Tạo đơn rồi đối chiếu giá lưu với giá tư vấn.
5. Dùng kiểm thử thời gian để hết hạn, kiểm tra số chỗ và lịch sử; đối chiếu payment review khi callback muộn.
6. Phân công cùng hướng dẫn viên cho hai chuyến giao nhau; kiểm tra lỗi và dữ liệu không đổi.
7. Mở kết quả PHPUnit, 45 câu hỏi và thử InnoDB; phân biệt dịch vụ giả lập với sandbox/merchant và phản hồi Gemini thật.

## Hồ sơ kết quả

- docs/evidence/phpunit.xml: kiểm thử chức năng và hồi quy.
- docs/evidence/travel-evaluation.json: câu hỏi, kỳ vọng, kết quả, điểm và thời gian truy xuất.
- docs/evidence/mysql-concurrency.json: tranh chấp chỗ, hướng dẫn viên, callback và tải.
- docs/evidence/browser-preview.json: kiểm tra trình duyệt và danh sách ảnh.
- scripts/update_thesis_report.py: bổ sung nội dung và kết quả vào Word 5 chương, giữ bản gốc.

Trước vận hành thật cần xác nhận cấu hình merchant VNPay, giao dịch sandbox, chất lượng Gemini trên câu hỏi mở và scheduler/queue trên máy chủ triển khai.

## Cấu hình mã theo đợt

Trong phần Đợt khởi hành của quản trị hoặc đại lý, nhập Mã giảm giá của đợt và Mức giảm của mã (%). Mã gồm 3–40 chữ, số, dấu gạch ngang hoặc gạch dưới. Để trống mã và nhập 0% để tắt ưu đãi. Mã có hiệu lực khi đợt còn mở nhận đặt; không cộng dồn mã giữa các đợt. Không tự tạo mã hay sao chép mức dự kiến của tour cho các đợt đang có.

Migration `2026_12_03_000001_add_departure_discount_codes.php` chỉ thêm cột: các đợt cũ mặc định chưa có mã; đơn cũ giữ nguyên đơn giá đã lưu.
