from pathlib import Path
from copy import deepcopy
import re, json, hashlib, shutil
from zipfile import ZipFile
from docx import Document
from docx.shared import Cm, Pt, RGBColor
from docx.enum.text import WD_ALIGN_PARAGRAPH, WD_BREAK, WD_LINE_SPACING
from docx.enum.section import WD_SECTION_START
from docx.enum.table import WD_TABLE_ALIGNMENT, WD_CELL_VERTICAL_ALIGNMENT
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from docx.enum.style import WD_STYLE_TYPE
from PIL import Image, ImageDraw, ImageFont

BASE = Path(__file__).resolve().parent
ROOT = BASE.parent
REFERENCE = Path('/Users/macair2020/Documents/Projects/bao_cao_tot_nghiep/Bao_cao_tot_nghiep_Le_Toan_Trung.docx')
SOURCE = Path('/Users/macair2020/Documents/PhanTichThietKeHeThong.docx')
OUT = ROOT / 'Bao_cao_tot_nghiep_Le_Toan_Trung_5_chuong.docx'
assert hashlib.sha256(REFERENCE.read_bytes()).hexdigest() == 'ee69ea944e249f956bac4648c13a20ff90719264b513047baab73c27599aeddd'
shutil.copy2(REFERENCE, OUT)
d = Document(OUT)
for el in list(d.element.body):
    if el.tag != qn('w:sectPr'):
        d.element.body.remove(el)

def xml(tag, **attrs):
    el=OxmlElement(tag)
    for k,v in attrs.items(): el.set(qn('w:'+k),str(v))
    return el

def set_font(style, size=13, bold=False):
    style.font.name='Times New Roman'; style.font.size=Pt(size)
    style.font.bold=bold; style.font.color.rgb=RGBColor(0,0,0)
    style.element.get_or_add_rPr().append(xml('w:rFonts',ascii='Times New Roman',hAnsi='Times New Roman',eastAsia='Times New Roman',cs='Times New Roman'))
    for e in list(style.element.xpath('./w:pPr/w:pBdr')): e.getparent().remove(e)

normal=d.styles['Normal'];set_font(normal)
normal.paragraph_format.line_spacing=1.5
normal.paragraph_format.space_after=Pt(0)
normal.paragraph_format.first_line_indent=Cm(.7)
normal.paragraph_format.alignment=WD_ALIGN_PARAGRAPH.JUSTIFY
for name,size,bold in [('Title',20,True),('Heading 1',16,True),('Heading 2',14,True),('Heading 3',13,True),('Caption',11,False)]:
    if name not in d.styles: d.styles.add_style(name,WD_STYLE_TYPE.PARAGRAPH)
    s=d.styles[name];set_font(s,size,bold)
    if name.startswith('Heading'):
        s.element.get_or_add_pPr().append(xml('w:outlineLvl',val=int(name[-1])-1))
    s.paragraph_format.first_line_indent=Cm(0)
    s.paragraph_format.line_spacing=1.2
    s.paragraph_format.space_before=Pt(10 if name!='Title' else 0)
    s.paragraph_format.space_after=Pt(6)
    s.paragraph_format.keep_with_next=True
    s.paragraph_format.alignment=WD_ALIGN_PARAGRAPH.LEFT
for name in ['Report TOC','Report Small','Report Code','Report Front','Report Appendix']:
    if name not in d.styles: d.styles.add_style(name,WD_STYLE_TYPE.PARAGRAPH)
    set_font(d.styles[name],11 if name in ['Report TOC','Report Small','Report Code'] else 13)
    d.styles[name].paragraph_format.first_line_indent=Cm(0)
    d.styles[name].paragraph_format.line_spacing=1.15 if name in ['Report TOC','Report Small','Report Code'] else 1.5
    d.styles[name].paragraph_format.space_after=Pt(4)
d.styles['Report Code'].font.name='Courier New'
d.styles['Report Front'].font.bold=True
d.styles['Report Front'].font.size=Pt(16)
d.styles['Report Front'].paragraph_format.alignment=WD_ALIGN_PARAGRAPH.CENTER
d.styles['Report Front'].paragraph_format.space_after=Pt(16)
d.styles['Report Front'].paragraph_format.keep_with_next=True
d.styles['Report Appendix'].font.bold=True
d.styles['Report Appendix'].paragraph_format.keep_with_next=True

for s in d.sections:
    s.page_width=11907*635; s.page_height=16840*635
    s.top_margin=1134*635;s.bottom_margin=1134*635
    s.left_margin=1701*635;s.right_margin=851*635
    s.header_distance=720*635;s.footer_distance=720*635
    s.different_first_page_header_footer=False
    for header in [s.header,s.first_page_header,s.even_page_header]:
        for el in list(header._element): header._element.remove(el)
    for footer in [s.footer,s.first_page_footer,s.even_page_footer]:
        for el in list(footer._element): footer._element.remove(el)
    for e in s._sectPr.xpath('./w:pgNumType'):s._sectPr.remove(e)

def field(p,instr,cached='1'):
    r=p.add_run();r._r.append(xml('w:fldChar',fldCharType='begin'))
    r=p.add_run();i=xml('w:instrText');i.set(qn('xml:space'),'preserve');i.text=' '+instr+' ';r._r.append(i)
    p.add_run()._r.append(xml('w:fldChar',fldCharType='separate'))
    p.add_run(cached)
    p.add_run()._r.append(xml('w:fldChar',fldCharType='end'))

def numbering(s,fmt,start):
    s.footer.is_linked_to_previous=False
    for e in list(s.footer._element):s.footer._element.remove(e)
    p=s.footer.add_paragraph();p.alignment=WD_ALIGN_PARAGRAPH.CENTER
    p.paragraph_format.first_line_indent=Cm(0);p.paragraph_format.line_spacing=1
    field(p,'PAGE');
    for r in p.runs:r.font.size=Pt(11)
    for e in s._sectPr.xpath('./w:pgNumType'):s._sectPr.remove(e)
    s._sectPr.append(xml('w:pgNumType',fmt=fmt,start=start))

def para(t='',style=None):
    p=d.add_paragraph(t,style or 'Normal')
    p.paragraph_format.widow_control=True
    return p

def prose(t):
    for x in t.strip().split('\n\n'):
        if x.strip():para(x.strip())

def center(t,size=14,bold=False,after=6,before=0,style=None):
    p=para(t,style);p.alignment=WD_ALIGN_PARAGRAPH.CENTER
    p._p.get_or_add_pPr().append(xml('w:contextualSpacing',val='0'))
    pf=p.paragraph_format;pf.first_line_indent=Cm(0);pf.line_spacing=1.2
    pf.space_after=Pt(after);pf.space_before=Pt(before)
    for r in p.runs:r.font.size=Pt(size);r.bold=bold
    return p

entries=[]; figures=[]; tables=[];bookmark_counter=0;chapter='0';fignum={};tabnum={}
cache_path=BASE/'page_cache_5_chuong.json'
cache=json.loads(cache_path.read_text()) if cache_path.exists() else {}

def bookmark(p,prefix):
    global bookmark_counter
    bookmark_counter+=1;name=f'{prefix}_{bookmark_counter}'
    st=xml('w:bookmarkStart',id=bookmark_counter,name=name)
    en=xml('w:bookmarkEnd',id=bookmark_counter)
    p._p.insert(0,st);p._p.append(en)
    return name

def heading(t,level=1,appendix=False):
    global chapter
    if level==1:
        if t.startswith('CHƯƠNG'):chapter=t.split()[1]
        elif t.startswith('PHỤ LỤC'):chapter=t.split()[2]
    p=para(t,'Heading '+str(level))
    if level==1:
        p.paragraph_format.page_break_before=True
        p.alignment=WD_ALIGN_PARAGRAPH.CENTER
        p.paragraph_format.space_after=Pt(18)
    name=bookmark(p,'head')
    entries.append({'text':t,'level':level,'bookmark':name,'kind':'heading'})
    return p

