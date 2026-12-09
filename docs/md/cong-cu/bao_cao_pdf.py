"""Xuất sơ đồ ra PDF / PNG và ghép báo cáo PDF "Phân tích nghiệp vụ QT-1 đến QT-7" theo đúng thứ tự trong MD tổng.

Dùng (chạy ở thư mục gốc repo, sau khi đã chạy ve_so_do.py):
  python docs/md/cong-cu/bao_cao_pdf.py
      -> docs/BA/report/Bao-cao-phan-tich-QT1-QT7.pdf
  python docs/md/cong-cu/bao_cao_pdf.py --png <thư mục>
      -> thêm: xuất mỗi trang sơ đồ thành <tên file>__<số trang>.png (dùng cho báo cáo Word)
  python docs/md/cong-cu/bao_cao_pdf.py --ra <file.pdf>   # ghi ra chỗ khác
  python docs/md/cong-cu/bao_cao_pdf.py --cay             # chỉ vẽ lại cây .drawio
  python docs/md/cong-cu/bao_cao_pdf.py --tam <thư mục>    # giữ PDF sơ đồ đã xuất, lần sau chỉ xuất lại file đã đổi

Trình bày theo docs/BA/input/Huong dan trinh bay bao cao.docx (D-94): A4 dọc toàn bộ, lề trên / dưới / trái / phải
2 / 2 / 2,5 / 2 cm, Times New Roman, chữ thường 13, số trang ở giữa chân trang (mục lục số La Mã, nội dung số thường).
Sơ đồ khổ ngang được xoay 90° trong trang dọc khi như thế chữ to hơn.

Cần: pip install pymupdf; draw.io bản cài máy (biến môi trường DRAWIO nếu không ở chỗ mặc định); phông Times New Roman.
"""
import html, os, re, subprocess, sys, tempfile
from pathlib import Path
from xml.etree import ElementTree

HERE = Path(__file__).resolve().parent
ROOT = HERE.parents[2]
MD = ROOT / "docs/md/luong-nghiep-vu.md"
PROC = ROOT / "docs/business/process"
FUNCTION_TREE = "_chung/cay-chuc-nang-he-thong.drawio"
CLASS_DIAGRAM = "_chung/so-do-lop-nghiep-vu-he-thong.drawio"
DRAWIO = os.environ.get("DRAWIO", r"C:\Program Files\draw.io\draw.io.exe")
sys.path.insert(0, str(HERE))
import docmd  # noqa: E402
import pymupdf as fitz  # noqa: E402

FONT_SRC = {"tr": "C:/Windows/Fonts/times.ttf", "tb": "C:/Windows/Fonts/timesbd.ttf", "ti": "C:/Windows/Fonts/timesi.ttf"}
FONTS = dict(FONT_SRC)     # đổi sang bản đã vá ở prepare_fonts()
A4P = fitz.paper_rect("a4")
CM = 72 / 2.54
ML, MR, MT, MB = 2.5 * CM, 2 * CM, 2 * CM, 2 * CM
BODY = 13                  # cỡ chữ thường
LH = 1.2                   # giãn dòng "Single"
AFTER = 12                 # khoảng cách sau đoạn


def prepare_fonts(folder):
    """Times New Roman dùng chung một hình chữ cho '-' và gạch nối mềm (U+00AD), cho dấu cách và U+00A0:
    PDF chép / tìm chữ sẽ ra ký tự lạ. Gỡ hai mã đó khỏi bảng mã của bản sao phông rồi dùng bản sao."""
    from fontTools.ttLib import TTFont
    for key, src in FONT_SRC.items():
        font = TTFont(src)
        for table in font["cmap"].tables:
            for cp in (0xAD, 0xA0):
                table.cmap.pop(cp, None)
        out = Path(folder) / Path(src).name
        font.save(out)
        FONTS[key] = str(out)


def clean_title(title):
    """Bỏ mã quyết định (D-xx) khỏi tiêu đề trang in."""
    return re.sub(r"\s*\(D-\d+\)", "", title).strip()


def roman(n):
    out = ""
    for v, r in ((1000, "m"), (900, "cm"), (500, "d"), (400, "cd"), (100, "c"), (90, "xc"), (50, "l"), (40, "xl"),
                 (10, "x"), (9, "ix"), (5, "v"), (4, "iv"), (1, "i")):
        while n >= v:
            out += r; n -= v
    return out


