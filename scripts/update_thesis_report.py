"""Update the five-chapter thesis from measured evidence; keep the source DOCX.

Run with the bundled document Python. Use --refresh-fields PDF after rendering
to refresh cached PAGEREF page numbers, then render the output again.
"""
from pathlib import Path
from copy import deepcopy
import argparse
import json
import re
import xml.etree.ElementTree as ET
from docx import Document
from docx.shared import Cm, Pt, RGBColor
from docx.enum.text import WD_ALIGN_PARAGRAPH, WD_TAB_ALIGNMENT, WD_TAB_LEADER
from docx.enum.table import WD_TABLE_ALIGNMENT, WD_CELL_VERTICAL_ALIGNMENT
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from PIL import Image, ImageDraw, ImageFont

ROOT = Path(__file__).resolve().parents[1]
REPORT = ROOT / 'bao_cao_tot_nghiep'
BASE = REPORT / 'Bao_cao_tot_nghiep_Le_Toan_Trung_5_chuong.docx'
OUT = REPORT / 'Bao_cao_tot_nghiep_Le_Toan_Trung_hoan_thien_nghiep_vu.docx'
WORK = REPORT / 'work' / 'travel-preview'
parser = argparse.ArgumentParser()
parser.add_argument('--refresh-fields', type=Path)
args = parser.parse_args()

def norm(s):
    return re.sub(r'\s+', '', s).replace('\u00ad', '')

if args.refresh_fields:
    from pypdf import PdfReader
    d = Document(OUT)
    pages = [p.extract_text() for p in PdfReader(args.refresh_fields).pages]
    body = max(i for i, text in enumerate(pages) if norm('CHƯƠNG 1 TỔNG QUAN VỀ ĐỀ TÀI') in norm(text))
    targets = {}
    for p in d.paragraphs:
        for bookmark in p._p.xpath('./w:bookmarkStart'):
            if p.style.name != 'Report TOC':
                targets[bookmark.get(qn('w:name'))] = p.text
    changed = 0
    for p in d.paragraphs:
        instructions = p._p.xpath('.//w:instrText')
        match = next((re.search(r'PAGEREF\s+(\S+)', i.text or '') for i in instructions if 'PAGEREF' in (i.text or '')), None)
        if not match or match[1] not in targets:
            continue
        label = targets[match[1]]
        hits = [i for i, text in enumerate(pages) if norm(label) in norm(text)]
        if not hits:
            continue
        value = str(max(hits) - body + 1)
        in_result = False
        written = False
        for run in p._p.xpath('./w:r'):
            for char in run.xpath('./w:fldChar'):
                kind = char.get(qn('w:fldCharType'))
                if kind == 'separate':
                    in_result = True
                elif kind == 'end':
                    in_result = False
            if in_result:
                for text in run.xpath('./w:t'):
                    new = value if not written else ''
                    changed += text.text != new
                    text.text = new
                    written = True
    d.save(OUT)
    print(json.dumps({'cached_fields_changed': changed}))
    raise SystemExit

evaluation = json.loads((ROOT / 'docs/evidence/travel-evaluation.json').read_text())
concurrency = json.loads((ROOT / 'docs/evidence/mysql-concurrency.json').read_text())
browser = json.loads((ROOT / 'docs/evidence/browser-preview.json').read_text())
suite = ET.parse(ROOT / 'docs/evidence/phpunit.xml').getroot().find('testsuite')
assert evaluation['passed'] == evaluation['cases'] and concurrency['passed'] and browser['passed']
assert int(suite.get('failures')) == 0 and int(suite.get('errors')) == 0
test_count, assertions = int(suite.get('tests')), int(suite.get('assertions'))
d = Document(BASE)

