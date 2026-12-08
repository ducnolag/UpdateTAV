"""Xuất sơ đồ ra PDF / PNG và ghép báo cáo PDF "Phân tích nghiệp vụ QT-1 đến QT-7" theo đúng thứ tự trong MD tổng.

Dùng (chạy ở thư mục gốc repo, sau khi đã chạy ve_so_do.py):
  python docs/md/cong-cu/bao_cao_pdf.py
      -> docs/BA/report/Bao-cao-phan-tich-QT1-QT7.pdf
  python docs/md/cong-cu/bao_cao_pdf.py --png <thư mục>
      -> thêm: xuất mỗi trang sơ đồ thành <tên file>__<số trang>.png (dùng cho báo cáo Word)
  python docs/md/cong-cu/bao_cao_pdf.py --ra <file.pdf>   # ghi ra chỗ khác
  python docs/md/cong-cu/bao_cao_pdf.py --cay             # chỉ vẽ lại cây .drawio

Cần: pip install pymupdf; draw.io bản cài máy (biến môi trường DRAWIO nếu không ở chỗ mặc định); phông Times New Roman.
"""
import os, re, subprocess, sys, tempfile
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

FONTS = {"tr": "C:/Windows/Fonts/times.ttf", "tb": "C:/Windows/Fonts/timesbd.ttf", "ti": "C:/Windows/Fonts/timesi.ttf"}
A4P, A4L = fitz.paper_rect("a4"), fitz.paper_rect("a4-l")
M = 40
FOOT = "Tiệm Ăn Vặt · Phân tích nghiệp vụ QT-1 đến QT-7 · Sinh từ docs/md/luong-nghiep-vu.md"


