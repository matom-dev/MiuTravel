from pathlib import Path
import re,hashlib

B=Path(__file__).resolve().parent
original=(B/'report_content.txt').read_text()
parts={int(m.group(1)):m.group(0) for m in re.finditer(r'^# CHƯƠNG (\d+) .*?(?=^# CHƯƠNG |\Z)',original,re.M|re.S)}

def section(n,key):
    pat=r'^## '+re.escape(key)+r'\b.*?(?=^## |\Z)'
    m=re.search(pat,parts[n],re.M|re.S)
    assert m,key
    return m.group(0).strip()

def retitle(text,title,level=2):
    return '#'*level+' '+title+'\n'+text.split('\n',1)[1]

def without_figures(text):
    return re.sub(r'^\{\{fig:ui_.*?\}\}\n?','',text,flags=re.M)

# Chapter 1 stays introductory; the proposed calendar is no longer a chapter section.
c1=parts[1].split('## 1.7 ')[0]
c1+='''## 1.7 Bố cục báo cáo

Báo cáo gồm năm chương: tổng quan đề tài; nghiên cứu công nghệ và công cụ; phân tích yêu cầu, cơ sở dữ liệu và giao diện; kết quả ứng dụng, thống kê và kiểm thử; kết luận và hướng phát triển. Các phụ lục cung cấp đặc tả ca sử dụng, từ điển dữ liệu, danh mục chức năng và hướng dẫn triển khai.
'''

c2=parts[2].replace('# CHƯƠNG 2 CƠ SỞ LÝ THUYẾT VÀ CÔNG NGHỆ','# CHƯƠNG 2 NGHIÊN CỨU CÔNG NGHỆ VÀ CÔNG CỤ')
c2=c2.split('## 2.9 ')[0]+'''## 2.9 Công nghệ giao diện và công cụ phát triển

HTML tổ chức cấu trúc trang, CSS quy định cách trình bày và JavaScript xử lý các tương tác trên trình duyệt. Giao diện Blade dùng lại các thành phần bố cục giữa các trang. Bootstrap là lựa chọn hỗ trợ bố trí biểu mẫu, bảng và thành phần giao diện trong định hướng công nghệ của bản báo cáo ban đầu [11]. Các tài nguyên giao diện cần được thống nhất để trang công khai, cổng đại lý và quản trị có cùng quy tắc hiển thị trạng thái.

Visual Studio Code được dùng làm công cụ soạn thảo mã nguồn theo định hướng tài liệu của đề tài. Composer phục vụ quản lý phụ thuộc PHP. phpMyAdmin hỗ trợ quan sát dữ liệu MySQL trong môi trường phát triển; công cụ mô hình hóa như StarUML hỗ trợ biểu diễn tác nhân, lớp và tương tác. Việc lựa chọn công cụ gắn với đầu ra cần tạo và thao tác cần kiểm tra, không làm thay đổi quy tắc nghiệp vụ của hệ thống.

{{table:tools}}

Các cấu hình nhạy cảm được đặt ở máy chủ và tách theo môi trường. Khi tái lập ứng dụng, phiên bản công nghệ phải được đối chiếu với tệp quản lý phụ thuộc và bản triển khai đang sử dụng. Công cụ dựng tài nguyên JavaScript chỉ cần thiết nếu dự án có cấu hình tương ứng; không tự bổ sung một bước cài đặt không tồn tại trong mã nguồn.

## 2.10 Kết luận chương

Đề tài lựa chọn Laravel và PHP cho xử lý phía máy chủ, Blade cùng các công nghệ web cho giao diện, MySQL hoặc MariaDB cho lưu trữ và Gemini, VNPay, email cho các tích hợp ngoài hệ thống. Các công cụ soạn thảo, quản lý phụ thuộc, quản trị dữ liệu và mô hình hóa hỗ trợ quá trình thực hiện. Giao dịch, khóa dữ liệu và phân quyền là cơ sở để thiết kế các luồng đặt tour và xử lý tiền ở chương tiếp theo.
'''

# Move implementation interactions into design, so Chapter 4 shows results rather than repeating architecture.
flows=[]
mapping=[('4.2','3.7.1 Tổ chức mã nguồn và kiểm soát yêu cầu'),('4.3','3.7.2 Thiết kế luồng đặt tour'),('4.4','3.7.3 Thiết kế chatbot và lịch sử hội thoại'),('4.5','3.7.4 Thiết kế thanh toán và đối soát'),('4.6','3.7.5 Thiết kế vận hành booking và sổ tiền'),('4.7','3.7.6 Thiết kế tổng hợp thống kê')]
for old,title in mapping:
    s=retitle(section(4,old),title,3)
    s=re.sub(r'^### 4\.5\.\d+ (.+)$',r'**\1**',s,flags=re.M)
    s=s.replace('Cài đặt luồng','Thiết kế luồng')
    flows.append(s)
