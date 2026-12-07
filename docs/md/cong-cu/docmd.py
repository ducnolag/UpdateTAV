"""Đọc file MD tổng (docs/md/luong-nghiep-vu.md): tách các khối sơ đồ và chuyển thành dữ liệu cho bộ vẽ.
Cú pháp khối: xem docs/md/QUY-TAC.md. Dùng chung cho ve_so_do.py, kiem_tra.py, bao_cao_pdf.py.
"""
import re
from pathlib import Path

KINDS = ("hoat-dong", "use-case", "dac-ta", "tuan-tu", "trang-thai")
FENCE = re.compile(r"^```(" + "|".join(KINDS) + r")\n(.*?)\n```", re.S | re.M)
END = "KẾT THÚC"


class Block:
    def __init__(self, kind, head, lines, line_no):
        self.kind = kind
        self.head = head          # dict: ma, tieu-de, tep, trang, he-thong
        self.lines = lines        # các dòng nội dung (bỏ dòng trống)
        self.line_no = line_no    # dòng bắt đầu khối trong file MD
        self.ma = head.get("ma", "")
        self.tep = head.get("tep", "")

    @property
    def page(self):
        """(số trang, tên trang) của khối tuần tự nhiều trang; mặc định (1, '')."""
        t = self.head.get("trang", "")
        if not t:
            return 1, ""
        n, _, name = t.partition("|")
        return int(n.strip()), name.strip()

    def where(self):
        return f"dòng {self.line_no} ({self.kind} {self.ma or self.tep})"


def read(path):
    text = Path(path).read_text(encoding="utf-8")
    blocks = []
    for m in FENCE.finditer(text):
        body = m.group(2)
        if "\n---\n" not in body:
            raise ValueError(f"dòng {text.count(chr(10), 0, m.start()) + 1}: khối {m.group(1)} thiếu dòng ---")
        head_txt, content = body.split("\n---\n", 1)
        head = {}
        for l in head_txt.splitlines():
            k, sep, v = l.partition(": ")
            if sep:
                head[k.strip()] = v.strip()
        blocks.append(Block(m.group(1), head, [l for l in content.splitlines() if l.strip()],
                            text.count("\n", 0, m.start()) + 1))
    return text, blocks


# ------------------------------------------------------------------ hoạt động
NODE = re.compile(r"^(A\d+|R\d+)(\?|:) (.*?)(?: => (.*))?$")
BRANCH = re.compile(r"^(?:\[(.*?)\] )?(" + END + r"|[AR]\d+)$")


def activity(b, errors):
    nodes, edges, defs = [], [], {}
    pending = []                      # (from, label, to) chờ đủ nút
    n_end = 0

    def targets(src, rhs):
        nonlocal n_end
        out = []
        for part in [p.strip() for p in (rhs or "").split(";") if p.strip()]:
            m = BRANCH.match(part)
            if not m:
                errors.append(f"{b.where()}: nhánh không đọc được: {part!r}")
                continue
            lab, to = m.groups()
            if to == END:
                n_end += 1
                to = f"END{n_end}"
                nodes.append({"id": to, "type": "end"})
            out.append((lab or "", to))
            pending.append((src, lab or "", to))
        return out

    for l in b.lines:
        if l.startswith("BẮT ĐẦU"):
            if "START" in defs:
                errors.append(f"{b.where()}: có hơn một BẮT ĐẦU")
            nodes.insert(0, {"id": "START", "type": "start"})
            defs["START"] = targets("START", l.partition("=>")[2])
            continue
        m = NODE.match(l)
        if not m:
            errors.append(f"{b.where()}: dòng không đọc được: {l!r}")
            continue
        nid, sign, text, rhs = m.groups()
        if nid in defs:
            errors.append(f"{b.where()}: nút {nid} khai báo hai lần")
        typ = "decision" if sign == "?" else "action"
        if (typ == "decision") != nid.startswith("R"):
            errors.append(f"{b.where()}: {nid} dùng sai dấu (A…: hành động, R…? cổng quyết định)")
        nodes.append({"id": nid, "type": typ, "text": text.strip()})
        defs[nid] = targets(nid, rhs)
        if typ == "decision":
            if not text.strip():
                errors.append(f"{b.where()}: cổng {nid} thiếu câu hỏi")
            if not 2 <= len(defs[nid]) <= 3:
                errors.append(f"{b.where()}: cổng {nid} có {len(defs[nid])} nhánh (cần 2–3)")
            if any(not lab for lab, _ in defs[nid]):
                errors.append(f"{b.where()}: cổng {nid} có nhánh thiếu nhãn")
        elif not defs[nid]:
            errors.append(f"{b.where()}: {nid} không có lối ra")
    if "START" not in defs:
        errors.append(f"{b.where()}: thiếu BẮT ĐẦU")
    ids = {n["id"] for n in nodes}
    for src, lab, to in pending:
        if to not in ids:
            errors.append(f"{b.where()}: {src} trỏ tới nút không có: {to}")
        else:
            edges.append({"from": src, "to": to, "label": lab})
    # mọi nút phải đi tới được từ BẮT ĐẦU
    seen, stack = {"START"}, ["START"]
    while stack:
        cur = stack.pop()
        for e in edges:
            if e["from"] == cur and e["to"] not in seen:
                seen.add(e["to"]); stack.append(e["to"])
    for n in nodes:
        if n["id"] not in seen:
            errors.append(f"{b.where()}: {n['id']} không đi tới được từ BẮT ĐẦU")
    return {"nodes": nodes, "edges": edges}


