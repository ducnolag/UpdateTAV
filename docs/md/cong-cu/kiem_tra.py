"""Kiểm tra file MD tổng và các sơ đồ sinh ra.

Dùng (chạy ở thư mục gốc repo):
  python docs/md/cong-cu/kiem_tra.py            # chỉ kiểm tra cú pháp và logic các khối trong MD (nhanh)
  python docs/md/cong-cu/kiem_tra.py --de       # thêm: xuất SVG bằng draw.io và tìm chỗ hình / đường / nhãn đè nhau
  python docs/md/cong-cu/kiem_tra.py --de HĐ-1.2 UC-2.3   # chỉ kiểm tra đè cho các mã này

Cần draw.io bản cài máy (mặc định C:\Program Files\draw.io\draw.io.exe, đổi bằng biến môi trường DRAWIO).
"""
import html, os, re, subprocess, sys, tempfile
from pathlib import Path

HERE = Path(__file__).resolve().parent
ROOT = HERE.parents[2]
MD = ROOT / "docs/md/luong-nghiep-vu.md"
PROC = ROOT / "docs/business/process"
DRAWIO = os.environ.get("DRAWIO", r"C:\Program Files\draw.io\draw.io.exe")
sys.path.insert(0, str(HERE))
import docmd  # noqa: E402

# ------------------------------------------------------------------ tìm chỗ đè trong SVG
EPS = 2.5

def boxes_of(s):
    B = []
    frame = True
    for m in re.finditer(r'<rect x="([-\d.]+)" y="([-\d.]+)" width="([\d.]+)" height="([\d.]+)"([^>]*)>', s):
        x, y, w, h = map(float, m.groups()[:4])
        if frame and 'fill="none"' in m.group(5): frame = False; continue
        if 'fill="none"' in m.group(5) or w > 600 and h > 300: continue
        B.append(("ô", x, y, x + w, y + h))
    for m in re.finditer(r'<path d="M ([-\d.]+) ([-\d.]+) L ([-\d.]+) ([-\d.]+) L ([-\d.]+) ([-\d.]+) L ([-\d.]+) ([-\d.]+) Z" fill="#ffffff"', s):
        p = list(map(float, m.groups())); xs, ys = p[0::2], p[1::2]
        cx, cy = (min(xs) + max(xs)) / 2, (min(ys) + max(ys)) / 2
        rx, ry = (max(xs) - min(xs)) / 2, (max(ys) - min(ys)) / 2
        B.append(("thoi", cx - rx / 2, cy - ry / 2, cx + rx / 2, cy + ry / 2))  # lõi hình thoi
    seen = set()
    for m in re.finditer(r'<ellipse cx="([-\d.]+)" cy="([-\d.]+)" rx="([\d.]+)" ry="([\d.]+)"', s):
        cx, cy, rx, ry = map(float, m.groups())
        k = (round(cx), round(cy))
        if any(k == q[0] and round(rx) != q[1] for q in seen): continue  # vòng ngoài của nút kết thúc
        seen.add((k, round(rx)))
        f = 0.7  # lõi elip
        B.append(("elip" if rx > 20 else "nút", cx - rx * f, cy - ry * f, cx + rx * f, cy + ry * f))
    return B

def edges_of(s):
    E = []
    for m in re.finditer(r'<path d="([^"]+)" fill="none" stroke="#000000"[^>]*pointer-events="stroke"', s):
        d = m.group(1)
        if not re.fullmatch(r'[ML\d.\s-]+', d): continue
        pts = [tuple(map(float, p)) for p in re.findall(r'([-\d.]+) ([-\d.]+)', d)]
        E.append(pts)
    return E

def seg_hits_box(a, b, bx):
    _, x1, y1, x2, y2 = bx
    x1 += EPS; y1 += EPS; x2 -= EPS; y2 -= EPS
    if x1 >= x2 or y1 >= y2: return False
    (ax, ay), (bx_, by) = a, b
    # đoạn đứng / ngang / chéo: lấy mẫu
    n = int(max(abs(bx_ - ax), abs(by - ay)) / 2) + 2
    for i in range(1, n):
        t = i / n; x = ax + (bx_ - ax) * t; y = ay + (by - ay) * t
        if x1 < x < x2 and y1 < y < y2: return True
    return False

def cross(s1, s2):
    """Giao điểm thật sự (không tính chỗ chạm ở đầu mút, chỗ nhập vào nhau)."""
    (p, p2), (q, q2) = s1, s2
    r = (p2[0] - p[0], p2[1] - p[1]); t_ = (q2[0] - q[0], q2[1] - q[1])
    den = r[0] * t_[1] - r[1] * t_[0]
    if abs(den) < 1e-9: return None
    qp = (q[0] - p[0], q[1] - p[1])
    u = (qp[0] * t_[1] - qp[1] * t_[0]) / den
    v = (qp[0] * r[1] - qp[1] * r[0]) / den
    L1 = (r[0] ** 2 + r[1] ** 2) ** .5; L2 = (t_[0] ** 2 + t_[1] ** 2) ** .5
    e1, e2 = EPS / max(L1, 1e-9), EPS / max(L2, 1e-9)
    if e1 < u < 1 - e1 and e2 < v < 1 - e2:
        return (p[0] + u * r[0], p[1] + u * r[1])
    return None