c3=parts[3].replace('## 3.8 Thiết kế cơ sở dữ liệu','\n\n'+'\n\n'.join(flows)+'\n\n## 3.8 Thiết kế cơ sở dữ liệu')
c3=c3.split('## 3.10 ')[0]
principles=section(5,'5.1').split('\n',1)[1]
principles=re.sub(r'Các hình trong chương là mô phỏng.*?(?=\n\n|\Z)','',principles,flags=re.S)
c3+='''## 3.10 Thiết kế giao diện

### 3.10.1 Nguyên tắc tổ chức giao diện
'''+principles+'''

### 3.10.2 Danh mục các màn hình cần thiết

Danh mục bao phủ các nhóm người dùng và nghiệp vụ chính của hệ thống. Các thao tác thêm và cập nhật có thể dùng chung biểu mẫu; thao tác xóa, duyệt, xuất dữ liệu hoặc tải PDF được thể hiện trong màn hình quản lý hoặc chi tiết tương ứng. Mỗi màn hình được gắn mã UI để đối chiếu với vị trí ảnh minh chứng ở chương 4.

{{table:screen_catalog}}

### 3.10.3 Thiết kế giao diện khách truy cập và khách hàng

'''
for key in ['5.3','5.4','5.5']:
    c3+=without_figures(section(5,key)).split('\n',1)[1].strip()+'\n\n'
c3+='''Thông tin công khai của khách sạn và xe thuê được trình bày theo danh sách và trang chi tiết. Hồ sơ đại lý giúp khách xác định đơn vị cung cấp tour; danh sách bài viết và trang liên hệ hỗ trợ tìm hiểu dịch vụ. Các trang tài khoản được tách thành đăng ký, đăng nhập, khôi phục mật khẩu và hồ sơ cá nhân để người dùng hiểu mục đích của từng bước.

### 3.10.4 Thiết kế giao diện đại lý và quản trị

'''+without_figures(section(5,'5.6')).split('\n',1)[1].strip()+'''

Các màn hình quản lý nội dung sử dụng bố cục danh sách, bộ lọc và biểu mẫu thêm sửa nhất quán. Đại lý làm việc với tour, lịch, booking, hành khách và chứng từ trong phạm vi sở hữu. Quản trị quản lý nội dung, tài khoản, vai trò và quyền theo chức năng được cấp. Nhật ký thao tác được dùng để tra cứu khi có chức năng hiển thị tương ứng; việc dữ liệu nhật ký tồn tại không mặc nhiên tạo thêm một màn hình đã triển khai.

### 3.10.5 Dữ liệu nhập và trạng thái giao diện

Thông tin bắt buộc, dữ liệu không hợp lệ và kết quả xử lý cần được thể hiện ngay ở khu vực thao tác. Trong khi gửi một yêu cầu có ảnh hưởng đến tiền hoặc booking, giao diện cần hạn chế nhấn lặp; máy chủ vẫn phải kiểm tra lại để bảo vệ dữ liệu. Trạng thái rỗng, lỗi dịch vụ hoặc thiếu quyền phải được trình bày rõ để người dùng biết bước tiếp theo.

{{table:ui_rules}}

### 3.10.6 Liên kết giữa thiết kế và ảnh kết quả

Các vị trí ảnh ở chương 4 tương ứng với danh mục màn hình trong chương này. Ảnh cần thể hiện dữ liệu và thao tác thực tế của bản ứng dụng được đánh giá. Một màn hình chưa hiện thực hóa vẫn có thể được giữ trong phạm vi thiết kế và nêu ở hạn chế; không sử dụng hình thiết kế thay cho bằng chứng ứng dụng đang chạy.

## 3.11 Kết luận chương

Chương 3 đã xác định yêu cầu, tác nhân, quy tắc nghiệp vụ và mô hình ca sử dụng; đồng thời trình bày kiến trúc, các luồng tương tác, cơ sở dữ liệu và thiết kế giao diện. Các mã UC và UI giúp đối chiếu giữa chức năng, dữ liệu và kết quả quan sát. Những nội dung này là cơ sở để trình bày kết quả ứng dụng ở chương 4.
'''