replacements = {
    'Kết quả trình bày được tổ chức thành năm chương':
        f'Báo cáo gồm năm chương, trình bày tổng quan, công nghệ, phân tích thiết kế, kết quả và kết luận. Phiên bản hoàn thiện đã chạy đạt {test_count} ca tự động với {assertions} phép xác nhận và 45 tình huống tư vấn gán nhãn. Thử đồng thời trên InnoDB xác nhận chỉ một yêu cầu nhận chỗ cuối, chỉ một phân công cùng hướng dẫn viên được chấp nhận và callback gửi lặp không ghi nhận thêm thanh toán. Các kết quả này áp dụng cho dữ liệu thử đã mô tả; tích hợp merchant và chất lượng tư vấn mở của Gemini cần được kiểm tra riêng.',
    'Chỗ còn lại phải được tính từ các booking chưa hủy':
        'Chỗ còn lại được tính từ các booking còn hiệu lực giữ chỗ. Đơn đã hủy hoặc đã quá hạn mà chưa có tiền không chiếm chỗ, kể cả khi tác vụ nền chưa cập nhật trạng thái. Đơn đã thanh toán, hoàn tất, có khoản thu hoặc thuộc dữ liệu cũ chưa có hạn vẫn được bảo vệ. Cùng một quy tắc được dùng cho trang tour, tư vấn và bước tạo đơn.',
    'ChatController xác định người dùng hoặc cookie phiên khách':
        'ChatbotController xác định tài khoản khách hàng hoặc cookie khách trước khi lấy lịch sử. Tin trống hoặc dài hơn 2.000 ký tự bị từ chối. TravelIntentService chuẩn hóa nhu cầu chọn tour và lưu ngữ cảnh riêng trong chat_messages.travel_context. Khi thông tin đủ rõ, TourRecommendationService lọc đợt khởi hành, tính giá và xếp hạng bằng dữ liệu hệ thống. Câu hỏi du lịch tổng quát tiếp tục được cung cấp ngữ cảnh để Gemini trả lời; việc lựa chọn lịch và xác nhận giá không phụ thuộc nội dung mô hình sinh ra.',
    'Hệ thống chỉ khởi tạo thanh toán cho booking thuộc khách':
        'Hệ thống khởi tạo thanh toán cho booking thuộc khách, có tổng tiền dương, chưa thanh toán và còn hạn giữ chỗ. Sau khi kiểm tra cấu hình, ứng dụng khóa theo thứ tự tour, booking rồi payment. Yêu cầu đang còn hiệu lực được dùng lại; việc bấm lại không gia hạn giữ chỗ. Hạn thanh toán online tối đa 15 phút và không vượt hạn giữ chỗ. Đơn đã có khoản thu trực tiếp được nhân viên xử lý phần còn lại để tránh thu hai lần.',
    'IPN và return sử dụng chung cơ chế xác thực kết quả.':
        'IPN và return dùng chung cơ chế xác thực kết quả: kiểm tra chữ ký và tham số, tìm giao dịch, khóa tour rồi booking và payment, đối chiếu số tiền cùng trạng thái. Kết quả gửi lại không thêm tiền hoặc lịch sử. Thành công đến sau khi giữ chỗ hết hạn hoặc booking đã hủy được lưu vào review để đối soát; hệ thống không tự khôi phục chỗ đã giải phóng.',
    'Kết quả thực tế được ghi theo cùng phiên bản ứng dụng':
        f'Bộ kiểm thử tự động của phiên bản hoàn thiện đã chạy đạt {test_count} ca với {assertions} phép xác nhận trên PHP 8.5.2 và SQLite trong bộ nhớ. Bộ 45 tình huống tư vấn gán nhãn, thử đồng thời trên MariaDB 10.4.28 và kiểm tra trình duyệt cung cấp bằng chứng bổ sung. Các mã E1 đến E4 lần lượt chỉ hồ sơ PHPUnit, bộ câu hỏi, thử InnoDB và ảnh trình duyệt trong kho mã. Trạng thái ở bảng dưới được ghi theo đúng phạm vi bằng chứng; kiểm thử dịch vụ giả lập không thay thế giao dịch thật.',
    'Mục tiêu đề xuất cho tra cứu phổ biến là p95':
        f'Thử tải bộ chọn tour trên MariaDB 10.4.28 dùng {concurrency["tour_count"]} tour, {concurrency["schedule_count"]} lịch và {concurrency["booking_count"]} booking; máy MacBookAir9,1 có 8 luồng CPU, RAM 8 GB và PHP 8.5.2. Hai mươi tiến trình chạy đồng thời, mỗi tiến trình làm nóng một lần rồi đo năm lần, tạo 100 mẫu. p95 đo được là {concurrency["retrieval_load"]["p95_ms"]:.3f} ms. Phép đo chỉ gồm truy xuất và xếp hạng trong service, chưa gồm HTTP, dựng giao diện, Gemini và độ trễ mạng; kết quả này không chứng minh thời gian phản hồi toàn website.',
    'Chatbot phụ thuộc vào chất lượng dữ liệu tour, cách lựa chọn ngữ cảnh':
        'Luồng chọn tour đã có chuẩn hóa nhu cầu bằng quy tắc tiếng Việt, lọc điều kiện và xếp hạng có giải thích. Kết quả đánh giá hiện giới hạn ở bộ 45 tình huống và catalog thử 13 tour. Những câu diễn đạt ngoài quy tắc, ngôn ngữ khác và chất lượng trả lời mở của Gemini cần được đánh giá riêng. Tìm kiếm ngữ nghĩa, học trọng số từ hành vi và chính sách lưu xóa hội thoại là hướng phát triển tiếp theo.',
    'Trong giai đoạn tiếp theo, ưu tiên là hoàn thiện các luồng cốt lõi':
        'Phiên bản hoàn thiện đã bổ sung hết hạn giữ chỗ, kiểm tra cạnh tranh chỗ, xử lý callback muộn và kiểm tra trùng hướng dẫn viên. Giai đoạn tiếp theo cần xác nhận cấu hình merchant và giao dịch sandbox, chạy scheduler cùng queue trên môi trường triển khai, mở rộng dữ liệu thử và theo dõi lỗi khi sử dụng thực tế.',
    'Về tư vấn, có thể bổ sung tìm kiếm ngữ nghĩa và xếp hạng tour theo nhu cầu':
        'Về tư vấn, có thể bổ sung tìm kiếm ngữ nghĩa, mở rộng bộ câu hỏi độc lập và hiệu chỉnh trọng số xếp hạng từ đánh giá của người dùng. Thử nghiệm với mô hình ngôn ngữ cần đo riêng độ đúng nội dung, tỷ lệ phải hỏi lại, thời gian và chi phí. Giá, chỗ và giao dịch vẫn được xác nhận bằng quy tắc nghiệp vụ.',
}
source_path = REPORT / 'work/report_content_5_chuong.txt'
source = source_path.read_text()
for p in d.paragraphs:
    for prefix, replacement in replacements.items():
        if p.text.startswith(prefix):
            old = p.text
            p.text = replacement
            source = source.replace(old, replacement)
            break
    if '351 cột' not in p.text and '347 cột' in p.text:
        old = p.text
        p.text = p.text.replace('347 cột', '347 cột cơ sở và bốn cột bổ sung cho giữ chỗ cùng ngữ cảnh hội thoại')
        source = source.replace(old, p.text)

