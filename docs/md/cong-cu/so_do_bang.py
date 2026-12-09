# -*- coding: utf-8 -*-
"""Sơ đồ bảng mức logic (mục 2.11.3 báo cáo) vẽ bằng Designer của phpMyAdmin (XAMPP).

Database sơ đồ: tiem_an_vat_so_do (52 bảng, chỉ dùng để vẽ, không phải CSDL chạy thật).
Mỗi nhóm nghiệp vụ A-F là một trang trong Designer; vị trí bảng lưu ở phpmyadmin.pma__table_coords.

Cách dùng (MariaDB và Apache của XAMPP đang chạy):
  python so_do_bang.py nap     Tạo lại database sơ đồ và nạp vị trí từ docs/BA/report/so-do-bang/*.sql
  python so_do_bang.py luu     Lưu vị trí hiện tại trong Designer ra vi-tri-so-do.sql và xuất ảnh BANG-A..F
Sửa tay: mở http://localhost/phpmyadmin/index.php?route=/database/designer&db=tiem_an_vat_so_do,
chọn trang (nút Mở trang), kéo bảng, bấm Lưu trang; rồi chạy "luu".
"""
import re, subprocess, sys, http.cookiejar, urllib.request, urllib.parse
from pathlib import Path

DB = "tiem_an_vat_so_do"
DIR = Path(__file__).resolve().parents[2] / "BA" / "report" / "so-do-bang"
MYSQL = [r"C:\xampp\mysql\bin\mysql.exe", "-uroot", "-P3307", "-h127.0.0.1", "--default-character-set=utf8mb4"]
BASE = "http://localhost/phpmyadmin/index.php"


def q(sql):
    return subprocess.run(MYSQL + ["-N", "-e", sql], capture_output=True, text=True, encoding="utf-8",
                          check=True).stdout.strip()


def run_file(path):
    with open(path, encoding="utf-8") as f:
        subprocess.run(MYSQL, stdin=f, check=True)


def nap():
    run_file(DIR / "tao-csdl-so-do.sql")
    run_file(DIR / "vi-tri-so-do.sql")
    print("đã tạo", DB, "và nạp vị trí")


def luu_vi_tri():
    out = [f"-- Vị trí bảng trong phpMyAdmin Designer, database {DB}. Nạp lại: python so_do_bang.py nap",
           f"DELETE FROM phpmyadmin.pma__table_coords WHERE db_name = '{DB}';",
           f"DELETE FROM phpmyadmin.pma__pdf_pages WHERE db_name = '{DB}';"]
    pages = []
    for line in q(f"select page_nr, page_descr from phpmyadmin.pma__pdf_pages where db_name='{DB}' order by page_nr").splitlines():
        nr, descr = line.split("\t")
        pages.append((nr, descr))
        out.append(f"INSERT INTO phpmyadmin.pma__pdf_pages (db_name, page_descr) VALUES ('{DB}', '{descr}');")
        out.append("SET @p = LAST_INSERT_ID();")
        for row in q(f"select table_name, x, y from phpmyadmin.pma__table_coords where db_name='{DB}' "
                     f"and pdf_page_number={nr} order by table_name").splitlines():
            t, x, y = row.split("\t")
            out.append(f"INSERT INTO phpmyadmin.pma__table_coords (db_name, table_name, pdf_page_number, x, y) "
                       f"VALUES ('{DB}', '{t}', @p, {float(x):.0f}, {float(y):.0f});")
    (DIR / "vi-tri-so-do.sql").write_text("\n".join(out) + "\n", encoding="utf-8")
    print("đã lưu vi-tri-so-do.sql:", len(pages), "trang")
    return pages


def xuat_anh(pages):
    import pymupdf
    op = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
    html = op.open(f"{BASE}?route=/database/designer&db={DB}").read().decode("utf-8", "ignore")
    token = re.search(r'name="token" value="([^"]+)"', html).group(1)
    ncol = {}
    for row in q(f"select table_name, count(*) from information_schema.columns where table_schema='{DB}' "
                 f"group by table_name").splitlines():
        t, n = row.split("\t")
        ncol[t] = int(n)
    for nr, descr in pages:
        xy = {}
        for row in q(f"select table_name, x, y from phpmyadmin.pma__table_coords where db_name='{DB}' "
                     f"and pdf_page_number={nr}").splitlines():
            t, x, y = row.split("\t")
            xy[t] = (float(x), float(y))

        def export(pos):
            data = [("token", token), ("db", DB), ("export_type", "svg"), ("page_number", nr)]
            for k, (t, (x, y)) in enumerate(pos.items()):
                data += [(f"t_h[{k}]", "1"), (f"t_db[{k}]", DB), (f"t_tbl[{k}]", t),
                         (f"t_x[{k}]", str(round(x))), (f"t_y[{k}]", str(round(y)))]
            return op.open(f"{BASE}?route=/schema-export", urllib.parse.urlencode(data).encode()).read().decode("utf-8")
        svg = export(xy)
        # Khung trong bản xuất hẹp hơn trong Designer (chỉ ghi tên cột): co toạ độ vừa đủ để không đè nhau,
        # giữ nguyên thứ tự và bố cục đã sắp trong Designer.
        sw = {m.group(2): float(m.group(1)) for m in
              re.finditer(r'<rect width="([0-9.]+)" height="20"[^>]*fill:#007;[^>]*/>\s*<text[^>]*> (\S+)</text>', svg)}
        dh = {t: 22.4 * (ncol[t] + 1) + 6 for t in xy}
        sx = sy = 0.2
        for a in xy:
            for b in xy:
                (xa, ya), (xb, yb) = xy[a], xy[b]
                if a != b and xb > xa and ya < yb + dh[b] and yb < ya + dh[a]:
                    sx = max(sx, (sw[a] + 50) / (xb - xa))
                if a != b and yb > ya and abs(xa - xb) < 40:
                    sy = max(sy, (20 * (ncol[a] + 1) + 25) / (yb - ya))
        svg = export({t: (x * min(sx, 1), y * min(sy, 1)) for t, (x, y) in xy.items()})
        # đen trắng: tiêu đề bảng nền trắng, chữ đậm
        svg = svg.replace("fill:#007;", "fill:#fff;").replace(
            'style="fill:#fff;" font-family="Arial" font-size="16px"> tbl',
            'style="fill:#000;font-weight:bold;" font-family="Arial" font-size="16px"> tbl')
        svg = svg.replace('font-size="16px"', 'font-size="14.5px"')
        g = re.match(r"Nhóm (\w)", descr)
        name = g.group(1) if g else nr
        f = DIR / f"BANG-{name}.svg"
        f.write_text(svg, encoding="utf-8")
        pymupdf.open(f)[0].get_pixmap(dpi=300).save(DIR / f"BANG-{name}.png")
        print("xuất", f.name, "và", f"BANG-{name}.png")


if __name__ == "__main__":
    sys.stdout.reconfigure(encoding="utf-8")
    DIR.mkdir(parents=True, exist_ok=True)
    cmd = sys.argv[1] if len(sys.argv) > 1 else ""
    if cmd == "nap":
        nap()
    elif cmd == "luu":
        xuat_anh(luu_vi_tri())
    else:
        print(__doc__)