c4='''# CHƯƠNG 4 KẾT QUẢ THỰC HIỆN

Chương này trình bày sản phẩm theo góc nhìn sử dụng, gồm môi trường chạy, giao diện theo vai trò, thanh toán, thống kê và kiểm thử. Mỗi giao diện được giải thích theo nhiệm vụ và dữ liệu cần quan sát. Các ảnh được chèn từ bản chạy thực tế để minh chứng cho kết quả đạt được.

Trong các ô chèn ảnh, thay dòng hướng dẫn bằng ảnh đặt cùng dòng với văn bản. Ảnh nên rộng không quá 16 cm, thể hiện rõ thông tin cần quan sát và sử dụng dữ liệu thử khi có thông tin cá nhân. Màn hình danh sách và biểu mẫu liên quan có thể chụp ghép trong cùng một hình nếu vẫn đọc được.

{{screenshots:all}}

## 4.7 Kịch bản trình diễn hoạt động của hệ thống

Kịch bản trình diễn liên kết các màn hình thành một luồng nghiệp vụ thống nhất. Một tour và một mã booking được sử dụng xuyên suốt để kiểm tra giá, trạng thái, tiền và báo cáo, tránh chỉ trình bày các màn hình độc lập. Các bước chỉ được xác nhận hoàn thành khi đã quan sát và ghi lại kết quả trên phiên bản được đánh giá.

{{table:demo}}

## 4.8 Kết quả kiểm thử và đánh giá

'''
testing=section(4,'4.8').split('\n',1)[1]
testing=testing.replace('Bản báo cáo ban đầu liệt kê sáu tình huống cơ bản ở trạng thái Đạt [11]. Do chưa có nhật ký, ảnh chụp kết quả hoặc mô tả môi trường đi kèm, các ghi nhận này chưa đủ để kết luận về bản tích hợp chatbot, đại lý và VNPay. Bảng dưới đây là bộ ca nghiệm thu với kết quả mong đợi; trạng thái Chưa ghi nhận có nghĩa cần chạy trên ứng dụng và lưu bằng chứng trước khi xác nhận.','Kết quả thực tế được ghi theo cùng phiên bản ứng dụng và bộ dữ liệu dùng để chụp giao diện. Bảng dưới đây cung cấp các ca kiểm thử cùng kết quả mong đợi. Ô Chưa ghi nhận được thay bằng kết quả quan sát và bằng chứng sau khi chạy từng ca; không suy ra trạng thái Đạt chỉ từ ảnh một màn hình hoặc từ sơ đồ thiết kế.')
c4+=testing+'''

## 4.9 Tổng kết kết quả thực hiện

Kết quả cần được đối chiếu giữa giao diện, dữ liệu lưu và hành vi của từng luồng. Ảnh giao diện chứng minh khả năng hiển thị và thao tác; kiểm thử xác định các quy tắc về quyền, chỗ trống, trạng thái và thanh toán có được thực hiện đúng hay không. Phần thống kê phải truy được đến booking và giao dịch đóng góp vào chỉ số.

Những chức năng chưa có minh chứng hoặc chưa hoàn thiện được phân biệt với các nội dung đã thực hiện. Việc tổng kết tập trung vào mục tiêu cốt lõi của đồ án và cung cấp cơ sở để lựa chọn các phần cần tiếp tục phát triển trong chương 5.
'''

