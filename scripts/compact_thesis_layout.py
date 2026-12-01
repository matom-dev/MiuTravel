"""Compact the thesis layout without changing its text, figures or citations.

Use the bundled document Python. Render the DOCX and then run
--refresh-fields PDF before the final render to update page references.
"""
from pathlib import Path
from io import BytesIO
import argparse
import hashlib
import json
import re
import shutil
from docx import Document
from docx.shared import Cm, Pt
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.enum.table import WD_ROW_HEIGHT_RULE
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from docx.text.paragraph import Paragraph
from PIL import Image, ImageChops

ROOT = Path(__file__).resolve().parents[1]
TARGET = ROOT / 'bao_cao_tot_nghiep/Bao_cao_tot_nghiep_Le_Toan_Trung_hoan_thien_nghiep_vu.docx'
WORK = ROOT / 'bao_cao_tot_nghiep/work/layout-compact'
WORK.mkdir(parents=True, exist_ok=True)
BACKUP = WORK / 'source.docx'
parser = argparse.ArgumentParser()
parser.add_argument('--refresh-fields', type=Path)
args = parser.parse_args()

if args.refresh_fields:
    from pypdf import PdfReader
    doc = Document(TARGET)
    normalize = lambda s: re.sub(r'\s+', '', s).replace('\u00ad', '')
    pages = [page.extract_text() for page in PdfReader(args.refresh_fields).pages]
    body = max(i for i, t in enumerate(pages) if normalize('CHƯƠNG 1 TỔNG QUAN VỀ ĐỀ TÀI') in normalize(t))
    targets = {}
    for p in (Paragraph(e, doc) for e in doc.element.body.iter(qn('w:p'))):
        if p.style.name != 'Report TOC':
            for bookmark in p._p.xpath('./w:bookmarkStart'):
                targets[bookmark.get(qn('w:name'))] = p.text
    changed, missing = 0, []
    for p in doc.paragraphs:
        match = next((re.search(r'PAGEREF\s+(\S+)', i.text or '') for i in p._p.xpath('.//w:instrText') if 'PAGEREF' in (i.text or '')), None)
        if not match or match[1] not in targets:
            continue
        hits = [i for i, text in enumerate(pages) if normalize(targets[match[1]]) in normalize(text)]
        if not hits:
            missing.append(targets[match[1]])
            continue
        value, active, written = str(max(hits) - body + 1), False, False
        for run in p._p.xpath('./w:r'):
            for char in run.xpath('./w:fldChar'):
                if char.get(qn('w:fldCharType')) == 'separate': active = True
                elif char.get(qn('w:fldCharType')) == 'end': active = False
            if active:
                for text in run.xpath('./w:t'):
                    new = value if not written else ''
                    changed += text.text != new
                    text.text, written = new, True
    assert not missing, missing
    if changed:
        doc.save(TARGET)
    print(json.dumps({'page_references_updated': changed, 'pages': len(pages)}))
    raise SystemExit

if not BACKUP.exists():
    shutil.copy2(TARGET, BACKUP)
doc = Document(BACKUP)
text_before = doc.element.body.xpath('.//w:t/text()')
counts = {'compact_image_slots': 0, 'manual_breaks_removed': 0, 'blank_paragraphs_removed': 0,
          'diagram_crops': 0, 'table_rows': 0}

# Keep the academic body face, type size, line spacing, margins and chapters.
for name, before, after in [('Heading 2', 8, 4), ('Heading 3', 7, 3)]:
    f = doc.styles[name].paragraph_format
    f.space_before, f.space_after = Pt(before), Pt(after)