def caption(text,kind):
    p=para(text,'Caption');p.paragraph_format.space_before=Pt(4)
    p.paragraph_format.space_after=Pt(8);p.paragraph_format.keep_with_next=kind=='table'
    p.alignment=WD_ALIGN_PARAGRAPH.CENTER
    name=bookmark(p,kind)
    item={'text':text,'level':1,'bookmark':name,'kind':kind}
    (figures if kind=='figure' else tables).append(item)
    return p

def tbl(title,headers,rows,widths=None,size=11,number=True):
    if number:
        tabnum[chapter]=tabnum.get(chapter,0)+1
        title=f'Bảng {chapter}.{tabnum[chapter]} {title}'
    caption(title,'table')
    table=d.add_table(rows=1,cols=len(headers));table.alignment=WD_TABLE_ALIGNMENT.CENTER
    table.autofit=False
    widths=widths or [16.5/len(headers)]*len(headers)
    for c,w in zip(table.columns,widths):c.width=Cm(w)
    for c,h,w in zip(table.rows[0].cells,headers,widths):c.text=str(h);c.width=Cm(w)
    for row in rows:
        cells=table.add_row().cells
        for c,v,w in zip(cells,row,widths):c.text=str(v);c.width=Cm(w)
    for i,row in enumerate(table.rows):
        trpr=row._tr.get_or_add_trPr();trpr.append(xml('w:cantSplit'))
        if i==0:trpr.append(xml('w:tblHeader'))
        for j,c in enumerate(row.cells):
            c.vertical_alignment=WD_CELL_VERTICAL_ALIGNMENT.CENTER
            tcpr=c._tc.get_or_add_tcPr();b=xml('w:tcBorders')
            for edge in ['top','left','bottom','right']:b.append(xml('w:'+edge,val='single',sz='4',color='D9D9D9'))
            tcpr.append(b);m=xml('w:tcMar')
            for edge,v in [('top',65),('bottom',65),('left',85),('right',85)]:m.append(xml('w:'+edge,w=v,type='dxa'))
            tcpr.append(m)
            if i==0:tcpr.append(xml('w:shd',fill='E7E6E6'))
            for p in c.paragraphs:
                p.paragraph_format.first_line_indent=Cm(0);p.paragraph_format.line_spacing=1.08
                p.paragraph_format.space_after=Pt(2);p.paragraph_format.space_before=Pt(2)
                p.paragraph_format.keep_with_next=False;p.paragraph_format.widow_control=True
                p.alignment=WD_ALIGN_PARAGRAPH.CENTER if j==0 and widths[j]<2.2 else WD_ALIGN_PARAGRAPH.LEFT
                for r in p.runs:r.font.name='Times New Roman';r.font.size=Pt(size);r.bold=i==0
    p=para('','Report Small');p.paragraph_format.space_after=Pt(2);p.paragraph_format.space_before=Pt(0)
    p.paragraph_format.line_spacing=1;p.paragraph_format.keep_with_next=False
    return table

def image_figure(path,title,source='Theo tài liệu phân tích hệ thống [12]',maxh=17.5):
    fignum[chapter]=fignum.get(chapter,0)+1
    im=Image.open(path);w,h=im.size
    wc=16.3;hc=wc*h/w
    if hc>maxh:wc*=maxh/hc;hc=maxh
    p=para();p.alignment=WD_ALIGN_PARAGRAPH.CENTER;p.paragraph_format.first_line_indent=Cm(0)
    p.paragraph_format.line_spacing=1;p.paragraph_format.keep_with_next=True
    p.paragraph_format.space_before=Pt(6);p.paragraph_format.space_after=Pt(0)
    r=p.add_run();shape=r.add_picture(str(path),width=Cm(wc))
    shape._inline.docPr.set('descr',title)
    caption(f'Hình {chapter}.{fignum[chapter]} {title}','figure')
    if source:
        p=para(source,'Report Small');p.alignment=WD_ALIGN_PARAGRAPH.CENTER
        p.paragraph_format.space_after=Pt(8)

def toc_line(item,pages=None):
    p=para(style='Report TOC');p.paragraph_format.left_indent=Cm(.45 if item.get('level',1)==2 else 0)
    p.paragraph_format.tab_stops.add_tab_stop(Cm(16.3),WD_TAB_ALIGNMENT.RIGHT,WD_TAB_LEADER.DOTS)
    t=item['text'];num=cache.get(t,'1')
    hy=OxmlElement('w:hyperlink');hy.set(qn('w:anchor'),item['bookmark'])
    r=OxmlElement('w:r');pr=OxmlElement('w:rPr');pr.append(xml('w:color',val='000000'));r.append(pr)
    tx=OxmlElement('w:t');tx.text=t;r.append(tx);hy.append(r);p._p.append(hy)
    p.add_run('\t')
    field(p,'PAGEREF '+item['bookmark']+' \\h',str(num))
    return p

from docx.enum.text import WD_TAB_ALIGNMENT, WD_TAB_LEADER

# Proposed UI wireframes are original design illustrations, not product screenshots.
def ui_font(size,bold=False):
    p='/System/Library/Fonts/Supplemental/Arial Bold.ttf' if bold else '/System/Library/Fonts/Supplemental/Arial.ttf'
    return ImageFont.truetype(p,size)

def ui_canvas(name,subtitle):
    im=Image.new('RGB',(1500,920),'white');q=ImageDraw.Draw(im)
    q.rectangle((0,0,1499,919),outline='#b7bdc4',width=3)
    q.rectangle((0,0,1500,90),fill='#edf1f5')
    q.text((38,25),'TRAVELS',font=ui_font(30,True),fill='#1e344b')
    q.text((320,30),'Tour     Khách sạn     Xe thuê     Tin tức',font=ui_font(25),fill='#1e344b')
    q.text((1250,30),'Tài khoản',font=ui_font(24),fill='#1e344b')
    q.text((40,120),name,font=ui_font(36,True),fill='#182c40')
    q.text((40,173),subtitle,font=ui_font(23),fill='#44566b')
    return im,q

def box(q,rect,title,lines=(),fill='#f5f7f9'):
    q.rectangle(rect,fill=fill,outline='#bec7d1',width=2);x,y,_,_=rect
    q.text((x+20,y+20),title,font=ui_font(27,True),fill='#20354a')
    for i,t in enumerate(lines):q.text((x+20,y+70+i*39),t,font=ui_font(23),fill='#263e55')

def button(q,rect,text):
    q.rectangle(rect,fill='#294c68');x,y,x2,y2=rect
    q.text((x+18,y+13),text,font=ui_font(23,True),fill='white')

