"""Hàm vẽ sơ đồ draw.io (hoạt động, use case, đặc tả, tuần tự) và hàm chỉnh cổng mũi tên cho sơ đồ hoạt động.
Được gọi từ ve_so_do.py; không chạy riêng. Cần: pip install grandalf.
"""
import html, os, re, textwrap, uuid
from pathlib import Path
from xml.sax.saxutils import quoteattr
import xml.etree.ElementTree as ET

DRAWIO = r"C:\Program Files\draw.io\draw.io.exe"
FONT = "fontFamily=Times New Roman;"

# ---------------------------------------------------------------- tiện ích XML
class Page:
    def __init__(self, name):
        self.name = name
        self.cells = []
        self.n = 1

    def nid(self):
        self.n += 1
        return f"c{self.n}"

    def vertex(self, label, x, y, w, h, style, parent="1", cid=None):
        cid = cid or self.nid()
        self.cells.append(
            f'<mxCell id="{cid}" value={quoteattr(label)} style={quoteattr(style)} vertex="1" parent="{parent}">'
            f'<mxGeometry x="{x:.0f}" y="{y:.0f}" width="{w:.0f}" height="{h:.0f}" as="geometry"/></mxCell>')
        return cid

    def edge(self, src, tgt, style, label="", points=None, label_x=None):
        """label_x: vị trí nhãn dọc theo đường, -1 = đầu nguồn, 0 = giữa, 1 = đầu đích."""
        cid = self.nid()
        pts = ""
        if points:
            pts = '<Array as="points">' + "".join(f'<mxPoint x="{px:.0f}" y="{py:.0f}"/>' for px, py in points) + "</Array>"
        gx = f' x="{label_x:.2f}"' if label_x is not None else ""
        self.cells.append(
            f'<mxCell id="{cid}" value={quoteattr(label)} style={quoteattr(style)} edge="1" parent="1" source="{src}" target="{tgt}">'
            f'<mxGeometry{gx} relative="1" as="geometry">{pts}</mxGeometry></mxCell>')
        return cid

    def free_edge(self, x1, y1, x2, y2, style, label="", points=None):
        cid = self.nid()
        pts = ""
        if points:
            pts = '<Array as="points">' + "".join(f'<mxPoint x="{px:.0f}" y="{py:.0f}"/>' for px, py in points) + "</Array>"
        self.cells.append(
            f'<mxCell id="{cid}" value={quoteattr(label)} style={quoteattr(style)} edge="1" parent="1">'
            f'<mxGeometry relative="1" as="geometry"><mxPoint x="{x1:.0f}" y="{y1:.0f}" as="sourcePoint"/>'
            f'<mxPoint x="{x2:.0f}" y="{y2:.0f}" as="targetPoint"/>{pts}</mxGeometry></mxCell>')
        return cid

    def xml(self):
        pid = uuid.uuid5(uuid.NAMESPACE_URL, self.name).hex[:12]
        return (f'<diagram id="{pid}" name={quoteattr(self.name)}><mxGraphModel dx="1200" dy="800" grid="1" gridSize="10" '
                f'guides="1" tooltips="1" connect="1" arrows="1" fold="1" page="1" pageScale="1" pageWidth="1169" '
                f'pageHeight="1654" math="0" shadow="0"><root><mxCell id="0"/><mxCell id="1" parent="0"/>'
                + "".join(self.cells) + "</root></mxGraphModel></diagram>")


def write_file(path, pages):
    path.parent.mkdir(parents=True, exist_ok=True)
    body = "".join(p.xml() for p in pages)
    path.write_text(f'<mxfile host="drawkit" agent="drawkit" version="24.0.0">{body}</mxfile>', encoding="utf-8")


def esc(s):
    return html.escape(str(s), quote=False)


try:                     # đo bề rộng chữ thật để tính chiều cao bảng đặc tả (không bắt buộc)
    from PIL import ImageFont
    TIMES = ImageFont.truetype("times.ttf", 12)
except Exception:
    TIMES = None


def wrap_lines(text, width):
    """Ngắt dòng; tránh dòng cuối chỉ còn một chữ lẻ (thu hẹp bề rộng dần cho các dòng cân hơn)."""
    out = []
    for part in str(text).split("\n"):
        best = textwrap.wrap(part, width) or [""]
        if len(best) > 1 and len(best[-1]) < width * 0.35:
            for w in range(width - 1, int(width * 0.6), -1):
                cand = textwrap.wrap(part, w)
                if len(cand) > len(best):
                    break
                if len(cand[-1]) >= width * 0.35:
                    best = cand
                    break
        out += best
    return out


def html_lines(text, width):
    return "<br>".join(esc(l) for l in wrap_lines(text, width))


# ---------------------------------------------------------------- bố cục lớp (Sugiyama)
def layered_layout(nodes, edges, xspace=40, yspace=45, horizontal=False):
    """nodes: {id: (w, h)}; edges: [(a, b)]. Trả về {id: (cx, cy)}."""
    from grandalf.graphs import Vertex, Edge, Graph
    from grandalf.layouts import SugiyamaLayout

    class View:
        def __init__(self, w, h):
            self.w, self.h = (h, w) if horizontal else (w, h)
            self.xy = (0, 0)

    V = {k: Vertex(k) for k in nodes}
    for k, v in V.items():
        v.view = View(*nodes[k])
    E = [Edge(V[a], V[b]) for a, b in edges if a in V and b in V and a != b]
    g = Graph(list(V.values()), E)
    pos, xoff = {}, 0.0
    for comp in g.C:
        sug = SugiyamaLayout(comp)
        sug.xspace, sug.yspace = xspace, yspace
        roots = [v for v in comp.sV if not v.e_in()] or [list(comp.sV)[0]]
        sug.init_all(roots=roots)
        sug.draw(3)
        xs = [v.view.xy[0] - v.view.w / 2 for v in comp.sV]
        xe = [v.view.xy[0] + v.view.w / 2 for v in comp.sV]
        shift = xoff - min(xs)
        for v in comp.sV:
            x, y = v.view.xy[0] + shift, v.view.xy[1]
            pos[v.data] = (y, x) if horizontal else (x, y)
        xoff += max(xe) - min(xs) + xspace * 2
    return pos


# ---------------------------------------------------------------- sơ đồ hoạt động
ACT_EDGE = FONT + "edgeStyle=orthogonalEdgeStyle;rounded=0;orthogonalLoop=1;html=1;endArrow=block;endFill=1;fontSize=10;labelBackgroundColor=#ffffff;"


def act_size(n):
    t = n.get("type", "action")
    if t in ("start", "end"):
        return (30, 30)
    if t == "decision":
        # câu hỏi của cổng ghi trong hình thoi (D-55): hình đủ lớn để chữ nằm gọn trong phần giữa
        lines = wrap_lines(n.get("text", ""), DEC_WRAP)
        tw = max(len(l) for l in lines) * 5.0
        return (round(max(90, tw * 1.75 + 16)), round(max(50, 11 * len(lines) * 1.9 + 14)))
    lines = wrap_lines(n.get("text", ""), 24)
    return (150, max(40, 14 * len(lines) + 14))


DEC_WRAP = 18


def untangle(pos, sizes, edges, kinds=None):
    """Sau bố cục lớp: đổi chỗ hai hình cùng hàng, cùng cỡ nếu nhờ đó các mũi tên đi xuống bớt cắt nhau."""
    pos = dict(pos)

    def cut(p, q, r, s):
        def o(a, b, c):
            v = (b[0] - a[0]) * (c[1] - a[1]) - (b[1] - a[1]) * (c[0] - a[0])
            return (v > 1e-6) - (v < -1e-6)
        if len({p, q, r, s}) < 4:
            return False
        return o(p, q, r) * o(p, q, s) < 0 and o(r, s, p) * o(r, s, q) < 0

    def score():
        segs = [(pos[a], pos[b]) for a, b in edges if a in pos and b in pos and pos[b][1] > pos[a][1] + 1]
        return sum(cut(*segs[i], *segs[j]) for i in range(len(segs)) for j in range(i + 1, len(segs)))

    rows = {}
    for k, (x, y) in pos.items():
        rows.setdefault(round(y), []).append(k)
    best = score()
    for _ in range(4):
        better = False
        for row in rows.values():
            for i in range(len(row)):
                for j in range(i + 1, len(row)):
                    a, b = row[i], row[j]
                    ka = kinds.get(a) if kinds else sizes[a][0] <= 36
                    kb = kinds.get(b) if kinds else sizes[b][0] <= 36
                    if ka != kb:      # chỉ đổi ô với ô, thoi với thoi, hình nhỏ với hình nhỏ
                        continue
                    pos[a], pos[b] = (pos[b][0], pos[a][1]), (pos[a][0], pos[b][1])
                    n = score()
                    if n < best:
                        best, better = n, True
                    else:
                        pos[a], pos[b] = (pos[b][0], pos[a][1]), (pos[a][0], pos[b][1])
        if not better:
            break
    # nút nhỏ (kết thúc) chỉ có một đường vào: dời về thẳng dưới hình trước nó nếu chỗ đó còn trống
    for k in pos:
        ins = [a for a, b in edges if b == k]
        if max(sizes[k]) > 30 or len(ins) != 1 or any(a == k for a, b in edges):
            continue
        src = ins[0]
        x, y = pos[src][0], pos[k][1]
        if y <= pos[src][1]:
            continue
        w = sizes[k][0]
        free = all(abs(pos[o][0] - x) > (sizes[o][0] + w) / 2 + 30 or abs(pos[o][1] - y) > (sizes[o][1] + sizes[k][1]) / 2 + 20
                   for o in pos if o != k)
        # đường thẳng từ hình trước xuống không được đi qua hình khác
        clear = all(not (abs(pos[o][0] - x) < sizes[o][0] / 2 + 12 and pos[src][1] < pos[o][1] < y)
                    for o in pos if o not in (k, src))
        before = score()
        old = pos[k]
        if free and clear:
            pos[k] = (x, y)
            if score() > before:
                pos[k] = old
    return pos