NOTE_ID = re.compile(r"^rules(_\d+)?$")    # ô ghi chú trong sơ đồ trạng thái vẽ tay (TTH)


def is_tth(tep):
    return Path(tep).name.startswith("TTH-")


def without_notes(src, folder):
    """Bản sao sơ đồ TTH bỏ các ô ghi chú: PDF in ghi chú thành chữ thường ở trang sau để sơ đồ được to hơn."""
    tree = ElementTree.parse(src)
    for root in tree.getroot().iter("root"):
        for cell in [c for c in root.findall("mxCell") if NOTE_ID.match(c.get("id", ""))]:
            root.remove(cell)
    out = Path(folder) / (src.stem + ".khong-ghi-chu.drawio")
    tree.write(out, encoding="utf-8", xml_declaration=False)
    return out


def tth_notes(tep, pno):
    """Ghi chú của một trang TTH: [(tiêu đề, [dòng, ...])], theo thứ tự rules, rules_1, rules_2…"""
    page = ElementTree.parse(PROC / tep).getroot().findall("diagram")[pno]
    out = []
    for cell in sorted((c for c in page.iter("mxCell") if NOTE_ID.match(c.get("id", ""))), key=lambda c: c.get("id")):
        lines = [html.unescape(re.sub(r"<[^>]+>", "", part)).strip()
                 for part in re.split(r"<br\s*/?>", cell.get("value") or "")]
        lines = [line for line in lines if line]
        if lines:
            out.append((lines[0], lines[1:]))
    return out


def export(files, pdf_dir, png_dir=None):
    for tep in files:
        src = PROC / tep
        out = pdf_dir / (Path(tep).stem + ".pdf")
        if out.exists() and out.stat().st_mtime > src.stat().st_mtime and not png_dir:
            continue
        drawn = without_notes(src, pdf_dir) if is_tth(tep) else src
        subprocess.run([DRAWIO, "-x", "-f", "pdf", "-a", "--crop", "-o", str(out), str(drawn)], capture_output=True, timeout=300)
        if not out.exists():
            raise SystemExit(f"draw.io không xuất được {tep}")
        if png_dir:
            n = fitz.open(out).page_count
            for p in range(1, n + 1):
                subprocess.run([DRAWIO, "-x", "-f", "png", "-s", "2", "--crop", "-p", str(p), "-o",
                                str(png_dir / f"{Path(tep).stem}__{p}.png"), str(src)], capture_output=True, timeout=300)


def outline(text, blocks):
    """Thứ tự báo cáo theo MD: [(QT, tên, [mục...]), ...]; mục = (loại, mã, tên, [khối])."""
    by_line = sorted(blocks, key=lambda b: b.line_no)
    heads = [(text.count("\n", 0, m.start()) + 1, m.group(1), m.group(2).strip())
             for m in re.finditer(r"^(##|###) (.+)$", text, re.M)]
    parts, cur, sec = [], None, None
    for i, (ln, lvl, title) in enumerate(heads):
        nxt = heads[i + 1][0] if i + 1 < len(heads) else 10 ** 9
        inside = [b for b in by_line if ln < b.line_no < nxt]
        if lvl == "##":
            m = re.match(r"(QT-\d+) (.+)", title)
            if m:
                cur = (m.group(1), m.group(2), []); parts.append(cur)
            elif title == "Dùng chung":
                cur = ("Dùng chung", "Sơ đồ dùng chung", []); parts.append(cur)
            else:
                cur = None
            continue
        if cur is not None and inside:
            code, _, name = title.partition(" ")
            cur[2].append((code, name, inside))
    return parts


def read_crud(qt):
    paths = list(PROC.glob(f"{qt}-*/ma-tran-CRUD-{qt.replace('-', '')}.md"))
    if len(paths) != 1:
        raise SystemExit(f"Cần đúng một file ma trận CRUD cho {qt}, tìm thấy {len(paths)}")
    lines = paths[0].read_text(encoding="utf-8").splitlines()
    table = [line.strip().strip("|").split("|") for line in lines if line.strip().startswith("|")]
    if len(table) < 3 or any(len(row) != len(table[0]) for row in table):
        raise SystemExit(f"Bảng CRUD không hợp lệ: {paths[0]}")
    rows = [[cell.strip() for cell in row] for row in [table[0], *table[2:]]]
    notes = [line.replace("**", "").replace("`", "") for line in lines
             if line.strip() and not line.lstrip().startswith(("#", "|"))]
    return rows, notes, paths[0].relative_to(PROC).as_posix()