def create_ui():
    ui=BASE/'ui';ui.mkdir(exist_ok=True)
    im,q=ui_canvas('Tìm tour phù hợp','Bộ lọc được giữ khi chuyển trang và mở lại kết quả')
    box(q,(40,235,400,850),'Bộ lọc tìm kiếm',['Từ khóa','[ Nhập tên tour            ]','Điểm đến','[ Chọn địa điểm           ]','Khoảng giá và thời lượng','[ Chọn điều kiện           ]'])
    button(q,(63,739,372,795),'Tìm tour')
    for x,title in [(440,'Tour miền Trung'),(970,'Tour khám phá di sản')]:
        box(q,(x,235,x+490,720),title,['Lịch trình và điểm đến','Đại lý cung cấp','Giá theo lịch đã chọn','Trạng thái nhận đặt'])
        q.rectangle((x+20,447,x+470,568),fill='#e1e7ed')
        q.text((x+55,491),'Ảnh tour',font=ui_font(25),fill='#536a7e')
        button(q,(x+20,625,x+280,680),'Xem chi tiết')
    q.text((480,800),'Giá và chỗ trống được kiểm tra lại khi đặt',font=ui_font(25),fill='#44566b')
    im.save(ui/'search.png')
    im,q=ui_canvas('Trợ lý tư vấn du lịch','Hỏi thông tin và mở tour để kiểm tra lịch cùng giá hiện hành')
    box(q,(40,235,1460,805),'Hội thoại theo phiên',[],'white')
    box(q,(450,325,1420,445),'Khách hàng',['Tôi muốn tìm tour theo điểm đến và ngân sách'])
    box(q,(80,480,1240,655),'Trợ lý',['Tôi sẽ gợi ý từ dữ liệu tour liên quan.','Hãy mở chi tiết để xác nhận lịch và điều kiện nhận đặt.'])
    q.rectangle((80,700,1190,765),outline='#aab7c3',width=2)
    q.text((100,717),'Nhập câu hỏi của bạn',font=ui_font(25),fill='#6b7d8c')
    button(q,(1230,700,1418,765),'Gửi')
    q.text((60,847),'Hội thoại không tự tạo booking hoặc xác nhận thanh toán',font=ui_font(25),fill='#44566b')
    im.save(ui/'chat.png')
    im,q=ui_canvas('Xác nhận yêu cầu đặt tour','Kiểm tra lịch đi về và chính sách trước khi gửi')
    box(q,(40,235,900,825),'Thông tin đặt tour',['Lịch khởi hành   [ Chọn lịch đang mở                      ]','Người lớn           [  2  ]      Trẻ em [  1  ]','Họ tên                 [                                                    ]','Email                   [                                                    ]','Điện thoại           [                                                    ]','Thanh toán          [ VNPay  /  Tại đại lý                  ]'])
    box(q,(940,235,1460,825),'Tóm tắt yêu cầu',['Tên tour và đại lý','Ngày đi và ngày về','Đơn giá từng nhóm khách','Tổng tiền từ máy chủ','Chính sách tại thời điểm đặt'])
    button(q,(970,724,1420,788),'Gửi yêu cầu đặt tour')
    im.save(ui/'booking.png')
    im,q=ui_canvas('Vận hành booking đại lý','Phạm vi dữ liệu của đại lý hiện tại và kỳ đã chọn')
    for x,t,sub in [(40,'Booking','Theo trạng thái'),(520,'Tiền thu ròng','Theo ngày thu hoàn'),(1000,'Doanh thu ghi nhận','Theo ngày ghi nhận')]:
        box(q,(x,235,x+460,390),t,[sub])
    box(q,(40,430,1460,830),'Danh sách booking',[],'white')
    q.text((65,505),'Mã đơn       Tour và lịch            Trạng thái đơn          Tiền đã thu         Thao tác',font=ui_font(25,True),fill='#253b50')
    for y in [565,635,705]:
        q.line((60,y+48,1435,y+48),fill='#d7dde3',width=2)
        q.text((65,y),'Mã booking   Chi tiết chuyến đi     Trạng thái hiện tại    Theo sổ tiền        Xem đơn',font=ui_font(24),fill='#344b61')
    q.text((60,855),'Phần đại lý được hưởng không đồng nghĩa đã được chi trả',font=ui_font(24),fill='#44566b')
    im.save(ui/'dashboard.png')
    return ui

ui=BASE/'ui'
from screens_5_chuong import GROUPS, SCREENS
media=BASE/'media_PhanTichThietKeHeThong'
FIGS={
 'context':(1,'Ngữ cảnh và các hệ thống ngoài'),
 'uc_guest':(2,'Ca sử dụng của khách truy cập'),
 'uc_customer':(3,'Ca sử dụng của khách hàng và VNPay'),
 'uc_agency':(4,'Ca sử dụng chuẩn bị tour của đại lý'),
 'uc_operation':(5,'Ca sử dụng vận hành booking của đại lý'),
 'uc_admin':(6,'Ca sử dụng kiểm soát và thống kê của quản trị'),
 'architecture':(7,'Kiến trúc logic ứng dụng'),
 'booking_state':(8,'Vòng đời đơn đặt tour đại lý'),
 'payment_state':(9,'Vòng đời một lần thanh toán VNPay'),
 'erd_tour':(56,'Quan hệ dữ liệu tour đại lý và địa điểm'),
 'erd_booking':(58,'Quan hệ booking tour và lịch khởi hành'),
 'erd_money':(59,'Quan hệ thanh toán và sổ thu hoàn tiền'),
 'erd_auth':(64,'Quan hệ tài khoản vai trò và quyền'),
 'seq_booking':(23,'Trình tự tạo booking và thông báo sau commit'),
 'seq_chat':(15,'Trình tự tư vấn chatbot có ngữ cảnh'),
 'seq_payment':(27,'Trình tự khởi tạo thanh toán VNPay'),
 'seq_ipn':(29,'Trình tự xử lý kết quả IPN'),
 'seq_refund':(50,'Trình tự ghi nhận hoàn tiền'),
 'seq_stats':(35,'Trình tự tổng hợp thống kê đại lý'),
 'ui_search':('search','Mô phỏng thiết kế màn hình tra cứu tour'),
 'ui_chat':('chat','Mô phỏng thiết kế cửa sổ chatbot'),
 'ui_booking':('booking','Mô phỏng thiết kế biểu mẫu đặt tour'),
 'ui_dashboard':('dashboard','Mô phỏng thiết kế màn hình vận hành đại lý'),
}

src=Document(SOURCE)
core=None;support=None;specs=[];schemas=[];relations=[];current_uc=None;current_schema=None
for el in src.element.body:
    if el.tag==qn('w:p'):
        t=''.join(el.xpath('.//w:t/text()')).strip()
        if re.match(r'^UC\d{2} ',t): current_uc=t
        if re.match(r'^A \d+ ',t): current_schema=t
    elif el.tag==qn('w:tbl'):
        rows=[[''.join(c.xpath('.//w:t/text()')).strip() for c in r.xpath('./w:tc')] for r in el.xpath('./w:tr')]
        if rows and rows[0]==['Mã','Chức năng','Tác nhân']:core=rows
        elif rows and rows[0]==['Mã','Chức năng bổ trợ','Tác nhân']:support=rows
        elif rows and rows[0]==['Mục','Nội dung'] and current_uc:
            specs.append((current_uc,dict(rows[1:])));current_uc=None
        elif rows and rows[0]==['Cột','Kiểu MySQL','NULL','Khóa'] and current_schema:
            schemas.append((current_schema,rows));current_schema=None
        elif rows and len(rows[0])==4 and rows[0][0]=='Mã' and 'FK' in rows[0][1]:
            relations.append(rows)
assert len(specs)==26 and len(schemas)==33 and sum(len(v)-1 for _,v in schemas)==347