def labels_of(s):
    L = []
    for m in re.finditer(r'<div xmlns="http://www.w3.org/1999/xhtml" style="display: flex; align-items: unsafe ([\w-]+); justify-content: unsafe ([\w-]+); width: 1px; height: 1px; padding-top: ([-\d.]+)px; margin-left: ([-\d.]+)px;"><div style="([^"]*)"><div style="[^"]*font-size: ([\d.]+)px[^"]*">(.*?)</div>', s):
        al, ju, y, x, st, fs, t = m.groups()
        x, y, fs = float(x), float(y), float(fs)
        t = html.unescape(re.sub(r"<[^>]+>", " ", t)).strip()
        if not t: continue
        w, h = len(t) * fs * 0.47, fs * 1.2
        x0 = x - w / 2 if ju == "center" else (x if ju == "flex-start" else x - w)
        y0 = y - h / 2 if al == "center" else (y if al == "flex-start" else y - h)
        L.append((t, x0, y0, x0 + w, y0 + h, "background-color" in st))
    return L

def check(path):
    s = open(path, encoding="utf-8").read()
    B, E = boxes_of(s), edges_of(s)
    out = []
    for i, pts in enumerate(E):
        segs = list(zip(pts, pts[1:]))
        for k, (a, b) in enumerate(segs):
            for bx in B:
                # bỏ đầu / cuối chạm ô nguồn, ô đích
                if seg_hits_box(a, b, bx):
                    out.append(f"đường cắt qua {bx[0]} tại ~({(bx[1]+bx[3])/2:.0f},{(bx[2]+bx[4])/2:.0f})")
        for j in range(i + 1, len(E)):
            for s1 in segs:
                for s2 in zip(E[j], E[j][1:]):
                    p = cross(s1, s2)
                    if p: out.append(f"hai đường cắt nhau tại ({p[0]:.0f},{p[1]:.0f})")
    # hai ô / nút chồng lên nhau
    for i in range(len(B)):
        for j in range(i + 1, len(B)):
            a_, b_ = B[i], B[j]
            if a_[1] < b_[3] - 1 and a_[3] > b_[1] + 1 and a_[2] < b_[4] - 1 and a_[4] > b_[2] + 1:
                out.append(f"{a_[0]} chồng lên {b_[0]} tại ~({(a_[1]+a_[3])/2:.0f},{(a_[2]+a_[4])/2:.0f})")
    # hai nhãn đè lên nhau
    L = labels_of(s)
    for k, (t, x0, y0, x1, y1, _) in enumerate(L):
        for (t2, a0, b0, a1, b1, _) in L[k + 1:]:
            if x0 < a1 - 1 and x1 > a0 + 1 and y0 < b1 - 1 and y1 > b0 + 1:
                out.append(f"nhãn \"{t}\" đè lên nhãn \"{t2}\"")
    # nhãn của đường nối: đè lên ô, hoặc bị đường khác cắt qua
    for t, x0, y0, x1, y1, bg in L:
        for bx in B:
            if x0 < bx[3] - 1 and x1 > bx[1] + 1 and y0 < bx[4] - 1 and y1 > bx[2] + 1:
                out.append(f"nhãn \"{t}\" đè lên {bx[0]} tại ~({(bx[1]+bx[3])/2:.0f},{(bx[2]+bx[4])/2:.0f})"); break
        if bg: continue
        lb = ("nhãn", x0 + 1, y0 + 1, x1 - 1, y1 - 1)
        for pts in E:
            if any(seg_hits_box(a, b, lb) for a, b in zip(pts, pts[1:])):
                out.append(f"nhãn \"{t}\" bị đường cắt qua"); break
    return sorted(set(out))


# ------------------------------------------------------------------ chạy
def structure(blocks):
    errors = []
    docmd.plan(blocks, errors)
    for b in blocks:
        if b.kind != "trang-thai" and any("???" in l for l in b.lines):
            errors.append(f"{b.where()}: còn chỗ ??? chưa điền")
    return errors


def overlap(blocks, only):
    pages = []   # (tep, số trang)
    for b in blocks:
        if b.kind in ("dac-ta", "trang-thai") or (only and b.ma not in only):
            continue
        pages.append((b.tep, b.page[0]))
    bad = 0
    with tempfile.TemporaryDirectory() as tmp:
        for tep, pno in sorted(set(pages)):
            svg = Path(tmp) / f"{Path(tep).stem}__{pno}.svg"
            subprocess.run([DRAWIO, "-x", "-f", "svg", "-p", str(pno), "-o", str(svg), str(PROC / tep)],
                           capture_output=True, timeout=180)
            if not svg.exists():
                print(f"✗ {tep} trang {pno}: draw.io không xuất được"); bad += 1
                continue
            r = check(str(svg))
            if r:
                bad += 1
                print(f"✗ {tep}" + (f" (trang {pno})" if pno > 1 else ""))
                for x in r:
                    print("   ", x)
    print(f"== {bad} trang có chỗ đè / {len(set(pages))} trang đã xuất")
    return bad


def main(argv):
    sys.stdout.reconfigure(encoding="utf-8")
    _, blocks = docmd.read(MD)
    errors = structure(blocks)
    for e in errors:
        print("  -", e)
    print(f"Cú pháp và logic: {len(errors)} lỗi trong {len(blocks)} khối.")
    if "--de" not in argv:
        return 1 if errors else 0
    only = {a for a in argv if not a.startswith("--")}
    return 1 if (overlap(blocks, only) or errors) else 0


if __name__ == "__main__":
    sys.exit(main(sys.argv[1:]))