def write_tree(parts, path):
    """Vẽ cây theo các QT và UC thực tế trong MD, không thêm cấp nghiệp vụ giả."""
    xml = ElementTree.Element("mxfile", host="app.diagrams.net", type="device")
    diagram = ElementTree.SubElement(xml, "diagram", id="overview", name="Cây chức năng toàn hệ thống")
    groups = [(f"{qt} {name}", [(code, label) for code, label, _ in items if code.startswith("UC-")])
              for qt, name, items in parts if qt.startswith("QT-")]
    pitch, width, inset = 243, 227, 16
    top, first = 92, 157
    center = (pitch * (len(groups) - 1) + width) // 2
    model = ElementTree.SubElement(diagram, "mxGraphModel", grid="0", page="0")
    root = ElementTree.SubElement(model, "root")
    ElementTree.SubElement(root, "mxCell", id="0")
    ElementTree.SubElement(root, "mxCell", id="1", parent="0")

    fonts = [fitz.Font(fontfile=FONTS[key]) for key in ("tr", "tb")]

    def wrap(label, width, bold=False):
        lines = [""]
        for word in label.split():
            next_line = f"{lines[-1]} {word}".strip()
            if lines[-1] and fonts[bold].text_length(next_line, fontsize=16) > width - 12:
                lines.append(word)
            else:
                lines[-1] = next_line
        return "\n".join(lines), len(lines)

    def node(key, label, x, y, w, h, bold=False):
        style = ("rounded=0;whiteSpace=wrap;html=0;strokeColor=#000000;fillColor=#ffffff;"
                 f"fontColor=#000000;fontFamily=Times New Roman;fontSize=16;spacing=3;strokeWidth=1.5;fontStyle={int(bold)};")
        cell = ElementTree.SubElement(root, "mxCell", id=key, value=label, style=style, vertex="1", parent="1")
        ElementTree.SubElement(cell, "mxGeometry", x=str(x), y=str(y), width=str(w), height=str(h), **{"as": "geometry"})

    def line(key, x1, y1, x2, y2):
        cell = ElementTree.SubElement(root, "mxCell", id=key, parent="1", edge="1",
                                     style="edgeStyle=none;startArrow=none;endArrow=none;strokeColor=#000000;strokeWidth=1.5;")
        geo = ElementTree.SubElement(cell, "mxGeometry", relative="1", **{"as": "geometry"})
        for role, x, y in (("sourcePoint", x1, y1), ("targetPoint", x2, y2)):
            ElementTree.SubElement(geo, "mxPoint", x=str(x), y=str(y), **{"as": role})

    line("goc", center, 49, center, 73)
    line("truc-ngang", width // 2, 73, pitch * (len(groups) - 1) + width // 2, 73)
    node("system", "Hệ thống Tiệm Ăn Vặt", center - 195, 0, 390, 49, True)
    for i, (label, cases) in enumerate(groups):
        x = i * pitch
        line(f"nhom-{i}", x + width // 2, 73, x + width // 2, top)
        node(f"qt-{i}", wrap(label, width, True)[0], x, top, width, 54, True)
        y = first
        mid = y
        for code, name in cases:
            label, n_lines = wrap(f"{code} {name}", width - inset)
            height = max(43, n_lines * 18 + 5)
            mid = y + height // 2
            line(f"nhanh-{code}", x + 7, mid, x + inset, mid)
            node(code, label, x + inset, y, width - inset, height)
            y += height + 6
        if cases:
            line(f"truc-{i}", x + 7, top + 54, x + 7, mid)
    ElementTree.indent(xml, space="  ")
    ElementTree.ElementTree(xml).write(path, encoding="utf-8", xml_declaration=True)


class Report:
    def __init__(self):
        self.doc = fitz.open()
        self.entries = []      # (cấp, tiêu đề, chỉ số trang)
        self.scales = []       # (UC, tỉ lệ sơ đồ, tỉ lệ đặc tả) để soát chữ quá nhỏ
        self.font = {k: fitz.Font(fontfile=f) for k, f in FONTS.items()}

    def page(self):
        pg = self.doc.new_page(width=A4P.width, height=A4P.height)
        for k, f in FONTS.items():
            pg.insert_font(fontname=k, fontfile=f)
        return pg

    @property
    def W(self):
        return A4P.width - MR

    @property
    def H(self):
        return A4P.height - MB

    def text(self, pg, x, y, s, size=BODY, font="tr", color=(0, 0, 0)):
        pg.insert_text((x, y), s, fontname=font, fontsize=size, color=color)

    @staticmethod
    def box(pg, rect, s, size=BODY, font="tr", align=0, lineheight=LH):
        return pg.insert_textbox(rect, s, fontname=font, fontsize=size, align=align, lineheight=lineheight)

    def text_height(self, pg, width, text, size, font, lineheight=LH):
        # Đo đúng theo bộ dàn chữ PDF, không chèn nội dung đo vào trang.
        height = 4000
        slack = pg.new_shape().insert_textbox(fitz.Rect(0, 0, width, height), text,
                                             fontname=font, fontsize=size, lineheight=lineheight)
        return height - slack

    def paragraphs(self, pg, y, items):
        """items: [(chữ, cỡ, phông, căn)]; mỗi đoạn cách đoạn sau 12pt. Trả về y sau đoạn cuối."""
        for s, size, font, align in items:
            h = self.text_height(pg, self.W - ML, s, size, font)
            if self.box(pg, fitz.Rect(ML, y, self.W, y + h + 2), s, size, font, align) < 0:
                raise SystemExit(f"Đoạn không vừa trang: {s[:40]}")
            y += h + AFTER
        return y

    def header(self, pg, crumb, title):
        self.text(pg, ML, MT + 4, crumb, 10, "ti", (0.35, 0.35, 0.35))
        top = MT + 10
        h = self.text_height(pg, self.W - ML, title, 14, "tb", 1.15)
        self.box(pg, fitz.Rect(ML, top, self.W, top + h + 2), title, 14, "tb", 0, 1.15)
        y = top + h + 4
        pg.draw_line((ML, y), (self.W, y), color=(0.6, 0.6, 0.6), width=0.6)
        return y + 10

    def mark(self, level, title):
        self.entries.append((level, title, self.doc.page_count - 1))

    @staticmethod
    def place(pg, sdoc, pno, rect, maxscale=1.6, rotate=None, wide=False):
        """Đặt trang sơ đồ vào khung; xoay 90° nếu xoay cho chữ to hơn rõ rệt (hoặc theo rotate)."""
        sr = sdoc[pno].rect
        up = min(rect.width / sr.width, rect.height / sr.height, maxscale)
        rot = min(rect.width / sr.height, rect.height / sr.width, maxscale)
        if rotate is None:                 # hạn chế xoay hết mức: chỉ xoay khi đặt đứng chữ quá nhỏ (D-100)
            rotate = rot > up * 1.1 if wide else (up < 0.5 and rot > up * 1.4)   # TT / TTH: nằm ngang được, xoay khi to hơn
        if rotate:
            w, h = sr.height * rot, sr.width * rot
            y0 = rect.y0 + (rect.height - h) / 2
        else:
            w, h = sr.width * up, sr.height * up
            y0 = rect.y0
        r = fitz.Rect(rect.x0 + (rect.width - w) / 2, y0, rect.x0 + (rect.width + w) / 2, y0 + h)
        pg.show_pdf_page(r, sdoc, pno, rotate=90 if rotate else 0)
        return r.y1

    def area(self, y):
        return fitz.Rect(ML, y, self.W, self.H - 14)

    def diagram(self, crumb, title, sdoc, pno=0, marks=()):
        pg = self.page()
        for level, t in marks:
            self.mark(level, t)
        y = self.header(pg, crumb, title)
        self.place(pg, sdoc, pno, self.area(y), wide=title.startswith(("TT-", "TTH")))

    def notes(self, crumb, title, notes):
        """Trang ghi chú đi kèm sơ đồ TTH ở trang trước (chữ thường của báo cáo)."""
        pg = self.page()
        y = self.header(pg, crumb, title + " — ghi chú")
        for head, lines in notes:
            for s, font, align in [(head, "tb", 0)] + [("– " + line, "tr", 3) for line in lines]:
                h = self.text_height(pg, self.W - ML, s, BODY, font)
                if y + h > self.H - 14 or self.box(pg, fitz.Rect(ML, y, self.W, y + h + 2), s, BODY, font, align) < 0:
                    raise SystemExit(f"Ghi chú {title} không vừa trang")
                y += h + (2 if font == "tb" else 4)
            y += AFTER

    def usecase(self, crumb, title, d, marks=()):
        """Trang 1 của file UC là sơ đồ, trang 2 là đặc tả: luôn đặt chung một trang dọc, không xoay (D-100).
        Thiếu chỗ thì thu cả hai cùng tỉ lệ để chữ hai phần cùng cỡ."""
        pg = self.page()
        for level, t in marks:
            self.mark(level, t)
        y = self.header(pg, crumb, title)
        W = self.W - ML
        r0, r1 = d[0].rect, d[1].rect
        avail = self.H - 14 - y - 12 - 30          # trừ hai dòng tiêu đề nhỏ
        c0, c1 = min(W / r0.width, 1.3), min(W / r1.width, 1.0)
        s0, s1 = c0, c1
        if r0.height * s0 + r1.height * s1 > avail:
            # thiếu chỗ: hai phần cùng một tỉ lệ (chữ sơ đồ và chữ đặc tả cùng cỡ), phần nào chạm bề ngang thì giữ ở đó
            s = avail / (r0.height + r1.height)
            s0, s1 = min(s, c0), min(s, c1)
            if s0 < s:
                s1 = min(c1, (avail - r0.height * s0) / r1.height)
            elif s1 < s:
                s0 = min(c0, (avail - r1.height * s1) / r0.height)
        self.scales.append((title, round(s0, 2), round(s1, 2)))
        self.text(pg, ML, y + 6, "Sơ đồ use case", 11, "tb")
        y2 = self.place(pg, d, 0, fitz.Rect(ML, y + 12, self.W, y + 12 + r0.height * s0), s0, False)
        self.text(pg, ML, y2 + 18, "Đặc tả use case", 11, "tb")
        self.place(pg, d, 1, fitz.Rect(ML, y2 + 24, self.W, self.H - 14), s1, False)

    def function_tree(self, tree):
        title = "Cây chức năng hệ thống Tiệm Ăn Vặt"
        pg = self.page()
        self.mark(1, title)
        y = self.header(pg, "Tổng quan hệ thống", title)
        note = "Cây phân rã theo đặc tả: Hệ thống → Quy trình (QT-1 đến QT-7) → Use case."
        self.box(pg, fitz.Rect(ML, y, self.W, y + 20), note, 11, "ti")
        self.place(pg, tree, 0, self.area(y + 22))

    def crud(self, qt, qname, names):
        rows, notes, _ = read_crud(qt)
        header, body = rows[0], rows[1:]
        if len(header) < 2 or len(set(header[1:])) != len(header) - 1 or set(header[1:]) != names.keys():
            raise SystemExit(f"Cột use case của ma trận {qt} không khớp MD tổng")
        title = f"Ma trận CRUD {qt} {qname}"
        columns = 6
        legend = next((n for n in notes if n.startswith("C tạo")), "C tạo · R đọc · U sửa · D xoá.")
        other = [n for n in notes if n != legend]
        rows_per_page = 26
        for col in range(1, len(header), columns):
            cols = [0, *range(col, min(col + columns, len(header)))]
            for start in range(0, len(body), rows_per_page):
                page_rows = body[start:start + rows_per_page]
                row_height = 18
                pg = self.page()
                first = col == 1 and start == 0
                if first:
                    self.mark(2, title)
                y = self.header(pg, qt, title + ("" if first else " (tiếp)"))
                end = self.W
                label_width = 128
                step = (end - ML - label_width) / (len(cols) - 1)
                label_sizes = {j: self.text_height(pg, step - 6, names[header[j]], 9, "tr", 1.1) for j in cols[1:]}
                head_height = max(34, 20 + max(label_sizes.values()))
                for i, row in enumerate([header, *page_rows]):
                    x = ML
                    height = row_height if i else head_height
                    bg = (0.92, 0.92, 0.92) if i == 0 else (1, 1, 1)
                    for j in cols:
                        width = label_width if j == 0 else step
                        pg.draw_rect(fitz.Rect(x, y, x + width, y + height), color=(0, 0, 0), fill=bg, width=0.75)
                        label = "Bảng \\ Use case" if i == 0 and j == 0 else row[j]
                        if not label:
                            x += width
                            continue
                        top = y + ((height - 13) / 2 if i or not j else (height - 15 - label_sizes[j]) / 2)
                        inner = fitz.Rect(x + 3, top, x + width - 3, y + height)
                        fits = self.box(pg, inner, label, 10.5 if i else 11, "tr" if i else "tb", 0 if i and j == 0 else 1, 1.1)
                        if i == 0 and j:
                            inner.y0 += 15
                            fits = min(fits, self.box(pg, inner, names[label], 9, "tr", 1, 1.1))
                        if fits < 0:
                            raise SystemExit(f"Ô ma trận {qt} không vừa: {label}")
                        x += width
                    y += height
                y += 16
                last = col + columns >= len(header) and start + rows_per_page >= len(body)
                items = [("Ký hiệu: " + legend, 11, "tr", 3)] + ([(n, 11, "tr", 3) for n in other] if last else [])
                for s, size, font, align in items:
                    h = self.text_height(pg, end - ML, s, size, font)
                    if y + h > self.H - 14:          # ghi chú dài: sang trang sau
                        pg = self.page()
                        y = self.header(pg, qt, title + " (ghi chú)")
                    if self.box(pg, fitz.Rect(ML, y, end, y + h + 2), s, size, font, align) < 0:
                        raise SystemExit(f"Ghi chú ma trận CRUD {qt} không vừa trang")
                    y += h + 6

    def toc_and_footer(self):
        """Mục lục (số La Mã) chèn sau bìa; nội dung đánh số 1, 2, 3… từ trang Hướng dẫn đọc."""
        content_first = 1                       # chỉ số trang Hướng dẫn đọc trước khi chèn mục lục
        lines, pages = [], []
        top = None
        for level, title, pidx in self.entries:
            if top is None or top > self.H - 30:
                pages.append([]); top = MT + 60
            if level == 1 and pages[-1]:
                top += 6
            pages[-1].append((level, title, pidx, top))
            top += 18 if level == 1 else 16.5
        n = len(pages)
        for k, items in enumerate(pages):
            pg = self.doc.new_page(pno=1 + k, width=A4P.width, height=A4P.height)
            for f, path in FONTS.items():
                pg.insert_font(fontname=f, fontfile=path)
            if k == 0:
                self.box(pg, fitz.Rect(ML, MT, self.W, MT + 30), "MỤC LỤC", 16, "tb", 1)
            else:
                self.box(pg, fitz.Rect(ML, MT, self.W, MT + 30), "MỤC LỤC (tiếp)", 13, "tb", 1)
            for level, title, pidx, y in items:
                x = ML + (level - 1) * 18
                font = "tb" if level == 1 else ("tr" if level == 2 else "ti")
                size = 13 if level == 1 else 12
                num = str(pidx - content_first + 1)
                nx = self.W - self.font[font].text_length(num, fontsize=size)
                tw = self.font[font].text_length(title, fontsize=size)
                if x + tw > nx - 12:
                    raise SystemExit(f"Mục lục quá dài: {title}")
                self.text(pg, x, y, title, size, font)
                dot = self.font["tr"].text_length(".", fontsize=size)
                dots = int((nx - 4 - (x + tw + 4)) / dot)
                if dots > 0:
                    leader = "." * dots
                    self.text(pg, nx - 4 - self.font["tr"].text_length(leader, fontsize=size), y, leader, size, "tr")
                self.text(pg, nx, y, num, size, font)
                pg.insert_link({"kind": fitz.LINK_GOTO, "page": pidx + n, "from": fitz.Rect(x, y - size, self.W, y + 4),
                                "to": fitz.Point(0, 0)})
        toc = [[1, "Mục lục", 2]] + [[lv, t, p + n + 1] for lv, t, p in self.entries]
        for i, pg in enumerate(self.doc):
            if i == 0:
                continue
            label = roman(i) if i <= n else str(i - n)
            w = self.font["tr"].text_length(label, fontsize=11)
            pg.insert_text(((A4P.width - w) / 2 + (ML - MR) / 2, A4P.height - MB / 2), label, fontname="tr", fontsize=11)
        self.doc.set_toc(toc)
        self.doc.set_page_labels([
            {"startpage": 0, "prefix": "", "style": "", "firstpagenum": 1},
            {"startpage": 1, "prefix": "", "style": "r", "firstpagenum": 1},
            {"startpage": n + 1, "prefix": "", "style": "D", "firstpagenum": 1},
        ])


def build(text, blocks, pdf_dir, out):
    parts = outline(text, blocks)
    open_pdf = lambda tep: fitz.open(pdf_dir / (Path(tep).stem + ".pdf"))  # noqa: E731
    R = Report()
    upd = re.search(r"^Cập nhật: ([^·\n]+)", text, re.M)
    pg = R.page()
    W = R.W
    R.box(pg, fitz.Rect(ML, 150, W, 190), "TIỆM ĂN VẶT", 16, "tb", 1)
    R.box(pg, fitz.Rect(ML, 220, W, 290), "BÁO CÁO PHÂN TÍCH NGHIỆP VỤ", 24, "tb", 1)
    R.box(pg, fitz.Rect(ML, 290, W, 330), "Quy trình QT-1 đến QT-7", 16, "tr", 1)
    R.box(pg, fitz.Rect(ML + 30, 350, W - 30, 430),
          "Cây chức năng · Sơ đồ quy trình · Use case và đặc tả · Sơ đồ hoạt động và tuần tự · Ma trận CRUD · Sơ đồ lớp",
          13, "ti", 1)
    if upd:
        R.box(pg, fitz.Rect(ML, 700, W, 730), "Ngày cập nhật: " + upd.group(1).strip(), 13, "tr", 1)

    pg = R.page()
    R.mark(1, "Hướng dẫn đọc")
    y = R.header(pg, "Mở đầu", "Hướng dẫn đọc")
    scope = ", ".join(f"{q} {n} ({sum(1 for c, *_ in items if c.startswith('UC-'))} use case)"
                      for q, n, items in parts if q.startswith("QT-"))
    guide = [
        ("1. Phạm vi", "Sau hướng dẫn đọc là cây chức năng toàn hệ thống, tiếp theo là " + scope +
         ", phần sơ đồ dùng chung và sơ đồ lớp toàn hệ thống ở cuối."),
        ("2. Thứ tự trong mỗi quy trình",
         "Sơ đồ hoạt động cấp quy trình (HĐQT-n) → sơ đồ use case tổng (SĐUC-QTn) → từng use case: sơ đồ use case và "
         "bảng đặc tả, sau đó sơ đồ hoạt động (HĐ-x.y) và sơ đồ tuần tự (TT-x.y) nếu use case đó cần. Ma trận CRUD nằm "
         "ở cuối mỗi quy trình."),
        ("3. Quy ước mã",
         "QT-n: quy trình · UC-x.y: use case · HĐ-x.y / TT-x.y: sơ đồ hoạt động / tuần tự của use case · "
         "D-xx: quyết định nhóm đã chốt · Q-xx: câu hỏi chờ nhóm chốt."),
        ("4. Ký hiệu",
         "Sơ đồ hoạt động: không chia làn; hình thoi là cổng quyết định, câu hỏi ghi trong hình thoi, nhãn trên mũi tên "
         "là câu trả lời. Sơ đồ use case: use case chính in đậm; «include» là bước luôn xảy ra, «extend» là bước chỉ "
         "xảy ra khi có điều kiện; mũi tên tam giác rỗng giữa hai tác nhân là kế thừa (Chủ tiệm làm được mọi việc của "
         "Nhân viên). Tác nhân chỉ là người hoặc hệ thống bên ngoài; việc chạy theo giờ vẽ thành use case «extend». "
         "Sơ đồ tuần tự: tác nhân → màn hình (frmXxx) → điều khiển (Controller / Service) → bảng dữ liệu (tblXxx); "
         "khung alt / opt / break cho nhánh nghiệp vụ; lỗi ghi CSDL chung chỉ vẽ một lần trong TT-MAU. "
         "Sơ đồ lớp: mỗi lớp gồm tên, thuộc tính và phương thức nghiệp vụ; nét liền là liên kết kèm bội số ở hai đầu, "
         "nét đứt là liên hệ theo luồng nghiệp vụ chưa chốt bội số."),
        ("5. Cách đọc sơ đồ khổ ngang",
         "Báo cáo in toàn bộ trên giấy A4 dọc. Sơ đồ có khổ ngang được xoay 90° trong trang; xoay giấy theo chiều kim "
         "đồng hồ để đọc, tiêu đề trang vẫn nằm ở đầu trang."),
    ]
    items = []
    for head, body in guide:
        items += [(head, BODY, "tb", 0), (body, BODY, "tr", 3)]
    y = y + 4
    for s, size, font, align in items:
        h = R.text_height(pg, W - ML, s, size, font)
        if R.box(pg, fitz.Rect(ML, y, W, y + h + 2), s, size, font, align) < 0:
            raise SystemExit("Hướng dẫn đọc không vừa trang")
        y += h + (2 if font == "tb" else AFTER)

    with open_pdf(FUNCTION_TREE) as tree:
        R.function_tree(tree)

    for qt, qname, items in parts:
        first = True
        for code, name, blk in items:
            crumb = qt if not code.startswith("UC-") else f"{qt} › {code}"
            head = [(1, f"{qt} {qname}")] if first and qt.startswith("QT-") else []
            if first and not qt.startswith("QT-"):
                head = [(1, qname)]
            first = False
            uc = [b for b in blk if b.kind == "use-case"]
            if code.startswith("UC-") and uc:
                t = clean_title(f"{code} {name}")
                R.usecase(crumb, t, open_pdf(uc[0].tep), marks=head + [(2, t)])
            for b in blk:
                if b.kind in ("use-case",) and code.startswith("UC-"):
                    continue
                if b.kind == "dac-ta":
                    continue
                d = open_pdf(b.tep)
                pno = b.page[0] - 1
                title = b.head.get("tieu-de", b.ma)
                if b.kind == "trang-thai":
                    title = f"{code} {name}" + (f" ({b.page[1]})" if d.page_count > 1 else "")
                elif b.page[1] and d.page_count > 1 and b.page[1] not in title:
                    title += f" ({b.page[1]})"
                title = clean_title(title)
                lvl = 3 if code.startswith("UC-") else 2
                mk = head + ([(lvl, title)] if (b.page[0] == 1 or not code.startswith("UC-")) else [])
                R.diagram(crumb, title, d, pno, marks=mk)
                if is_tth(b.tep):
                    R.notes(crumb, title, tth_notes(b.tep, pno))
                head = []
        if qt.startswith("QT-"):
            R.crud(qt, qname, {code: name for code, name, _ in items if code.startswith("UC-")})

    class_title = "Sơ đồ lớp nghiệp vụ hệ thống"
    names = [node.attrib["name"] for node in ElementTree.parse(PROC / CLASS_DIAGRAM).findall("diagram")]
    with open_pdf(CLASS_DIAGRAM) as classes:
        if classes.page_count != len(names):
            raise SystemExit(f"Số trang PDF không khớp nguồn: {CLASS_DIAGRAM}")
        for pno, name in enumerate(names):
            if pno == 0:
                R.diagram("Sơ đồ lớp", class_title, classes, pno, marks=[(1, class_title)])
            else:
                R.diagram("Sơ đồ lớp", name, classes, pno, marks=[(2, name)])
    R.toc_and_footer()
    R.doc.set_metadata({"title": "Báo cáo phân tích nghiệp vụ QT-1 đến QT-7", "subject": "Tiệm Ăn Vặt"})
    out.parent.mkdir(parents=True, exist_ok=True)
    R.doc.save(out, garbage=4, deflate=True)
    print(f"{R.doc.page_count} trang, {len(R.entries)} mục -> {out}")
    nho = sorted(R.scales, key=lambda x: min(x[1], x[2]))[:5]
    print("UC thu nhỏ nhất (sơ đồ, đặc tả):", nho)


def main(argv):
    sys.stdout.reconfigure(encoding="utf-8")
    out = ROOT / "docs/BA/report/Bao-cao-phan-tich-QT1-QT7.pdf"
    png = None
    if "--ra" in argv:
        out = Path(argv[argv.index("--ra") + 1])
    if "--png" in argv:
        png = Path(argv[argv.index("--png") + 1]); png.mkdir(parents=True, exist_ok=True)
    text, blocks = docmd.read(MD)
    write_tree(outline(text, blocks), PROC / FUNCTION_TREE)
    if "--cay" in argv:
        return
    files = sorted({b.tep for b in blocks if b.kind != "dac-ta"} | {FUNCTION_TREE, CLASS_DIAGRAM})
    with tempfile.TemporaryDirectory() as tmp:
        prepare_fonts(tmp)
        keep = Path(argv[argv.index("--tam") + 1]) if "--tam" in argv else Path(tmp)
        keep.mkdir(parents=True, exist_ok=True)
        export(files, keep, png)
        build(text, blocks, keep, out)


if __name__ == "__main__":
    main(sys.argv[1:])