body_started = False
chapter_five = False
deployment_appendix = False
for p in list(doc.paragraphs):
    if p.style.name == 'Heading 1' and p.text.startswith('CHƯƠNG 1 '):
        body_started = True
    if p.style.name == 'Report TOC':
        p.paragraph_format.line_spacing = 1
        p.paragraph_format.space_before, p.paragraph_format.space_after = Pt(0), Pt(.75)
        for run in p._p.xpath('.//w:r'):
            pr = run.get_or_add_rPr()
            for old in list(pr.findall(qn('w:sz'))): pr.remove(old)
            size = OxmlElement('w:sz'); size.set(qn('w:val'), '20'); pr.append(size)
    if p.style.name == 'Report Front' and p.text.startswith(('DANH MỤC HÌNH', 'DANH MỤC BẢNG', 'DANH MỤC TỪ VIẾT TẮT')):
        p.paragraph_format.page_break_before = False
        p.paragraph_format.space_before, p.paragraph_format.space_after = Pt(10), Pt(6)
    if not body_started:
        continue
    if p.style.name == 'Heading 1':
        chapter_five = p.text.startswith('CHƯƠNG 5 ')
        deployment_appendix = p.text.startswith('PHỤ LỤC D ')
        if chapter_five:
            p.paragraph_format.space_before = Pt(0)
            p.paragraph_format.space_after = Pt(4)
    if p.style.name == 'Heading 2':
        p.paragraph_format.page_break_before = False
        if chapter_five:
            p.paragraph_format.space_before, p.paragraph_format.space_after = Pt(6), Pt(3)
    if deployment_appendix and p.style.name == 'Normal':
        # Installation notes use the same compact leading as the other appendices.
        p.paragraph_format.line_spacing = 1.15
        if 'APP_ENV=testing' in p.text:
            p.alignment = WD_ALIGN_PARAGRAPH.LEFT
    # Page starts for chapters, references and appendices remain in Heading 1.
    for br in p._p.xpath('.//w:br[@w:type="page"]'):
        br.getparent().remove(br)
        counts['manual_breaks_removed'] += 1
    if p.style.name == 'Caption':
        p.paragraph_format.space_before, p.paragraph_format.space_after = Pt(3), Pt(4)
        p.paragraph_format.line_spacing = 1.05
        p.paragraph_format.first_line_indent = Cm(0)
        following = p._p.getnext()
        has_source = following is not None and ''.join(following.xpath('.//w:t/text()')).startswith('Theo tài liệu phân tích')
        p.paragraph_format.keep_with_next = p.text.startswith('Bảng ') or has_source
        p.paragraph_format.keep_together = True
    if p.text.startswith('Theo tài liệu phân tích'):
        p.paragraph_format.space_before, p.paragraph_format.space_after = Pt(0), Pt(4)
        p.paragraph_format.line_spacing = 1.05
        p.paragraph_format.keep_with_next = False
    if p._p.xpath('.//w:drawing'):
        p.paragraph_format.line_spacing = 1
        p.paragraph_format.space_before, p.paragraph_format.space_after = Pt(3), Pt(0)
        p.paragraph_format.keep_with_next = True
        p.paragraph_format.first_line_indent = Cm(0)
    if not p.text.strip() and not p._p.xpath('.//w:drawing|./w:pPr/w:sectPr|.//w:bookmarkStart|.//w:instrText'):
        previous, following = p._p.getprevious(), p._p.getnext()
        if previous is not None and following is not None and previous.tag == qn('w:tbl') and following.tag == qn('w:tbl'):
            p.paragraph_format.line_spacing = Pt(1)
            p.paragraph_format.space_before, p.paragraph_format.space_after = Pt(0), Pt(0)
            for r in p.runs: r.font.size = Pt(1)
        else:
            p._p.getparent().remove(p._p)
            counts['blank_paragraphs_removed'] += 1