def export(files, pdf_dir, png_dir=None):
    for tep in files:
        src = PROC / tep
        out = pdf_dir / (Path(tep).stem + ".pdf")
        subprocess.run([DRAWIO, "-x", "-f", "pdf", "-a", "--crop", "-o", str(out), str(src)], capture_output=True, timeout=300)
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

    def page(self, landscape=False):
        r = A4L if landscape else A4P
        pg = self.doc.new_page(width=r.width, height=r.height)
        for k, f in FONTS.items():
            pg.insert_font(fontname=k, fontfile=f)
        return pg

    @staticmethod
    def text(pg, x, y, s, size=11, font="tr", color=(0, 0, 0)):
        pg.insert_textbox(fitz.Rect(x, y - size, pg.rect.width, y + size), s,
                          fontname=font, fontsize=size, color=color)

    @staticmethod
    def box(pg, rect, s, size=11, font="tr", align=0):
        return pg.insert_textbox(rect, s, fontname=font, fontsize=size, align=align, lineheight=1.25)

    def header(self, pg, crumb, title):
        self.text(pg, M, M - 8, crumb, 9, "ti", (0.35, 0.35, 0.35))
        self.text(pg, M, M + 12, title, 13, "tb")
        pg.draw_line((M, M + 20), (pg.rect.width - M, M + 20), color=(0.6, 0.6, 0.6), width=0.6)
        return M + 32

    def reference_header(self, pg, crumb, title):
        self.text(pg, M, M - 12, crumb, 9, "ti")
        self.text(pg, M, M + 8, title, 15, "tb")
        pg.draw_line((M, M + 15), (pg.rect.width - M, M + 15), color=(0.65, 0.65, 0.65), width=0.45)
        return M + 31

    @staticmethod
    def text_height(pg, width, text, size, font):
        # Đo đúng theo bộ dàn chữ PDF, không chèn nội dung đo vào trang.
        height = 144
        slack = pg.new_shape().insert_textbox(fitz.Rect(0, 0, width, height), text,
                                             fontname=font, fontsize=size, lineheight=1.25)
        return height - slack

    def mark(self, level, title):
        self.entries.append((level, title, self.doc.page_count - 1))

    @staticmethod
    def place(pg, sdoc, pno, rect, maxscale=1.6):
        sr = sdoc[pno].rect
        s = min(rect.width / sr.width, rect.height / sr.height, maxscale)
        w, h = sr.width * s, sr.height * s
        r = fitz.Rect(rect.x0 + (rect.width - w) / 2, rect.y0, rect.x0 + (rect.width + w) / 2, rect.y0 + h)
        pg.show_pdf_page(r, sdoc, pno)
        return r.y1

    def diagram(self, crumb, title, sdoc, pno=0, marks=()):
        sr = sdoc[pno].rect
        pg = self.page(landscape=sr.width > sr.height * 1.05)
        for level, t in marks:
            self.mark(level, t)
        y = self.header(pg, crumb, title)
        self.place(pg, sdoc, pno, fitz.Rect(M, y, pg.rect.width - M, pg.rect.height - M - 14))

    def usecase(self, crumb, title, d, marks=()):
        """Trang 1 của file UC là sơ đồ, trang 2 là đặc tả: đặt chung một trang nếu vừa."""
        pg = self.page()
        for level, t in marks:
            self.mark(level, t)
        y = self.header(pg, crumb, title)
        W, H = pg.rect.width, pg.rect.height
        r0, r1 = d[0].rect, d[1].rect
        avail = H - M - 14 - y - 40
        s1 = min((W - 2 * M) / r1.width, 1.0)
        s0 = min((W - 2 * M) / r0.width, 1.3, max(0.3, (avail - r1.height * s1) / r0.height))
        self.text(pg, M, y + 4, "Sơ đồ use case", 10, "tb")
        if r0.height * s0 + r1.height * s1 <= avail and s0 >= 0.55:
            y2 = self.place(pg, d, 0, fitz.Rect(M, y + 10, W - M, y + 10 + r0.height * s0), s0)
            self.text(pg, M, y2 + 18, "Đặc tả use case", 10, "tb")
            self.place(pg, d, 1, fitz.Rect(M, y2 + 24, W - M, H - M - 14), s1)
        else:
            self.place(pg, d, 0, fitz.Rect(M, y + 10, W - M, H - M - 14))
            self.diagram(crumb, "Đặc tả " + title, d, 1)

    def function_tree(self, tree):
        title = "Cây chức năng hệ thống Tiệm Ăn Vặt"
        pg = self.page(landscape=True)
        self.mark(1, title)
        y = self.reference_header(pg, "Tổng quan hệ thống", title)
        end_y = self.place(pg, tree, 0, fitz.Rect(M, y, pg.rect.width - M, pg.rect.height - M - 28))
        self.box(pg, fitz.Rect(M, end_y + 10, pg.rect.width - M, pg.rect.height - M),
                 "Cây phân rã theo đặc tả: Hệ thống → Quy trình (QT-1 đến QT-7) → Use case. Nguồn: docs/md/luong-nghiep-vu.md.", 9, "ti")

    def crud(self, qt, qname, names):
        rows, notes, source = read_crud(qt)
        header, body = rows[0], rows[1:]
        if len(header) < 2 or len(set(header[1:])) != len(header) - 1 or set(header[1:]) != names.keys():
            raise SystemExit(f"Cột use case của ma trận {qt} không khớp MD tổng")
        title = f"Ma trận CRUD {qt} {qname}"
        columns = 7
        rows_per_page = 24
        legend = next((n for n in notes if n.startswith("C tạo")), "C tạo · R đọc · U sửa · D xoá.")
        other = [n for n in notes if n != legend]
        for col in range(1, len(header), columns):
            cols = [0, *range(col, min(col + columns, len(header)))]
            for start in range(0, len(body), rows_per_page):
                page_rows = body[start:start + rows_per_page]
                row_height = 18 if len(page_rows) > 21 else 20
                pg = self.page()
                first = col == 1 and start == 0
                if first:
                    self.mark(2, title)
                y = self.reference_header(pg, qt, title + ("" if first else " (tiếp)"))
                end = pg.rect.width - M
                label_width = 112
                step = (end - M - label_width) / (len(cols) - 1)
                label_sizes = {j: self.text_height(pg, step - 6, names[header[j]], 8, "tr") for j in cols[1:]}
                head_height = max(34, 18 + max(label_sizes.values()))
                for i, row in enumerate([header, *page_rows]):
                    x = M
                    height = row_height if i else head_height
                    bg = (0.92, 0.92, 0.92) if i == 0 else (1, 1, 1)
                    for j in cols:
                        width = label_width if j == 0 else step
                        pg.draw_rect(fitz.Rect(x, y, x + width, y + height), color=(0, 0, 0), fill=bg, width=0.75)
                        label = "Bảng \\ Use case" if i == 0 and j == 0 else row[j]
                        if not label:
                            x += width
                            continue
                        top = y + ((height - 12) / 2 if i or not j else (height - 13 - label_sizes[j]) / 2)
                        inner = fitz.Rect(x + 3, top, x + width - 3, y + height)
                        fits = self.box(pg, inner, label, 9.5 if i else 10, "tr" if i else "tb", 0 if i and j == 0 else 1)
                        if i == 0 and j:
                            inner.y0 += 13
                            fits = min(fits, self.box(pg, inner, names[label], 8, "tr", 1))
                        if fits < 0:
                            raise SystemExit(f"Ô ma trận {qt} không vừa: {label}")
                        x += width
                    y += height
                y += 17
                bottom = pg.rect.height - M
                for heading, paragraphs in (("Ký hiệu:", [legend]), ("Đọc ma trận:", other)):
                    self.box(pg, fitz.Rect(M, y, end, bottom), heading, 9.5, "tb")
                    y += 13
                    for paragraph in paragraphs:
                        height = self.text_height(pg, end - M, paragraph, 9.5, "tr")
                        if self.box(pg, fitz.Rect(M, y, end, bottom), paragraph, 9.5, "tr") < 0:
                            raise SystemExit(f"Ghi chú ma trận CRUD {qt} không vừa trang")
                        y += height + 2
                    y += 8
                if self.box(pg, fitz.Rect(M, y, end, bottom), f"Nguồn: {source}", 9.5, "ti") < 0:
                    raise SystemExit(f"Dòng nguồn ma trận CRUD {qt} không vừa trang")

    def toc_and_footer(self):
        per = 46
        n = -(-len(self.entries) // per)
        for k in range(n):
            r = A4P
            pg = self.doc.new_page(pno=1 + k, width=r.width, height=r.height)
            for f, path in FONTS.items():
                pg.insert_font(fontname=f, fontfile=path)
            y = self.header(pg, "Mở đầu", "Mục lục" + (" (tiếp)" if k else ""))
            for level, title, pidx in self.entries[k * per:(k + 1) * per]:
                x = M + (level - 1) * 16
                font = "tb" if level == 1 else ("tr" if level == 2 else "ti")
                size = 11 if level == 1 else 10
                if level == 1:
                    y += 4
                self.text(pg, x, y, title, size, font)
                self.text(pg, pg.rect.width - M - 20, y, str(pidx + n + 1), size, font)
                y += 15
        toc = [[1, "Mục lục", 2]] + [[lv, t, p + n + 1] for lv, t, p in self.entries]
        for i, pg in enumerate(self.doc):
            if i:
                pg.insert_text((M, pg.rect.height - 20), FOOT, fontname="ti", fontsize=8, color=(0.4, 0.4, 0.4))
                pg.insert_text((pg.rect.width - M - 30, pg.rect.height - 20), f"Trang {i + 1}", fontname="tr", fontsize=8, color=(0.4, 0.4, 0.4))
        self.doc.set_toc(toc)


def build(text, blocks, pdf_dir, out):
    parts = outline(text, blocks)
    open_pdf = lambda tep: fitz.open(pdf_dir / (Path(tep).stem + ".pdf"))  # noqa: E731
    R = Report()
    upd = re.search(r"^Cập nhật: ([^·\n]+)", text, re.M)
    pg = R.page()
    W = pg.rect.width
    R.box(pg, fitz.Rect(M, 150, W - M, 190), "TIỆM ĂN VẶT", 16, "tb", 1)
    R.box(pg, fitz.Rect(M, 210, W - M, 270), "BÁO CÁO PHÂN TÍCH NGHIỆP VỤ", 24, "tb", 1)
    R.box(pg, fitz.Rect(M, 280, W - M, 320), "Luồng QT-1 đến QT-7", 16, "tr", 1)
    R.box(pg, fitz.Rect(M + 40, 340, W - M - 40, 420),
          "Cây chức năng · Sơ đồ quy trình · Use case và đặc tả · Sơ đồ hoạt động và tuần tự · Ma trận CRUD · Sơ đồ lớp", 12, "ti", 1)
    R.box(pg, fitz.Rect(M, 560, W - M, 600), "Trạng thái: Bản đề xuất để nhóm rà soát", 12, "tr", 1)
    R.box(pg, fitz.Rect(M, 585, W - M, 620), "Ngày: " + (upd.group(1).strip() if upd else ""), 12, "tr", 1)
    R.box(pg, fitz.Rect(M, 620, W - M, 690),
          "Nguồn: docs/md/luong-nghiep-vu.md và docs/business/process/ (cây chức năng, CRUD, sơ đồ lớp)\n"
          "Quyết định: docs/BA/decision/quyet-dinh.md", 10, "ti", 1)

    pg = R.page()
    R.mark(1, "Hướng dẫn đọc")
    y = R.header(pg, "Mở đầu", "Hướng dẫn đọc")
    scope = ", ".join(f"{q} {n} ({sum(1 for c, *_ in items if c.startswith('UC-'))} use case)"
                      for q, n, items in parts if q.startswith("QT-"))
    guide = (
        "1. Phạm vi\nSau hướng dẫn đọc là cây chức năng toàn hệ thống, tiếp theo là " + scope + ", phần sơ đồ dùng chung và sơ đồ lớp ở cuối.\n\n"
        "2. Thứ tự trong mỗi luồng\n"
        "Sơ đồ hoạt động cấp quy trình (HĐQT-n) → sơ đồ use case tổng (SĐUC-QTn) → từng use case: sơ đồ use case và bảng đặc tả, "
        "sau đó sơ đồ hoạt động (HĐ-x.y) và sơ đồ tuần tự (TT-x.y) nếu use case đó cần. Ma trận CRUD nằm ở cuối mỗi quy trình.\n\n"
        "3. Quy ước mã\n"
        "QT-n: quy trình · UC-x.y: use case · HĐ-x.y / TT-x.y: sơ đồ hoạt động / tuần tự của use case · D-xx: quyết định đã chốt · "
        "Q-xx: câu hỏi chờ nhóm chốt (xem docs/BA/decision/quyet-dinh.md).\n\n"
        "4. Ký hiệu\n"
        "Sơ đồ hoạt động: không chia làn; hình thoi là cổng quyết định, câu hỏi ghi trong hình thoi, nhãn trên mũi tên là câu trả lời. "
        "Sơ đồ use case: use case chính in đậm; «include» là bước luôn xảy ra, «extend» là bước chỉ xảy ra khi có điều kiện; "
        "mũi tên tam giác rỗng giữa hai tác nhân là kế thừa (Chủ tiệm làm được mọi việc của Nhân viên). "
        "Tác nhân chỉ là người hoặc hệ thống bên ngoài; việc chạy theo giờ vẽ thành use case «extend». "
        "Sơ đồ tuần tự: tác nhân → màn hình (frmXxx) → điều khiển (Controller / Service) → bảng dữ liệu (tblXxx); "
        "khung alt / opt / break cho nhánh nghiệp vụ; lỗi ghi CSDL chung chỉ vẽ một lần trong TT-MAU.\n\n"
        "5. Sửa sơ đồ\n"
        "Không sửa tay file .drawio. Sửa docs/md/luong-nghiep-vu.md rồi chạy lại công cụ (xem docs/md/QUY-TAC.md). "
        "Cây chức năng được sinh từ danh sách quy trình và use case trong MD. Sơ đồ lớp và hai sơ đồ trạng thái (TTH) dùng file .drawio riêng. Ma trận CRUD lấy thao tác từ file .md của từng quy trình."
    )
    R.box(pg, fitz.Rect(M, y + 6, W - M, pg.rect.height - M - 14), guide, 11)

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
                R.usecase(crumb, f"{code} {name}", open_pdf(uc[0].tep), marks=head + [(2, f"{code} {name}")])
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
                elif b.page[1] and d.page_count > 1:
                    title += f" ({b.page[1]})"
                lvl = 3 if code.startswith("UC-") else 2
                mk = head + ([(lvl, title)] if (b.page[0] == 1 or not code.startswith("UC-")) else [])
                R.diagram(crumb, title, d, pno, marks=mk)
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
        export(files, Path(tmp), png)
        build(text, blocks, Path(tmp), out)


if __name__ == "__main__":
    main(sys.argv[1:])