max_id = max(int(x) for x in d.element.xpath('.//w:bookmarkStart/@w:id')) + 1
new_indexes = {'Hình': [], 'Bảng': []}
numbers = {}
for kind in ['Hình', 'Bảng']:
    for chapter in [3, 4]:
        found = [int(m[1]) for p in d.paragraphs if (m := re.match(rf'{kind} {chapter}\.(\d+)', p.text))]
        numbers[kind, chapter] = max(found, default=0)

def anchor(prefix):
    return next(p for p in d.paragraphs if p.style.name.startswith('Heading') and p.text.startswith(prefix))

def paragraph(before, text, style='Normal'):
    p = before.insert_paragraph_before(text, style)
    p.paragraph_format.keep_with_next = style.startswith('Heading')
    return p

def bookmark(p, name):
    global max_id
    a = OxmlElement('w:bookmarkStart'); a.set(qn('w:id'), str(max_id)); a.set(qn('w:name'), name)
    b = OxmlElement('w:bookmarkEnd'); b.set(qn('w:id'), str(max_id))
    p._p.insert(0, a); p._p.append(b)
    max_id += 1

def caption(before, kind, chapter, text):
    numbers[kind, chapter] += 1
    label = f'{kind} {chapter}.{numbers[kind, chapter]} {text}'
    p = paragraph(before, label, 'Caption')
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    p.paragraph_format.keep_with_next = kind == 'Bảng'
    name = f'codex_{kind}_{chapter}_{numbers[kind, chapter]}'
    bookmark(p, name)
    new_indexes[kind].append((label, name))