# ------------------------------------------------------------------ use case
def usecase(b, errors):
    actors, ucs, links, rels, gens = [], [], [], [], []
    for l in b.lines:
        m = re.match(r"^tác nhân (trái|phải): (\w+) = (.+)$", l)
        if m:
            actors.append({"id": m.group(2), "name": m.group(3).strip(), "side": "left" if m.group(1) == "trái" else "right"})
            continue
        m = re.match(r"^uc( chính)?: (\w+) = (.+)$", l)
        if m:
            ucs.append({"id": m.group(2), "name": m.group(3).strip(), "main": bool(m.group(1))})
            continue
        m = re.match(r"^(\w+) -- (\w+)$", l)
        if m:
            links.append({"actor": m.group(1), "uc": m.group(2)})
            continue
        m = re.match(r"^(\w+) (include|extend) (\w+)$", l)
        if m:
            rels.append({"from": m.group(1), "to": m.group(3), "type": m.group(2)})
            continue
        m = re.match(r"^(\w+) kế thừa (\w+)$", l)
        if m:
            gens.append({"child": m.group(1), "parent": m.group(2)})
            continue
        errors.append(f"{b.where()}: dòng không đọc được: {l!r}")
    A = {a["id"] for a in actors}
    U = {u["id"] for u in ucs}
    for ids, what in ((A, "tác nhân"), (U, "use case")):
        if len(ids) != len([x for x in (actors if what == "tác nhân" else ucs)]):
            errors.append(f"{b.where()}: trùng mã {what}")
    for l in links:
        if l["actor"] not in A or l["uc"] not in U:
            errors.append(f"{b.where()}: liên kết sai {l['actor']} -- {l['uc']}")
    for r in rels:
        if r["from"] not in U or r["to"] not in U:
            errors.append(f"{b.where()}: quan hệ sai {r['from']} {r['type']} {r['to']}")
    for g in gens:
        if g["child"] not in A or g["parent"] not in A:
            errors.append(f"{b.where()}: kế thừa sai {g['child']} kế thừa {g['parent']}")
    used_u = {l["uc"] for l in links} | {r["from"] for r in rels} | {r["to"] for r in rels}
    used_a = {l["actor"] for l in links} | {g["child"] for g in gens} | {g["parent"] for g in gens}
    for u in ucs:
        if u["id"] not in used_u:
            errors.append(f"{b.where()}: use case {u['id']} ({u['name']}) không nối với gì")
    for a in actors:
        if a["id"] not in used_a:
            errors.append(f"{b.where()}: tác nhân {a['id']} ({a['name']}) không nối với gì")
    spec = {"actors": actors, "usecases": ucs, "links": links, "relations": rels, "generalizations": gens}
    if b.head.get("he-thong"):
        spec["system"] = b.head["he-thong"]
    return spec


# ------------------------------------------------------------------ đặc tả
SPEC_KEYS = {"Tên": "name", "Tác nhân": "actor", "Điều kiện đầu vào": "pre", "Kết quả": "result"}


def spec(b, errors):
    s = {"main": [], "alt": [], "rules": []}
    sec = None
    for l in b.lines:
        k, sep, v = l.partition(": ")
        if sep and k in SPEC_KEYS:
            s[SPEC_KEYS[k]] = v.strip()
            sec = None
            continue
        if l.rstrip() in ("Luồng chính:", "Luồng phụ:", "Quy tắc:"):
            sec = {"Luồng chính:": "main", "Luồng phụ:": "alt", "Quy tắc:": "rules"}[l.rstrip()]
            continue
        if sec == "main":
            m = re.match(r"^(\d+)\. (.+)$", l)
            m2 = re.match(r"^\s+[a-z]\. (.+)$", l)
            if m:
                if int(m.group(1)) != len(s["main"]) + 1:
                    errors.append(f"{b.where()}: bước {m.group(1)} sai thứ tự")
                s["main"].append({"text": m.group(2).strip(), "sub": []})
            elif m2 and s["main"]:
                s["main"][-1]["sub"].append(m2.group(1).strip())
            else:
                errors.append(f"{b.where()}: dòng luồng chính không đọc được: {l!r}")
            continue
        if sec in ("alt", "rules") and l.startswith("- "):
            s[sec].append(l[2:].strip())
            continue
        errors.append(f"{b.where()}: dòng không đọc được: {l!r}")
    for k in ("name", "actor", "pre", "result"):
        if not s.get(k):
            errors.append(f"{b.where()}: thiếu mục {k}")
    if not s["main"]:
        errors.append(f"{b.where()}: thiếu luồng chính")
    return s