c5='''# CHƯƠNG 5 KẾT LUẬN VÀ HƯỚNG PHÁT TRIỂN

## 5.1 Những nội dung đạt được

Đề tài đã xây dựng được mô hình tổng thể của nền tảng kết nối du lịch, từ tra cứu và tư vấn đến đặt tour, vận hành booking và thống kê. Các tác nhân, phạm vi dữ liệu và quy tắc xử lý được mô tả nhất quán qua ca sử dụng, sơ đồ tương tác và cấu trúc cơ sở dữ liệu. Thiết kế tách rõ tour, lịch khởi hành, booking, lần thanh toán và sổ thu hoàn tiền để thuận tiện đối chiếu.

Về kết quả ứng dụng, các nhóm giao diện và luồng trình diễn ở chương 4 là căn cứ đánh giá mức độ hoàn thành. Những chức năng được thực hiện và có kết quả kiểm tra cần được ghi nhận theo đúng phạm vi; các mục mới dừng ở thiết kế hoặc chưa có bằng chứng được tiếp tục phát triển. Việc hoàn thành đồ án không phụ thuộc vào việc hiện thực hóa toàn bộ chức năng mở rộng, mà cần chứng minh được giải pháp cho các mục tiêu trọng tâm.

{{table:evaluation}}

Qua quá trình thực hiện, kiến thức lập trình web, cơ sở dữ liệu và phân tích thiết kế được liên kết với bài toán thực tế. Cách tổ chức service và lịch sử trạng thái giúp tập trung quy tắc dùng chung và giải thích thay đổi dữ liệu. Việc phân biệt giá trị booking, tiền thực thu và doanh thu ghi nhận làm rõ ý nghĩa của kết quả thống kê.

## 5.2 Những nội dung chưa hoàn thiện và giới hạn

Trong phạm vi đề tài, khách sạn và xe thuê chủ yếu phục vụ cung cấp thông tin; chưa bao gồm đầy đủ quy trình đặt phòng hoặc tạo đơn thuê xe. Hoàn tiền VNPay và chi trả hoa hồng đại lý chưa được tự động hóa. Ghi nhận một khoản thu hoàn trong sổ không đồng nghĩa hệ thống đã phát lệnh chuyển tiền ngân hàng.

Chatbot phụ thuộc vào chất lượng dữ liệu tour, cách lựa chọn ngữ cảnh và khả năng phản hồi của Gemini. Hệ thống cần tiếp tục đánh giá câu trả lời trong những trường hợp dữ liệu thiếu, giá thay đổi hoặc yêu cầu vượt phạm vi. Những nội dung như tìm kiếm ngữ nghĩa, cá nhân hóa và chính sách lưu xóa hội thoại có thể được bổ sung ở giai đoạn sau.

Khả năng chịu tải, xử lý lỗi tích hợp và phục hồi dữ liệu cần được đánh giá bằng các phép thử có mô tả môi trường. Chỉ số thời gian phản hồi hoặc mức cải thiện kinh doanh chỉ có ý nghĩa sau khi có số liệu đo. Các chức năng khác chưa được hoàn thành ở bản ứng dụng dùng để báo cáo được ghi nhận theo kết quả thực tế, không coi toàn bộ danh mục thiết kế là phần đã triển khai.

## 5.3 Hướng phát triển

Trong giai đoạn tiếp theo, ưu tiên là hoàn thiện các luồng cốt lõi, kiểm thử cạnh tranh chỗ và kết quả thanh toán đến muộn, tối ưu giao diện màn hình nhỏ và cấu hình triển khai. Giám sát lỗi cùng sao lưu phục hồi giúp hỗ trợ sử dụng ổn định.

Về tư vấn, có thể bổ sung tìm kiếm ngữ nghĩa và xếp hạng tour theo nhu cầu, đồng thời dùng bộ câu hỏi chuẩn để đánh giá chatbot. Việc mở rộng AI vẫn giữ bước xác nhận giá, chỗ trống và giao dịch của hệ thống.

Về nghiệp vụ, có thể bổ sung quy trình hoàn tiền, chi trả đại lý và đối soát công nợ. Đặt khách sạn và thuê xe cần được phân tích riêng về giá, khả dụng và hủy. Cổng hướng dẫn viên, khách hàng thân thiết và cá nhân hóa được xem xét sau khi luồng đặt tour vận hành ổn định.

## 5.4 Kết luận

Đề tài đã hệ thống hóa bài toán kết nối du lịch từ nghiên cứu công nghệ, phân tích yêu cầu và thiết kế dữ liệu và giao diện đến trình bày kết quả. Phần hoàn thành được đánh giá theo minh chứng thực tế; các chức năng chưa triển khai được ghi nhận thành giới hạn và hướng phát triển. Các kết quả này là cơ sở để tiếp tục hoàn thiện sản phẩm sau đồ án.
'''

content='\n\n'.join([c1,c2,c3,c4,c5]).replace('Chương 6','Chương 5').replace('chương 6','chương 5')
assert len(re.findall(r'^# CHƯƠNG ',content,re.M))==5
assert '{{fig:ui_' not in content
(B/'report_content_5_chuong.txt').write_text(content)