def table(before, title, headers, rows, chapter=4, widths=None):
    caption(before, 'Bảng', chapter, title)
    t = d.add_table(rows=1, cols=len(headers)); t.autofit = False
    t.alignment = WD_TABLE_ALIGNMENT.CENTER
    if widths:
        for column, width in zip(t.columns, widths):
            column.width = Cm(width)
    for cell, text in zip(t.rows[0].cells, headers):
        cell.text = str(text)
    for values in rows:
        for cell, text in zip(t.add_row().cells, values):
            cell.text = str(text)
    for i, row in enumerate(t.rows):
        row._tr.get_or_add_trPr().append(OxmlElement('w:cantSplit'))
        if i == 0:
            row._tr.get_or_add_trPr().append(OxmlElement('w:tblHeader'))
        for j, cell in enumerate(row.cells):
            if widths:
                cell.width = Cm(widths[j])
            cell.vertical_alignment = WD_CELL_VERTICAL_ALIGNMENT.CENTER
            pr = cell._tc.get_or_add_tcPr()
            borders = OxmlElement('w:tcBorders')
            for edge in ['top', 'left', 'bottom', 'right']:
                e = OxmlElement('w:' + edge)
                for k, v in [('val', 'single'), ('sz', '4'), ('color', 'D9D9D9')]: e.set(qn('w:' + k), v)
                borders.append(e)
            pr.append(borders)
            margins = OxmlElement('w:tcMar')
            for side in ['top', 'left', 'bottom', 'right']:
                e = OxmlElement('w:' + side); e.set(qn('w:w'), '90'); e.set(qn('w:type'), 'dxa'); margins.append(e)
            pr.append(margins)
            if i == 0:
                shading = OxmlElement('w:shd'); shading.set(qn('w:fill'), 'E7E6E6'); pr.append(shading)
            for p in cell.paragraphs:
                p.paragraph_format.keep_with_next = i < len(t.rows) - 1
                p.paragraph_format.first_line_indent = Cm(0)
                p.paragraph_format.space_before = Pt(2); p.paragraph_format.space_after = Pt(2)
                p.paragraph_format.line_spacing = 1.1
                p.alignment = WD_ALIGN_PARAGRAPH.LEFT
                for run in p.runs:
                    run.font.name = 'Times New Roman'; run.font.size = Pt(11); run.font.bold = i == 0
                    run.font.color.rgb = RGBColor(0, 0, 0)
    before._p.addprevious(t._tbl)
    paragraph(before, '')

def picture(before, filename, title, chapter=4, width=16):
    p = paragraph(before, '')
    p.paragraph_format.first_line_indent = Cm(0)
    p.paragraph_format.keep_with_next = True
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    p.add_run().add_picture(str(WORK / filename), width=Cm(width))
    caption(before, 'Hình', chapter, title)

# A code-generated workflow, kept with the report sources.
im = Image.new('RGB', (1500, 580), 'white'); draw = ImageDraw.Draw(im)
font = ImageFont.truetype('/System/Library/Fonts/Supplemental/Arial.ttf', 28)
positions = [(35, 35), (535, 35), (1035, 35), (1035, 355), (535, 355), (35, 355)]
labels = ['1 Tiếp nhận câu hỏi\nvà ngữ cảnh riêng', '2 Chuẩn hóa nhu cầu\nvà hỏi thông tin thiếu', '3 Lọc đợt khởi hành\nđúng điều kiện', '4 Tính tổng tiền nhóm\nbằng giá hệ thống', '5 Xếp hạng lựa chọn\nvà giải thích lý do', '6 Mở biểu mẫu đặt\nvà kiểm tra lại']
for (x, y), label in zip(positions, labels):
    draw.rounded_rectangle((x, y, x + 430, y + 170), radius=12, fill='#F7F7F7', outline='#555555', width=2)
    draw.multiline_text((x + 215, y + 85), label, font=font, fill='black', anchor='mm', align='center', spacing=12)
for start, end in [((465,120),(535,120)),((965,120),(1035,120)),((1250,205),(1250,355)),((1035,440),(965,440)),((535,440),(465,440))]:
    draw.line((start,end),fill='#555555',width=3)
    x,y=end
    if start[0] < x: tri=[(x,y),(x-13,y-8),(x-13,y+8)]
    elif start[0] > x: tri=[(x,y),(x+13,y-8),(x+13,y+8)]
    else: tri=[(x,y),(x-8,y-13),(x+8,y-13)]
    draw.polygon(tri,fill='#555555')
