"""Hàm vẽ sơ đồ draw.io (hoạt động, use case, đặc tả, tuần tự) và hàm chỉnh cổng mũi tên cho sơ đồ hoạt động.
Được gọi từ ve_so_do.py; không chạy riêng. Cần: pip install grandalf.
"""
import html, re, textwrap, uuid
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

    def edge(self, src, tgt, style, label="", points=None):
        cid = self.nid()
        pts = ""
        if points:
            pts = '<Array as="points">' + "".join(f'<mxPoint x="{px:.0f}" y="{py:.0f}"/>' for px, py in points) + "</Array>"
        self.cells.append(
            f'<mxCell id="{cid}" value={quoteattr(label)} style={quoteattr(style)} edge="1" parent="1" source="{src}" target="{tgt}">'
            f'<mxGeometry relative="1" as="geometry">{pts}</mxGeometry></mxCell>')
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


def wrap_lines(text, width):
    out = []
    for part in str(text).split("\n"):
        out += textwrap.wrap(part, width) or [""]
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
        return (36, 36)
    lines = wrap_lines(n.get("text", ""), 24)
    return (150, max(40, 14 * len(lines) + 14))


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
            # câu hỏi của cổng chỉ để trong MD; trên hình chỉ cần nhãn từng nhánh
            cid[n["id"]] = p.vertex("", x, y, w, h,
                                    FONT + "rhombus;whiteSpace=wrap;html=1;fontSize=9;labelPosition=right;verticalLabelPosition=top;align=left;verticalAlign=bottom;")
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
        blocked = [ypos[q] for q in right_uc if q in ypos and col[q] < c]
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
            want[u] = sum(ys) / len(ys) if ys else bottom + i * STEP
        place(cells, want, c)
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
    extra = 30 if any(col[r["from"]] == ncol - 1 for r in same) else 0
    p.vertex(esc(sysname), bx, by, width + 2 * pad + extra, box_h,
             FONT + "rounded=0;whiteSpace=wrap;html=1;fillColor=none;verticalAlign=top;fontStyle=1;fontSize=11;strokeColor=#666666;strokeWidth=2;")
    ucid, ux, uy = {}, {}, {}
    for u in ucs:
        x = bx + pad + colx[col[u["id"]]]
        y = by + pad + 20 + ypos[u["id"]]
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
        last = None
        for t in want:
            if last is not None and t[0] < last + 110:
                t[0] = last + 110
            last = t[0]
        for y, i, a, _ in want:
            ay[a["id"]] = y
            axr[a["id"]] = x
            acid[a["id"]] = p.vertex(esc(a["name"]), x, y, 30, 60,
                                     FONT + "shape=umlActor;verticalLabelPosition=bottom;verticalAlign=top;html=1;outlineConnect=0;fontSize=10;labelBackgroundColor=#ffffff;")
    for l in links:
        if side[l["actor"]] == "left":
            port = "exitX=1;exitY=0.5;exitDx=0;exitDy=0;entryX=0;entryY=0.5;"
        else:
            port = "exitX=0;exitY=0.5;exitDx=0;exitDy=0;entryX=1;entryY=0.5;"
        pts = None
        if side[l["actor"]] == "right" and col[l["uc"]] < ncol - 1:
            # use case ở cột trước: tới mép phải khung rồi chạy ngang theo hàng đã chừa trống
            # đi vuông góc: ra trái tác nhân, dọc ngoài khung, rồi ngang vào use case
            X = axr[l["actor"]] - 22
            pts = [(X, ay[l["actor"]] + 30), (X, uy[l["uc"]] + UH / 2)]
        p.edge(acid[l["actor"]], ucid[l["uc"]], FONT + "html=1;endArrow=classic;endFill=1;rounded=0;" + port, points=pts)
    k_same = {}
    for r in rels:
        lab = "&lt;&lt;include&gt;&gt;" if r["type"] == "include" else "&lt;&lt;extend&gt;&gt;"
        st = FONT + "html=1;endArrow=open;endFill=0;dashed=1;rounded=0;fontSize=9;labelBackgroundColor=#ffffff;"
        a, b = r["from"], r["to"]
        pts = None
        if col[a] < col[b]:
            st += "exitX=1;exitY=0.5;entryX=0;entryY=0.5;"
        elif col[a] > col[b]:
            st += "exitX=0;exitY=0.5;entryX=1;entryY=0.5;"
        elif abs(uy[a] - uy[b]) <= STEP + 1:   # cùng cột, liền kề: nối thẳng đứng
            st += ("exitX=0.5;exitY=1;entryX=0.5;entryY=0;" if uy[a] < uy[b] else "exitX=0.5;exitY=0;entryX=0.5;entryY=1;")
        else:                    # cùng cột, không liền kề: vòng ra bên phải cột
            c = col[a]
            k = k_same.get(c, 0); k_same[c] = k + 1
            xr = bx + pad + colx[c] + UW + 14 + 10 * k
            st += "exitX=1;exitY=0.5;entryX=1;entryY=0.5;"
            pts = [(xr, uy[a] + UH / 2), (xr, uy[b] + UH / 2)]
        p.edge(ucid[a], ucid[b], st, lab, points=pts)
    ax = {}
    for a in actors:
        ax[a["id"]] = bx - 120 if side[a["id"]] == "left" else bx + width + 2 * pad + extra + 90
    for g in gens:
        c, q = g["child"], g["parent"]
        between = [a for a in ay if a not in (c, q) and side[a] == side[c] and min(ay[c], ay[q]) < ay[a] < max(ay[c], ay[q])]
        if between:              # có tác nhân nằm giữa: đi theo trục dọc phía ngoài, không xuyên qua hình
            out = -1 if side[c] == "left" else 1
            xs = ax[c] + 15 + out * 30
            ex = 0 if out < 0 else 1
            p.edge(acid[c], acid[q], FONT + "html=1;endArrow=block;endFill=0;rounded=0;"
                   + f"exitX={ex};exitY=0.25;exitPerimeter=0;entryX={ex};entryY=0.25;entryPerimeter=0;",
                   points=[(xs, ay[c] + 15), (xs, ay[q] + 15)])
            continue
        if ay[g["child"]] > ay[g["parent"]]:
            port = "exitX=0.5;exitY=0;entryX=0.5;entryY=1;entryDy=20;entryPerimeter=0;"
        else:
            port = "exitX=0.5;exitY=1;exitDy=20;exitPerimeter=0;entryX=0.5;entryY=0;"
        p.edge(acid[g["child"]], acid[g["parent"]], FONT + "html=1;endArrow=block;endFill=0;rounded=0;" + port)
    return p


