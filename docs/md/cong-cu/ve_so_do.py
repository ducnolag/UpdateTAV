"""Sinh các file sơ đồ .drawio từ file MD tổng.

Dùng (chạy ở thư mục gốc repo):
  python docs/md/cong-cu/ve_so_do.py                  # vẽ lại mọi sơ đồ
  python docs/md/cong-cu/ve_so_do.py HĐ-1.2 UC-2.3    # chỉ vẽ các sơ đồ có mã này
  python docs/md/cong-cu/ve_so_do.py --xoa-thua       # vẽ, rồi xoá file .drawio không còn trong MD

Đọc: docs/md/luong-nghiep-vu.md · Ghi vào: docs/business/process/<tep>
Không vẽ sơ đồ trạng thái (khối trang-thai, file TTH-*): các file đó vẽ tay.
Cần: Python 3.10+, pip install grandalf. Quy tắc: docs/md/QUY-TAC.md.
"""
import os, subprocess, sys
from pathlib import Path

HERE = Path(__file__).resolve().parent
ROOT = HERE.parents[2]
MD = ROOT / "docs/md/luong-nghiep-vu.md"
OUT = ROOT / "docs/business/process"

# Bố cục dùng tập hợp của Python: cố định hạt giống băm để mỗi lần chạy ra cùng một hình.
if os.environ.get("PYTHONHASHSEED") != "0":
    sys.exit(subprocess.call([sys.executable, *sys.argv], env={**os.environ, "PYTHONHASHSEED": "0"}))

sys.path.insert(0, str(HERE))
import docmd, drawkit  # noqa: E402

RENDER = {"hoat-dong": drawkit.render_activity, "use-case": drawkit.render_usecase,
          "dac-ta": drawkit.render_spec, "tuan-tu": drawkit.render_sequence}


def main(argv):
    sys.stdout.reconfigure(encoding="utf-8")
    only = [a for a in argv if not a.startswith("--")]
    _, blocks = docmd.read(MD)
    errors = []
    files = docmd.plan(blocks, errors)
    if errors:
        print("MD có lỗi, chưa vẽ:")
        for e in errors:
            print("  -", e)
        return 1
    if only:
        want = {b.tep for b in blocks if b.ma in only}
        missing = set(only) - {b.ma for b in blocks}
        if missing:
            print("Không có mã:", ", ".join(sorted(missing)))
            return 1
        files = {k: v for k, v in files.items() if k in want}
    n_pages = 0
    for tep, pages in sorted(files.items()):
        path = OUT / tep
        out_pages = []
        for _, kind, data, title, page_name in pages:
            p = RENDER[kind](data, title)
            p.name = page_name
            out_pages.append(p)
        drawkit.write_file(path, out_pages)
        if any(kind == "hoat-dong" for _, kind, *_ in pages):
            drawkit.fix_arrows(path)
        n_pages += len(out_pages)
    print(f"Đã vẽ {len(files)} file, {n_pages} trang.")
    if not only:
        keep = set(files)
        extra = sorted(p.relative_to(OUT).as_posix() for p in OUT.rglob("*.drawio")
                       if p.relative_to(OUT).as_posix() not in keep and not p.name.startswith("TTH-"))
        if extra:
            if "--xoa-thua" in argv:
                for e in extra:
                    (OUT / e).unlink()
                print("Đã xoá file không còn trong MD:", *extra, sep="\n  ")
            else:
                print("File .drawio không có trong MD (chạy với --xoa-thua để xoá):", *extra, sep="\n  ")
    return 0


if __name__ == "__main__":
    sys.exit(main(sys.argv[1:]))
