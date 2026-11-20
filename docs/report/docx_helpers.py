# -*- coding: utf-8 -*-
"""Hàm dựng file Word theo 'Hướng dẫn trình bày báo cáo':
A4, lề trên/dưới/phải 2cm, trái 2,5cm; Times New Roman 13; giãn dòng đơn; sau đoạn 12pt; căn đều hai bên;
số trang ở giữa phía dưới; phần đầu đánh số La Mã, từ Mở đầu đánh số 1,2,3; mục lục và danh mục tự động."""
import os
from docx import Document
from docx.enum.section import WD_SECTION
from docx.enum.table import WD_TABLE_ALIGNMENT
from docx.enum.text import WD_ALIGN_PARAGRAPH, WD_BREAK
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from docx.shared import Cm, Pt, RGBColor

FONT = 'Times New Roman'
CODE_FONT = 'Consolas'


class Report:
    def __init__(self):
        self.doc = Document()
        self._setup_styles()
        self._setup_page(self.doc.sections[0])
        self._hide_footer(self.doc.sections[0])
        settings = self.doc.settings.element          # Word tự hỏi cập nhật mục lục khi mở file
        upd = OxmlElement('w:updateFields')
        upd.set(qn('w:val'), 'true')
        settings.append(upd)

    # ------------------------------------------------------------------ thiết lập
    def _set_font(self, style, size, bold=False, italic=False, color=None):
        style.font.name = FONT
        style.font.size = Pt(size)
        style.font.bold = bold
        style.font.italic = italic
        style.font.color.rgb = color or RGBColor(0, 0, 0)
        rpr = style.element.get_or_add_rPr()
        rfonts = rpr.find(qn('w:rFonts'))
        if rfonts is None:
            rfonts = OxmlElement('w:rFonts')
            rpr.append(rfonts)
        for attr in ('w:ascii', 'w:hAnsi', 'w:eastAsia', 'w:cs'):
            rfonts.set(qn(attr), FONT)

    def _setup_styles(self):
        st = self.doc.styles
        normal = st['Normal']
        self._set_font(normal, 13)
        pf = normal.paragraph_format
        pf.space_before, pf.space_after, pf.line_spacing = Pt(0), Pt(12), 1.0
        pf.alignment = WD_ALIGN_PARAGRAPH.JUSTIFY

        for name, size, align in (('Heading 1', 16, WD_ALIGN_PARAGRAPH.CENTER),
                                  ('Heading 2', 14, WD_ALIGN_PARAGRAPH.LEFT),
                                  ('Heading 3', 13, WD_ALIGN_PARAGRAPH.LEFT),
                                  ('Heading 4', 13, WD_ALIGN_PARAGRAPH.LEFT)):
            s = st[name]
            self._set_font(s, size, bold=True, italic=(name == 'Heading 4'))
            s.paragraph_format.space_before = Pt(12 if name != 'Heading 1' else 0)
            s.paragraph_format.space_after = Pt(12)
            s.paragraph_format.alignment = align
            s.paragraph_format.keep_with_next = True

        cap = st['Caption']
        self._set_font(cap, 12, italic=True)
        cap.paragraph_format.alignment = WD_ALIGN_PARAGRAPH.CENTER
        cap.paragraph_format.space_after = Pt(12)

        for name in ('List Bullet', 'List Number'):
            self._set_font(st[name], 13)
            st[name].paragraph_format.space_after = Pt(6)
            st[name].paragraph_format.alignment = WD_ALIGN_PARAGRAPH.JUSTIFY

        # Tiêu đề phần đầu (Lời cam đoan, Mục lục...): giống Heading 1 nhưng không vào mục lục
        front = st.add_style('Front Title', 1)
        front.base_style = normal
        self._set_font(front, 16, bold=True)
        front.paragraph_format.alignment = WD_ALIGN_PARAGRAPH.CENTER
        front.paragraph_format.space_after = Pt(18)

        for lvl in (1, 2, 3):                       # kiểu chữ của các dòng mục lục
            try:
                self._set_font(st[f'TOC {lvl}'], 13, bold=(lvl == 1))
            except KeyError:
                toc = st.add_style(f'TOC {lvl}', 1)
                toc.base_style = normal
                self._set_font(toc, 13, bold=(lvl == 1))
                toc.paragraph_format.left_indent = Cm(0.5 * (lvl - 1))
                toc.paragraph_format.space_after = Pt(4)

    def _setup_page(self, section):
        section.page_width, section.page_height = Cm(21), Cm(29.7)
        section.top_margin = section.bottom_margin = section.right_margin = Cm(2)
        section.left_margin = Cm(2.5)

    def _hide_footer(self, section):
        section.footer.is_linked_to_previous = False

    def new_numbered_section(self, fmt):
        """Bắt đầu phần mới có số trang ở giữa chân trang; fmt: 'lowerRoman' hoặc 'decimal', đếm lại từ 1."""
        section = self.doc.add_section(WD_SECTION.NEW_PAGE)
        self._setup_page(section)
        section.footer.is_linked_to_previous = False
        p = section.footer.paragraphs[0]
        p.alignment = WD_ALIGN_PARAGRAPH.CENTER
        self._field(p, 'PAGE', '1')
        pg = OxmlElement('w:pgNumType')
        pg.set(qn('w:fmt'), fmt)
        pg.set(qn('w:start'), '1')
        section._sectPr.append(pg)

    # ------------------------------------------------------------------ trường tự động
    def _field(self, paragraph, instr, placeholder=''):
        def run_with(child):
            r = paragraph.add_run()
            r._r.append(child)
            return r
        begin = OxmlElement('w:fldChar'); begin.set(qn('w:fldCharType'), 'begin')
        text = OxmlElement('w:instrText'); text.set(qn('xml:space'), 'preserve'); text.text = f' {instr} '
        sep = OxmlElement('w:fldChar'); sep.set(qn('w:fldCharType'), 'separate')
        end = OxmlElement('w:fldChar'); end.set(qn('w:fldCharType'), 'end')
        run_with(begin); run_with(text); run_with(sep)
        if placeholder:
            paragraph.add_run(placeholder)
        run_with(end)

    def toc(self, instr):
        p = self.doc.add_paragraph()
        p.alignment = WD_ALIGN_PARAGRAPH.LEFT
        self._field(p, instr, 'Bấm chuột phải vào đây và chọn "Update Field" để cập nhật.')

    # ------------------------------------------------------------------ nội dung
    def page_break(self):
        self.doc.add_paragraph().add_run().add_break(WD_BREAK.PAGE)

    def front_title(self, text):
        self.doc.add_paragraph(text, style='Front Title')

    def h1(self, text, new_page=True):
        if new_page:
            self.page_break()
        self.doc.add_heading(text, level=1)

    def h2(self, text):
        self.doc.add_heading(text, level=2)

    def h3(self, text):
        self.doc.add_heading(text, level=3)

    def h4(self, text):
        self.doc.add_heading(text, level=4)

    def p(self, text, align=None, bold=False, italic=False, size=None, after=None):
        para = self.doc.add_paragraph()
        self._runs(para, text, bold, italic, size)
        if align == 'center':
            para.alignment = WD_ALIGN_PARAGRAPH.CENTER
        elif align == 'left':
            para.alignment = WD_ALIGN_PARAGRAPH.LEFT
        elif align == 'right':
            para.alignment = WD_ALIGN_PARAGRAPH.RIGHT
        else:
            para.paragraph_format.first_line_indent = Cm(1)
        if after is not None:
            para.paragraph_format.space_after = Pt(after)
        return para

    def _runs(self, para, text, bold=False, italic=False, size=None):
        """Hỗ trợ **đậm** và `mã` trong câu."""
        import re
        for part in re.split(r'(\*\*.+?\*\*|`.+?`)', text):
            if not part:
                continue
            if part.startswith('**'):
                r = para.add_run(part[2:-2]); r.bold = True
            elif part.startswith('`'):
                r = para.add_run(part[1:-1]); r.font.name = CODE_FONT; r.font.size = Pt(11.5)
            else:
                r = para.add_run(part); r.bold = bold
            r.italic = italic
            if size:
                r.font.size = Pt(size)

    def bullets(self, items, numbered=False):
        for item in items:
            para = self.doc.add_paragraph(style='List Number' if numbered else 'List Bullet')
            self._runs(para, item)

    def todo(self, text):
        """Ghi chú phần sẽ bổ sung ở bước sau (chữ nghiêng xám) để người đọc biết chưa xong."""
        para = self.doc.add_paragraph()
        r = para.add_run('[Sẽ bổ sung: ' + text + ']')
        r.italic = True
        r.font.color.rgb = RGBColor(0x80, 0x80, 0x80)

    def _caption(self, label, text):
        para = self.doc.add_paragraph(style='Caption')
        para.add_run(f'{label} ')
        self._field(para, f'SEQ {label} \\* ARABIC', '1')
        para.add_run(f': {text}')
        return para

    def figure(self, path, caption, width_cm=15.5):
        if os.path.exists(path):
            para = self.doc.add_paragraph()
            para.alignment = WD_ALIGN_PARAGRAPH.CENTER
            para.paragraph_format.space_after = Pt(6)
            para.paragraph_format.keep_with_next = True
            para.add_run().add_picture(path, width=Cm(width_cm))
        else:
            self.todo(f'hình "{caption}" (chưa có file {os.path.basename(path)})')
        self._caption('Hình', caption)

    def table(self, caption, header, rows, widths=None, font_size=12):
        if caption:                                   # caption=None: bảng không đánh số (trang bìa)
            cap = self._caption('Bảng', caption)
            cap.paragraph_format.keep_with_next = True
            cap.paragraph_format.space_after = Pt(6)
        t = self.doc.add_table(rows=1, cols=len(header))
        t.style = 'Table Grid'
        t.alignment = WD_TABLE_ALIGNMENT.CENTER
        for i, h in enumerate(header):
            self._cell(t.rows[0].cells[i], h, font_size, bold=True, center=True, shade='D9D9D9')
        for row in rows:
            cells = t.add_row().cells
            for i, v in enumerate(row):
                self._cell(cells[i], str(v), font_size)
        if widths:
            for row in t.rows:
                for i, w in enumerate(widths):
                    row.cells[i].width = Cm(w)
        for cell in t.rows[0].cells:                      # dòng tiêu đề không bị bỏ lại một mình cuối trang
            for para in cell.paragraphs:
                para.paragraph_format.keep_with_next = True
        tr_pr = t.rows[0]._tr.get_or_add_trPr()          # lặp lại dòng tiêu đề khi bảng sang trang
        rep = OxmlElement('w:tblHeader'); rep.set(qn('w:val'), 'true'); tr_pr.append(rep)
        self.doc.add_paragraph().paragraph_format.space_after = Pt(0)
        return t

    def _cell(self, cell, text, size, bold=False, center=False, shade=None):
        para = cell.paragraphs[0]
        para.paragraph_format.space_after = Pt(2)
        para.paragraph_format.space_before = Pt(2)
        para.alignment = WD_ALIGN_PARAGRAPH.CENTER if center else WD_ALIGN_PARAGRAPH.LEFT
        lines = text.split('\n')
        for n, line in enumerate(lines):
            if n:
                para = cell.add_paragraph()
                para.paragraph_format.space_after = Pt(2)
                para.alignment = WD_ALIGN_PARAGRAPH.LEFT
            self._runs(para, line, bold=bold, size=size)
        if shade:
            tc_pr = cell._tc.get_or_add_tcPr()
            shd = OxmlElement('w:shd')
            shd.set(qn('w:val'), 'clear'); shd.set(qn('w:color'), 'auto'); shd.set(qn('w:fill'), shade)
            tc_pr.append(shd)

    def code(self, text, caption=None):
        """Đoạn mã nguồn: chữ đơn cách, nền xám nhạt, đặt trong một ô bảng."""
        t = self.doc.add_table(rows=1, cols=1)
        t.style = 'Table Grid'
        cell = t.rows[0].cells[0]
        tc_pr = cell._tc.get_or_add_tcPr()
        shd = OxmlElement('w:shd')
        shd.set(qn('w:val'), 'clear'); shd.set(qn('w:color'), 'auto'); shd.set(qn('w:fill'), 'F5F5F5')
        tc_pr.append(shd)
        para = cell.paragraphs[0]
        para.alignment = WD_ALIGN_PARAGRAPH.LEFT
        para.paragraph_format.space_after = Pt(0)
        lines = text.strip('\n').split('\n')
        for n, line in enumerate(lines):
            r = para.add_run(line)
            r.font.name = CODE_FONT
            r.font.size = Pt(9.5)
            r._r.get_or_add_rPr().find(qn('w:rFonts')).set(qn('w:eastAsia'), CODE_FONT)
            if n < len(lines) - 1:
                r.add_break()
        if caption:
            self._caption('Hình', caption)
        else:
            self.doc.add_paragraph().paragraph_format.space_after = Pt(0)

    def save(self, path):
        self.doc.save(path)