builder=(B/'build_report.py').read_text()
retained=B.parent/'Bao_cao_tot_nghiep_Le_Toan_Trung.docx'
retained_hash=hashlib.sha256(retained.read_bytes()).hexdigest()
builder=builder.replace("REFERENCE = Path('/Users/macair2020/Documents/BM02_De cuong CT.docx')",f'REFERENCE = Path({str(retained)!r})')
builder=builder.replace('29940003fa2444ed694893d3a2a3558dc6a699605af8802a5b9cd967803a6eec',retained_hash)
builder=builder.replace("OUT = ROOT / 'Bao_cao_tot_nghiep_Le_Toan_Trung.docx'","OUT = ROOT / 'Bao_cao_tot_nghiep_Le_Toan_Trung_5_chuong.docx'")
builder=builder.replace("cache_path=BASE/'page_cache.json'","cache_path=BASE/'page_cache_5_chuong.json'")
builder=builder.replace("(BASE/'report_content.txt')","(BASE/'report_content_5_chuong.txt')")
builder=builder.replace("(BASE/'index_manifest.json')","(BASE/'index_manifest_5_chuong.json')")
builder=builder.replace("p.add_run('\\t'+str(num))", "p.add_run('\\t')\n    field(p,'PAGEREF '+item['bookmark']+' \\\\h',str(num))")
builder=builder.replace('ui=create_ui()','ui=BASE/\'ui\'\nfrom screens_5_chuong import GROUPS, SCREENS')
builder=builder.replace("DATA={}\n",'''DATA={}
''')
needle='# Cover derived from the supplied outline.'
addition='''
data('tools','Công nghệ và công cụ phục vụ đề tài',['Nhóm','Công nghệ hoặc công cụ','Vai trò'],[
['Phía máy chủ','PHP và Laravel','Xử lý yêu cầu, xác thực, nghiệp vụ và trả dữ liệu'],
['Giao diện','Blade, HTML, CSS, JavaScript, Bootstrap','Tổ chức trang, biểu mẫu, bảng và tương tác'],
['Lưu trữ','MySQL hoặc MariaDB','Dữ liệu quan hệ, giao dịch và ràng buộc toàn vẹn'],
['Soạn thảo','Visual Studio Code','Soạn thảo và tổ chức mã nguồn dự án'],
['Phụ thuộc','Composer; công cụ tài nguyên nếu dự án có','Quản lý thư viện và tái lập môi trường'],
['Dữ liệu và mô hình','phpMyAdmin, StarUML','Quan sát dữ liệu và mô tả thiết kế'],
['Tích hợp','Gemini, VNPay, dịch vụ email','Tư vấn, thanh toán và thông báo']],[3.0,6.2,7.3])
data('screen_catalog','Danh mục màn hình và nội dung thiết kế',['Mã','Màn hình','Mục đích'],[[s['id'],s['title'],s['purpose']] for s in SCREENS],[1.5,6.5,8.5],10.5)
data('ui_rules','Dữ liệu nhập và phản hồi cần có trên giao diện',['Nhóm giao diện','Dữ liệu hoặc điều kiện','Phản hồi cần thể hiện'],[
['Tìm tour','Bộ lọc hợp lệ, khoảng giá và thời lượng phù hợp','Giữ lọc khi chuyển trang; thông báo khi rỗng'],
['Chatbot','Câu hỏi không rỗng, tối đa 2.000 ký tự','Trạng thái xử lý và dự phòng khi AI lỗi'],
['Tài khoản','Email hợp lệ, mật khẩu và xác nhận','Lỗi tại trường nhập; không lộ mật khẩu'],
['Đặt tour','Lịch mở, còn chỗ, nhóm khách hợp lệ','Tóm tắt giá, chính sách và kết quả tạo đơn'],
['Tour và lịch','Đúng đại lý, ngày đi về và sức chứa','Lỗi quyền hoặc điều kiện; không tự xuất bản'],
['Thu hoàn tiền','Số tiền dương, chứng từ không trùng, đúng hạn mức','Hiển thị số dư và kết quả ghi sổ'],
['Thống kê','Phạm vi dữ liệu và kỳ báo cáo hợp lệ','Nhãn chỉ số, trường thời gian và dữ liệu rỗng']],[3.4,6.5,6.6],10.5)
data('demo','Kịch bản trình diễn từ chuẩn bị tour đến thống kê',['Bước','Thao tác trình diễn','Dấu hiệu cần quan sát'],[
['1','Đại lý chuẩn bị tour và lịch; quản trị cho phép nhận đặt','Tour được công khai, lịch có giá và sức chứa'],
['2','Khách tìm tour hoặc hỏi chatbot rồi mở trang chi tiết','Kết quả phù hợp bộ lọc hoặc câu hỏi'],
['3','Khách đăng nhập, chọn lịch và tạo booking','Mã đơn, giá chụp và trạng thái ban đầu được lưu'],
['4','Thực hiện thanh toán sandbox hoặc ghi khoản thu hợp lệ','Payment hoặc chứng từ liên kết đúng booking'],
['5','Người có quyền xử lý booking theo điều kiện','Trạng thái và lịch sử thay đổi nhất quán'],
['6','Mở thống kê đúng phạm vi và kỳ','Chỉ số đối chiếu được đến đơn và giao dịch đã trình diễn']],[1.3,7.7,7.5])

def screenshot_slot(s):
    heading(s['subsection']+' '+s['title'],3)
    p=para(s['purpose']+' '+s['capture'],'Report Small')
    p.paragraph_format.keep_with_next=True
    table=d.add_table(rows=1,cols=1);table.alignment=WD_TABLE_ALIGNMENT.CENTER;table.autofit=False
    table.columns[0].width=Cm(16.3)
    row=table.rows[0];row.height=Cm(7.9)
    from docx.enum.table import WD_ROW_HEIGHT_RULE
    row.height_rule=WD_ROW_HEIGHT_RULE.AT_LEAST
    row._tr.get_or_add_trPr().append(xml('w:cantSplit'))
    cell=row.cells[0];cell.width=Cm(16.3);cell.vertical_alignment=WD_CELL_VERTICAL_ALIGNMENT.CENTER
    borders=xml('w:tcBorders')
    for edge in ['top','left','bottom','right']:borders.append(xml('w:'+edge,val='single',sz='4',color='D9D9D9'))
    cell._tc.get_or_add_tcPr().append(borders)
    p=cell.paragraphs[0];p.alignment=WD_ALIGN_PARAGRAPH.CENTER
    p.paragraph_format.first_line_indent=Cm(0);p.paragraph_format.keep_with_next=True
    p.paragraph_format.line_spacing=1
    r=p.add_run('Chèn ảnh '+s['id']+' tại đây');r.font.size=Pt(11);r.italic=True;r.font.color.rgb=RGBColor.from_string('777777')
    fignum[chapter]=fignum.get(chapter,0)+1
    caption(f'Hình {chapter}.{fignum[chapter]} Giao diện '+s['title'][0].lower()+s['title'][1:],'figure')

def screenshot_groups():
    for group_id,title,intro,items in GROUPS:
        # Each group opens on a new page, with at most two image slots per page.
        p=heading(title,2);p.paragraph_format.page_break_before=group_id!='runtime'
        if group_id=='runtime':
            prose('Môi trường tham chiếu được trình bày dưới đây. Phiên bản thực tế được xác định theo bản ứng dụng dùng để chạy thử và chụp ảnh. Khóa tích hợp và mật khẩu được quản lý ở máy chủ.')
            name,headers,rows,widths,size=DATA['environment'];tbl(name,headers,rows,widths,size)
            prose('Các minh chứng chạy và dữ liệu được bố trí ở trang tiếp theo; chúng cần thuộc cùng một môi trường thử.')
            d.add_page_break()
        else:
            p=para(intro,'Report Small');p.paragraph_format.space_after=Pt(5)
        subset=[s for s in SCREENS if s['group']==group_id]
        for i,s in enumerate(subset):
            if i and i%2==0:d.add_page_break()
            screenshot_slot(s)

'''
builder=builder.replace(needle,addition+'\n'+needle)
builder=builder.replace("if kind=='table':","if kind=='screenshots':\n                    screenshot_groups()\n                elif kind=='table':")
builder=builder.replace("else:prose(block)","elif block.startswith('**') and block.endswith('**'):\n            para(block[2:-2],'Report Appendix')\n        else:prose(block)")
builder=builder.replace('Kết quả trình bày gồm mô hình yêu cầu và kiến trúc, 26 ca sử dụng trọng tâm, danh mục 93 chức năng bổ trợ, từ điển 33 bảng với 347 cột, thiết kế giao diện và bộ ca kiểm thử.', 'Kết quả trình bày được tổ chức thành năm chương, gồm tổng quan, nghiên cứu công nghệ và công cụ, phân tích thiết kế, kết quả thực hiện và kết luận. Phần phân tích có 26 ca sử dụng trọng tâm, danh mục 93 chức năng bổ trợ, từ điển 33 bảng với 347 cột cùng thiết kế giao diện; chương kết quả bố trí ảnh ứng dụng, thống kê và kiểm thử.')
builder=builder.replace("'headings':len(entries)","'screenshot_slots':len(SCREENS),'chapters':5,'headings':len(entries)")
(B/'build_report_5_chuong.py').write_text(builder)
print('Prepared five-chapter report content and builder')