im.save(WORK / 'recommendation-flow.png')

before = anchor('3.8 ')
blocks = [
('3.7.7 Lựa chọn tour theo ràng buộc', [
'Nhu cầu được chuẩn hóa thành điểm đến, ngày hoặc khoảng ngày, thời lượng, số khách theo nhóm tuổi, ngân sách và sở thích. Ngân sách chưa rõ tính cho cả nhóm hay từng người và trẻ em chưa có tuổi sẽ làm hệ thống hỏi lại. Câu tiếp nối cập nhật nhu cầu riêng của hội thoại. Bộ phân tích hỗ trợ các mẫu tiếng Việt có dấu và không dấu, ngày cụ thể, tuần sau và tháng sau; cách diễn đạt ngoài quy tắc cần được làm rõ.',
'TourRecommendationService kiểm tra điều kiện bắt buộc trước khi xếp hạng: tour và đại lý hoạt động, lịch còn mở, hạn đăng ký hợp lệ, đủ chỗ, đúng ngày và thời lượng, tổng tiền không vượt ngân sách. TourPricingService dùng giá đợt khởi hành, giá dự phòng sau giảm của tour và đơn giá nguyên cho từng nhóm tuổi. Trẻ dưới 2 tuổi dùng 25% giá trẻ em; từ 2 đến dưới 6 tuổi dùng 50%; từ 6 đến hết 12 tuổi dùng giá trẻ em; trên 12 tuổi dùng giá người lớn. Mọi khách đều chiếm một chỗ.',
'Điểm lựa chọn gồm 60 điểm khi khớp sở thích, tối đa 25 điểm theo tỷ lệ ngân sách còn dư và 15 chia cho một cộng số ngày tới khởi hành. Nếu không nêu ngân sách, thành phần ngân sách bằng 0. Khi bằng điểm, ưu tiên tổng tiền thấp rồi mã đợt nhỏ hơn. Đây là tiêu chí thử nghiệm công khai, chưa được học từ hành vi khách hàng. Tối đa ba lựa chọn kèm lý do, lịch và tổng tiền được chuyển sang biểu mẫu; bước tạo booking kiểm tra lại toàn bộ dữ liệu.']),
('3.7.8 Giữ chỗ có thời hạn và xử lý kết quả muộn', [
'Đơn online mới có thời hạn giữ chỗ 15 phút, đơn thanh toán sau 24 giờ. Xác nhận một đơn thanh toán sau còn hạn bắt đầu lại thời hạn 24 giờ; xác nhận đơn online không kéo dài hạn 15 phút. Đơn cũ có hold_expires_at rỗng tiếp tục được đối soát thủ công. Ghi nhận khoản thu trực tiếp bỏ thời hạn tự hủy để nhân viên xử lý, còn đơn đã thanh toán hoặc hoàn tất luôn được bảo vệ.',
'Tác vụ bookings:expire-holds được đăng ký chạy mỗi phút. Tác vụ khóa lại tour và booking, kiểm tra thời hạn, trạng thái cùng khoản tiền, sau đó hủy đơn quá hạn chưa có tiền và lưu hold_expired_at, lý do cùng lịch sử. Chạy lặp không thêm lịch sử. Phép tính chỗ loại đơn hết hạn ngay cả khi tác vụ chưa chạy. Kết quả thanh toán sau khi chỗ được giải phóng vào review; hệ thống không tự phục hồi đơn.']),
('3.7.9 Phân công hướng dẫn viên theo khoảng ngày', [
'GuideSchedulingService kiểm tra vai trò, trạng thái và khoảng ngày của nhân sự. Hai lịch giao nhau khi ngày đi của lịch này không sau ngày về của lịch kia và ngược lại. Do dữ liệu quản lý theo ngày, hai chuyến chung một ngày được coi là trùng. Việc tạm ẩn lịch bán không giải phóng nhân sự.',
'Phân công riêng của đợt được ưu tiên; đợt chưa có phân công riêng kế thừa nhân sự chung của tour. Kiểm tra áp dụng khi tạo hoặc đổi lịch, đổi nhân sự riêng và đổi nhân sự mặc định. Nhân sự được khóa theo mã tăng dần, phép đọc kiểm tra xung đột có khóa và thay đổi được ghi cùng giao dịch. Khi lỗi, giao dịch hoàn tác và biểu mẫu nêu nhân sự cùng khoảng ngày bị trùng mà không tiết lộ tour hoặc hành khách của đại lý khác.'])]
source_block = ''
for title, paragraphs in blocks:
    paragraph(before, title, 'Heading 3')
    for text in paragraphs: paragraph(before, text)
    source_block += '\n### ' + title + '\n\n' + '\n\n'.join(paragraphs) + '\n'
    if title.startswith('3.7.7'):
        picture(before, 'recommendation-flow.png', 'Luồng lựa chọn tour và kiểm tra lại khi đặt', 3)