DATA={}
def data(key,title,headers,rows,widths,size=11):DATA[key]=(title,headers,rows,widths,size)
data('objectives','Mục tiêu đầu ra và tiêu chí đánh giá',['Mục tiêu','Đầu ra','Cách đánh giá'],[
['Tra cứu và tư vấn','Tour có bộ lọc; chatbot dùng dữ liệu liên quan','Đối chiếu kết quả tìm và câu trả lời với dữ liệu công khai'],
['Đặt tour đúng điều kiện','Booking gắn đúng lịch; giá và chính sách được chụp','Thử hết chỗ, hết hạn, sai lịch và đặt đồng thời'],
['Thanh toán có đối soát','Lưu từng lần VNPay và kết quả đã xác thực','Thử chữ ký sai, số tiền sai và thông báo lặp'],
['Vận hành theo vai trò','Tour lịch đơn được giới hạn theo chủ sở hữu','Thử truy cập chéo khách và chéo đại lý'],
['Thống kê có định nghĩa','Tách giá trị đơn, tiền thu ròng và doanh thu','Đối chiếu đến từng booking và kỳ báo cáo']],[3.3,6,7.2])
data('plan','Phân bổ công việc theo giai đoạn',['Giai đoạn','Thời lượng','Công việc và đầu ra'],[
['Khảo sát và yêu cầu','Tuần 1 đến 2','Chốt phạm vi, tác nhân, quy tắc và danh mục ca sử dụng'],
['Thiết kế','Tuần 3 đến 4','Hoàn thiện ERD, vòng đời đối tượng và các tương tác chính'],
['Nghiệp vụ cốt lõi','Tuần 5 đến 7','Cài đặt tài khoản, tour, lịch, booking và phân quyền'],
['Tích hợp','Tuần 8 đến 9','Kết nối chatbot, VNPay, email và thống kê'],
['Kiểm thử và hoàn thiện','Tuần 10 đến 11','Chạy bộ nghiệm thu, sửa lỗi, kiểm tra khả năng phục hồi'],
['Tổng kết','Tuần 12','Hoàn thiện báo cáo, bằng chứng và tài liệu bảo vệ']],[4,2.5,10])
data('actors','Tác nhân và trách nhiệm',['Tác nhân','Vai trò','Ranh giới dữ liệu'],[
['Khách truy cập','Tra cứu, đọc nội dung và sử dụng chatbot','Dữ liệu công khai và hội thoại của phiên'],
['Khách hàng','Đặt tour, thanh toán, xem và hủy đơn có điều kiện','Booking thuộc tài khoản đang đăng nhập'],
['Đại lý','Chuẩn bị tour lịch, vận hành booking và sổ tiền','Tour lịch đơn của đại lý hiện tại'],
['Quản trị nhân viên','Điều hành nội dung, xuất bản, quản lý quyền và báo cáo','Theo quyền chi tiết và phạm vi được giao'],
['VNPay','Thông báo kết quả giao dịch thanh toán','Tham chiếu payment và dữ liệu đã xác thực'],
['Gemini và email','Trả lời tư vấn hoặc chuyển thông báo','Nội dung tối thiểu cần cho chức năng']],[3.3,7,6.2])
data('permissions','Ma trận quyền theo phạm vi',['Nhóm tác vụ','Khách','Khách hàng','Đại lý','Quản trị'],[
['Tra cứu và chatbot','Có','Có','Có','Có'],
['Tạo booking','Không','Đơn của mình','Vận hành đơn sở hữu','Theo quyền'],
['Tour và lịch','Xem công khai','Xem công khai','Tạo sửa sở hữu','Theo quyền'],
['Xuất bản tour','Không','Không','Không tự duyệt','Cần quyền duyệt'],
['Sổ thu hoàn','Không','Không','Đơn sở hữu','Không cấp qua nhóm này'],
['Thống kê','Không','Không','Số liệu sở hữu','Theo quyền'],
['Tài khoản quyền','Đăng ký khách','Hồ sơ cá nhân','Hồ sơ đại lý','Quản lý theo quyền']],[3.7,2.2,3.2,3.6,3.8],10.5)
data('core_uc','Danh mục 26 ca sử dụng trọng tâm',core[0],core[1:],[1.6,10.7,4.2])
nfr=[
['NFR01','Kiểm soát truy cập','Mọi ca truy cập chéo khách, chéo đại lý hoặc thiếu quyền bị từ chối'],
['NFR02','Toàn vẹn giao dịch','Lỗi giữa các bước không để đơn, lịch sử hoặc payment lưu dở dang'],
['NFR03','Lỗi tích hợp','Mail lỗi không mất đơn; AI lỗi giữ tin khách và trả dự phòng'],
['NFR04','Hiệu năng tra cứu','Mục tiêu p95 ≤ 3 giây với 20 người dùng đồng thời; cần đo trên dữ liệu xác định'],
['NFR05','Riêng tư hội thoại','Chỉ đọc đúng tài khoản hoặc guest_token; chính sách lưu xóa cần được xác nhận'],
['NFR06','Khả năng sử dụng','Thao tác chính dùng được trên máy tính và màn hình nhỏ, lỗi gắn với trường nhập']]
data('nfr','Tiêu chí đánh giá phi chức năng',['Mã','Thuộc tính','Tiêu chí'],nfr,[1.9,3.9,10.7])
data('booking_states','Trạng thái và điều kiện của booking',['Mã','Trạng thái','Điều kiện hoặc ý nghĩa'],[
['1','Chờ xác nhận','Trạng thái tạo mới; khách được tự hủy với lý do'],
['2','Đã xác nhận','Đơn từ Chờ xác nhận được người có quyền tiếp nhận'],
['3','Đã thanh toán','Tiền được xác thực hoặc ghi nhận đủ theo quy tắc; không chỉ do tạo URL'],
['4','Hoàn tất','Đã thanh toán; với đơn đại lý, chuyến đi kết thúc và đủ tiền'],
['5','Đã hủy','Giữ đơn và lịch sử; hoàn tiền được quản lý riêng']],[1.2,4.3,11])
data('data_groups','Các nhóm dữ liệu trong mô hình',['Nhóm','Bảng chính','Vai trò'],[
['Sản phẩm và cung ứng','agencies, tours, locations, tour_schedules','Chủ sở hữu, nội dung và khả năng nhận khách'],
['Nhân sự','tour_guides, tour_guide_assignments, schedule_guide_assignments','Phân công theo tour và lịch'],
['Booking','book_tours, booking_passengers, booking_status_histories','Đơn, hành khách và lưu vết trạng thái'],
['Tiền','vnpay_payments, agency_transactions','Lần thanh toán cùng chứng từ thu hoàn'],
['Nội dung','categories, articles, hotels, car_rentals, comments','Thông tin dịch vụ và tương tác công khai'],
['Danh tính và quyền','users, roles, permissions, group_permission, role_user, permission_role','Tài khoản và cấp quyền'],
['Hỗ trợ và hạ tầng','chat_messages, contacts, app_notifications, admin_audit_logs và các bảng kỹ thuật','Hội thoại, thông báo, nhật ký và hàng đợi']],[3.2,7.3,6])
data('metrics','Định nghĩa chỉ số nghiệp vụ',['Chỉ số','Cơ sở tính','Lưu ý khi đọc'],[
['Giá trị booking','Số khách nhân đơn giá chụp của từng nhóm','Chưa phản ánh việc đã trả tiền'],
['VNPay đã xác nhận','Các lần payment hợp lệ ở trạng thái paid','Loại pending, failed và review; không cộng trùng'],
['Tiền thu ròng','VNPay đã xác nhận cộng receipt trừ refund','Đọc theo kỳ thực hiện thu hoàn đã chọn'],
['Doanh thu ghi nhận','Giá trị đủ điều kiện theo revenue_recognized_at','Không lấy toàn bộ đơn chỉ dựa trên ngày tạo'],
['Phí nền tảng','Cơ sở doanh thu đủ điều kiện nhân tỷ lệ chụp','Tỷ lệ basis points chia 10.000; chốt quy tắc làm tròn'],
['Phần đại lý được hưởng','Doanh thu đủ điều kiện trừ phí theo quy tắc','Không đồng nghĩa tiền đã được chi trả']],[3.7,6.5,6.3])
data('environment','Môi trường tham chiếu và việc cần xác minh',['Thành phần','Phương án','Điểm kiểm tra'],[
['PHP và Laravel','PHP 8.3, Laravel 12.x theo báo cáo ban đầu','Đối chiếu tệp phụ thuộc của bản mã nguồn'],
['Cơ sở dữ liệu','MySQL hoặc MariaDB','Khóa ngoại, charset, múi giờ và quyền kết nối'],
['Công cụ phụ thuộc','Composer; Node nếu có bước dựng tài nguyên','Dùng tệp khóa để tái lập phiên bản'],
['Máy chủ web','Máy chủ phù hợp với môi trường PHP','Document root trỏ đến public, HTTPS khi triển khai'],
['Email và queue','Mail transport; sync hoặc worker theo cấu hình','Gửi sau commit; thử lỗi thư và worker'],
['Gemini và VNPay','Khóa API và merchant của môi trường thử','Bí mật phía máy chủ, URL nhận kết quả hợp lệ']],[3.3,6.1,7.1])
data('ipn_codes','Phản hồi xử lý kết quả theo đặc tả ứng dụng',['Mã','Tình huống','Xử lý'],[
['00','Đã xử lý hợp lệ','Lưu kết quả một lần và trả phản hồi'],
['01','Không tìm thấy đơn hoặc tham chiếu phù hợp','Không ghi nhận tiền vào đơn khác'],
['02','Kết quả đã xử lý','Không thêm khoản thu hoặc lịch sử lần nữa'],
['04','Số tiền không khớp','Từ chối cập nhật booking'],
['97','Chữ ký không hợp lệ','Từ chối dữ liệu chưa được xác thực'],
['99','Kết quả hoặc mã giao dịch không hợp lệ','Giữ thông tin chẩn đoán cần thiết, không báo đã trả tiền']],[1.4,7.2,7.9])
testrows=[
('T01','Đăng ký hợp lệ','Email chưa dùng; mật khẩu hợp lệ','Tạo một tài khoản, mật khẩu được băm'),
('T02','Email trùng','Gửi lại email đã đăng ký','Không tạo tài khoản trùng'),
('T03','Đăng nhập sai','Sai mật khẩu hoặc tài khoản bị khóa','Không tạo phiên có quyền'),
('T04','Tra cứu bộ lọc','Kết hợp địa điểm giá thời lượng','Kết quả đúng; giữ lọc khi chuyển trang'),
('T05','Tour không công khai','Mở trực tiếp tour ẩn hoặc chờ duyệt','Không trả dữ liệu công khai'),
('T06','Tour tạm ngưng','Tra cứu rồi gửi yêu cầu đặt','Có thể xem; từ chối tạo booking'),
('T07','Chat giới hạn','Tin trống hoặc hơn 2.000 ký tự','Không gọi AI; báo lỗi dữ liệu'),
('T08','Chat lỗi dịch vụ','Giả lập Gemini lỗi hoặc thiếu cấu hình','Tin khách còn; có phản hồi dự phòng'),
('T09','Chat khác phiên','Đổi định danh yêu cầu đọc lịch sử','Không đọc tin thuộc người khác'),
('T10','Đặt hợp lệ','Lịch mở, còn chỗ, dữ liệu đúng','Một booking chờ xác nhận cùng lịch sử'),
('T11','Sai nhóm khách','Số âm, số lẻ hoặc tổng bằng 0','Không tạo đơn'),
('T12','Sai lịch hoặc hạn','Lịch của tour khác; quá hạn đăng ký','Từ chối; không giảm sức chứa'),
('T13','Đặt đồng thời','Hai yêu cầu tranh chỗ cuối','Số khách được nhận không vượt sức chứa'),
('T14','Lỗi giữa giao dịch','Gây lỗi sau lưu đơn trước lưu lịch sử','Hoàn tác toàn bộ thay đổi trong giao dịch'),
('T15','Email lỗi','Lỗi mail sau commit booking','Đơn vẫn có mã và truy xuất được'),
('T16','Booking khác chủ','Khách A xem hoặc hủy đơn B','Từ chối và không đổi dữ liệu'),
('T17','Khách hủy đơn','Chờ xác nhận so với đã xác nhận','Chỉ ca còn chờ được hủy với lý do'),
('T18','Đại lý truy cập chéo','Đại lý A sửa tour hoặc đơn B','Bị từ chối ở máy chủ'),
('T19','Đại lý tự xuất bản','Gửi trạng thái nhận đặt trong biểu mẫu','Không bỏ qua quyền duyệt'),
('T20','Sửa lịch có khách','Đổi ngày hoặc giảm sức chứa quá mức','Từ chối; giữ booking đang có'),
('T21','Khởi tạo VNPay','Đơn của mình; pending còn hạn','Dùng lại phù hợp; booking chưa thành đã trả'),
('T22','VNPay sai chữ ký','Tham số đã bị thay đổi','Mã 97; không ghi nhận thanh toán'),
('T23','VNPay sai tiền','Chữ ký hợp lệ nhưng số tiền lệch','Mã 04; booking giữ nguyên'),
('T24','VNPay thành công','Tham chiếu số tiền trạng thái đúng','Payment và booking cập nhật đúng một lần'),
('T25','Kết quả gửi lặp','IPN lặp; return đến trước hoặc sau','Không ghi tiền hoặc lịch sử lần hai'),
('T26','Kết quả đến muộn','Thành công nhưng booking đã hủy','Giữ diện đối soát; không tự mở lại đơn'),
('T27','Ghi thu tiền','Số tiền dương trong hạn mức','Một receipt gắn người ghi và chứng từ'),
('T28','Trùng hoặc vượt thu','Tham chiếu trùng hoặc đã đủ tiền','Từ chối ghi sổ; tổng không bị tăng'),
('T29','Hoàn tiền','Đơn đã hủy, khoản hoàn trong số dư','Lưu refund; không phát lệnh ngân hàng'),
('T30','Hoàn sai điều kiện','Đơn chưa hủy hoặc vượt tiền còn được hoàn','Không ghi refund'),
('T31','Đổi trạng thái sai','Bỏ qua đã xác nhận hoặc chưa đủ tiền','Từ chối chuyển; không thêm lịch sử sai'),
('T32','Hoàn tất sớm','Chuyến chưa kết thúc hoặc chưa thanh toán','Không chuyển hoàn tất'),
('T33','Tổng hợp nhiều bảng con','Một đơn có nhiều payment và dòng sổ','Không nhân bản số tiền khi nối bảng'),
('T34','Kỳ doanh thu','Ngày tạo khác ngày ghi nhận','Tổng theo đúng trường thời gian chọn'),
('T35','Báo cáo rỗng','Kỳ không có dữ liệu','Hiển thị 0 hoặc tập rỗng đúng nhãn'),
('T36','Quyền báo cáo','Nhân viên không có quyền xem doanh thu','Không trả số liệu hoặc dữ liệu chi tiết'),
('T37','Ràng buộc dữ liệu','Xóa tour đã có booking; ghép sai lịch','Khóa ngoại chặn dữ liệu không hợp lệ'),
('T38','Hiệu năng tra cứu','20 người đồng thời trên bộ dữ liệu đã chốt','Đo p95 và lỗi; đối chiếu mục tiêu 3 giây'),
]
data('tests','Bộ ca kiểm thử và kết quả mong đợi',['Mã','Ca thử và dữ liệu','Kết quả mong đợi','Kết quả thực tế'],[[a,b+'\n'+c,e,'Chưa ghi nhận'] for a,b,c,e in testrows],[1.3,6,6.7,2.5],10.5)
data('screens','Danh sách màn hình theo nhiệm vụ',['Nhóm','Màn hình','Thông tin hoặc thao tác chính'],[
['Khách','Trang chủ và tra cứu','Bộ lọc, kết quả phân trang, nội dung nổi bật'],
['Khách','Chi tiết tour','Lịch trình, lịch đi về, giá theo lịch, đại lý và chính sách'],
['Khách','Chatbot','Tin nhắn theo phiên, phản hồi và đường dẫn tour'],
['Khách hàng','Đăng ký đăng nhập hồ sơ','Thông tin tài khoản, xác thực và quản lý cá nhân'],
['Khách hàng','Đặt tour và thanh toán','Số khách, liên hệ, tổng tiền, phương thức và kết quả'],
['Khách hàng','Danh sách chi tiết booking','Mã đơn, trạng thái, lịch sử và hủy theo điều kiện'],
['Đại lý','Tour và lịch','Chuẩn bị sản phẩm, sức chứa và hạn đăng ký'],
['Đại lý','Vận hành đơn và sổ tiền','Trạng thái, hành khách, thu hoàn và chứng từ'],
['Đại lý','Thống kê','Bộ lọc, giá trị đơn, tiền thu ròng và doanh thu ghi nhận'],
['Quản trị','Nội dung xuất bản và quyền','Duyệt tour, quản lý dữ liệu và tài khoản'],
['Quản trị','Báo cáo và đối soát','Doanh thu theo kỳ; payment cần kiểm tra']],[2.8,5,8.7])
data('evaluation','Đối chiếu mục tiêu và mức độ bằng chứng',['Mục tiêu','Kết quả thiết kế','Điều kiện xác nhận ứng dụng'],[
['Tra cứu và chatbot','Có tác nhân, ngữ cảnh, lịch sử và dự phòng','Chạy bộ câu hỏi, thử lỗi AI và riêng tư phiên'],
['Đặt tour','Có giao dịch, kiểm tra lịch và chụp giá chính sách','Thử cạnh tranh chỗ và hoàn tác khi lỗi'],
['Thanh toán','Có lần thử, chữ ký, chống lặp và đối soát','Chạy sandbox và lưu các bộ kết quả nhận'],
['Vận hành đại lý','Có phạm vi sở hữu, trạng thái và sổ thu hoàn','Thử truy cập chéo cùng hạn mức thu hoàn'],
['Thống kê','Phân biệt giá trị đơn, thu ròng và doanh thu','Đối chiếu tập dữ liệu biết trước và kỳ báo cáo'],
['Dữ liệu và tài liệu','33 bảng, 347 cột; 26 ca chính và 93 ca bổ trợ','Đối chiếu migration schema thực tế và bằng chứng nghiệm thu']],[3.5,6.4,6.6])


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


