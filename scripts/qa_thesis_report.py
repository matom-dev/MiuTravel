from pathlib import Path
import hashlib
import json
import re
from PIL import Image, ImageDraw
from pypdf import PdfReader
from docx import Document

ROOT = Path(__file__).resolve().parents[1]
WORK = ROOT / 'bao_cao_tot_nghiep/work'
RENDER = WORK / 'render-travel-review'
OUT = ROOT / 'bao_cao_tot_nghiep/Bao_cao_tot_nghiep_Le_Toan_Trung_hoan_thien_nghiep_vu.docx'
pdf = next(RENDER.glob('*.pdf'))
reader = PdfReader(pdf)
texts = [p.extract_text() for p in reader.pages]
for stale in RENDER.glob('page-*.png'):
    if int(stale.stem.split('-')[1]) > len(texts):
        stale.unlink()
files = sorted(RENDER.glob('page-*.png'), key=lambda p: int(p.stem.split('-')[1]))
assert len(files) == len(texts)
doc = Document(OUT)
chapters = [p.text for p in doc.paragraphs if p.style.name == 'Heading 1' and p.text.startswith('CHƯƠNG ')]
assert len(chapters) == 5
names = set(doc.element.xpath('.//w:bookmarkStart/@w:name'))
assert not [x for x in doc.element.xpath('.//w:hyperlink/@w:anchor') if x not in names]

def digest(path):
    image = Image.open(path).convert('RGB')
    return hashlib.sha256(image.crop((0, 0, image.width, image.height-50)).tobytes()).hexdigest()

prior = {}
if (WORK/'qa-travel/reviewed-digests.json').exists():
    prior.update(json.loads((WORK/'qa-travel/reviewed-digests.json').read_text()))
for directory in ['render-5-v3', 'render-5-v2', 'render-5-v1']:
    for f in (WORK/directory).glob('page-*.png'):
        prior[digest(f)] = str(f.relative_to(WORK))
matched, inspect = [], []
for index, f in enumerate(files, 1):
    old = prior.get(digest(f))
    if old:
        matched.append({'page': index, 'identical_body': old})
    else:
        inspect.append(index)

qa = WORK/'qa-travel'
qa.mkdir(exist_ok=True)
for start in range(0, len(inspect), 4):
    # Full resolution sheets retain every page pixel for detailed inspection.
    w, h = Image.open(files[0]).size
    sheet = Image.new('RGB', (w*2, (h+30)*2), '#DDDDDD')
    draw = ImageDraw.Draw(sheet)
    for slot, page in enumerate(inspect[start:start+4]):
        x, y = slot % 2*w, slot // 2*(h+30)
        draw.text((x+10, y+5), f'PDF page {page}', fill='black')
        sheet.paste(Image.open(files[page-1]), (x, y+25))
    sheet.save(qa/f'sheet-{start//4+1}.png')

normal = lambda s: re.sub(r'\s+', '', s).replace('\u00ad', '')
manifest = json.loads((WORK/'travel-report-update.json').read_text())
new_locations = []
for kind, entries in manifest['new_indexes'].items():
    for label, _ in entries:
        hits = [i for i, text in enumerate(texts) if normal(label) in normal(text)]
        assert hits, label
        page = max(hits)+1
        if kind == 'Hình':
            assert len(list(reader.pages[page-1].images)) > 0, ('Caption without image', page, label)
        new_locations.append({'label': label, 'page': page})

summary = {'pages': len(files), 'chapters': chapters, 'pixel_identical_bodies': matched,
    'pages_to_inspect': inspect, 'sheets': (len(inspect)+3)//4, 'new_content': new_locations,
    'structural_checks_passed': True}
(qa/'summary.json').write_text(json.dumps(summary, ensure_ascii=False, indent=2))
(qa/'page-text.json').write_text(json.dumps(texts, ensure_ascii=False))
print(json.dumps({k:v for k,v in summary.items() if k not in ['pixel_identical_bodies','chapters']}, ensure_ascii=False))