for table in doc.tables:
    placeholder = len(table.columns) == 1 and 'Chèn ảnh' in table.cell(0,0).text
    if placeholder:
        counts['compact_image_slots'] += 1
        row = table.rows[0]
        row.height, row.height_rule = Cm(.8), WD_ROW_HEIGHT_RULE.AT_LEAST
        row._tr.get_or_add_trPr().append(OxmlElement('w:cantSplit'))
        caption = table._tbl.getnext()
        assert caption is not None and caption.tag == qn('w:p')
        assert ''.join(caption.xpath('.//w:t/text()')).startswith('Hình ')
        # Keep the image slot and its caption in one unsplittable row. Only the
        # slot paragraph has a border; the caption retains its native style.
        table.cell(0, 0)._tc.append(caption)
        for old in list(table.cell(0, 0)._tc.get_or_add_tcPr().findall(qn('w:tcBorders'))):
            old.getparent().remove(old)
        margins = OxmlElement('w:tcMar')
        for side in ('top', 'bottom'):
            margin = OxmlElement('w:' + side)
            margin.set(qn('w:w'), '0'); margin.set(qn('w:type'), 'dxa'); margins.append(margin)
        table.cell(0, 0)._tc.get_or_add_tcPr().append(margins)
        borders = table._tbl.tblPr.find(qn('w:tblBorders'))
        if borders is None:
            borders = OxmlElement('w:tblBorders'); table._tbl.tblPr.append(borders)
        for old in list(borders):
            borders.remove(old)
        for side in ('top', 'left', 'bottom', 'right', 'insideH', 'insideV'):
            border = OxmlElement('w:' + side); border.set(qn('w:val'), 'nil'); borders.append(border)
        instruction = table.cell(0, 0).paragraphs[0]
        edges = OxmlElement('w:pBdr')
        for side in ('top', 'left', 'bottom', 'right'):
            border = OxmlElement('w:' + side)
            for key, value in [('val', 'single'), ('sz', '4'), ('space', '2'), ('color', 'D9D9D9')]:
                border.set(qn('w:' + key), value)
            edges.append(border)
        instruction._p.get_or_add_pPr().append(edges)
        for p in row.cells[0].paragraphs:
            p.paragraph_format.space_before, p.paragraph_format.space_after = Pt(0), Pt(0)
            p.paragraph_format.line_spacing = 1
            p.paragraph_format.keep_with_next = True
        row.cells[0].paragraphs[-1].paragraph_format.keep_with_next = False
        row.cells[0].paragraphs[-1].paragraph_format.space_before = Pt(2)
        row.cells[0].paragraphs[-1].paragraph_format.space_after = Pt(1)
        continue
    compact_padding = (table.cell(0, 0).text == 'Từ viết tắt' or
                       table.cell(0, 0).text == 'Mục tiêu' and table.cell(0, 1).text == 'Kết quả thiết kế')
    for i, row in enumerate(table.rows):
        counts['table_rows'] += 1
        pr = row._tr.get_or_add_trPr()
        if not pr.findall(qn('w:cantSplit')): pr.append(OxmlElement('w:cantSplit'))
        if i == 0 and not pr.findall(qn('w:tblHeader')): pr.append(OxmlElement('w:tblHeader'))
        for cell in row.cells:
            for p in cell.paragraphs:
                p.paragraph_format.keep_with_next = i == 0
                padding = 0 if compact_padding else 2
                p.paragraph_format.space_before, p.paragraph_format.space_after = Pt(padding), Pt(padding)
                p.paragraph_format.line_spacing = 1.05

# Native cropping removes image margins while preserving the bitmap and the
# physical size of its meaningful content. Screenshots and the logo stay intact.
for index, shape in enumerate(doc.inline_shapes):
    if index == 0 or index >= 21:
        continue
    blip = shape._inline.xpath('.//a:blip')[0]
    blob = doc.part.related_parts[blip.get(qn('r:embed'))].blob
    im = Image.open(BytesIO(blob)).convert('RGB')
    diff = ImageChops.difference(im, Image.new('RGB', im.size, 'white'))
    mask = diff.point(lambda x: 255 if x > 18 else 0)
    box = mask.getbbox()
    if not box:
        continue
    pad = max(10, round(min(im.size)*.012))
    l,t,r,b = max(0,box[0]-pad),max(0,box[1]-pad),min(im.width,box[2]+pad),min(im.height,box[3]+pad)
    fw,fh = (r-l)/im.width,(b-t)/im.height
    if fw > .985 and fh > .985:
        continue
    fill = shape._inline.xpath('.//pic:blipFill')[0]
    if fill.findall(qn('a:srcRect')):
        continue
    rect = OxmlElement('a:srcRect')
    for key,value in [('l',l/im.width),('t',t/im.height),('r',(im.width-r)/im.width),('b',(im.height-b)/im.height)]:
        rect.set(key,str(round(value*100000)))
    fill.insert(1,rect)
    width,height = round(shape.width*fw),round(shape.height*fh)
    shape.width,shape.height = width,height
    for extent in shape._inline.xpath('.//a:xfrm/a:ext'):
        extent.set('cx',str(width)); extent.set('cy',str(height))
    counts['diagram_crops'] += 1

assert doc.element.body.xpath('.//w:t/text()') == text_before, 'Document text changed during layout.'
assert len(doc.inline_shapes) == 26
assert len([p for p in doc.paragraphs if p.style.name == 'Heading 1' and p.text.startswith('CHƯƠNG ')]) == 5
names = set(doc.element.xpath('.//w:bookmarkStart/@w:name'))
assert not [x for x in doc.element.xpath('.//w:hyperlink/@w:anchor') if x not in names]
doc.save(TARGET)
manifest = {'source_sha256':hashlib.sha256(BACKUP.read_bytes()).hexdigest(),
            'text_preserved':True,'images_preserved':26,'body_font_pt':13,'body_line_spacing':1.5,**counts}
(WORK/'layout-changes.json').write_text(json.dumps(manifest,ensure_ascii=False,indent=2))
print(json.dumps(manifest,ensure_ascii=False))