# Cover derived from the supplied outline.
center('TRƯỜNG ĐẠI HỌC KIẾN TRÚC ĐÀ NẴNG',15,True,4,16)
center('KHOA CÔNG NGHỆ THÔNG TIN',15,True,36)
p=para();p.alignment=WD_ALIGN_PARAGRAPH.CENTER;p.paragraph_format.first_line_indent=Cm(0)
p.paragraph_format.space_after=Pt(36)
p.add_run().add_picture(str(BASE/'media_BM02_De_cuong_CT'/'image1.png'),width=Cm(3.6))
center('BÁO CÁO ĐỒ ÁN TỐT NGHIỆP',20,True,16,0,'Title')
center('XÂY DỰNG NỀN TẢNG KẾT NỐI DU LỊCH\nTÍCH HỢP CHATBOT AI HỖ TRỢ TƯ VẤN\nĐẶT TOUR VÀ THỐNG KÊ\nHOẠT ĐỘNG KINH DOANH',17,True,40)
for t in ['Giảng viên hướng dẫn\tTS. Lê Văn Minh','Sinh viên thực hiện\tLê Toàn Trung','Mã số sinh viên\t2251220086','Lớp\t22CT2']:
    p=para(t);p.paragraph_format.first_line_indent=Cm(0);p.paragraph_format.left_indent=Cm(1.1)
    p._p.get_or_add_pPr().append(xml('w:contextualSpacing',val='0'))
    p.paragraph_format.tab_stops.add_tab_stop(Cm(6.4))
    p.paragraph_format.line_spacing=1.4
    for r in p.runs:r.font.size=Pt(14)