if '### 3.7.7 ' not in source:
    source = re.sub(r'(?m)^## 3\.8 ', source_block + '\n## 3.8 ', source, count=1)

# Update only the acceptance cases supported by recorded evidence.
test_table = next(t for t in d.tables if [c.text for c in t.rows[0].cells] == ['Mã','Ca thử và dữ liệu','Kết quả mong đợi','Kết quả thực tế'])
supported = set(range(4, 32)) | {1, 3, 32, 34, 35, 36, 37}
for row in test_table.rows[1:]:
    code = int(row.cells[0].text[1:])
    if code == 13: result = 'Đạt InnoDB [E3]'
    elif code == 38: result = 'Đã đo bộ chọn [E3]'
    elif code == 1: result = 'Đạt tạo tài khoản [E1]'
    elif code == 3: result = 'Đạt sai mật khẩu [E1]'
    elif code in supported: result = 'Đạt tự động [E1]'
    else: result = 'Cần ca riêng'
    row.cells[3].text = result
    for p in row.cells[3].paragraphs:
        p.paragraph_format.first_line_indent = Cm(0)
        p.paragraph_format.line_spacing = 1.1
        p.paragraph_format.space_before = Pt(3); p.paragraph_format.space_after = Pt(3)
        p.alignment = WD_ALIGN_PARAGRAPH.CENTER
        for r in p.runs:
            r.font.name = 'Times New Roman'; r.font.size = Pt(10.5)

before = anchor('4.9 ')
paragraph(before, '4.8.5 Kết quả hoàn thiện nghiệp vụ và minh chứng', 'Heading 3')
paragraph(before, f'Bộ câu hỏi có {evaluation["cases"]} tình huống và đạt {evaluation["passed"]}/{evaluation["cases"]}; không có gợi ý vi phạm điều kiện trong bộ thử. Trong 28 câu có lựa chọn phù hợp, bộ chọn trả 55 lựa chọn hợp lệ. Baseline truy xuất từ khóa trả 64 lựa chọn trong ba kết quả đầu, trong đó 33 hợp lệ, tương ứng precision 51,56%; bộ chọn đạt 100% trên dữ liệu này. So sánh chỉ đánh giá truy xuất bằng nhãn của catalog thử, chưa đánh giá toàn bộ cách diễn đạt tự nhiên hoặc chất lượng sinh văn bản của Gemini.')
table(before, 'Hồ sơ kiểm chứng của phiên bản hoàn thiện', ['Mã', 'Bằng chứng', 'Phạm vi và kết quả'], [
['E1','phpunit.xml',f'{test_count} ca, {assertions} phép xác nhận, không lỗi; SQLite trong bộ nhớ.'],
['E2','travel-evaluation.json','45 câu hỏi, 13 tour; kiểm tra câu tiếp nối, ngân sách, tuổi trẻ em, ngày và kết quả không phù hợp.'],
['E3','mysql-concurrency.json','MariaDB 10.4.28, InnoDB; kiểm tra tranh chỗ, nhân sự, callback và 100 mẫu truy xuất.'],
['E4','browser-preview.json','Trình duyệt Chrome: thẻ tour, câu tiếp nối, hỏi tuổi, di động, giữ tham số qua đăng nhập và chặn trùng nhân sự.']], widths=[1.1,5.0,10.4])
table(before, 'Kết quả thử tranh chấp và tính nhất quán', ['Tình huống', 'Kết quả quan sát'], [
['20 yêu cầu tranh một chỗ','Một yêu cầu được nhận, số chỗ còn lại bằng 0.'],
['Hai yêu cầu phân công cùng nhân sự','Một phân công được nhận, yêu cầu còn lại bị từ chối.'],
['10 callback cho cùng payment','Một callback áp dụng kết quả, một dòng lịch sử chuyển sang đã thanh toán.'],
['Callback đúng tại mốc hết hạn','Booking đã hủy, payment vào review, không khôi phục chỗ.'],
['Lỗi lưu lịch sử giữa giao dịch','Không còn booking hoặc lịch sử lưu dở; sức chứa giữ nguyên.'],
['Mail lỗi sau khi commit','Booking và lịch sử vẫn còn, mã đơn truy xuất được.']], widths=[6.2,10.3])
paragraph(before, 'Các hình sau được chụp trên môi trường demo riêng, dùng danh tính và dữ liệu thử. Câu hỏi chọn tour được xử lý bằng bộ quy tắc và dữ liệu nghiệp vụ; Gemini vẫn phục vụ các câu tư vấn tổng quát. Chất lượng phản hồi mở và tích hợp merchant cần thử độc lập với các kết quả dưới đây.')
for filename, title, width in [
('chat-followup.png','Tư vấn cập nhật tổng tiền khi đổi thành ba người',16),
('chat-clarification.png','Yêu cầu làm rõ tuổi trẻ em trước khi tính giá',16),
('booking-prefill.png','Biểu mẫu giữ lịch khởi hành và ba người sau đăng nhập',14.5),
('guide-conflict.png','Biểu mẫu từ chối phân công hướng dẫn viên trùng ngày',16),
('chat-mobile.png','Tư vấn trên màn hình di động không tràn ngang',7.5)]:
    picture(before, filename, title, width=width)

