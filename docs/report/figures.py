# -*- coding: utf-8 -*-
"""Ghép, cắt ảnh chụp màn hình cho báo cáo (không sửa ảnh gốc trong img/).
Ảnh chụp toàn trang thường rất dài; báo cáo chỉ cần phần đầu trang hoặc nhiều đoạn đặt cạnh nhau.
Ảnh kết quả ghi vào img/ với tiền tố "bc-" và được tạo lại mỗi lần dựng báo cáo."""
import os
import warnings

warnings.filterwarnings('ignore')
import pymupdf as fitz  # noqa: E402

BG = (210, 210, 210)
GAP = 24


def _load(path):
    pix = fitz.Pixmap(path)
    if pix.alpha:
        pix = fitz.Pixmap(pix, 0)
    if pix.colorspace is None or pix.colorspace.n != 3:
        pix = fitz.Pixmap(fitz.csRGB, pix)
    return pix


def _piece(path, y0=0, height=None):
    """Một đoạn dọc của ảnh: từ y0, cao height điểm ảnh (None: tới hết ảnh)."""
    src = _load(path)
    h = src.height - y0 if height is None else min(height, src.height - y0)
    out = fitz.Pixmap(fitz.csRGB, fitz.IRect(0, 0, src.width, h), False)
    src.set_origin(0, -y0)
    out.copy(src, out.irect)
    return out


def row(out_path, pieces, gap=GAP):
    """Đặt các đoạn ảnh cạnh nhau theo chiều ngang, căn trên. pieces: [(đường_dẫn, y0, cao), ...]"""
    parts = [_piece(p, y0, h) for p, y0, h in pieces]
    width = sum(p.width for p in parts) + gap * (len(parts) - 1)
    height = max(p.height for p in parts)
    canvas = fitz.Pixmap(fitz.csRGB, fitz.IRect(0, 0, width, height), False)
    canvas.set_rect(canvas.irect, BG)
    x = 0
    for p in parts:
        p.set_origin(x, 0)
        canvas.copy(p, p.irect)
        x += p.width + gap
    canvas.save(out_path)
    return out_path


def grid(out_path, rows, gap=GAP):
    """Lưới ảnh: rows là danh sách các hàng, mỗi hàng như tham số của row()."""
    tmp = []
    for i, pieces in enumerate(rows):
        tmp.append(row(out_path + f'.{i}.png', pieces, gap))
    parts = [_load(t) for t in tmp]
    width = max(p.width for p in parts)
    height = sum(p.height for p in parts) + gap * (len(parts) - 1)
    canvas = fitz.Pixmap(fitz.csRGB, fitz.IRect(0, 0, width, height), False)
    canvas.set_rect(canvas.irect, BG)
    y = 0
    for p in parts:
        p.set_origin(0, y)
        canvas.copy(p, p.irect)
        y += p.height + gap
    canvas.save(out_path)
    for t in tmp:
        os.remove(t)
    return out_path


def crop(out_path, path, y0=0, height=None):
    _piece(path, y0, height).save(out_path)
    return out_path


def size(path):
    pix = fitz.Pixmap(path)
    return pix.width, pix.height