center('Đà Nẵng năm 2026',14,True,0,112)

front=d.add_section(WD_SECTION_START.NEW_PAGE);numbering(front,'lowerRoman',1)
para('LỜI CẢM ƠN','Report Front')
prose('''Em xin cảm ơn quý thầy cô Khoa Công nghệ thông tin, Trường Đại học Kiến trúc Đà Nẵng đã giảng dạy và tạo nền tảng kiến thức để em thực hiện đồ án tốt nghiệp. Những kiến thức về lập trình, cơ sở dữ liệu và phân tích thiết kế hệ thống giúp em tiếp cận bài toán từ yêu cầu người dùng đến tổ chức dữ liệu và xử lý nghiệp vụ.

Em xin cảm ơn giảng viên hướng dẫn TS. Lê Văn Minh đã định hướng đề tài và góp ý trong quá trình hoàn thiện nội dung. Qua việc nghiên cứu nền tảng kết nối du lịch, em có cơ hội tổng hợp kiến thức và rèn luyện cách trình bày một giải pháp phần mềm có ranh giới và tiêu chí đánh giá rõ ràng.

Em mong nhận được ý kiến của quý thầy cô để tiếp tục hoàn thiện giải pháp, đặc biệt ở các nội dung kiểm thử tích hợp, đánh giá chatbot và vận hành thực tế.''')
p=center('Sinh viên thực hiện\nLê Toàn Trung',13,False,0,24);p.alignment=WD_ALIGN_PARAGRAPH.RIGHT
d.add_page_break();para('TÓM TẮT ĐỒ ÁN','Report Front')
prose('''Đề tài nghiên cứu nền tảng web kết nối khách hàng với đại lý du lịch, tích hợp chatbot AI hỗ trợ tư vấn và công cụ thống kê hoạt động kinh doanh. Phạm vi trọng tâm bao gồm tra cứu tour, quản lý lịch khởi hành, tạo và xử lý booking, tích hợp thanh toán VNPay, ghi sổ thu hoàn tiền và phân quyền theo vai trò cùng phạm vi sở hữu.

Giải pháp sử dụng kiến trúc Laravel MVC kết hợp các service nghiệp vụ và cơ sở dữ liệu MySQL hoặc MariaDB. Chatbot tiếp nhận câu hỏi, tra cứu thông tin liên quan rồi cung cấp ngữ cảnh cho Gemini; việc tạo booking vẫn đi qua kiểm tra giá và sức chứa ở máy chủ. Thanh toán được tách thành các lần thử, có xác thực kết quả, chống ghi nhận lặp và xử lý trường hợp cần đối soát. Dữ liệu báo cáo phân biệt giá trị booking, tiền thu ròng và doanh thu đã ghi nhận.

Kết quả trình bày được tổ chức thành năm chương, gồm tổng quan, nghiên cứu công nghệ và công cụ, phân tích thiết kế, kết quả thực hiện và kết luận. Phần phân tích có 26 ca sử dụng trọng tâm, danh mục 93 chức năng bổ trợ, từ điển 33 bảng với 347 cột cùng thiết kế giao diện; chương kết quả bố trí ảnh ứng dụng, thống kê và kiểm thử. Các chỉ tiêu về hiệu năng và chất lượng tích hợp được đặt thành tiêu chí đánh giá; kết luận nghiệm thu cần dựa trên bằng chứng chạy ứng dụng. Báo cáo tạo cơ sở cho triển khai, kiểm tra và phát triển tiếp nền tảng trong phạm vi đồ án.''')
para('Từ khóa  Du lịch trực tuyến, Laravel, chatbot AI, Gemini, VNPay, booking, thống kê kinh doanh.','Report Small')

# Build the body first, then insert front indexes in place before its section break.
index_anchor=para('INDEX_ANCHOR','Report Small')
body=d.add_section(WD_SECTION_START.NEW_PAGE);numbering(body,'decimal',1)

def parse_content():
    text=(BASE/'report_content_5_chuong.txt').read_text()
    for block in re.split(r'\n\s*\n',text.strip()):
        block=block.strip()
        if block.startswith('### '):heading(block[4:],3)
        elif block.startswith('## '):heading(block[3:],2)
        elif block.startswith('# '):heading(block[2:],1)
        elif block.startswith('{{'):
            for line in block.splitlines():
                kind,key=line.strip()[2:-2].split(':',1)
                if kind=='screenshots':
                    screenshot_groups()
                elif kind=='table':
                    title,headers,rows,widths,size=DATA[key];tbl(title,headers,rows,widths,size)
                elif kind=='fig':
                    n,title=FIGS[key]
                    path=ui/(n+'.png') if isinstance(n,str) else media/f'image{n}.png'
                    image_figure(path,title,'Minh họa thiết kế giao diện của đề tài' if isinstance(n,str) else 'Theo tài liệu phân tích hệ thống [12]')
                    relation_map={'erd_tour':0,'erd_booking':2,'erd_money':3,'erd_auth':8}
                    if key in relation_map:
                        rr=relations[relation_map[key]]
                        tbl('Các khóa ngoại trong '+title.lower(),['Mã','Khóa ngoại và bảng đích','Bội số con cha','Khi xóa'],rr[1:],[1.1,9.0,3.1,3.3],10.5)
                elif kind=='algorithm':
                    para('Trình tự xử lý tại service','Heading 3')
                    for x in ['1. Xác thực tài khoản và kiểm tra dữ liệu yêu cầu.','2. Bắt đầu giao dịch; khóa tour và lịch theo trật tự thống nhất.','3. Kiểm tra lại quyền nhận đặt, hạn đăng ký và sức chứa.','4. Tính tổng tiền từ giá máy chủ; lưu booking và các thông tin chụp.','5. Lưu lịch sử ban đầu; commit giao dịch.','6. Sau commit, gửi thông báo; khởi tạo thanh toán nếu khách lựa chọn.']:
                        p=para(x);p.paragraph_format.first_line_indent=Cm(0)
        elif block.startswith('**') and block.endswith('**'):
            para(block[2:-2],'Report Appendix')
        else:prose(block)