def render_activity(spec, title):
    p = Page(title)
    nodes = spec["nodes"]
    ids = {n["id"] for n in nodes}
    for e in spec["edges"]:
        for k in ("from", "to"):
            if e[k] not in ids:
                raise ValueError(f"{title}: cạnh tham chiếu nút không có: {e[k]}")
    sizes = {n["id"]: act_size(n) for n in nodes}
    pos = layered_layout(sizes, [(e["from"], e["to"]) for e in spec["edges"]], xspace=50, yspace=60)
    pos = untangle(pos, sizes, [(e["from"], e["to"]) for e in spec["edges"]], {n["id"]: n.get("type", "action") for n in nodes})
    minx = min(pos[k][0] - sizes[k][0] / 2 for k in pos)
    miny = min(pos[k][1] - sizes[k][1] / 2 for k in pos)
    maxx = max(pos[k][0] + sizes[k][0] / 2 for k in pos)
    maxy = max(pos[k][1] + sizes[k][1] / 2 for k in pos)
    ox, oy = 60 - minx, 80 - miny
    p.vertex(f"<b>{esc(title)}</b>", 20, 20, maxx - minx + 80, maxy - miny + 100,
             FONT + "rounded=0;whiteSpace=wrap;html=1;fillColor=none;align=left;verticalAlign=top;spacingLeft=8;spacingTop=4;fontSize=12;strokeColor=#666666;strokeWidth=2;")
    cid = {}
    for n in nodes:
        w, h = sizes[n["id"]]
        cx, cy = pos[n["id"]]
        x, y = cx - w / 2 + ox, cy - h / 2 + oy
        t = n.get("type", "action")
        if t == "start":
            st = "ellipse;html=1;shape=startState;fillColor=#000000;strokeColor=#000000;"
            cid[n["id"]] = p.vertex("", x, y, w, h, st)
        elif t == "end":
            st = "ellipse;html=1;shape=endState;fillColor=#000000;strokeColor=#000000;"
            cid[n["id"]] = p.vertex("", x, y, w, h, st)
        elif t == "decision":
            # câu hỏi của cổng ghi trong hình thoi (D-55); nhãn trên mũi tên là câu trả lời
            cid[n["id"]] = p.vertex(html_lines(n.get("text", ""), DEC_WRAP), x, y, w, h,
                                    FONT + "rhombus;whiteSpace=wrap;html=1;fontSize=9;")
        else:
            cid[n["id"]] = p.vertex(html_lines(n.get("text", ""), 24), x, y, w, h,
                                    FONT + "rounded=1;whiteSpace=wrap;html=1;fontSize=10;arcSize=10;")
    for e in spec["edges"]:
        p.edge(cid[e["from"]], cid[e["to"]], ACT_EDGE, esc(e.get("label", "")))
    return p