# ------------------------------------------------------------------ tuần tự
def sequence(b, errors):
    parts, msgs, frames, note = [], [], [], ""
    for l in b.lines:
        m = re.match(r"^(\w+) = (actor|boundary|control|entity): (.+)$", l)
        if m:
            parts.append({"id": m.group(1), "type": m.group(2), "name": m.group(3).strip()})
            continue
        m = re.match(r"^(\d+)\. (\w+) (-->|->) (\w+): (.*)$", l)
        if m:
            if int(m.group(1)) != len(msgs) + 1:
                errors.append(f"{b.where()}: thông điệp {m.group(1)} sai thứ tự")
            msgs.append({"from": m.group(2), "to": m.group(4), "text": m.group(5).strip(), "return": m.group(3) == "-->"})
            continue
        m = re.match(r"^khung (alt|opt|loop|break|par|critical) (\d+)-(\d+): ([^|]*?)(?: \| else (\d+): (.*))?$", l)
        if m:
            f = {"type": m.group(1), "cond": m.group(4).strip(), "from": int(m.group(2)) - 1, "to": int(m.group(3)) - 1}
            if m.group(5):
                f["else"] = int(m.group(5)) - 1
                f["else_cond"] = m.group(6).strip()
            frames.append(f)
            continue
        if l.startswith("ghi chú: "):
            note = l[len("ghi chú: "):].strip()
            continue
        errors.append(f"{b.where()}: dòng không đọc được: {l!r}")
    P = {p["id"] for p in parts}
    for i, ms in enumerate(msgs, 1):
        if ms["from"] not in P or ms["to"] not in P:
            errors.append(f"{b.where()}: thông điệp {i} dùng đối tượng không khai báo")
    for f in frames:
        if not 0 <= f["from"] <= f["to"] < len(msgs):
            errors.append(f"{b.where()}: khung {f['type']} {f['from'] + 1}-{f['to'] + 1} ra ngoài số thông điệp")
        if "else" in f and not f["from"] < f["else"] <= f["to"]:
            errors.append(f"{b.where()}: else {f['else'] + 1} nằm ngoài khung")
    frames.sort(key=lambda f: (f["from"], -f["to"]))
    return {"participants": parts, "messages": msgs, "frames": frames, "note": note}


PARSERS = {"hoat-dong": activity, "use-case": usecase, "dac-ta": spec, "tuan-tu": sequence}


def plan(blocks, errors):
    """Gom khối theo file .drawio: {tep: [(loại trang, dữ liệu, tiêu đề, tên trang), ...]} theo đúng thứ tự trang."""
    specs = {}
    for b in blocks:
        if b.kind == "dac-ta":
            if b.ma in specs:
                errors.append(f"{b.where()}: {b.ma} có hai khối đặc tả")
            specs[b.ma] = (b, spec(b, errors))
    files, seen = {}, set()
    for b in blocks:
        if b.kind in ("dac-ta", "trang-thai"):
            continue
        if not b.tep:
            errors.append(f"{b.where()}: thiếu dòng tep:")
            continue
        if not b.head.get("tieu-de"):
            errors.append(f"{b.where()}: thiếu dòng tieu-de:")
        key = (b.kind, b.ma, b.page[0])
        if key in seen:
            errors.append(f"{b.where()}: trùng khối {b.kind} {b.ma} trang {b.page[0]}")
        seen.add(key)
        data = PARSERS[b.kind](b, errors)
        title = b.head.get("tieu-de", b.ma)
        pages = files.setdefault(b.tep, [])
        if b.kind == "tuan-tu":
            pages.append((b.page[0], "tuan-tu", data, title, b.page[1] or title))
        elif b.kind == "hoat-dong":
            pages.append((1, "hoat-dong", data, title, title))
        else:
            pages.append((1, "use-case", data, title, title))
            if b.ma.startswith("UC-"):
                if b.ma not in specs:
                    errors.append(f"{b.where()}: {b.ma} chưa có khối đặc tả")
                else:
                    pages.append((2, "dac-ta", specs[b.ma][1], f"Đặc tả {b.ma}", f"Đặc tả {b.ma}"))
    used_specs = {b.ma for b in blocks if b.kind == "use-case"}
    for ma, (b, _) in specs.items():
        if ma not in used_specs:
            errors.append(f"{b.where()}: đặc tả {ma} không có khối use case đi kèm")
    # Có sơ đồ tuần tự thì bắt buộc có sơ đồ hoạt động của cùng use case (QUY-TAC mục 2).
    hd = {b.ma for b in blocks if b.kind == "hoat-dong"}
    for b in blocks:
        m = re.match(r"TT-(\d+\.\d+|MAU)", b.ma or "") if b.kind == "tuan-tu" else None
        if m and f"HĐ-{m.group(1)}" not in hd:
            errors.append(f"{b.where()}: {b.ma} có sơ đồ tuần tự nhưng thiếu sơ đồ hoạt động HĐ-{m.group(1)}")
    for tep, pages in files.items():
        nums = [p[0] for p in pages]
        if sorted(nums) != list(range(1, len(nums) + 1)):
            errors.append(f"{tep}: số trang không liền nhau {nums}")
        pages.sort(key=lambda p: p[0])
    return files
