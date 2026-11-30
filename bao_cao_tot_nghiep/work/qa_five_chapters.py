from pathlib import Path
import json,re,hashlib,argparse
from pypdf import PdfReader
from PIL import Image,ImageDraw
from docx import Document
from zipfile import ZipFile
from screens_5_chuong import SCREENS

parser=argparse.ArgumentParser();parser.add_argument('render');parser.add_argument('--label',default='5-v2');args=parser.parse_args()
B=Path(__file__).resolve().parent;R=B/args.render
out=B.parent/'Bao_cao_tot_nghiep_Le_Toan_Trung_5_chuong.docx'
pdf=R/'Bao_cao_tot_nghiep_Le_Toan_Trung_5_chuong.pdf'
reader=PdfReader(pdf);ts=[p.extract_text() for p in reader.pages]
norm=lambda s:re.sub(r'\s+','',s).replace('\u00ad','')
m=json.loads((B/'index_manifest_5_chuong.json').read_text())
body=max(i for i,t in enumerate(ts) if norm('CHƯƠNG 1 TỔNG QUAN VỀ ĐỀ TÀI') in norm(t))
cache={};missing=[]
for item in sum(m.values(),[]):
    found=[i for i,t in enumerate(ts) if norm(item['text']) in norm(t)]
    if found:cache[item['text']]=str(max(found)-body+1)
    else:missing.append(item['text'])
(B/'page_cache_5_chuong.json').write_text(json.dumps(cache,ensure_ascii=False,indent=2))
slot_pages={};slot_errors=[]
for s in SCREENS:
    hits=[i for i,t in enumerate(ts) if 'Chèn ảnh '+s['id']+' tại đây' in t]
    if len(hits)!=1:slot_errors.append((s['id'],'frame count',len(hits)));continue
    i=hits[0];slot_pages[s['id']]=i+1
    if norm(s['subsection']+' '+s['title']) not in norm(ts[i]):slot_errors.append((s['id'],'heading separated from frame'))
    fig='Giao diện '+s['title'][0].lower()+s['title'][1:]
    if norm(fig) not in norm(ts[i]):slot_errors.append((s['id'],'caption separated from frame'))
doc=Document(out)
chapters=[p.text for p in doc.paragraphs if p.style.name=='Heading 1' and p.text.startswith('CHƯƠNG ')]
assert len(chapters)==5 and [int(x.split()[1]) for x in chapters]==[1,2,3,4,5]
text='\n'.join(p.text for p in doc.paragraphs)
assert 'CHƯƠNG 6' not in text
assert 'Mô phỏng thiết kế màn hình' not in text
assert len(doc.inline_shapes)==20 # nineteen retained analysis diagrams and the cover logo
assert len([t for t in doc.tables if len(t.columns)==1 and 'Chèn ảnh UI' in t.cell(0,0).text])==54
with ZipFile(out) as z:
    assert z.testzip() is None
    instr=doc.element.xpath('.//w:instrText/text()')
    expected_fields=len([x for x in m['entries'] if x['level']<=2])+len(m['figures'])+len(m['tables'])
    assert len([x for x in instr if 'PAGEREF' in x])==expected_fields
    names=set(doc.element.xpath('.//w:bookmarkStart/@w:name'))
    anchors=doc.element.xpath('.//w:hyperlink/@w:anchor')
    assert not [x for x in anchors if x not in names]

files=sorted(R.glob('page-*.png'),key=lambda p:int(p.stem.split('-')[1]))
assert len(files)==len(ts)

# Reuse only the pixel-identical body regions of pages already reviewed in the delivered report.
reviewed={}
for f in (B/'render-final').glob('page-*.png'):
    im=Image.open(f).convert('RGB');cr=im.crop((0,0,im.width,im.height-50))
    reviewed[hashlib.sha256(cr.tobytes()).hexdigest()]=f.name
unreviewed=[];matched=[]
for i,f in enumerate(files,1):
    im=Image.open(f).convert('RGB');cr=im.crop((0,0,im.width,im.height-50))
    h=hashlib.sha256(cr.tobytes()).hexdigest()
    if h in reviewed:matched.append((i,reviewed[h]))
    else:unreviewed.append(i)
for start in range(0,len(unreviewed),4):
    w,h=Image.open(files[0]).size;sheet=Image.new('RGB',(w*2,h*2+32),'#ddd');q=ImageDraw.Draw(sheet)
    for j,n in enumerate(unreviewed[start:start+4]):
        im=Image.open(files[n-1]).convert('RGB');x=j%2*w;y=j//2*(h+16)
        q.text((x+10,y+2),f'PDF page {n}',fill='black');sheet.paste(im,(x,y+16))
    sheet.save(B/f'qa-{args.label}-{start//4+1}.png')
summary=dict(pages=len(ts),body_start=body+1,chapters=chapters,missing_index_entries=missing,slot_errors=slot_errors,slots=slot_pages,pixel_identical_to_prior_review=matched,pages_to_inspect=unreviewed,qa_sheets=(len(unreviewed)+3)//4,figures=len(m['figures']),tables=len(m['tables']))
(B/f'qa-{args.label}-summary.json').write_text(json.dumps(summary,ensure_ascii=False,indent=2))
(B/f'page_text_{args.label}.json').write_text(json.dumps(ts,ensure_ascii=False,indent=2))
print(json.dumps({k:v for k,v in summary.items() if k not in ['slots','pixel_identical_to_prior_review','pages_to_inspect']},ensure_ascii=False))
print('Existing reviewed pages',len(matched),'new pages to inspect',len(unreviewed))