# ---------------------------------------------------------------- sơ đồ use case
def render_usecase(spec, title):
    """Sơ đồ use case xếp theo cột: cột 0 là use case tác nhân bên trái dùng; use case con («include» / «extend»)
    nằm ở cột kế bên phải use case cha; cột cuối là use case chỉ tác nhân bên phải dùng.
    Mũi tên giữa hai cột đi từ cạnh phải của ô bên trái sang cạnh trái của ô bên phải, nên không cắt ô khác cùng cột."""
    p = Page(title)
    actors = spec["actors"]
    ucs = spec["usecases"]
    links = spec.get("links", [])
    rels = spec.get("relations", [])
    gens = spec.get("generalizations", [])
    aid = {a["id"]: a for a in actors}
    uid = {u["id"]: u for u in ucs}
    for l in links:
        if l["actor"] not in aid or l["uc"] not in uid:
            raise ValueError(f"{title}: link sai {l}")
    for r in rels:
        if r["from"] not in uid or r["to"] not in uid:
            raise ValueError(f"{title}: quan hệ sai {r}")
    for g in gens:
        if g["child"] not in aid or g["parent"] not in aid:
            raise ValueError(f"{title}: tổng quát hoá sai {g}")
    side = {a["id"]: a.get("side", "left") for a in actors}
    linked = {u["id"]: set() for u in ucs}
    for l in links:
        linked[l["uc"]].add(side[l["actor"]])
    parents = {u["id"]: [] for u in ucs}
    for r in rels:
        child, base = (r["to"], r["from"]) if r["type"] == "include" else (r["from"], r["to"])
        parents[child].append(base)

    # ---- chia cột
    col = {u["id"]: 0 for u in ucs if "left" in linked[u["id"]]}
    rest = [u["id"] for u in ucs if u["id"] not in col]
    for _ in range(len(ucs) + 1):
        for u in rest:
            ps = [col[q] for q in parents[u] if q in col]
            if ps:
                col[u] = min(ps) + 1
    R = max(col.values(), default=-1) + 1
    for u in [u for u in rest if u not in col and linked[u]]:   # chỉ tác nhân phải dùng, không có cha
        col[u] = R
    for _ in range(len(ucs) + 1):                                # con của use case nằm ở cột phải
        for u in [u for u in rest if u not in col]:
            ps = [col[q] for q in parents[u] if q in col]
            if ps:
                col[u] = max(0, min(ps) - 1)
    for u in rest:
        col.setdefault(u, R)
    if max(col.values(), default=0) >= 2:     # từ 3 cột trở lên: gộp về 2 cột cho vừa khổ dọc, con đứng dưới cha (D-100)
        for u in col:
            col[u] = min(col[u], 1)
    ncol = max(col.values(), default=0) + 1
    UW, UH, GAP, CGAP = 170, 46, 40, 100
    STEP = UH + GAP

    # ---- xếp hàng: cột 0 theo thứ tự tác nhân; cột sau theo vị trí use case cha / con đã đặt
    aorder = {a["id"]: i for i, a in enumerate(actors)}
    ypos = {}

    def neighbours(u):
        out = list(parents[u])
        for r in rels:
            for x, y in ((r["from"], r["to"]), (r["to"], r["from"])):
                if x == u and y not in out:
                    out.append(y)
        return out

    right_uc = {l["uc"] for l in links if side[l["actor"]] == "right"}
    nkids = {u["id"]: sum(1 for k in ucs if u["id"] in parents[k["id"]] and col[k["id"]] > col[u["id"]]) for u in ucs}

    def place(cells, want, c):
        # hàng có đường từ tác nhân bên phải đi vào use case ở cột trước: chừa trống
        y0s = [ypos[v] for v in ypos if col[v] == 0]
        blocked = [ypos[q] for q in right_uc if q in ypos and col[q] < c and not (col[q] == 0 and ypos[q] == min(y0s))]
        last = None
        # ô có đường từ tác nhân bên phải (không ở cột cuối): đứng dưới phần chỗ dành cho use case con
        # của các ô phía trên, để đường từ tác nhân không cắt ngang các use case con đó
        reserve = None
        for u in sorted(cells, key=lambda u: (want[u], u in right_uc and c < ncol - 1, [x["id"] for x in ucs].index(u))):
            y = want[u] if last is None else max(want[u], last + STEP)
            if u in right_uc and c < ncol - 1 and reserve is not None:
                y = max(y, reserve + STEP)
            while any(abs(y - b) < STEP - 1 for b in blocked):
                y += STEP
            reserve = max(reserve if reserve is not None else y, y + max(0, nkids[u] - 1) * STEP)
            ypos[u] = y
            last = y

    c0 = [u["id"] for u in ucs if col[u["id"]] == 0]
    bary = {}
    for i, u in enumerate(c0):
        idx = [aorder[l["actor"]] for l in links if l["uc"] == u and side[l["actor"]] == "left"]
        bary[u] = sum(idx) / len(idx) if idx else len(actors) + i
    seq = sorted(c0, key=lambda u: (bary[u], c0.index(u)))
    for u in list(seq):                  # use case con cùng cột: đứng ngay dưới cha
        ps = [q for q in parents[u] if q in seq and q != u]
        if ps:
            seq.remove(u)
            at = seq.index(ps[0]) + 1
            while at < len(seq) and ps[0] in parents[seq[at]]:
                at += 1
            seq.insert(at, u)
    y = 0
    for u in seq:
        ypos[u] = y
        y += STEP
    order = list(range(1, ncol))
    if R in order and ncol > 1:          # cột bên phải đặt sau cùng, theo use case con / cha đã đặt
        order.remove(R)
        order.append(R)
    for c in order:
        cells = [u["id"] for u in ucs if col[u["id"]] == c]
        bottom = max(ypos.values()) + STEP if ypos else 0
        want = {}
        for i, u in enumerate(cells):
            ys = [ypos[q] for q in neighbours(u) if q in ypos]
            if not ys:           # chưa có use case cha / con đã đặt: đứng gần use case khác cùng tác nhân
                mine = {l["actor"] for l in links if l["uc"] == u}
                ys = [ypos[l["uc"]] for l in links if l["actor"] in mine and l["uc"] in ypos]
            want[u] = sum(ys) / len(ys) if ys else i * STEP
        for u in cells:                   # con cùng cột chưa có chỗ: đứng ngay sau cha
            if not any(q in ypos for q in neighbours(u)):
                ps = [q for q in neighbours(u) if q in cells and q != u]
                if ps:
                    want[u] = want[ps[0]] + 1
        place(cells, want, c)
    # cột đầu: dời mỗi use case về giữa nhóm use case nó nối tới ở cột khác (giữ thứ tự, giữ khoảng cách),
    # để các đường «include» / «extend» toả đều lên và xuống, không chụm thành hình quạt dốc
    # (bỏ qua khi tác nhân bên phải nối vào use case cột đầu: đường của nó phải đi theo hàng đã chừa trống)
    blocked0 = [q for q in right_uc if col[q] == 0 and ypos[q] > min(ypos[v] for v in ypos if col[v] == 0)]
    if ncol > 1 and not blocked0:
        last = None
        for u in seq:
            ys = [ypos[q] for q in neighbours(u) if q in ypos and col[q] != 0]
            want_y = (min(ys) + max(ys)) / 2 if ys else ypos[u]
            want_y = round(want_y / 2) * 2
            y = want_y if last is None else max(want_y, last + STEP)
            ypos[u] = y
            last = y
    top = min(ypos.values())
    for u in ypos:
        ypos[u] -= top

    colx = {c: c * (UW + CGAP) for c in range(ncol)}
    width = colx[ncol - 1] + UW
    height = max(ypos.values()) + UH
    bx, by, pad = 170, 40, 30
    sysname = spec.get("system", "Hệ thống Tiệm Ăn Vặt")
    n_side = max(sum(1 for a in actors if side[a["id"]] == "left"), sum(1 for a in actors if side[a["id"]] == "right"), 1)
    box_h = max(height + 2 * pad + 20, n_side * 110 + 40)
    # đường vòng của quan hệ cùng cột chiếm thêm chỗ bên phải cột
    same = [r for r in rels if col[r["from"]] == col[r["to"]]]
    has_right = any(side[a["id"]] == "right" for a in actors)

    def loop_left(c):        # cột sát tác nhân bên phải: vòng phía trái cột, không chen vào đường của tác nhân
        return c == ncol - 1 and ncol > 1 and has_right
    extra = 30 if any(col[r["from"]] == ncol - 1 and not loop_left(ncol - 1) for r in same) else 0
    p.vertex(esc(sysname), bx, by, width + 2 * pad + extra, box_h,
             FONT + "rounded=0;whiteSpace=wrap;html=1;fillColor=none;verticalAlign=top;fontStyle=1;fontSize=11;strokeColor=#666666;strokeWidth=2;")
    ucid, ux, uy = {}, {}, {}
    yoff = max(0, (box_h - (height + 2 * pad + 20)) / 2)   # khung cao hơn nội dung (nhiều tác nhân): đặt use case ở giữa
    for u in ucs:
        x = bx + pad + colx[col[u["id"]]]
        y = by + pad + 20 + ypos[u["id"]] + yoff
        ux[u["id"]], uy[u["id"]] = x, y
        st = FONT + "ellipse;whiteSpace=wrap;html=1;fontSize=10;"
        if u.get("main"):
            st += "fontStyle=1;strokeWidth=2;"
        ucid[u["id"]] = p.vertex(html_lines(u["name"], 30), x, y, UW, UH, st)

    # ---- tác nhân: đặt ngang tầm các use case mình dùng, cách nhau ít nhất 110
    acid, ay, axr = {}, {}, {}
    for grp, x in ((["left"], bx - 120), (["right"], bx + width + 2 * pad + extra + 90)):
        group = [a for a in actors if side[a["id"]] in grp]
        want = []
        for i, a in enumerate(group):
            ys = [uy[l["uc"]] + UH / 2 for l in links if l["actor"] == a["id"]]
            kids = [g["child"] for g in gens if g["parent"] == a["id"]] + [g["parent"] for g in gens if g["child"] == a["id"]]
            y = sum(ys) / len(ys) - 30 if ys else None
            want.append([y, i, a, kids])
        known = [t[0] for t in want if t[0] is not None]
        floating = [t for t in want if t[0] is None]
        want = sorted([t for t in want if t[0] is not None], key=lambda t: (t[0], t[1]))
        for t in floating:      # tác nhân không nối use case nào: đứng ngay dưới tác nhân nó kế thừa / được kế thừa
            mates = [k for k, x in enumerate(want) if x[2]["id"] in t[3]]
            t[0] = want[mates[0]][0] + 1 if mates else ((max(known) + 110) if known else by + 40)
            want.insert(mates[0] + 1 if mates else len(want), t)
        wished = [t[0] for t in want]
        last = None
        for t in want:
            if last is not None and t[0] < last + 110:
                t[0] = last + 110
            last = t[0]
        if want:             # cả nhóm bị đẩy xuống: kéo lên cho cân quanh chỗ muốn đứng, không vượt mép trên khung
            shift = min(sum(t[0] for t in want) / len(want) - sum(wished) / len(wished), want[0][0] - (by + 20))
            if shift > 0:
                for t in want:
                    t[0] -= shift
        for y, i, a, _ in want:
            ay[a["id"]] = y
            axr[a["id"]] = x
            acid[a["id"]] = p.vertex(esc(a["name"]), x, y, 30, 60,
                                     FONT + "shape=umlActor;verticalLabelPosition=bottom;verticalAlign=top;html=1;outlineConnect=0;fontSize=10;labelBackgroundColor=#ffffff;")
    # ---- gom mọi đường trước, rồi rải điểm bám: nhiều đường vào cùng một mép thì mỗi đường một điểm riêng,
    #      xếp theo độ cao đầu bên kia, để các đường không chụm lại thành hình quạt
    E = []   # [nguồn, đích, kiểu, nhãn, điểm gấp, mép nguồn, mép đích]
    for l in links:
        pts = None
        if side[l["actor"]] == "left":
            ps, pt = "R", "L"
        else:
            ps, pt = "L", "R"
        st = FONT + "html=1;endArrow=classic;endFill=1;rounded=0;"
        top0 = min(uy[v] for v in uy if col[v] == 0)
        if side[l["actor"]] == "right" and col[l["uc"]] == 0 and ncol > 1 and uy[l["uc"]] == top0:
            # use case cột đầu: dọc ngoài khung lên trên, ngang dưới tên khung, rồi đâm xuống đỉnh elip
            X = axr[l["actor"]] - 22
            Ytop = by + pad + 4
            pts = [(X, ay[l["actor"]] + 30), (X, Ytop), (ux[l["uc"]] + UW / 2, Ytop)]
            st += "exitX=0;exitY=0.5;exitDx=0;exitDy=0;exitPerimeter=0;entryX=0.5;entryY=0;"
            ps = pt = None
        elif side[l["actor"]] == "right" and col[l["uc"]] < ncol - 1 and ay[l["actor"]] + 30 > uy[l["uc"]] + UH / 2                 and uy[l["uc"]] == max(uy[v] for v in uy if col[v] == col[l["uc"]]):
            # use case thấp nhất trong cột, tác nhân đứng thấp hơn: dọc ngoài khung xuống dưới mọi use case,
            # ngang dưới đáy, rồi đi lên vào đáy elip (không cắt các đường toả từ tác nhân khác)
            X = axr[l["actor"]] - 22
            Ybot = max(uy.values()) + UH + 14
            pts = [(X, ay[l["actor"]] + 30), (X, Ybot), (ux[l["uc"]] + UW / 2, Ybot)]
            st += "exitX=0;exitY=0.5;exitDx=0;exitDy=0;exitPerimeter=0;entryX=0.5;entryY=1;"
            ps = pt = None
        elif side[l["actor"]] == "right" and col[l["uc"]] < ncol - 1:
            # use case ở cột giữa: đi vuông góc, ra trái tác nhân, dọc ngoài khung, rồi ngang vào use case
            X = axr[l["actor"]] - 22
            pts = [(X, ay[l["actor"]] + 30), (X, uy[l["uc"]] + UH / 2)]
        E.append([("a", l["actor"]), ("u", l["uc"]), st, "", pts, ps, pt])
    k_same = {}
    for r in rels:
        lab = "&lt;&lt;include&gt;&gt;" if r["type"] == "include" else "&lt;&lt;extend&gt;&gt;"
        st = FONT + "html=1;endArrow=open;endFill=0;dashed=1;rounded=0;fontSize=9;labelBackgroundColor=#ffffff;"
        a, b = r["from"], r["to"]
        pts, ps, pt = None, None, None
        if col[a] < col[b]:
            ps, pt = "R", "L"
        elif col[a] > col[b]:
            ps, pt = "L", "R"
        elif abs(uy[a] - uy[b]) <= STEP + 1:   # cùng cột, liền kề: nối thẳng đứng
            st += ("exitX=0.5;exitY=1;entryX=0.5;entryY=0;" if uy[a] < uy[b] else "exitX=0.5;exitY=0;entryX=0.5;entryY=1;")
        else:                    # cùng cột, không liền kề: vòng ra bên cạnh cột
            c = col[a]
            k = k_same.get(c, 0); k_same[c] = k + 1
            if loop_left(c):
                xr = bx + pad + colx[c] - 14 - 10 * k
                st += "exitX=0;exitY=0.5;entryX=0;entryY=0.5;"
            else:
                xr = bx + pad + colx[c] + UW + 14 + 10 * k
                st += "exitX=1;exitY=0.5;entryX=1;entryY=0.5;"
            pts = [(xr, uy[a] + UH / 2), (xr, uy[b] + UH / 2)]
        E.append([("u", a), ("u", b), st, lab, pts, ps, pt])

    def cy(n):
        return (ay[n[1]] + 30) if n[0] == "a" else uy[n[1]] + UH / 2
    slot = {}                # (nút, mép) -> các đường bám vào mép đó
    for i, e in enumerate(E):
        if e[5]:
            slot.setdefault((e[0], e[5]), []).append((cy(e[1]) if not e[4] else e[4][-1][1], i, "exit"))
            slot.setdefault((e[1], e[6]), []).append((cy(e[0]) if not e[4] else e[4][0][1], i, "entry"))
    port = {}
    for (n, sd), lst in slot.items():
        lst.sort()
        k = len(lst)
        for j, (_, i, end) in enumerate(lst):
            fy = 0.5 if k == 1 or n[0] == "a" else 0.5 + (j - (k - 1) / 2) * min(0.5 / (k - 1), 0.17)
            port[(i, end)] = fy
    for i, (s_, t_, st, lab, pts, ps, pt) in enumerate(E):
        lx = None
        if ps:
            fx = {"L": 0, "R": 1}
            st += ("exitPerimeter=0;" if s_[0] == "a" else "") + (f"exitX={fx[ps]};exitY={port[(i, 'exit')]:.2f};exitDx=0;exitDy=0;"
                   f"entryX={fx[pt]};entryY={port[(i, 'entry')]:.2f};")
            if lab:          # nhãn lệch về đầu có ít đường hơn, nơi các đường đã tách xa nhau
                ns, nt = len(slot[(s_, ps)]), len(slot[(t_, pt)])
                lx = 0.45 if ns > nt else (-0.45 if nt > ns else None)
        src = acid[s_[1]] if s_[0] == "a" else ucid[s_[1]]
        tgt = acid[t_[1]] if t_[0] == "a" else ucid[t_[1]]
        p.edge(src, tgt, st, lab, points=pts, label_x=lx)
    ax = {}
    for a in actors:
        ax[a["id"]] = bx - 120 if side[a["id"]] == "left" else bx + width + 2 * pad + extra + 90
    for g in gens:
        c, q = g["child"], g["parent"]
        between = [a for a in ay if a not in (c, q) and side[a] == side[c] and min(ay[c], ay[q]) < ay[a] < max(ay[c], ay[q])]
        if between:              # có tác nhân nằm giữa: đi theo trục dọc phía ngoài, không xuyên qua hình
            out = -1 if side[c] == "left" else 1
            names = {a_["id"]: a_["name"] for a_ in actors}
            half = max(len(names[k]) for k in between + [c, q]) * 5.2 / 2 + 12   # đi ngoài tên tác nhân, không cắt chữ
            xs = ax[c] + 15 + out * max(30, half)
            ex = 0 if out < 0 else 1
            p.edge(acid[c], acid[q], FONT + "html=1;endArrow=block;endFill=0;rounded=0;"
                   + f"exitX={ex};exitY=0.25;exitPerimeter=0;entryX={ex};entryY=0.25;entryPerimeter=0;",
                   points=[(xs, ay[c] + 15), (xs, ay[q] + 15)])
            continue
        if ay[g["child"]] > ay[g["parent"]]:     # đầu dưới tác nhân: chừa chỗ cho dòng tên
            port = "exitX=0.5;exitY=0;entryX=0.5;entryY=1;entryDy=26;entryPerimeter=0;"
        else:
            port = "exitX=0.5;exitY=1;exitDy=26;exitPerimeter=0;entryX=0.5;entryY=0;"
        p.edge(acid[g["child"]], acid[g["parent"]], FONT + "html=1;endArrow=block;endFill=0;rounded=0;" + port)
    return p