def render_spec(spec, title):
    p = Page(title)
    th = 'style="border:1px solid #000;padding:4px 6px;vertical-align:top;text-align:left;"'
    def cell(v):
        return f'<td {th}>{v}</td>'
    main = spec.get("main", [])
    items = []
    for i, step in enumerate(main, 1):
        if isinstance(step, dict):
            sub = "".join(f"<br>&nbsp;&nbsp;&nbsp;&nbsp;{chr(96 + j)}. {esc(s)}" for j, s in enumerate(step.get("sub", []), 1))
            items.append(f"{i}) {esc(step['text'])}{sub}")
        else:
            items.append(f"{i}) {esc(step)}")
    flows = "<b>Luồng sự kiện chính:</b><br>" + "<br>".join(items)
    alts = spec.get("alt", [])
    if alts:
        flows += "<br><b>Luồng sự kiện phụ:</b>"
        for j, a in enumerate(alts, 1):
            flows += f"<br>&nbsp;&nbsp;Luồng {j}: {esc(a)}"
    rows = [("Tên ca sử dụng", esc(spec["name"])), ("Tác nhân", esc(spec["actor"])),
            ("Điều kiện đầu vào", esc(spec.get("pre", "Không"))), ("Các luồng sự kiện", flows),
            ("Kết quả trả về", esc(spec.get("result", "")))]
    for k in ("rules",):
        if spec.get(k):
            rows.insert(4, ("Quy tắc nghiệp vụ", "<br>".join("- " + esc(r) for r in spec[k])))
    table = ('<table style="width:100%;border-collapse:collapse;font-size:12px;font-family:Times New Roman;">'
             + "".join(f"<tr><td {th} width=\"22%\">{esc(k)}</td>{cell(v)}</tr>" for k, v in rows) + "</table>")
    lines = len(main) + sum(len(s.get("sub", [])) if isinstance(s, dict) else 0 for s in main) + len(alts) + 8 + len(spec.get("rules", []))
    chars = sum(len(str(s)) for s in main) + sum(len(a) for a in alts)
    h = max(300, lines * 18 + chars // 95 * 16 + 80)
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
    msgs = spec["messages"]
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
        need = len(m["text"]) * 5.2 + 30
        per = need / (hi - lo)
        for k in range(lo, hi):
            gap[k] = max(gap[k], min(per, 260))
    xs, x = {}, 80
    for i, k in enumerate(order):
        xs[k] = x
        x += gap[i]
    top = 40
    head_h = 50
    y0 = top + head_h + 40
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
        y += 34 * starts.get(i, 0) + (26 if i in elses else 0)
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
    MSG = FONT + "html=1;verticalAlign=bottom;endArrow=block;endFill=1;fontSize=9;rounded=0;align=center;"
    RET = FONT + "html=1;verticalAlign=bottom;endArrow=open;endFill=0;dashed=1;fontSize=9;rounded=0;align=center;"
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
        yt = ys_top[fr["from"]] - 30 - 34 * (starts.get(fr["from"], 1) - 1 - d)
        yb = ys_bot[fr["to"]] + 4 + 10 * (ends.get(fr["to"], 1) - 1 - d)
        p.vertex("", xl, yt, xr - xl, yb - yt, "rounded=0;whiteSpace=wrap;html=1;fillColor=none;strokeColor=#333333;")
        p.vertex(f"<b>{fr['type']}</b>", xl, yt, 44, 18, FONT + "shape=mxgraph.sysml.package2;html=1;fontSize=9;align=left;spacingLeft=4;fillColor=#ffffff;strokeColor=#333333;labelX=40;")
        p.vertex(f"[{esc(fr['cond'])}]", xl + 48, yt, max(140, 6 * len(fr['cond'])), 18, FONT + "text;html=1;fontSize=9;align=left;verticalAlign=middle;")
        if "else" in fr:
            ye = ys_top[fr["else"]] - 30
            p.free_edge(xl, ye, xr, ye, "html=1;endArrow=none;dashed=1;strokeColor=#333333;")
            p.vertex(f"[{esc(fr.get('else_cond', 'else'))}]", xl + 6, ye + 1, max(140, 6 * len(fr.get('else_cond', 'else'))), 18, FONT + "text;html=1;fontSize=9;align=left;verticalAlign=middle;")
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

    def hits(seg, others):
        (x1, y1), (x2, y2) = seg
        for v in others:
            if max(x1, x2) > v["x"] - 6 and min(x1, x2) < v["x"] + v["w"] + 6 and \
               max(y1, y2) > v["y"] - 6 and min(y1, y2) < v["y"] + v["h"] + 6:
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
        return n

    def back(e, s, t):
        """Thử mọi đường vòng X (ra cạnh bên nguồn → dọc → vào cạnh bên đích), lấy đường ngắn nhất không cắt hình."""
        others = [v for v in V.values() if v is not s and v is not t]
        need = len(e.get("value") or "") * 5.2 + 22 if s["k"] == "dec" and e.get("value") else 0

        def cramped(X, p0):               # nhãn nhánh dài hơn đoạn ngang: đường dọc sẽ cắt qua nhãn
            return 0                      # nhãn nhánh quay lui đặt dưới đoạn ngang, đường dọc đi lên không cắt
        cands = {s["x"] - 20, s["x"] + s["w"] + 20, t["x"] - 20, t["x"] + t["w"] + 20}
        for v in others:
            cands |= {v["x"] - 20, v["x"] + v["w"] + 20}
        best = None
        for X in cands:
            if s["x"] <= X <= s["x"] + s["w"] or t["x"] <= X <= t["x"] + t["w"]:
                continue
            ex = "L" if X < s["x"] else "R"
            en = "L" if X < t["x"] else "R"
            if ex in used[e.get("source")]:
                continue
            p0 = (s["x"] if ex == "L" else s["x"] + s["w"], s["cy"])
            p3 = (t["x"] if en == "L" else t["x"] + t["w"], t["cy"])
            segs = [(p0, (X, s["cy"])), ((X, s["cy"]), (X, t["cy"])), ((X, t["cy"]), p3)]
            if any(hits(sg, others) for sg in segs):
                continue
            ln = abs(X - p0[0]) + abs(s["cy"] - t["cy"]) + abs(X - p3[0]) + CROSS * crossings(segs) + cramped(X, p0)
            if best is None or ln < best[0]:
                best = (ln, ex, en, [(X, s["cy"]), (X, t["cy"])])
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
                    p3 = (t["x"] if en == "L" else t["x"] + t["w"], t["cy"])
                    for Y in ys:
                        if not t["cy"] < Y < s["cy"]:
                            continue
                        pts = [(X1, s["cy"]), (X1, Y), (X2, Y), (X2, t["cy"])]
                        path = [p0] + pts + [p3]
                        segs = list(zip(path, path[1:]))
                        if any(hits(sg, others) for sg in segs):
                            continue
                        ln = sum(abs(a[0] - b[0]) + abs(a[1] - b[1]) for a, b in segs) + 40 + CROSS * crossings(segs) + cramped(X1, p0)
                        if best is None or ln < best[0]:
                            best = (ln, ex, en, pts)
            if best is not None:
                return best[1], best[2], best[3]
            print(f"  ! {name}: không tìm được đường vòng không cắt hình")
            X = max(v["x"] + v["w"] for v in V.values()) + 30
            return "R", "R", [(X, s["cy"]), (X, t["cy"])]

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
        segs = [(p0, (t["cx"], s["cy"])), ((t["cx"], s["cy"]), (t["cx"], t["y"]))]
        if not any(hits(sg, others) for sg in segs):
            return [(t["cx"], s["cy"])]
        xs = sorted({v["x"] - 20 for v in others} | {v["x"] + v["w"] + 20 for v in others},
                    key=lambda X: abs(X - p0[0]))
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
        drawn[:] = [x for k, v in segs_of.items() if k is not e for x in v]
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

    for e, (ex, en, pts) in plan.items():
        pl = polyline(e, ex, en, pts)
        drawn.extend(zip(pl, pl[1:]))
    # mũi tên quay lui đặt sau cùng, tránh cắt các đường đã có
    for e in sorted(backs, key=lambda e: V[e.get("source")]["cy"] - V[e.get("target")]["cy"]):
        s, t = V[e.get("source")], V[e.get("target")]
        plan[e] = back(e, s, t)
        used[e.get("source")].add(plan[e][0])
        pl = polyline(e, *plan[e])
        drawn.extend(zip(pl, pl[1:]))

    for e, (ex, en, pts) in plan.items():
        st = STRIP.sub("", e.get("style", ""))
        st += "exitX=%g;exitY=%g;entryX=%g;entryY=%g;" % (*PORT[ex], *PORT[en])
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
            # nhãn nhánh đi thẳng xuống: đặt ngay dưới hình thoi, không để giữa đường dài
            g.set("x", "-1")
            ET.SubElement(g, "mxPoint", {"x": "0", "y": "24", "as": "offset"})
        if V[e.get("source")]["k"] == "dec" and e.get("value") and ex in "LR":
            # nhãn nằm trên đoạn ngang, mép gần sát đỉnh hình thoi
            half = len(e.get("value")) * 2.6 + 6
            sv, tv = V[e.get("source")], V[e.get("target")]
            bend = pts[0][0] if pts else tv["cx"]
            run = abs(bend - (sv["x"] if ex == "L" else sv["x"] + sv["w"]))
            if tv["cy"] < sv["cy"]:
                # nhánh quay lui: đường dọc đi lên, nhãn nằm dưới đoạn ngang
                g.set("x", "-1")
                ET.SubElement(g, "mxPoint", {"x": "%.0f" % (half if ex == "R" else -half), "y": "9", "as": "offset"})
                e.set("style", e.get("style") + "labelBackgroundColor=none;")
            elif 2 * half + 10 > run:
                # đoạn ngang ngắn hơn nhãn: đặt nhãn trên đoạn dọc, ngay trên hình đích
                g.set("x", "1")
                ET.SubElement(g, "mxPoint", {"x": "0", "y": "-16", "as": "offset"})
            else:
                g.set("x", "-1")
                ET.SubElement(g, "mxPoint", {"x": "%.0f" % (half if ex == "R" else -half), "y": "-9", "as": "offset"})
                e.set("style", e.get("style") + "labelBackgroundColor=none;")
    return len(plan)



def fix_arrows(path):
    """Đặt cổng ra / vào cho mọi mũi tên của sơ đồ hoạt động trong file; trả về số mũi tên đã đặt."""
    tree = ET.parse(path)
    n = sum(fix_page(d.find("mxGraphModel/root"), Path(path).name) for d in tree.getroot().findall("diagram"))
    if n:
        tree.write(path, encoding="utf-8", xml_declaration=False)
    return n