# Extend the schema dictionary while retaining the existing table styles.
for needle, rows in [
('b_code', [['payment_method','varchar(16)','Có','—'],['hold_expires_at','datetime','Có','INDEX'],['hold_expired_at','datetime','Có','—']]),
('guest_token', [['travel_context','json','Có','—']])]:
    t = next(t for t in d.tables if any(c.text == needle for row in t.rows[1:] for c in row.cells))
    for values in rows:
        t._tbl.append(deepcopy(t.rows[-1]._tr))
        for j, (cell, value) in enumerate(zip(t.rows[-1].cells, values)):
            cell.text = value
            for p in cell.paragraphs:
                p.paragraph_format.first_line_indent = Cm(0)
                p.paragraph_format.line_spacing = 1.1
                p.paragraph_format.space_before = Pt(3); p.paragraph_format.space_after = Pt(3)
                p.alignment = WD_ALIGN_PARAGRAPH.CENTER if j >= 2 else WD_ALIGN_PARAGRAPH.LEFT
                for r in p.runs: r.font.size = Pt(10.5)

end = d.add_paragraph('D.4.1 Vận hành thời hạn giữ chỗ và tái lập bằng chứng', 'Heading 3')
for text in [
'Migration ngày 30/11/2026 chỉ bổ sung các cột giữ chỗ và ngữ cảnh, không đặt hạn cho đơn cũ. Khi phát triển cần duy trì php artisan schedule:work; trên máy chủ, cron gọi php artisan schedule:run mỗi phút. Có thể chạy php artisan bookings:expire-holds để kiểm tra tác vụ. Queue worker được duy trì theo cấu hình hàng đợi của dự án.',
'Kiểm thử SQLite dùng APP_ENV=testing, DB_CONNECTION=sqlite, DB_DATABASE=:memory:, MAIL_MAILER=array và QUEUE_CONNECTION=sync rồi chạy php vendor/bin/phpunit. Bộ câu hỏi nằm ở tests/Fixtures/travel_queries.json. Thử đồng thời dùng scripts/verify_travel_workflows.php trên một database MySQL hoặc MariaDB riêng có tên bắt đầu bằng codex_tour_acceptance; script từ chối database không đúng phạm vi.',
'README.md và docs/NGHIEP_VU_VA_NGHIEM_THU.md ghi các quy tắc, lệnh tái lập và kịch bản trình diễn. Hồ sơ E1 đến E4 trong docs/evidence lưu kết quả từng ca. Trước vận hành thật cần kiểm tra scheduler/queue, merchant VNPay, giao dịch sandbox, sao lưu và phản hồi Gemini với câu hỏi mở.']:
    d.add_paragraph(text)