parse_content()

heading('TÀI LIỆU THAM KHẢO',1)
refs=[
('Vietravel','Trang dịch vụ du lịch và tra cứu booking','https://travel.com.vn/'),
('Booking.com','Demand API version 3.1 documentation','https://developers.booking.com/demand/docs/open-api/demand-api'),
('Google','Gemini API Text generation','https://ai.google.dev/gemini-api/docs/text-generation'),
('Lewis P và cộng sự 2020','Retrieval Augmented Generation for Knowledge Intensive NLP Tasks','https://arxiv.org/abs/2005.11401'),
('Laravel','Database Getting Started version 12.x','https://laravel.com/docs/12.x/database'),
('Laravel','Query Builder Pessimistic Locking version 12.x','https://laravel.com/docs/12.x/queries#pessimistic-locking'),
('Oracle','MySQL 8.4 Reference Manual Foreign Key Constraints','https://dev.mysql.com/doc/refman/8.4/en/create-table-foreign-keys.html'),
('PHP Group','PHP Manual password_hash','https://www.php.net/manual/en/function.password-hash.php'),
('VNPay','Tài liệu kết nối cổng thanh toán và chuyển đổi thuật toán ký','https://sandbox.vnpayment.vn/apis/docs/chuyen-doi-thuat-toan/changeTypeHash.html'),
('Object Management Group 2017','Unified Modeling Language version 2.5.1','https://www.omg.org/spec/UML/2.5.1'),
]
for i,(author,title,url) in enumerate(refs,1):
    p=para(f'[{i}] {author}. {title}. Truy cập ngày 25 tháng 11 năm 2026.','Normal')
    p.paragraph_format.first_line_indent=Cm(0);p.paragraph_format.space_after=Pt(2);p.paragraph_format.line_spacing=1.15
    p.paragraph_format.keep_with_next=True
    for r in p.runs:r.font.size=Pt(12)
    p=para(url,'Report Small');p.paragraph_format.space_after=Pt(6)
for t in ['[11] Lê Toàn Trung. DATN_2. Bản thảo báo cáo đồ án tốt nghiệp do sinh viên cung cấp, năm 2026.','[12] PhanTichThietKeHeThong. Tài liệu phân tích và thiết kế hệ thống, gồm đặc tả chức năng và từ điển dữ liệu do sinh viên cung cấp.','[13] Trường Đại học Kiến trúc Đà Nẵng, Khoa Công nghệ thông tin. BM02 Đề cương đồ án tốt nghiệp. Mẫu cấu trúc đề cương.']:
    p=para(t);p.paragraph_format.first_line_indent=Cm(0);p.paragraph_format.space_after=Pt(6);p.paragraph_format.line_spacing=1.15
    for r in p.runs:r.font.size=Pt(12)

heading('PHỤ LỤC A ĐẶC TẢ CA SỬ DỤNG TRỌNG TÂM',1)
prose('Phụ lục này mô tả 26 ca sử dụng trọng tâm theo cùng mã với danh mục chương 3. Các quy tắc được hệ thống hóa từ tài liệu phân tích [12]. Những cơ chế xác thực, kiểm tra quyền và bảo vệ phạm vi dữ liệu áp dụng cho mọi ca tương ứng, kể cả khi không lặp lại trong từng bước.')
for title,spec in specs:
    p=para(title,'Report Appendix');p.paragraph_format.space_before=Pt(10)
    for label,fieldname in [('Tác nhân và mục tiêu','Tác nhân và mục tiêu'),('Điều kiện','Kích hoạt và điều kiện trước'),('Đầu vào','Dữ liệu đầu vào'),('Luồng chính','Luồng chính'),('Ngoại lệ','Nhánh thay thế và ngoại lệ'),('Quy tắc','Quy tắc nghiệp vụ'),('Hậu điều kiện','Kết quả sau thực hiện')]:
        t=spec.get(fieldname,'').strip().replace('..','.')
        if label=='Điều kiện':
            t=re.sub(r'^Người dùng hoặc hệ thống ngoài gửi yêu cầu .*?\. ','',t)
        t=re.sub(r'(?<=[.!?])(?=\d+\.)',' ',t)
        p=para(style='Report Small');p.paragraph_format.line_spacing=1.2;p.paragraph_format.space_after=Pt(4)
        r=p.add_run(label+'  ');r.bold=True;p.add_run(t)

heading('PHỤ LỤC B TỪ ĐIỂN CƠ SỞ DỮ LIỆU',1)
prose('Từ điển gồm đầy đủ 33 bảng và 347 cột theo schema được mô tả trong tài liệu phân tích [12]. PK là khóa chính, FK là cột thuộc khóa ngoại và UK là dấu duy nhất ghi trong metadata. Dấu gạch thể hiện không có khóa được liệt kê. Trường NULL mô tả khả năng nhận giá trị rỗng ở cấu trúc dữ liệu; điều kiện bắt buộc của từng chức năng còn được kiểm tra ở tầng ứng dụng.')
prose('Những khóa ghép và quy tắc xóa được giải thích ở chương 3. Các cột có tên giữ nguyên cách đặt trong schema để thuận tiện đối chiếu, kể cả những tên viết tắt hoặc khác quy tắc đặt tên thông thường. Bảng hạ tầng được liệt kê vì cần cho phục hồi và tái lập môi trường, nhưng không tự chứng minh tính năng tương ứng đã được kích hoạt.')
for name,rows in schemas:
    title=re.sub(r'^A \d+ ','',name)
    tbl('Cấu trúc bảng '+title,rows[0],rows[1:],[6.4,5.6,1.6,2.9],10.5)

heading('PHỤ LỤC C DANH MỤC CHỨC NĂNG BỔ TRỢ',1)
prose('Các chức năng UC27 đến UC119 bổ sung cho các luồng trọng tâm, được giữ độc lập theo danh mục phân tích [12]. Chức năng CRUD vẫn phải tuân thủ quyền và ràng buộc dữ liệu. Vai trò quản trị trong bảng được hiểu là người có quyền phù hợp, không mặc định mọi nhân viên có quyền toàn phần.')
tbl('Danh mục 93 chức năng bổ trợ',support[0],support[1:],[1.6,10.7,4.2])

heading('PHỤ LỤC D HƯỚNG DẪN TRIỂN KHAI VÀ NGHIỆM THU',1)
heading('D.1 Chuẩn bị môi trường',2)
prose('Chuẩn bị bản mã nguồn đã chốt phiên bản, tệp khóa phụ thuộc, hệ quản trị cơ sở dữ liệu và cấu hình môi trường thử. Kiểm tra yêu cầu của dự án trước khi cài PHP, Composer hoặc công cụ dựng tài nguyên. Tạo cơ sở dữ liệu riêng cho thử nghiệm và tài khoản kết nối có quyền phù hợp. Sao lưu dữ liệu hiện có trước khi chạy migration trên một môi trường đang được sử dụng.')
heading('D.2 Trình tự cài đặt tham chiếu',2)
for t in ['1. Cài các phụ thuộc theo composer.lock và tài liệu dự án; chỉ chạy bước dựng giao diện nếu mã nguồn có cấu hình tương ứng.','2. Tạo .env từ tệp mẫu, đặt kết nối cơ sở dữ liệu và địa chỉ ứng dụng; không đưa bí mật vào kho mã công khai.','3. Sinh khóa ứng dụng cho môi trường mới. Khi chuyển một hệ thống đã có dữ liệu, giữ và quản lý khóa theo phương án di chuyển.','4. Chạy migration sau khi đã kiểm tra schema đích; seed dữ liệu thử hoặc tài khoản theo hướng dẫn dự án. Không giả định có sẵn mật khẩu demo.','5. Thiết lập lưu trữ ảnh, quyền ghi cần thiết và document root ở thư mục public. Kiểm tra tài nguyên tĩnh và truy cập file.','6. Cấu hình email; nếu dùng hàng đợi thì khởi động worker đúng loại và kiểm tra xử lý job lỗi.','7. Cấu hình Gemini và VNPay bằng khóa môi trường thử; khai báo URL nhận kết quả và kiểm tra khả năng truy cập.','8. Chạy bộ ca kiểm thử bắt buộc, lưu bằng chứng và đối chiếu dữ liệu trước khi mở cho người dùng.']:
    p=para(t);p.paragraph_format.first_line_indent=Cm(0);p.paragraph_format.space_after=Pt(5)