def render_spec(spec, title):
    p = Page(title)
    th = 'style="border:1px solid #000;padding:4px 6px;vertical-align:top;text-align:left;"'
    def cell(v):
        return f'<td {th}>{v}</td>'
    def fmt(t):
        """Chữ trong bảng: không ngắt dòng giữa mã (D-36, UC-7.4) hay giữa "bước" và số."""
        t = str(t).replace("₫", "đ")
        # dòng cuối không còn một chữ lẻ: nối hai chữ cuối (kể cả mã trong ngoặc) bằng khoảng trắng không ngắt
        head, _, last = t.rstrip().rpartition(" ")
        if head and len(last) <= 14:
            t = head + "\u00a0" + last
        # số đi liền đơn vị, biểu thức "a = b" không bị ngắt giữa chừng
        t = re.sub(r"(\d[\d.,]*) (điểm|ngày|phút|giờ|lần|ký|món|đơn|dòng|sao|%)", "\\1\u00a0\\2", t)
        t = t.replace(" = ", "\u00a0=\u00a0")
        s = esc(t).replace("\u00a0", "&nbsp;")
        s = re.sub(r"(?<![\w-])((?:SĐUC|HĐQT|UC|HĐ|TT|TTH|D|Q)-[\w.]*\w)", r'<span style="white-space:nowrap">\1</span>', s)
        s = re.sub(r"(\d{1,2}:\d{2}[–-]\d{1,2}:\d{2})", r'<span style="white-space:nowrap">\1</span>', s)
        return re.sub(r"\b(bước|lần|Luồng|UC) (\d)", r"\1&nbsp;\2", s)

    def hang(head, text, left, width):
        """Một mục có thụt treo: dòng xuống dòng thẳng hàng với chữ của mục, không lùi về lề."""
        return (f'<div style="padding-left:{left + width}px;text-indent:-{width}px;">'
                f"{head}{fmt(text)}</div>")
    main = spec.get("main", [])
    items = []
    for i, step in enumerate(main, 1):
        if isinstance(step, dict):
            items.append(hang(f"{i}) ", step["text"], 0, 16))
            items += [hang(f"{chr(96 + j)}. ", s, 16, 14) for j, s in enumerate(step.get("sub", []), 1)]
        else:
            items.append(hang(f"{i}) ", step, 0, 16))
    flows = "<b>Luồng sự kiện chính:</b>" + "".join(items)
    alts = spec.get("alt", [])
    if alts:
        flows += "<b>Luồng sự kiện phụ:</b>"
        flows += "".join(hang(f"Luồng&nbsp;{j}: ", a, 6, 46) for j, a in enumerate(alts, 1))
    rows = [("Tên ca sử dụng", fmt(spec["name"])), ("Tác nhân", fmt(spec["actor"])),
            ("Điều kiện đầu vào", fmt(spec.get("pre", "Không"))), ("Các luồng sự kiện", flows),
            ("Kết quả trả về", fmt(spec.get("result", "")))]
    for k in ("rules",):
        if spec.get(k):
            rows.insert(4, ("Quy tắc nghiệp vụ", "".join(hang("- ", r, 0, 10) for r in spec[k])))
    table = ('<table style="width:100%;border-collapse:collapse;font-size:12px;font-family:Times New Roman;">'
             + "".join(f"<tr><td {th} width=\"22%\">{esc(k)}</td>{cell(v)}</tr>" for k, v in rows) + "</table>")
    # chiều cao: ngắt dòng từng mục theo bề rộng chữ thật (phông Times 12px, cột nội dung ~575px) để bảng vừa khít;
    # không có Pillow thì ước lượng theo số ký tự (dư hơn, không bao giờ cắt chữ)
    def nl(t, indent=0):
        t = re.sub(r"\*\*|<[^>]+>", "", str(t))
        if TIMES is None:
            return -(-(len(t) + indent // 5) // 95)
        n, cur, W = 1, 0.0, 575 - indent
        for w in t.split():
            lw = TIMES.getlength(w)
            if cur and cur + TIMES.getlength(" ") + lw > W:
                n, cur = n + 1, lw
            else:
                cur += (TIMES.getlength(" ") if cur else 0) + lw
        return n
    texts = [nl(st["text"] if isinstance(st, dict) else st, 16) for st in main]
    texts += [nl(x, 30) for st in main if isinstance(st, dict) for x in st.get("sub", [])]
    texts += [nl(a, 52) for a in alts] + [nl(r, 10) for r in spec.get("rules", [])]
    texts += [nl(spec.get(k, "") or "") for k in ("name", "actor", "pre", "result")] + [2]
    per = 14.5 if TIMES else 15.5 * 1.15
    h = max(160, int(sum(texts) * per + len(rows) * 11 + 24))
    p.vertex(table, 40, 40, 760, h, "text;html=1;whiteSpace=wrap;overflow=fill;verticalAlign=top;align=left;")
    return p


# ---------------------------------------------------------------- sơ đồ tuần tự
PART_STYLE = {
    "actor": "shape=umlActor;verticalLabelPosition=bottom;verticalAlign=top;html=1;outlineConnect=0;",
    "boundary": "shape=umlBoundary;whiteSpace=wrap;html=1;verticalLabelPosition=bottom;verticalAlign=top;",
    "control": "ellipse;shape=umlControl;whiteSpace=wrap;html=1;verticalLabelPosition=bottom;verticalAlign=top;",
    "entity": "ellipse;shape=umlEntity;whiteSpace=wrap;html=1;verticalLabelPosition=bottom;verticalAlign=top;",
}


def render_sequence(spec, title):
    p = Page(title)
    parts = spec["participants"]
    pid = {q["id"]: q for q in parts}
    # in số thứ tự trước nhãn thông điệp (QUY-TAC: đánh số liên tục từ 1)
    msgs = [{**m, "text": f"{i}. {m['text']}"} for i, m in enumerate(spec["messages"], 1)]
    for m in msgs:
        for k in ("from", "to"):
            if m[k] not in pid:
                raise ValueError(f"{title}: tin nhắn tham chiếu đối tượng không có: {m[k]}")
    # khoảng cách cột theo độ dài nhãn tin nhắn giữa hai cột kề nhau
    order = [q["id"] for q in parts]
    idx = {k: i for i, k in enumerate(order)}
    gap = [130] * (len(order))
    for m in msgs:
        a, b = idx[m["from"]], idx[m["to"]]
        if a == b:
            continue
        lo, hi = min(a, b), max(a, b)
        need = min(len(m["text"]), 60) * 5.4 + 40      # nhãn tối đa 60 ký tự một dòng, chừa hai đầu mũi tên
        per = need / (hi - lo)
        for k in range(lo, hi):
            gap[k] = max(gap[k], min(per, 300))
    for m in msgs:           # chữ của thông điệp tự gọi nằm bên phải cột: cột kế bên phải lùi ra
        if m["from"] == m["to"] and idx[m["from"]] < len(order) - 1:
            gap[idx[m["from"]]] = max(gap[idx[m["from"]]], 250)
    xs, x = {}, 80
    for i, k in enumerate(order):
        xs[k] = x
        x += gap[i]
    top = 40
    head_h = 50
    y0 = top + head_h + 56
    y = y0
    rows = []
    frames = spec.get("frames", [])
    starts = {}
    for fr in frames:
        starts[fr["from"]] = starts.get(fr["from"], 0) + 1
    elses = {fr["else"] for fr in frames if "else" in fr}
    ends = {}
    for fr in frames:
        ends[fr["to"]] = ends.get(fr["to"], 0) + 1
    ys_top, ys_bot = {}, {}
    for i, m in enumerate(msgs):
        y += 42 * starts.get(i, 0) + (30 if i in elses else 0)
        self_msg = m["from"] == m["to"]
        lines = wrap_lines(m["text"], 34 if self_msg else 60)
        rows.append((m, y, lines))
        ys_top[i] = y
        y += (44 + 12 * len(lines)) if self_msg else max(36, 14 * len(lines) + 20)
        ys_bot[i] = y
        y += 26 * ends.get(i, 0)
    bottom = y + 30
    p.vertex(f"<b>{esc(title)}</b>", 20, 10, x - 20, 24, FONT + "text;html=1;align=left;verticalAlign=middle;fontSize=12;")
    for q in parts:
        cx = xs[q["id"]]
        w = 30 if q["type"] == "actor" else 44
        h = 50 if q["type"] == "actor" else 40
        p.vertex(f"<b>{esc(q['name'])}</b>", cx - w / 2, top + (head_h - h), w, h, FONT + PART_STYLE[q["type"]] + "fontSize=9;")
        p.free_edge(cx, top + head_h + 22, cx, bottom, "html=1;endArrow=none;dashed=1;strokeColor=#555555;")
    ACT = "html=1;whiteSpace=wrap;fillColor=#ffffff;strokeColor=#000000;"
    MSG = FONT + "html=1;verticalAlign=bottom;endArrow=block;endFill=1;fontSize=9;rounded=0;align=center;labelBackgroundColor=#ffffff;"
    RET = FONT + "html=1;verticalAlign=bottom;endArrow=open;endFill=0;dashed=1;fontSize=9;rounded=0;align=center;labelBackgroundColor=#ffffff;"
    for m, yy, lines in rows:
        a, b = xs[m["from"]], xs[m["to"]]
        label = "<br>".join(esc(l) for l in lines)
        if m["from"] == m["to"]:
            hgt = 22 + 12 * len(lines)
            p.vertex("", a - 5, yy - 4, 10, hgt + 8, ACT)
            p.free_edge(a + 5, yy, a + 5, yy + hgt, FONT + "html=1;endArrow=block;endFill=1;fontSize=9;rounded=0;",
                        "", points=[(a + 35, yy), (a + 35, yy + hgt)])
            p.vertex(label, a + 40, yy, 200, hgt, FONT + "text;html=1;align=left;verticalAlign=middle;fontSize=9;whiteSpace=wrap;")
        else:
            p.vertex("", b - 5, yy - 4, 10, 26, ACT)
            dx = -5 if b > a else 5
            p.free_edge(a, yy, b + dx, yy, RET if m.get("return") else MSG, label)
    if spec.get("note"):
        p.vertex(esc(spec["note"]), 20, bottom + 10, max(400, x - 40), 30, FONT + "text;html=1;align=left;verticalAlign=top;fontSize=9;whiteSpace=wrap;fontStyle=2;")
    # khung tương tác alt / opt / break / loop
    depth = {}
    for fr in frames:
        d = sum(1 for g in frames if g is not fr and g["from"] <= fr["from"] and g["to"] >= fr["to"]
                and (g["from"], -g["to"]) < (fr["from"], -fr["to"]))
        involved = set()
        for i in range(fr["from"], fr["to"] + 1):
            involved |= {msgs[i]["from"], msgs[i]["to"]}
        xl = min(xs[k] for k in involved) - 40 + 8 * d
        xr = max(xs[k] for k in involved) + 40 - 8 * d
        for i in range(fr["from"], fr["to"] + 1):
            if msgs[i]["from"] == msgs[i]["to"]:
                xr = max(xr, xs[msgs[i]["from"]] + 245 - 8 * d)
        # khung lồng nhau bắt đầu / kết thúc ở cùng thông điệp: khung ngoài nhô lên / xuống thêm một bậc
        d_top = sum(1 for g in frames if g is not fr and g["from"] == fr["from"] and g["to"] >= fr["to"]
                    and (g["from"], -g["to"]) < (fr["from"], -fr["to"]))
        d_bot = sum(1 for g in frames if g is not fr and g["to"] == fr["to"] and g["from"] <= fr["from"]
                    and (g["from"], -g["to"]) < (fr["from"], -fr["to"]))
        yt = ys_top[fr["from"]] - 34 - 42 * (starts.get(fr["from"], 1) - 1 - d_top)
        yb = ys_bot[fr["to"]] + 4 + 10 * (ends.get(fr["to"], 1) - 1 - d_bot)
        p.vertex("", xl, yt, xr - xl, yb - yt, "rounded=0;whiteSpace=wrap;html=1;fillColor=none;strokeColor=#333333;")
        p.vertex(f"<b>{fr['type']}</b>", xl, yt, 44, 18, FONT + "shape=mxgraph.sysml.package2;html=1;fontSize=9;align=left;spacingLeft=4;fillColor=#ffffff;strokeColor=#333333;labelX=40;")
        p.vertex(f"[{esc(fr['cond'])}]", xl + 48, yt + 1, 5.2 * len(fr['cond']) + 14, 16, FONT + "text;html=1;fontSize=9;align=left;verticalAlign=middle;labelBackgroundColor=#ffffff;spacingLeft=2;")
        if "else" in fr:
            ye = ys_top[fr["else"]] - 32
            p.free_edge(xl, ye, xr, ye, "html=1;endArrow=none;dashed=1;strokeColor=#333333;")
            p.vertex(f"[{esc(fr.get('else_cond', 'else'))}]", xl + 6, ye + 2, 5.2 * len(fr.get('else_cond', 'else')) + 14, 16, FONT + "text;html=1;fontSize=9;align=left;verticalAlign=middle;labelBackgroundColor=#ffffff;spacingLeft=2;")
    return p


# ---------------------------------------------------------------- chỉnh cổng mũi tên sơ đồ hoạt động

PORT = {"L": (0, 0.5), "R": (1, 0.5), "B": (0.5, 1), "T": (0.5, 0)}
STRIP = re.compile(r"(exitX|exitY|entryX|entryY|exitDx|exitDy|entryDx|entryDy|exitPerimeter|entryPerimeter)=[^;]*;|labelBackgroundColor=none;")


def kind(style):
    if "startState" in style:
        return "start"
    if "endState" in style:
        return "end"
    if "rhombus" in style:
        return "dec"
    return "act"


def fix_page(root, name):
    V, E = {}, []
    for c in root.iter("mxCell"):
        g = c.find("mxGeometry")
        if c.get("vertex") == "1" and g is not None and "fillColor=none" not in (c.get("style") or ""):
            x, y, w, h = (float(g.get(k, 0)) for k in ("x", "y", "width", "height"))
            V[c.get("id")] = dict(x=x, y=y, w=w, h=h, cx=x + w / 2, cy=y + h / 2, k=kind(c.get("style", "")))
        elif c.get("edge") == "1" and c.get("source") in V and c.get("target") in V:
            E.append(c)
    if not any(v["k"] == "start" for v in V.values()):
        return 0
    used = {k: set() for k in V}          # cổng đã dùng của từng hình

    M = 10                                # đường cách mép hình ít nhất ngần này

    def hits(seg, others):
        (x1, y1), (x2, y2) = seg
        for v in others:
            if max(x1, x2) > v["x"] - M and min(x1, x2) < v["x"] + v["w"] + M and \
               max(y1, y2) > v["y"] - M and min(y1, y2) < v["y"] + v["h"] + M:
                return True
        return False

    drawn = []                            # các đoạn thẳng đã đặt, để đếm chỗ cắt
    CROSS = 600

    def crossings(segs):
        n = 0
        for (a, b) in segs:
            for (c, d) in drawn:
                h1, h2 = a[1] == b[1], c[1] == d[1]
                if h1 == h2:
                    continue
                (hx1, hx2, hy), (vy1, vy2, vx) = ((a[0], b[0], a[1]), (c[1], d[1], c[0])) if h1 else ((c[0], d[0], c[1]), (a[1], b[1], a[0]))
                if min(hx1, hx2) + 1 < vx < max(hx1, hx2) - 1 and min(vy1, vy2) + 1 < hy < max(vy1, vy2) - 1:
                    n += 1
        return n + overlap(segs) * OVL / CROSS

    OVL = 20                               # điểm phạt mỗi px chạy chồng lên đường đã vẽ (khó nhìn hướng đi)

    def overlap(segs):
        tot = 0
        for (a, b) in segs:
            for (c, d) in drawn:
                if a[1] == b[1] == c[1] == d[1] or (abs(a[1] - b[1]) < .5 and abs(c[1] - d[1]) < .5 and abs(a[1] - c[1]) < 6):
                    ov = min(max(a[0], b[0]), max(c[0], d[0])) - max(min(a[0], b[0]), min(c[0], d[0]))
                    tot += ov + OVL_PAIR if ov > 0 else 0
                elif abs(a[0] - b[0]) < .5 and abs(c[0] - d[0]) < .5 and abs(a[0] - c[0]) < 6:
                    ov = min(max(a[1], b[1]), max(c[1], d[1])) - max(min(a[1], b[1]), min(c[1], d[1]))
                    tot += ov + OVL_PAIR if ov > 0 else 0
        return tot

    OVL_PAIR = CROSS / OVL                 # chạy chồng dù ngắn cũng khó đọc như một chỗ cắt (D-96)

    entered, ent_off = {}, {}            # số đường quay lui đã vào mỗi cạnh; độ lệch điểm vào của từng đường

    def ent_dy(tid, en):
        k = entered.get((tid, en), 0)
        if not k or V[tid]["k"] == "dec" or en == "T":
            return 0
        return (-0.25, 0.25, -0.4, 0.4)[min(k, 4) - 1] * V[tid]["h"]

    def ent_pen(tid, en):                 # cạnh đã có đường vào: ưu tiên cạnh khác
        return 300 * entered.get((tid, en), 0)

    def swap_fwd(tid, en):
        """Cạnh en của hình thoi đích đang có nhánh đi xuống, đỉnh dưới còn trống: chuyển nhánh đó xuống đỉnh dưới (D-95)."""
        if V[tid]["k"] != "dec" or en not in used[tid] or "B" in used[tid]:
            return None
        for f, (fx, fen, fpts) in plan.items():
            if f.get("source") == tid and fx == en and fen == "T" and f not in backs:
                r = fwd_route(f, V[tid], V[f.get("target")], "B")
                old, new = polyline(f, fx, fen, fpts), polyline(f, "B", "T", r)
                return f, r, list(zip(old, old[1:])), list(zip(new, new[1:]))
        return None

    def cross_sw(segs, sw):
        if not sw:
            return crossings(segs)
        keep = drawn[:]
        drawn[:] = [x for x in drawn if x not in sw[2]] + sw[3]
        n = crossings(segs)
        drawn[:] = keep
        return n

    def back(e, s, t, strict=True):
        """Thử mọi đường vòng X (ra cạnh bên nguồn → dọc → vào cạnh bên đích), lấy đường ngắn nhất không cắt hình."""
        others = [v for v in V.values() if v is not s and v is not t]
        need = len(e.get("value") or "") * 5.2 + 22 if s["k"] == "dec" and e.get("value") else 0

        def cramped(X, p0):               # nhãn nhánh dài hơn đoạn ngang: đường dọc sẽ cắt qua nhãn
            return 0                      # nhãn nhánh quay lui đặt dưới đoạn ngang, đường dọc đi lên không cắt
        cands = set()
        for v in [s, t] + others:          # hai làn mỗi bên ô: đường vòng thứ hai đi làn ngoài, không chồng làn trong
            cands |= {v["x"] - 20, v["x"] - 36, v["x"] + v["w"] + 20, v["x"] + v["w"] + 36}
        best = None
        for X in cands:
            if s["x"] <= X <= s["x"] + s["w"] or t["x"] <= X <= t["x"] + t["w"]:
                continue
            ex = "L" if X < s["x"] else "R"
            en = "L" if X < t["x"] else "R"
            if ex in used[e.get("source")]:
                continue
            sw = None
            if strict and en in used[e.get("target")]:
                sw = swap_fwd(e.get("target"), en)
                if not sw:
                    continue
            tc = t["cy"] + ent_dy(e.get("target"), en)
            p0 = (s["x"] if ex == "L" else s["x"] + s["w"], s["cy"])
            p3 = (t["x"] if en == "L" else t["x"] + t["w"], tc)
            segs = [(p0, (X, s["cy"])), ((X, s["cy"]), (X, tc)), ((X, tc), p3)]
            if any(hits(sg, others) for sg in segs):
                continue
            ln = abs(X - p0[0]) + abs(s["cy"] - tc) + abs(X - p3[0]) + CROSS * cross_sw(segs, sw) + cramped(X, p0) + ent_pen(e.get("target"), en) + (150 if sw else 0)
            if best is None or ln < best[0]:
                best = (ln, ex, en, [(X, s["cy"]), (X, tc)], sw)
        if True:   # thêm đường hai cột rồi lấy đường tốt nhất
            # thử đường hai cột: ra cạnh bên → dọc tới khe giữa hai hàng → ngang → dọc → vào cạnh bên đích
            ys = {v["y"] - 18 for v in V.values()} | {v["y"] + v["h"] + 18 for v in V.values()}
            xs = sorted(cands)
            for X1 in xs:
                if s["x"] <= X1 <= s["x"] + s["w"]:
                    continue
                ex = "L" if X1 < s["x"] else "R"
                if ex in used[e.get("source")]:
                    continue
                p0 = (s["x"] if ex == "L" else s["x"] + s["w"], s["cy"])
                for X2 in xs:
                    if t["x"] <= X2 <= t["x"] + t["w"]:
                        continue
                    en = "L" if X2 < t["x"] else "R"
                    sw = None
                    if strict and en in used[e.get("target")]:
                        sw = swap_fwd(e.get("target"), en)
                        if not sw:
                            continue
                    tc = t["cy"] + ent_dy(e.get("target"), en)
                    p3 = (t["x"] if en == "L" else t["x"] + t["w"], tc)
                    for Y in ys:
                        if not tc < Y < s["cy"]:
                            continue
                        pts = [(X1, s["cy"]), (X1, Y), (X2, Y), (X2, tc)]
                        path = [p0] + pts + [p3]
                        segs = list(zip(path, path[1:]))
                        if any(hits(sg, others) for sg in segs):
                            continue
                        ln = sum(abs(a[0] - b[0]) + abs(a[1] - b[1]) for a, b in segs) + 40 + CROSS * cross_sw(segs, sw) + cramped(X1, p0) + ent_pen(e.get("target"), en) + (150 if sw else 0)
                        if best is None or ln < best[0]:
                            best = (ln, ex, en, pts, sw)
            # vào đỉnh trên hình đích (D-95): dùng khi hai cạnh bên đã bận hoặc đường bên phải cắt nhiều
            Y = t["y"] - 18
            if Y < s["cy"]:
                for X1 in xs:
                    if s["x"] <= X1 <= s["x"] + s["w"] or t["x"] - M < X1 < t["x"] + t["w"] + M:
                        continue
                    ex = "L" if X1 < s["x"] else "R"
                    if ex in used[e.get("source")]:
                        continue
                    p0 = (s["x"] if ex == "L" else s["x"] + s["w"], s["cy"])
                    pts = [(X1, s["cy"]), (X1, Y), (t["cx"], Y)]
                    path = [p0] + pts + [(t["cx"], t["y"])]
                    segs = list(zip(path, path[1:]))
                    if any(hits(sg, others) for sg in segs):
                        continue
                    ln = sum(abs(a[0] - b[0]) + abs(a[1] - b[1]) for a, b in segs) + 80 + CROSS * crossings(segs)
                    if best is None or ln < best[0]:
                        best = (ln, ex, "T", pts, None)
            if best is not None:
                return best[1], best[2], best[3], best[4]
            if strict:                    # hết đường: cho phép vào cạnh mà nhánh khác đang đi ra
                return back(e, s, t, False)
            print(f"  ! {name}: không tìm được đường vòng không cắt hình")
            X = max(v["x"] + v["w"] for v in V.values()) + 30
            return "R", "R", [(X, s["cy"]), (X, t["cy"])], None

    plan = {}
    # nhánh hình thoi: chia cổng trước
    for did, d in V.items():
        if d["k"] != "dec":
            continue
        outs = [e for e in E if e.get("source") == did]
        fwd = sorted([e for e in outs if V[e.get("target")]["cy"] > d["cy"]], key=lambda e: (round((V[e.get("target")]["cx"] - d["cx"]) / 40), V[e.get("target")]["cy"]))
        if len(fwd) > 3:
            print(f"  ! {name}: hình thoi có {len(fwd)} nhánh, cần tách")
        dx = [V[e.get("target")]["cx"] - d["cx"] for e in fwd]
        if len(fwd) == 1:
            ports = ["B"]
        elif len(fwd) == 2:
            if abs(dx[0]) < 20:
                ports = ["B", "R"]
            elif abs(dx[1]) < 20:
                ports = ["L", "B"]
            elif dx[1] < 0:
                ports = ["L", "B"]
            elif dx[0] > 0:
                ports = ["B", "R"]
            else:
                ports = ["L", "R"]
        else:
            ports = ["L", "B", "R"][:len(fwd)] + ["B"] * (len(fwd) - 3)
        for e, pt in zip(fwd, ports):
            plan[e] = (pt, "T", None)
            used[did].add(pt)
    backs = []
    for e in E:
        s, t = V[e.get("source")], V[e.get("target")]
        if t["cy"] < s["cy"] - 1:
            backs.append(e)
        elif e not in plan:
            plan[e] = ("B", "T", None)
    def fwd_route(e, s, t, ex):
        """Mũi tên đi xuống tới hình không thẳng hàng: chọn chỗ rẽ ngang không cắt hình nào."""
        others = [v for v in V.values() if v is not s and v is not t]
        if ex == "B":
            if abs(s["cx"] - t["cx"]) < 2:
                p0 = (s["cx"], s["y"] + s["h"])
                if not hits((p0, (t["cx"], t["y"])), others):
                    return None
                # thẳng xuống bị hình chắn: vòng sang bên
                for X in sorted({v["x"] - 20 for v in others} | {v["x"] + v["w"] + 20 for v in others},
                                key=lambda X: abs(X - s["cx"])):
                    Y1, Y2 = p0[1] + 18, t["y"] - 18
                    segs = [(p0, (s["cx"], Y1)), ((s["cx"], Y1), (X, Y1)), ((X, Y1), (X, Y2)),
                            ((X, Y2), (t["cx"], Y2)), ((t["cx"], Y2), (t["cx"], t["y"]))]
                    if Y2 > Y1 and not any(hits(sg, others) for sg in segs[1:4]):
                        return [(s["cx"], Y1), (X, Y1), (X, Y2), (t["cx"], Y2)]
                return None
            p0 = (s["cx"], s["y"] + s["h"])
            ys = [t["y"] - 18, p0[1] + 18]
            if t["k"] == "dec":       # vào hình thoi: rẽ ngang sát nguồn, đỡ cắt nhánh khác
                ys.reverse()
            ys = ys + [v["y"] - 18 for v in others if p0[1] < v["y"] < t["y"]]                 + [v["y"] + v["h"] + 18 for v in others if p0[1] < v["y"] + v["h"] < t["y"]]
            for Y in ys:
                if not p0[1] + 10 <= Y <= t["y"] - 10:
                    continue
                segs = [(p0, (s["cx"], Y)), ((s["cx"], Y), (t["cx"], Y)), ((t["cx"], Y), (t["cx"], t["y"]))]
                if not any(hits(sg, others) for sg in segs):
                    return [(s["cx"], Y), (t["cx"], Y)]
            return None
        p0 = (s["x"] if ex == "L" else s["x"] + s["w"], s["cy"])
        inward = s["x"] + 2 < t["cx"] < s["x"] + s["w"] - 2      # đích nằm dưới thân hình thoi: rẽ thẳng sẽ cắt hình thoi (D-99)
        segs = [(p0, (t["cx"], s["cy"])), ((t["cx"], s["cy"]), (t["cx"], t["y"]))]
        if not inward and not any(hits(sg, others) for sg in segs):
            return [(t["cx"], s["cy"])]
        xs = sorted({v["x"] - 20 for v in others} | {v["x"] + v["w"] + 20 for v in others},
                    key=lambda X: abs(X - p0[0]))
        if inward:                        # nhánh ngắn ra ngoài rồi vòng xuống dưới hình thoi
            X = p0[0] - 20 if ex == "L" else p0[0] + 20
            Y = s["y"] + s["h"] + 18
            segs = [(p0, (X, s["cy"])), ((X, s["cy"]), (X, Y)), ((X, Y), (t["cx"], Y)), ((t["cx"], Y), (t["cx"], t["y"]))]
            if Y < t["y"] - 10 and not any(hits(sg, others) for sg in segs):
                return [(X, s["cy"]), (X, Y), (t["cx"], Y)]
        for X in xs:
            if (ex == "L") != (X < p0[0]):
                continue
            for Y in [t["y"] - 18] + [v["y"] - 18 for v in others if s["cy"] < v["y"] < t["y"]]:
                if Y <= s["cy"] + 10:
                    continue
                segs = [(p0, (X, s["cy"])), ((X, s["cy"]), (X, Y)), ((X, Y), (t["cx"], Y)), ((t["cx"], Y), (t["cx"], t["y"]))]
                if not any(hits(sg, others) for sg in segs):
                    return [(X, s["cy"]), (X, Y), (t["cx"], Y)]
        return None

    for e, (ex, en, pts) in list(plan.items()):
        if pts is None and en == "T":
            plan[e] = (ex, en, fwd_route(e, V[e.get("source")], V[e.get("target")], ex))

    def port(v, side):
        return {"L": (v["x"], v["cy"]), "R": (v["x"] + v["w"], v["cy"]),
                "B": (v["cx"], v["y"] + v["h"]), "T": (v["cx"], v["y"])}[side]

    def polyline(e, ex, en, pts):
        s, t = V[e.get("source")], V[e.get("target")]
        p0, p3 = port(s, ex), port(t, en)
        if en in "LR" and ent_off.get(e):
            p3 = (p3[0], p3[1] + ent_off[e])
        if not pts:
            if ex == "B" and en == "T":
                my = (p0[1] + p3[1]) / 2
                pts = [(p0[0], my), (p3[0], my)]
            elif en == "T":
                pts = [(p3[0], p0[1])]
            else:
                pts = []
        return [p0, *pts, p3]

    segs_of = {e: list(zip(polyline(e, *plan[e])[:-1], polyline(e, *plan[e])[1:])) for e in plan}

    def side_routes(e, s, t, ex):
        """Các đường đi xuống từ cạnh bên của hình thoi tới đỉnh hình đích, không cắt hình nào."""
        others = [v for v in V.values() if v is not s and v is not t]
        p0 = port(s, ex)
        xs = {v["x"] - 20 for v in others} | {v["x"] + v["w"] + 20 for v in others} | {t["cx"]}
        ys = [t["y"] - 18] + [v["y"] - 18 for v in others if s["cy"] < v["y"] < t["y"]]
        if s["x"] + 2 < t["cx"] < s["x"] + s["w"] - 2:
            xs.discard(t["cx"])
            ys = [s["y"] + s["h"] + 18] + ys
        for X in xs:
            if (ex == "L") != (X < p0[0]):
                continue
            for Y in ys:
                if Y <= s["cy"] + 10:
                    continue
                pts = [(t["cx"], s["cy"])] if X == t["cx"] else [(X, s["cy"]), (X, Y), (t["cx"], Y)]
                path = [p0, *pts, (t["cx"], t["y"])]
                sg = list(zip(path, path[1:]))
                if not any(hits(x, others) for x in sg):
                    yield pts, sg

    # lượt hai: nhánh bên của hình thoi đang cắt đường khác thì thử đường khác ít chỗ cắt hơn
    for e, (ex, en, pts) in list(plan.items()):
        if ex not in "LR" or en != "T":
            continue
        drawn[:] = [x for k, v in segs_of.items() if k.get("target") != e.get("target") for x in v]   # cùng đích: nhập luồng (D-97)
        now = crossings(segs_of[e])
        if not now:
            continue
        s, t = V[e.get("source")], V[e.get("target")]
        best = None
        for cand, sg in side_routes(e, s, t, ex):
            score = CROSS * crossings(sg) + sum(abs(a[0] - b[0]) + abs(a[1] - b[1]) for a, b in sg)
            if best is None or score < best[0]:
                best = (score, cand, sg)
        if best and crossings(best[2]) < now:
            plan[e] = (ex, en, best[1])
            segs_of[e] = best[2]
    drawn[:] = []

    fwd_drawn = []
    for e, (ex, en, pts) in plan.items():
        pl = polyline(e, ex, en, pts)
        fwd_drawn.extend(zip(pl, pl[1:]))
    snap = ({k: set(v) for k, v in used.items()}, dict(entered), dict(ent_off), dict(plan))

    def restore(st):
        used.clear(); used.update({k: set(v) for k, v in st[0].items()})
        entered.clear(); entered.update(st[1])
        ent_off.clear(); ent_off.update(st[2])
        plan.clear(); plan.update(st[3])

    def place_back(e):
        s, t = V[e.get("source")], V[e.get("target")]
        *r, sw = back(e, s, t)
        plan[e] = tuple(r)
        if sw:                            # nhánh đi xuống nhường cạnh bên, chuyển xuống đỉnh dưới
            f = sw[0]
            used[e.get("target")].discard(plan[f][0]); used[e.get("target")].add("B")
            plan[f] = ("B", "T", sw[1])
            drawn[:] = [x for x in drawn if x not in sw[2]] + sw[3]
        used[e.get("source")].add(plan[e][0])
        tid, en_ = e.get("target"), plan[e][1]
        ent_off[e] = ent_dy(tid, en_)
        if ent_off[e] and plan[e][2]:
            plan[e] = (plan[e][0], en_, plan[e][2][:-1] + [(plan[e][2][-1][0], t["cy"] + ent_off[e])])
        entered[(tid, en_)] = entered.get((tid, en_), 0) + 1
        pl = polyline(e, *plan[e])
        drawn.extend(zip(pl, pl[1:]))

    def total_cost():
        """Tổng chỗ cắt / chạy chồng giữa các mũi tên (mỗi cặp tính hai lần) và độ dài."""
        segs = {e: list(zip(polyline(e, *plan[e])[:-1], polyline(e, *plan[e])[1:])) for e in plan}
        c = 0.0
        for e, sg in segs.items():
            drawn[:] = [x for k, v in segs.items() if k.get("target") != e.get("target") for x in v]   # cùng đích: nhập luồng, không tính chồng
            c += CROSS * crossings(sg) + sum(abs(a[0] - b[0]) + abs(a[1] - b[1]) for a, b in sg) / 10
        drawn[:] = []
        return c

    # mũi tên quay lui đặt sau cùng, tránh cắt các đường đã có; thử vài thứ tự đặt, lấy thứ tự ít cắt nhất (D-95)
    base = sorted(backs, key=lambda e: V[e.get("source")]["cy"] - V[e.get("target")]["cy"])
    orders = [base, base[::-1]]
    for i in range(len(base)):
        orders.append([base[i]] + base[:i] + base[i + 1:])
        orders.append(base[:i] + base[i + 1:] + [base[i]])
    best_state, seen = None, set()
    for order in orders:
        key = tuple(id(e) for e in order)
        if key in seen:
            continue
        seen.add(key)
        restore(snap)
        drawn[:] = list(fwd_drawn)
        for e in order:
            place_back(e)
        cost = total_cost()
        if best_state is None or cost < best_state[0] - 1e-6:
            best_state = (cost, ({k: set(v) for k, v in used.items()}, dict(entered), dict(ent_off), dict(plan)))
    restore(best_state[1])

    # lượt gỡ: mũi tên đi xuống còn cắt đường khác thì thử đường vòng khác (D-95)
    def down_routes(e, s, t, ex):
        others = [v for v in V.values() if v is not s and v is not t]
        p0 = port(s, ex)
        if ex != "B":
            yield from ((pts, sg) for pts, sg in side_routes(e, s, t, ex))
            return
        ys = sorted({p0[1] + 18, t["y"] - 18} | {v["y"] - 18 for v in others if p0[1] < v["y"] < t["y"]}
                    | {v["y"] + v["h"] + 18 for v in others if p0[1] < v["y"] + v["h"] < t["y"]})
        ys = [Y for Y in ys if p0[1] + 10 <= Y <= t["y"] - 10]
        xs = sorted({v["x"] - 20 for v in others} | {v["x"] + v["w"] + 20 for v in others})
        for Y in ys:
            pts = [(s["cx"], Y), (t["cx"], Y)]
            path = [p0, *pts, (t["cx"], t["y"])]
            sg = list(zip(path, path[1:]))
            if not any(hits(x, others) for x in sg):
                yield pts, sg
        for X in xs:
            for i, Y1 in enumerate(ys):
                for Y2 in ys[i + 1:]:
                    pts = [(s["cx"], Y1), (X, Y1), (X, Y2), (t["cx"], Y2)]
                    path = [p0, *pts, (t["cx"], t["y"])]
                    sg = list(zip(path, path[1:]))
                    if not any(hits(x, others) for x in sg):
                        yield pts, sg

    for _ in range(2):
        segs_all = {e: list(zip(polyline(e, *plan[e])[:-1], polyline(e, *plan[e])[1:])) for e in plan}
        changed = False
        for e in list(plan):
            ex, en, pts = plan[e]
            drawn[:] = [x for k, v in segs_all.items() if k.get("target") != e.get("target") for x in v]
            now = crossings(segs_all[e])
            if now < 1e-9:
                continue
            s, t = V[e.get("source")], V[e.get("target")]
            if e in backs:
                st = ({k: set(v) for k, v in used.items()}, dict(entered), dict(ent_off), dict(plan))
                before = total_cost()
                used[e.get("source")].discard(ex)
                entered[(e.get("target"), en)] = max(0, entered.get((e.get("target"), en), 0) - 1)
                ent_off[e] = 0
                drawn[:] = [x for k, v in segs_all.items() if k is not e for x in v]
                place_back(e)
                if total_cost() < before - 1e-6:
                    segs_all = {k: list(zip(polyline(k, *plan[k])[:-1], polyline(k, *plan[k])[1:])) for k in plan}
                    changed = True
                else:
                    restore(st)
                continue
            if en != "T":
                continue
            best = None
            src = e.get("source")
            # nhánh hình thoi: thử cả cổng ra khác đang trống (D-95)
            tries = [ex] + ([p for p in "LBR" if p != ex and p not in used[src]] if s["k"] == "dec" else [])
            for px in tries:
                if px == "L" and t["cx"] > s["x"] + s["w"] or px == "R" and t["cx"] < s["x"]:
                    continue
                for cand_pts, sg in down_routes(e, s, t, px):
                    sc = CROSS * crossings(sg) + sum(abs(a[0] - b[0]) + abs(a[1] - b[1]) for a, b in sg) + (0 if px == ex else 30)
                    if best is None or sc < best[0]:
                        best = (sc, cand_pts, sg, px)
            if best and crossings(best[2]) < now - 1e-9:
                if best[3] != ex:
                    used[src].discard(ex); used[src].add(best[3])
                plan[e] = (best[3], en, best[1]); segs_all[e] = best[2]; changed = True
        if not changed:
            break
    drawn[:] = []
    for e in plan:
        pl = polyline(e, *plan[e])
        drawn.extend(zip(pl, pl[1:]))

    labels_put = []
    segs_of = {}
    for e, (ex, en, pts) in plan.items():
        pl = polyline(e, ex, en, pts)
        segs_of[e] = list(zip(pl, pl[1:]))
    for e, (ex, en, pts) in plan.items():
        st = STRIP.sub("", e.get("style", ""))
        st += "exitX=%g;exitY=%g;entryX=%g;entryY=%g;" % (*PORT[ex], PORT[en][0], PORT[en][1] + (ent_off.get(e, 0) / V[e.get("target")]["h"] if en in "LR" else 0))
        e.set("style", st)
        g = e.find("mxGeometry")
        for a in g.findall("Array"):
            g.remove(a)
        g.attrib.pop("x", None)
        g.attrib.pop("y", None)
        for o in g.findall("mxPoint[@as='offset']"):
            g.remove(o)
        if pts:
            arr = ET.SubElement(g, "Array", {"as": "points"})
            for px, py in pts:
                ET.SubElement(arr, "mxPoint", {"x": "%.0f" % px, "y": "%.0f" % py})
        if V[e.get("source")]["k"] == "dec" and e.get("value") and ex == "B":
            # nhãn nhánh đi thẳng xuống: ngay dưới hình thoi (trên đường, nền trắng), vướng thì dời sang cạnh đường
            sv = V[e.get("source")]
            half = len(e.get("value")) * 2.6 + 6
            own = set(segs_of[e])
            tipx, tipy = sv["cx"], sv["y"] + sv["h"]
            cands = [(0, 24), (half + 2, 22), (-half - 2, 22), (0, 40)]
            pick = min(cands, key=lambda d: (label_cost(tipx + d[0], tipy + d[1], 2 * half - 10, 13, V, drawn, labels_put, own), cands.index(d)))
            labels_put.append((tipx + pick[0], tipy + pick[1], 2 * half - 10, 13))
            g.set("x", "-1")
            ET.SubElement(g, "mxPoint", {"x": "%.0f" % pick[0], "y": "%.0f" % pick[1], "as": "offset"})
            if pick[0]:
                e.set("style", e.get("style") + "labelBackgroundColor=none;")
        if V[e.get("source")]["k"] == "dec" and e.get("value") and ex in "LR":
            # nhãn cạnh đỉnh hình thoi: thử vài chỗ, lấy chỗ đầu tiên không chạm ô, đường hay nhãn khác
            half = len(e.get("value")) * 2.6 + 6
            sv, tv = V[e.get("source")], V[e.get("target")]
            sgn = 1 if ex == "R" else -1
            tipx, tipy = (sv["x"] + sv["w"]) if ex == "R" else sv["x"], sv["cy"]
            bend = pts[0][0] if pts else tv["cx"]
            run = abs(bend - tipx)
            back = tv["cy"] < sv["cy"]
            cands = [(sgn * half, 9), (sgn * half, -9)] if back else                     [(sgn * half, -9), (sgn * (run + half + 4), 22), (sgn * (run - half - 4), 22), (sgn * half, 9),
                     (sgn * (run + half + 4), 40), (sgn * (run - half - 4), 40), (sgn * (run + half + 4), 58)]
            own = set(segs_of[e])
            lh = 13
            pick = min(cands, key=lambda d: (label_cost(tipx + d[0], tipy + d[1], 2 * half - 10, 13, V, drawn, labels_put, own), cands.index(d)))
            val = e.get("value")
            if label_cost(tipx + pick[0], tipy + pick[1], 2 * half - 10, 13, V, drawn, labels_put, own) and len(val) > 24:
                # nhãn dài vướng mọi chỗ: thử ngắt hai dòng cho gọn (D-95)
                sp = [i for i, ch in enumerate(val) if ch == " "]
                cut = min(sp, key=lambda i: abs(i - len(val) / 2))
                l1, l2 = val[:cut].rstrip(), val[cut + 1:].lstrip()
                h2 = max(len(l1), len(l2)) * 2.6 + 6
                c2 = [(sgn * h2, d[1] if d[1] < 0 else d[1] + 7) if abs(d[0]) == half else (sgn * (run + h2 + 4), d[1] + 7) if abs(d[0]) > run else (sgn * (run - h2 - 4), d[1] + 7) for d in cands]
                k2 = min(c2, key=lambda d: (label_cost(tipx + d[0], tipy + d[1], 2 * h2 - 10, 26, V, drawn, labels_put, own), c2.index(d)))
                if label_cost(tipx + k2[0], tipy + k2[1], 2 * h2 - 10, 26, V, drawn, labels_put, own) < label_cost(tipx + pick[0], tipy + pick[1], 2 * half - 10, 13, V, drawn, labels_put, own):
                    e.set("value", l1 + "<br>" + l2)
                    pick, half, lh = (k2[0], k2[1] if k2[1] > 0 else k2[1] - 7), h2, 26
            labels_put.append((tipx + pick[0], tipy + pick[1], 2 * half - 10, lh))
            g.set("x", "-1")
            ET.SubElement(g, "mxPoint", {"x": "%.0f" % pick[0], "y": "%.0f" % pick[1], "as": "offset"})
            if not label_cost(tipx + pick[0], tipy + pick[1], 2 * half - 10, lh, V, drawn, [], own):
                e.set("style", e.get("style") + "labelBackgroundColor=none;")   # chỗ trống: bỏ nền; có đường đi qua thì giữ nền trắng che đường
    # khung sơ đồ nới ra nếu nhãn hay đường vượt mép phải / dưới (D-95)
    frames = [c.find("mxGeometry") for c in root.iter("mxCell") if c.get("vertex") == "1" and "spacingLeft=8" in (c.get("style") or "") and "fillColor=none" in (c.get("style") or "")]
    if frames:
        fg = frames[0]
        right = max([x + w / 2 for x, y, w, h in labels_put] + [max(a[0], b[0]) for sg in drawn for a, b in [sg]], default=0) + 40
        bottom = max([y + h / 2 for x, y, w, h in labels_put], default=0) + 20
        fx, fy = float(fg.get("x", 0)), float(fg.get("y", 0))
        if right > fx + float(fg.get("width")):
            fg.set("width", "%.0f" % (right - fx))
        if bottom > fy + float(fg.get("height")):
            fg.set("height", "%.0f" % (bottom - fy))
        left = min([x - w / 2 for x, y, w, h in labels_put] + [min(a[0], b[0]) for sg in drawn for a, b in [sg]], default=fx) - 30
        if left < fx:                     # nhãn tràn mép trái: kéo khung sang trái
            fg.set("width", "%.0f" % (float(fg.get("width")) + fx - left))
            fg.set("x", "%.0f" % left)
    return len(plan)



def label_cost(cx, cy, w, h, V, drawn, put, skip=()):
    """Mức vướng của nhãn tâm (cx, cy) cỡ w×h: chạm ô nặng nhất, rồi chạm nhãn khác, rồi bị đường cắt."""
    x0, y0, x1, y1 = cx - w / 2 - 3, cy - h / 2 - 2, cx + w / 2 + 3, cy + h / 2 + 2
    c = 0
    for v in V.values():
        if x0 < v["x"] + v["w"] and x1 > v["x"] and y0 < v["y"] + v["h"] and y1 > v["y"]:
            c += 100
    for sg in drawn:
        if sg in skip:
            continue
        (ax, ay), (bx, by) = sg
        if min(ax, bx) < x1 and max(ax, bx) > x0 and min(ay, by) < y1 and max(ay, by) > y0:
            c += 10
    for (qx, qy, qw, qh) in put:
        if abs(qx - cx) < (qw + w) / 2 + 2 and abs(qy - cy) < (qh + h) / 2 + 2:
            c += 50
    return c


def fix_arrows(path):
    """Đặt cổng ra / vào cho mọi mũi tên của sơ đồ hoạt động trong file; trả về số mũi tên đã đặt."""
    tree = ET.parse(path)
    n = sum(fix_page(d.find("mxGraphModel/root"), Path(path).name) for d in tree.getroot().findall("diagram"))
    if n:
        tree.write(path, encoding="utf-8", xml_declaration=False)
    return n