# Add navigable entries for the new figures and tables to the existing indexes.
for kind, next_title in [('Hình','DANH MỤC BẢNG'), ('Bảng','DANH MỤC TỪ VIẾT TẮT')]:
    for label, target in new_indexes[kind]:
        def index_key(text):
            match = re.match(r'(?:Hình|Bảng) ([0-9A-Z]+)\.(\d+)', text)
            if not match:
                return (999,999)
            chapter = int(match[1]) if match[1].isdigit() else 100 + ord(match[1][0])
            return (chapter, int(match[2]))
        before = next((p for p in d.paragraphs if p.style.name == 'Report TOC'
            and p.text.startswith(kind+' ') and index_key(p.text) > index_key(label)),
            next(p for p in d.paragraphs if p.text == next_title))
        p = paragraph(before, '', 'Report TOC')
        p.paragraph_format.tab_stops.add_tab_stop(Cm(16.3), WD_TAB_ALIGNMENT.RIGHT, WD_TAB_LEADER.DOTS)
        link = OxmlElement('w:hyperlink'); link.set(qn('w:anchor'), target)
        run = OxmlElement('w:r'); text = OxmlElement('w:t'); text.text = label; run.append(text); link.append(run); p._p.append(link)
        p.add_run('\t')
        r = p.add_run(); e = OxmlElement('w:fldChar'); e.set(qn('w:fldCharType'),'begin'); r._r.append(e)
        r = p.add_run(); e = OxmlElement('w:instrText'); e.text = ' PAGEREF '+target+' \\h '; r._r.append(e)
        r = p.add_run(); e = OxmlElement('w:fldChar'); e.set(qn('w:fldCharType'),'separate'); r._r.append(e)
        p.add_run('1')
        r = p.add_run(); e = OxmlElement('w:fldChar'); e.set(qn('w:fldCharType'),'end'); r._r.append(e)

for p in d.paragraphs:
    if p.style.name == 'Report TOC' and p.text.startswith(('Hình ', 'Bảng ')):
        p.paragraph_format.space_after = Pt(3)
        p.paragraph_format.line_spacing = 1.1
        for run in p._p.xpath('.//w:r'):
            pr = run.get_or_add_rPr()
            for old in list(pr.findall(qn('w:sz'))): pr.remove(old)
            size = OxmlElement('w:sz'); size.set(qn('w:val'), '21'); pr.append(size)

for e in d.settings.element.findall(qn('w:updateFields')): d.settings.element.remove(e)
e = OxmlElement('w:updateFields'); e.set(qn('w:val'), 'true'); d.settings.element.append(e)
d.core_properties.subject = 'Báo cáo đồ án tốt nghiệp với kết quả hoàn thiện nghiệp vụ và kiểm chứng ngày 30/11/2026'
d.save(OUT)
source = re.sub(r'\n\nPhiên bản hoàn thiện đã chạy \d+ ca tự động, \d+ phép xác nhận\. Hồ sơ chi tiết ở docs/evidence; cần dùng script update_thesis_report\.py để xuất bản có kết quả và ảnh mới\.', '', source)
source = re.sub(r'Bộ kiểm thử tự động của phiên bản hoàn thiện đã chạy đạt \d+ ca với \d+ phép xác nhận',
    f'Bộ kiểm thử tự động của phiên bản hoàn thiện đã chạy đạt {test_count} ca với {assertions} phép xác nhận', source)
source = source.replace('{{table:tests}}', '{{table:tests}}\n\nPhiên bản hoàn thiện đã chạy '+str(test_count)+' ca tự động, '+str(assertions)+' phép xác nhận. Hồ sơ chi tiết ở docs/evidence; cần dùng script update_thesis_report.py để xuất bản có kết quả và ảnh mới.')
source_path.write_text(source)
(REPORT/'work/travel-report-update.json').write_text(json.dumps({'output':str(OUT),'tests':test_count,'assertions':assertions,
    'new_indexes':new_indexes,'baseline_preserved':str(BASE),'chapter_count':5},ensure_ascii=False,indent=2))
print(json.dumps({'output':str(OUT),'tests':test_count,'assertions':assertions,'new_figures':len(new_indexes['Hình'])},ensure_ascii=False))