para('Một số lệnh Laravel tham chiếu','Heading 3')
for cmd in ['composer install','php artisan key:generate','php artisan migrate','php artisan storage:link','php artisan queue:work']:
    para(cmd,'Report Code')
prose('Các lệnh trên chỉ được áp dụng sau khi kiểm tra cấu hình và tài liệu của mã nguồn. Không chạy key:generate để thay khóa của một hệ thống đang vận hành tùy ý. queue:work chỉ cần khi cấu hình sử dụng hàng đợi và đã chọn đúng kết nối. Quy trình này không yêu cầu xóa bảng hoặc chạy migration làm mất dữ liệu.')
heading('D.3 Kiểm tra sau triển khai',2)
prose('Kiểm tra trang công khai, đăng nhập từng vai trò và truy cập chéo; tạo một booking hợp lệ rồi xác minh lịch sử và email. Thử một giao dịch sandbox cùng kết quả gửi lặp. Đối chiếu khoản thu hoàn với báo cáo và thử tình huống không có dữ liệu. Kiểm tra tệp cấu hình không truy cập được từ web, lỗi ứng dụng không lộ bí mật và chỉ những thư mục cần thiết có quyền ghi.')
prose('Tạo và phục hồi thử bản sao lưu trong môi trường riêng. Sau phục hồi, đối chiếu số booking, payment, sổ tiền và các khóa ngoại quan trọng. Nếu worker hoặc dịch vụ ngoài ngừng, người vận hành cần biết dữ liệu nào đã lưu, việc nào đang chờ và cách tiếp tục xử lý mà không tạo trùng giao dịch.')
heading('D.4 Hồ sơ bằng chứng nghiệm thu',2)
tbl('Thông tin cần lưu cho mỗi ca thử',['Trường','Nội dung cần ghi'],[
['Mã ca và mục tiêu','Dùng mã T01 đến T38; bổ sung mã cho các ca phát sinh'],
['Phiên bản và môi trường','Commit hoặc bản phát hành, PHP, framework, cơ sở dữ liệu và cấu hình liên quan'],
['Dữ liệu đầu vào','Tài khoản vai trò, đối tượng, thời gian, số tiền và tiền điều kiện'],
['Kết quả thực tế','Phản hồi quan sát được, thay đổi dữ liệu và thông báo'],
['Bằng chứng','Ảnh chụp, log đã loại bí mật và truy vấn đối chiếu'],
['Kết luận','Đạt hoặc không đạt sau khi so với kết quả mong đợi; lỗi cần sửa']],[4,12.5])

# Fill static front indexes using stable bookmarks and page cache from the QA PDF.
# The number of paragraphs is identical between passes, so page positions converge.
front_nodes=[]
def capture(fn):
    before=set(d.element.body)
    fn()
    for el in list(d.element.body):
        if el not in before:
            d.element.body.remove(el);front_nodes.append(el)

def index_block(title,items):
    p=para(title,'Report Front');p.paragraph_format.page_break_before=True
    for item in items:toc_line(item)

capture(lambda:index_block('MỤC LỤC',[e for e in entries if e['level']<=2]))
capture(lambda:index_block('DANH MỤC HÌNH',figures))
capture(lambda:index_block('DANH MỤC BẢNG',tables))
def glossary():
    p=para('DANH MỤC TỪ VIẾT TẮT','Report Front');p.paragraph_format.page_break_before=True
    table=d.add_table(rows=1,cols=2);table.autofit=False
    for c,t in zip(table.rows[0].cells,['Từ viết tắt','Giải thích']):c.text=t
    for a,b in [('AI','Trí tuệ nhân tạo'),('API','Giao diện lập trình ứng dụng'),('Booking','Đơn đặt tour'),('CRUD','Tạo đọc sửa và xóa dữ liệu'),('CSRF','Giả mạo yêu cầu từ trang khác'),('ERD','Sơ đồ quan hệ thực thể'),('FK','Khóa ngoại'),('Guard','Cơ chế xác thực một khu vực ứng dụng'),('IPN','Thông báo kết quả giữa máy chủ của cổng và ứng dụng'),('MVC','Mô hình Model View Controller'),('ORM','Ánh xạ đối tượng và dữ liệu quan hệ'),('p95','Phân vị 95 phần trăm của thời gian phản hồi'),('PK','Khóa chính'),('Receipt','Khoản ghi nhận thu tiền'),('Refund','Khoản ghi nhận hoàn tiền'),('UC','Ca sử dụng'),('UK','Khóa hoặc dấu duy nhất trong metadata'),('UML','Ngôn ngữ mô hình hóa thống nhất')]:
        cells=table.add_row().cells;cells[0].text=a;cells[1].text=b
    for i,row in enumerate(table.rows):
        for j,c in enumerate(row.cells):
            c.width=Cm(3.3 if j==0 else 13.2);c.vertical_alignment=WD_CELL_VERTICAL_ALIGNMENT.CENTER
            pr=c._tc.get_or_add_tcPr();b=xml('w:tcBorders')
            for edge in ['top','left','bottom','right']:b.append(xml('w:'+edge,val='single',sz=4,color='D9D9D9'))
            pr.append(b)
            if i==0:pr.append(xml('w:shd',fill='E7E6E6'))
            for p in c.paragraphs:
                p.paragraph_format.first_line_indent=Cm(0);p.paragraph_format.line_spacing=1.15
                p.paragraph_format.space_before=Pt(3);p.paragraph_format.space_after=Pt(3)
                for r in p.runs:r.font.size=Pt(11);r.bold=i==0
capture(glossary)
for el in front_nodes:index_anchor._p.addprevious(el)
index_anchor._p.getparent().remove(index_anchor._p)

# Suppress an unnecessary break immediately after the section break.
first=d.element.body.xpath('./w:p[w:pPr/w:pStyle[@w:val="Heading1"]]')[0]
pf=first.find(qn('w:pPr'))
for e in pf.findall(qn('w:pageBreakBefore')):pf.remove(e)
pf.append(xml('w:pageBreakBefore',val='0'))

settings=d.settings.element
for e in settings.findall(qn('w:updateFields')):settings.remove(e)
settings.append(xml('w:updateFields',val='true'))
coreprops=d.core_properties
coreprops.title='Nền tảng kết nối du lịch tích hợp chatbot AI hỗ trợ tư vấn đặt tour và thống kê hoạt động kinh doanh'
coreprops.author='Lê Toàn Trung';coreprops.subject='Báo cáo đồ án tốt nghiệp Công nghệ thông tin'
coreprops.keywords='Laravel, du lịch, Gemini, VNPay, booking, thống kê'
coreprops.comments=''
d.save(OUT)
# Preserve the template's unused numbering definitions byte for byte.
with ZipFile(REFERENCE) as zref, ZipFile(OUT) as zout:
    parts=[(info,zref.read(info.filename) if info.filename=='word/numbering.xml' else zout.read(info.filename)) for info in zout.infolist()]
tmp=OUT.with_suffix('.tmp.docx')
with ZipFile(tmp,'w') as z:
    for info,blob in parts:z.writestr(info,blob)
tmp.replace(OUT)
(BASE/'index_manifest_5_chuong.json').write_text(json.dumps({'entries':entries,'figures':figures,'tables':tables},ensure_ascii=False,indent=2))
print(json.dumps({'output':str(OUT),'bytes':OUT.stat().st_size,'screenshot_slots':len(SCREENS),'chapters':5,'headings':len(entries),'figures':len(figures),'tables':len(tables),'uc':len(specs),'schema_tables':len(schemas),'schema_columns':sum(len(v)-1 for _,v in schemas)},ensure_ascii=False))
