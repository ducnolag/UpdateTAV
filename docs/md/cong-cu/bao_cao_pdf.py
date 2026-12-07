"""Xuất sơ đồ ra PDF / PNG và ghép báo cáo PDF "Phân tích nghiệp vụ QT-1 đến QT-7" theo đúng thứ tự trong MD tổng.

Dùng (chạy ở thư mục gốc repo, sau khi đã chạy ve_so_do.py):
  python docs/md/cong-cu/bao_cao_pdf.py
      -> docs/BA/report/Bao-cao-phan-tich-QT1-QT7.pdf
  python docs/md/cong-cu/bao_cao_pdf.py --png <thư mục>
      -> thêm: xuất mỗi trang sơ đồ thành <tên file>__<số trang>.png (dùng cho báo cáo Word)
  python docs/md/cong-cu/bao_cao_pdf.py --ra <file.pdf>   # ghi ra chỗ khác

Cần: pip install pymupdf; draw.io bản cài máy (biến môi trường DRAWIO nếu không ở chỗ mặc định); phông Times New Roman.
"""
import os, re, subprocess, sys, tempfile
from pathlib import Path

HERE = Path(__file__).resolve().parent
ROOT = HERE.parents[2]
MD = ROOT / "docs/md/luong-nghiep-vu.md"
PROC = ROOT / "docs/business/process"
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
        pg.insert_text((x, y), s, fontname=font, fontsize=size, color=color)

    @staticmethod
    def box(pg, rect, s, size=11, font="tr", align=0):
        return pg.insert_textbox(rect, s, fontname=font, fontsize=size, align=align, lineheight=1.25)

    def header(self, pg, crumb, title):
        self.text(pg, M, M - 8, crumb, 9, "ti", (0.35, 0.35, 0.35))
        self.text(pg, M, M + 12, title, 13, "tb")
        pg.draw_line((M, M + 20), (pg.rect.width - M, M + 20), color=(0.6, 0.6, 0.6), width=0.6)
        return M + 32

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
          "Sơ đồ hoạt động cấp quy trình · Sơ đồ use case và đặc tả · Sơ đồ hoạt động · Sơ đồ tuần tự · Mẫu dùng chung", 12, "ti", 1)
    R.box(pg, fitz.Rect(M, 560, W - M, 600), "Trạng thái: Bản đề xuất để nhóm rà soát", 12, "tr", 1)
    R.box(pg, fitz.Rect(M, 585, W - M, 620), "Ngày: " + (upd.group(1).strip() if upd else ""), 12, "tr", 1)
    R.box(pg, fitz.Rect(M, 620, W - M, 690),
          "Nguồn duy nhất: docs/md/luong-nghiep-vu.md (sơ đồ sinh tự động bằng docs/md/cong-cu)\n"
          "Quyết định: docs/BA/decision/quyet-dinh.md", 10, "ti", 1)

    pg = R.page()
    R.mark(1, "Hướng dẫn đọc")
    y = R.header(pg, "Mở đầu", "Hướng dẫn đọc")
    scope = ", ".join(f"{q} {n} ({sum(1 for c, *_ in items if c.startswith('UC-'))} use case)"
                      for q, n, items in parts if q.startswith("QT-"))
    guide = (
        "1. Phạm vi\n" + scope + ", cộng phần sơ đồ dùng chung.\n\n"
        "2. Thứ tự trong mỗi luồng\n"
        "Sơ đồ hoạt động cấp quy trình (HĐQT-n) → sơ đồ use case tổng (SĐUC-QTn) → từng use case: sơ đồ use case và bảng đặc tả, "
        "sau đó sơ đồ hoạt động (HĐ-x.y) và sơ đồ tuần tự (TT-x.y) nếu use case đó cần.\n\n"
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
        "Riêng hai sơ đồ trạng thái (TTH) là bản thành viên vẽ tay."
    )
    R.box(pg, fitz.Rect(M, y + 6, W - M, pg.rect.height - M - 14), guide, 11)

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
    files = sorted({b.tep for b in blocks if b.kind != "dac-ta"})
    with tempfile.TemporaryDirectory() as tmp:
        export(files, Path(tmp), png)
        build(text, blocks, Path(tmp), out)


if __name__ == "__main__":
    main(sys.argv[1:])
