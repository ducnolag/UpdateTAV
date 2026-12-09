"""Dựng wireframe từ bản đối chiếu view và xuất báo cáo. Chạy ở Windows:
python docs/md/cong-cu/xuat_uiux.py (draw.io Desktop, PyMuPDF, fontTools).
PDF giữ hình vector từ chính các trang draw.io.
"""
import argparse
import subprocess
import tempfile
import uuid
from collections import defaultdict
from pathlib import Path
from xml.etree import ElementTree as ET

ROOT = Path(__file__).resolve().parents[3]
OUT = ROOT / 'docs/design/uiux'
REPORT = ROOT / 'docs/BA/report'
TITLE = 'Báo cáo thiết kế giao diện'
STEM = 'Bao-cao-thiet-ke-giao-dien'
GROUPS = {'web': 'Website khách hàng', 'dang-nhap': 'Đăng nhập', 'dang-ky': 'Đăng ký',
          'khoi-phuc-mat-khau': 'Khôi phục mật khẩu', 'tai-khoan': 'Tài khoản khách',
          'admin': 'Quản trị nội bộ', 'giao-hang': 'Giao hàng'}

SOURCE = ROOT / 'docs/md/thiet-ke-giao-dien.md'


def read_source():
    text = SOURCE.read_text(encoding='utf-8')
    intro, table = text.split('## Danh mục màn hình\n', 1)
    screens = [tuple(col.strip() for col in line.strip('|').split('|'))
               for line in table.splitlines() if line.startswith('| ')][2:]
    routes = '\n'.join(p.read_text(encoding='utf-8-sig') for p in
                       [ROOT/'config/routes.php', *sorted((ROOT/'config/routes').glob('*.php'))])
    codes = set()
    for group, code, title, route, view, layout, note in screens:
        assert group in GROUPS and code not in codes and note, code
        assert f"->get('{route}'" in routes, route
        assert (ROOT/'app/Views'/f'{view}.php').is_file(), view
        codes.add(code)
    return intro, screens
INK, MUTED, RULE, PALE, PAPER = '#000000', '#444444', '#999999', '#EAEAEA', '#FFFFFF'


class Canvas:
    def __init__(self, name, width=920, height=1200):
        self.width, self.height = width, height
        self.page = ET.Element('diagram', id=uuid.uuid5(uuid.NAMESPACE_URL, name).hex[:12], name=name)
        model = ET.SubElement(self.page, 'mxGraphModel', page='1', pageScale='1', grid='0',
                              pageWidth=str(width), pageHeight=str(height), background=PAPER)
        self.root = ET.SubElement(model, 'root')
        ET.SubElement(self.root, 'mxCell', id='0')
        ET.SubElement(self.root, 'mxCell', id='1', parent='0')

    def box(self, x, y, w, h, text='', kind='box', size=18, align='left', bold=False):
        assert 0 <= x < x + w <= self.width and 0 <= y < y + h <= self.height, (self.page.get('name'), x, y, w, h, text)
        color = {'frame': (PAPER, MUTED, INK), 'main': (INK, INK, PAPER), 'bar': (PALE, RULE, INK), 'img': ('#F0F0F0', RULE, MUTED),
                 'note': ('#F6F6F6', RULE, MUTED), 'text': ('none', 'none', INK), 'muted': ('none', 'none', MUTED)}
        fill, stroke, fg = color.get(kind, (PAPER, RULE, INK))
        style = (f'shape=rectangle;whiteSpace=wrap;html=0;overflow=hidden;fillColor={fill};strokeColor={stroke};'
                 f'fontColor={fg};fontFamily=Arial;fontSize={size};fontStyle={int(bold)};align={align};'
                 f'verticalAlign=middle;spacingLeft={2 if stroke == "none" else 10};spacingRight=8;'
                 + ('dashed=1;dashPattern=5 4;' if kind == 'note' else '')
                 + ('strokeWidth=2;movable=0;resizable=0;editable=0;connectable=0;' if kind == 'frame' else ''))
        cell = ET.SubElement(self.root, 'mxCell', id=f'v{len(self.root)}', value=text, style=style, vertex='1', parent='1')
        ET.SubElement(cell, 'mxGeometry', x=str(x), y=str(y), width=str(w), height=str(h), **{'as': 'geometry'})

    def text(self, x, y, w, text, size=21, h=34):
        self.box(x, y, w, h, text, 'text', size, bold=True)

    def note(self, x, y, w, text, h=44):
        self.box(x, y, w, h, text, 'note', 16)

    def action(self, x, y, w, text, primary=True):
        self.box(x, y, w, 38, text, 'main' if primary else 'box', 17, 'center', True)

    def row(self, x, y, w, labels, h=44, kind='box', size=17):
        for i, label in enumerate(labels):
            start, end = x + round(w*i/len(labels)), x + round(w*(i+1)/len(labels))
            self.box(start, y, end-start, h, label, kind, size, 'center', kind == 'bar')

    def fields(self, x, y, w, labels, step=66):
        for label in labels:
            name, _, hint = label.partition('~')
            self.text(x, y, w, name, 17, 22)
            self.box(x, y+24, w, 33, hint, size=15)
            y += step
        return y

    def image(self, x, y, w, h, label):
        self.box(x, y, w, h, 'ẢNH · ' + label, 'img', 16, 'center')

    def cards(self, x, y, w, labels, h=106, media=True):
        cw = (w - 12*(len(labels)-1)) // len(labels)
        for i, label in enumerate(labels):
            px = x + i*(cw+12)
            if media:
                self.image(px, y, cw, h-46, 'minh hoạ')
            self.box(px, y+(h-46 if media else 0), cw, 46 if media else h, label, 'box', 16, 'center')

    def table(self, x, y, w, headings, entries, size=16):
        self.row(x, y, w, headings, 46, 'bar', size)
        for i, labels in enumerate(entries, 1):
            assert len(headings) == len(labels)
            self.row(x, y+46*i, w, labels, 46, size=size)


def web_header(c, y=74, signed=False):
    c.box(24, y, 872, 34, 'Điện thoại  ·  Email', 'bar', 16)
    c.box(488, y, 390, 34, 'Tài khoản  /  Đơn hàng  /  Đăng xuất' if signed else 'Đăng nhập  /  Đăng ký', 'text', 16, 'right')
    c.row(24, y+34, 872, ['Logo tiệm', 'Thực đơn  /  Ưu đãi', 'Tin tức  /  Giới thiệu\nLiên hệ', 'Tìm món', 'Tài khoản  /  Giỏ'], 53)


def web_footer(c, y):
    c.row(24, y, 872, ['Thông tin tiệm', 'Hướng dẫn mua', 'Chính sách', 'Liên hệ'], 53, 'bar')


def admin_header(c, group, title, active):
    ship = group == 'giao-hang'
    c.box(24, 74, 182, c.height-98, '', 'bar')
    c.text(36, 90, 158, 'Tiệm Ăn Vặt', 22)
    entries = ['Giao hàng'] if ship else ['Tổng quan', 'Đơn hàng', 'Bán tại quầy', 'Sản phẩm', 'Tồn kho', 'Thống kê']
    for i, item in enumerate(entries):
        c.box(36, 144+i*45, 158, 36, item, 'main' if item == active else 'text', 16)
    if not ship:
        c.box(36, 427, 158, 66, 'Các nhóm mục khác\n(theo vai trò)', 'muted', 15)
    c.box(36, c.height-78, 158, 38, 'Xem website', size=16)
    c.box(206, 74, 690, 52, '', 'bar')
    c.text(220, 82, 322, title, 21)
    c.box(550, 84, 336, 31, 'Thông báo  ·  Vai trò  ·  Đăng xuất', 'text', 16, 'right')
    return 224, 650


def auth(c, layout, narrow=False):
    if narrow:
        x, w = 42, 344
        c.box(24, 74, 380, c.height-98, '', 'box')
        c.box(x, 88, w, 36, 'Logo tiệm                    Về trang chủ', 'bar', 16)
    else:
        x, w = 436, 423
        c.box(24, 74, 872, c.height-98, '')
        c.box(24, 74, 376, c.height-98, '', 'bar')
        c.text(52, 96, 315, 'Logo tiệm', 24)
        c.image(52, 154, 319, 212, 'món ăn / danh mục')
        c.box(52, 384, 319, 64, 'Giới thiệu và quyền lợi\n(nếu được cấu hình)', 'text', 18)
        c.box(x, 86, w, 32, 'Về trang chủ', 'muted', 16)
    y = 130
    if layout in ('login', 'register'):
        half = w//2
        c.box(x, y, half, 40, 'Đăng nhập', 'main' if layout == 'login' else 'box', 18, 'center', True)
        c.box(x+half, y, w-half, 40, 'Đăng ký', 'main' if layout == 'register' else 'box', 18, 'center', True)
        y += 50
    title, labels, action = {
        'login': ('Chào bạn quay lại', ['Email', 'Mật khẩu~••••••••   /   Hiện mật khẩu'], 'Đăng nhập'),
        'register': ('Tạo tài khoản', ['Họ và tên', 'Email~Tiệm gửi thư kích hoạt tới email này',
                                       'Số điện thoại~10 chữ số, bắt đầu bằng 0', 'Mật khẩu~8–72 ký tự, có cả chữ và số',
                                       'Nhập lại mật khẩu~••••••••   /   Hiện mật khẩu'], 'Đăng ký'),
        'sent': ('Kiểm tra hộp thư', [], ''),
        'forgot': ('Quên mật khẩu', ['Email'], 'Gửi mã'),
        'reset': ('Nhập mã xác nhận', ['Mã xác nhận'], 'Xác nhận mã'),
        'password': ('Đặt mật khẩu mới', ['Mật khẩu mới', 'Nhập lại mật khẩu mới'], 'Đổi mật khẩu'),
    }[layout]
    c.text(x, y, w, title, 27, 40)
    y += 50
    if layout == 'sent':
        c.box(x, y, w, 96, 'Kiểm tra email và mở liên kết kích hoạt.\nNếu không thấy, kiểm tra thư rác.', size=18)
        c.action(x, y+112, w, 'Gửi lại thư')
        c.box(x, y+160, w, 30, 'Đến trang đăng nhập', 'muted', 16, 'center')
        return
    if layout in ('login', 'register'):
        c.action(x, y, w, ('Đăng nhập' if layout == 'login' else 'Đăng ký')+' với Google', False)
        c.box(x, y+45, w, 28, 'hoặc dùng email' if layout == 'login' else 'hoặc điền thông tin', 'muted', 16, 'center')
        y += 78
    if layout in ('forgot', 'reset'):
        c.box(x, y, w, 34, 'Nhập email tài khoản' if layout == 'forgot' else 'Mã được gửi tới email của bạn', 'muted', 16)
        y += 40
    start = y
    y = c.fields(x, y, w, labels)
    if layout == 'login':
        c.box(x+w-160, start+66, 160, 22, 'Quên mật khẩu?', 'muted', 15, 'right')
        c.note(x, y, w, 'CAPTCHA chỉ hiện khi được yêu cầu.', 36)
        y += 43
    if layout in ('register', 'forgot'):
        c.text(x, y, w, 'Mã captcha', 17, 24)
        c.image(x, y+27, 153, 34, 'CAPTCHA')
        c.box(x+163, y+27, w-163, 34, 'Đổi mã khác', 'text', 16)
        c.box(x, y+68, w, 33, 'Nhập mã trong ảnh', size=15)
        y += 111
    c.note(x, y, w, 'Vùng thông báo (khi phát sinh)', 32)
    c.action(x, y+40, w, action)
    if layout == 'reset':
        c.text(x, y+87, w, 'Chưa nhận được mã?', 18)
        c.image(x, y+130, 153, 34, 'CAPTCHA')
        c.box(x+163, y+130, w-163, 34, 'Đổi mã khác', 'text', 16)
        c.box(x, y+171, w, 33, 'Nhập mã trong ảnh', size=15)
        c.action(x, y+217, w, 'Gửi lại mã', False)
        c.box(x, y+261, w, 30, 'Quay lại đăng nhập', 'muted', 16, 'center')
    elif layout in ('login', 'register', 'forgot'):
        c.box(x, y+84, w, 30, {'login': 'Chưa có tài khoản? Đăng ký', 'register': 'Đã có tài khoản? Đăng nhập',
                               'forgot': 'Quay lại đăng nhập'}[layout], 'muted', 16, 'center')


def web(c, layout, title):
    web_header(c, signed=layout in ('checkout', 'order'))
    x, w = 44, 832
    if layout == 'home':
        c.image(x, 177, w, 168, 'banner chương trình')
        c.box(x+278, 348, 276, 31, 'Trước  ·  Chọn slide  ·  Sau  ·  Dừng', 'text', 15, 'center')
        c.text(x, 390, w, 'Danh mục thực đơn')
        c.cards(x, 428, w, ['Danh mục 1', 'Danh mục 2', 'Danh mục 3', 'Danh mục 4'], 100)
        c.text(x, 546, w, 'Món bán chạy')
        c.cards(x, 584, w, ['Tên món · Giá', 'Tên món · Giá', 'Tên món · Giá', 'Tên món · Giá'], 100)
        c.row(x, 705, w, ['Gợi ý chọn món', 'Ảnh món minh hoạ'], 65, 'bar')
        c.row(x, 787, w, ['Xem tất cả ưu đãi', 'Thẻ ưu đãi / chép mã'], 65)
        c.row(x, 869, w, ['Về tiệm', 'Giờ nhận đơn · Khu giao · Địa chỉ'], 65, 'bar')
        c.row(x, 951, w, ['Giới thiệu đội ngũ', 'Tin mới'], 61)
        web_footer(c, 1032)
        return
    c.box(x, 168, w, 28, 'Trang chủ  /  ' + title, 'muted', 16)
    c.text(x, 201, w, title, 28, 40)
    if layout == 'menu':
        c.row(x, 258, w, ['Tìm món', 'Sắp xếp', 'Áp dụng'], 44)
        c.row(x, 320, w, ['Tất cả món', 'Danh mục 1', 'Danh mục 2', 'Danh mục 3'], kind='bar')
        c.text(x, 381, w, 'Tên danh mục')
        for y in (424, 560):
            c.cards(x, y, w, ['Tên món · Giá\nThêm / Chọn món']*4, 120)
        c.note(x, 696, w, 'Khi không có kết quả: Chưa tìm thấy món nào.')
    elif layout == 'product':
        c.image(x, 260, 342, 278, 'ảnh sản phẩm')
        c.text(412, 254, 464, 'Tên món  ·  Giá bán', 24)
        c.box(412, 296, 464, 48, 'Mô tả món / thành phần combo nếu có', size=18)
        c.note(412, 355, 464, 'Nhóm lựa chọn / món kèm (nếu có)')
        c.fields(412, 411, 464, ['Ghi chú cho món (không bắt buộc)', 'Số lượng~–    1    +'])
        c.action(412, 551, 260, 'Thêm vào giỏ')
        c.action(687, 551, 189, 'Mua ngay', False)
        c.note(x, 612, w, 'Khối đánh giá món và các món gợi ý phía dưới.')
        c.cards(x, 671, w, ['Món gợi ý · Giá']*4, 105)
    elif layout == 'cart':
        c.table(x, 264, 508, ['Món', 'Số lượng', 'Thành tiền', 'Thao tác'],
                [['Món A', '–  1  +', '… đ', 'Xoá'], ['Món B', '–  2  +', '… đ', 'Xoá']])
        c.action(x, 415, 180, 'Xoá cả giỏ', False)
        c.text(572, 263, 304, 'Tóm tắt')
        c.box(572, 307, 304, 95, 'Tạm tính                         … đ\nTổng                               … đ', size=17)
        c.action(572, 417, 304, 'Thanh toán')
        c.note(x, 507, w, 'Giỏ trống: thay danh sách bằng thông báo và lối quay lại thực đơn.')
    elif layout == 'checkout':
        c.text(x, 259, 488, '1. Nhận hàng')
        c.row(x, 302, 488, ['Giao tận nơi', 'Đến lấy tại tiệm', 'Tại quán'], 40, 'bar', 16)
        c.note(x, 354, 488, 'Địa chỉ đã lưu / giao đến địa chỉ khác')
        c.fields(x, 411, 488, ['Người nhận', 'Số điện thoại', 'Quận giao hàng~Chọn khu vực', 'Địa chỉ chi tiết', 'Ghi chú cho tiệm'], 60)
        c.text(x, 726, 488, '2. Thanh toán')
        c.box(x, 769, 488, 56, 'Chọn phương thức thanh toán đang khả dụng')
        c.text(555, 259, 321, 'Đơn hàng')
        c.box(555, 302, 321, 82, 'Món × số lượng          … đ\nTạm tính / phí giao / giảm giá', size=16)
        c.fields(555, 405, 321, ['Mã giảm giá'])
        c.action(555, 469, 150, 'Áp dụng', False)
        c.text(555, 526, 321, 'Tổng thanh toán  ·  … đ')
        c.action(555, 572, 321, 'Đặt hàng')
    elif layout == 'order':
        c.row(x, 257, w, ['Mã đơn', 'Trạng thái đơn', 'Tình trạng thanh toán'], kind='bar')
        c.note(x, 321, w, 'Khi chờ thanh toán: hiển thị QR hoặc lối thanh toán VNPAY theo phương thức.')
        c.text(x, 386, 490, 'Món đã đặt')
        c.table(x, 428, 490, ['Món', 'Số lượng', 'Thành tiền'], [['Tên món', '1', '… đ']])
        c.text(x, 540, 490, 'Lịch sử đơn')
        c.box(x, 581, 490, 107, 'Thời điểm  ·  Mốc trạng thái\nThời điểm  ·  Mốc trạng thái')
        c.text(557, 386, 319, 'Nhận hàng và thanh toán')
        c.box(557, 428, 319, 129, 'Giao hàng / nhận tại tiệm\nThông tin nhận hàng\nPhương thức và tiền phải trả', size=17)
        c.note(557, 579, 319, 'Huỷ / đặt lại (tuỳ trạng thái)', 48)
    elif layout == 'deals':
        c.text(x, 266, w, 'Mã giảm giá')
        c.cards(x, 306, w, ['Ưu đãi A · Điều kiện\nMã / Chép mã', 'Ưu đãi B · Điều kiện\nMã / Chép mã'], 94, False)
        c.text(x, 433, w, 'Tự động giảm, không cần mã')
        c.cards(x, 476, w, ['Tên chương trình · Điều kiện', 'Tên chương trình · Điều kiện'], 86, False)
        c.note(x, 584, w, 'Khi không có dữ liệu: Chưa có chương trình nào.')
    elif layout == 'news':
        c.row(x, 260, w, ['Tất cả', 'Chuyên mục'], kind='bar')
        c.cards(x, 323, w, ['Tiêu đề · Tóm tắt\nXem chi tiết']*3, 171)
        c.cards(x, 510, w, ['Tiêu đề · Tóm tắt\nXem chi tiết']*3, 171)
        c.note(x, 703, w, 'Trạng thái danh sách rỗng: Chưa có bài viết.')
    elif layout == 'article':
        c.text(x, 253, 546, 'Tiêu đề bài viết', 24)
        c.image(x, 295, 546, 158, 'ảnh bìa')
        c.box(x, 465, 546, 145, 'Chuyên mục · Ngày đăng\n\nNội dung bài viết')
        c.text(611, 253, 265, 'Cùng chuyên mục')
        c.cards(611, 295, 265, ['Tin liên quan'], 158)
        c.text(x, 629, w, 'Bình luận')
        c.box(x, 670, 546, 54, 'Nội dung bình luận đã đăng')
        c.note(x, 736, 546, 'Form bình luận hoặc lối đăng nhập', 48)
    elif layout == 'contact':
        c.text(x, 254, 508, 'Gửi tin nhắn')
        c.fields(x, 294, 508, ['Họ và tên', 'Email', 'Số điện thoại (không bắt buộc)', 'Mã đơn liên quan (không bắt buộc)', 'Nội dung'], 60)
        c.image(x, 604, 150, 34, 'CAPTCHA')
        c.box(x+162, 604, 346, 34, 'Đổi mã khác', 'text', 16)
        c.fields(x, 650, 508, ['Mã captcha'])
        c.action(x, 724, 216, 'Gửi tin nhắn')
        c.text(576, 254, 300, 'Thông tin tiệm')
        c.box(576, 296, 300, 140, 'Địa chỉ\nĐiện thoại và email\nGiờ nhận đơn')
    web_footer(c, c.height-76)


def account(c, layout, title):
    web_header(c, signed=True)
    c.text(44, 182, 832, title, 28, 42)
    c.row(44, 241, 832, ['Hồ sơ', 'Đơn hàng', 'Điểm & ưu đãi', 'Sổ địa chỉ', 'Sự cố'], kind='bar')
    x, w = 44, 832
    if layout == 'profile':
        c.text(x, 308, 494, 'Hồ sơ')
        c.fields(x, 351, 494, ['Email', 'Họ và tên', 'Số điện thoại'])
        c.action(x, 551, 150, 'Lưu')
        c.text(x, 614, 494, 'Đổi mật khẩu')
        c.fields(x, 653, 494, ['Mật khẩu hiện tại', 'Mật khẩu mới', 'Nhập lại mật khẩu mới'], 60)
        c.action(x, 841, 200, 'Đổi mật khẩu')
        c.box(558, 351, 318, 86, 'Thành viên · Hạng', 'bar')
        c.note(558, 458, 318, 'Tuỳ chọn nhận email khi đơn đổi trạng thái', 66)
        c.note(558, 540, 318, 'Lối vào khu làm việc (nội bộ)', 58)
    elif layout == 'history':
        c.table(x, 312, w, ['Mã đơn / thời gian', 'Tổng tiền', 'Trạng thái / xem đơn'],
                [['Đơn A', '… đ', 'Xem chi tiết'], ['Đơn B', '… đ', 'Xem chi tiết']])
        c.note(x, 472, w, 'Danh sách rỗng: Bạn chưa có đơn nào.')
    elif layout == 'address':
        c.text(x, 308, 430, 'Địa chỉ đã lưu')
        c.box(x, 354, 430, 92, 'Người nhận · SĐT\nĐịa chỉ · Mặc định')
        c.box(x, 459, 430, 92, 'Người nhận · Địa chỉ\nSửa / Đặt mặc định / Xoá')
        c.text(499, 308, 377, 'Thêm / sửa địa chỉ')
        c.fields(499, 354, 377, ['Người nhận', 'Số điện thoại', 'Quận giao hàng', 'Địa chỉ chi tiết'])
        c.box(499, 624, 377, 38, 'Đặt làm địa chỉ mặc định', size=17)
        c.action(499, 675, 377, 'Lưu địa chỉ')
    else:
        c.row(x, 313, w, ['Điểm của bạn', 'Hạng thành viên / tiến độ lên hạng'], 76, 'bar')
        c.text(x, 413, w, 'Đổi điểm lấy mã giảm giá')
        c.action(x, 458, 228, 'Đổi điểm')
        c.text(x, 521, w, 'Ví mã của tôi')
        c.box(x, 564, w, 53, 'Mã ưu đãi  ·  Điều kiện  ·  Chép mã')
        c.text(x, 643, w, 'Lịch sử điểm')
        c.table(x, 686, w, ['Thời gian', 'Nội dung', 'Điểm'], [['Ngày giao dịch', 'Nội dung cộng/trừ', '± …']])
    web_footer(c, c.height-76)


def admin(c, group, layout, title):
    active = {'dashboard': 'Tổng quan', 'adminorders': 'Đơn hàng', 'adminorder': 'Đơn hàng', 'pos': 'Bán tại quầy',
              'adminproducts': 'Sản phẩm', 'adminform': 'Sản phẩm', 'stock': 'Tồn kho', 'stats': 'Thống kê'}
    x, w = admin_header(c, group, title, active.get(layout, 'Giao hàng'))
    c.text(x, 150, w, {'dashboard': 'Xin chào, chủ tiệm', 'adminorder': 'Đơn [mã đơn]', 'deliveryshow': 'Đơn [mã đơn]'}.get(layout, title), 26, 44)
    if layout == 'dashboard':
        c.note(x, 208, w, 'Nhắc nhập tổng kết sàn (nếu còn thiếu)')
        c.text(x, 267, w, 'Việc cần làm hôm nay')
        c.cards(x, 312, w, ['Đơn chờ xử lý', 'Giao dịch cần xem', 'Việc cần làm khác'], 72, False)
        c.text(x, 404, w, 'Số đơn hôm nay theo kênh')
        c.cards(x, 447, w, ['Website', 'Tại quầy', 'Kênh sàn'], 65, False)
        c.text(x, 537, w, 'Nguyên liệu dưới mức tối thiểu')
        c.table(x, 584, w, ['Nguyên liệu', 'Tồn', 'Ngưỡng'], [['Nguyên liệu A', '…', '…']])
        c.text(x, 697, w, 'Lối tắt')
        c.row(x, 744, w, ['Bán tại quầy', 'Nhập tổng kết sàn', 'Thêm sản phẩm'])
    elif layout in ('adminorders', 'adminproducts', 'stock', 'stats'):
        filters, headings, rows = {
            'adminorders': (['Tìm kiếm', 'Kênh bán', 'Thanh toán', 'Tình trạng tiền', 'Từ / đến ngày', 'Lọc'],
                            ['Đơn', 'Khách', 'Món', 'Tổng tiền', 'Trạng thái', 'Thao tác'],
                            [['Mã đơn A', 'Tên khách', '… món', '… đ', 'Chờ xác nhận', 'Xem'], ['Mã đơn B', 'Tên khách', '… món', '… đ', 'Đang giao', 'Xem']]),
            'adminproducts': (['Tìm kiếm', 'Danh mục', 'Trạng thái', 'Sắp xếp', 'Lọc'],
                               ['Ảnh', 'Mã món', 'Tên món', 'Giá bán', 'Đã bán', 'Thao tác'],
                               [['Ảnh A', 'Mã A', 'Tên món A', '… đ', '…', 'Sửa'], ['Ảnh B', 'Mã B', 'Tên món B', '… đ', '…', 'Sửa']]),
            'stock': ([], ['Nguyên liệu', 'Tồn', 'Ngưỡng', 'Giá vốn BQ', 'Giá trị tồn', 'Tình trạng', 'Sổ kho'],
                      [['Mục A', '…', '…', '… đ', '… đ', 'Đủ', 'Xem'], ['Mục B', '…', '…', '… đ', '… đ', 'Dưới ngưỡng', 'Xem']]),
            'stats': (['Từ ngày', 'Đến ngày', 'Xem'], ['Ngày', 'Số đơn', 'Doanh thu', 'Khấu trừ', 'Thực nhận'],
                      [['Ngày A', '…', '… đ', '… đ', '… đ'], ['Ngày B', '…', '… đ', '… đ', '… đ']]),
        }[layout]
        if layout == 'adminproducts':
            c.action(x, 207, 185, 'Thêm sản phẩm')
        if filters:
            c.row(x, 261, w, filters, 54 if layout == 'adminorders' else 46, 'bar', 15)
        if layout == 'adminorders':
            c.box(x, 331, w, 40, 'Nhóm trạng thái đơn', 'bar')
        if layout == 'stats':
            c.text(x, 333, w, 'Doanh thu theo ngày, chia theo kênh')
        c.table(x, 387 if layout != 'stock' else 225, w, headings, rows, 15)
        if layout == 'stats':
            c.text(x, 549, w, 'Theo kênh bán')
            c.table(x, 588, w, ['Kênh', 'Số đơn', 'Doanh thu', 'Tỉ trọng'], [['Kênh mẫu', '…', '… đ', '… %']])
            c.text(x, 701, w, 'Theo phương thức thanh toán')
            c.table(x, 742, w, ['Phương thức', 'Số đơn', 'Số tiền'], [['Phương thức mẫu', '…', '… đ']])
        elif layout != 'stock':
            c.box(x, 541, w, 36, 'Phân trang', 'text', 16, 'right')
    elif layout == 'adminorder':
        c.row(x, 212, w, ['Thông tin khách', 'Kênh / trạng thái', 'Tiền thanh toán'], kind='bar')
        c.text(x, 277, 385, 'Món trong đơn')
        c.table(x, 317, 385, ['Món', 'Đơn giá', 'SL', 'Thành tiền'], [['Món A', '… đ', '1', '… đ']], 15)
        c.text(x, 427, 385, 'Tiến trình đơn hàng')
        c.box(x, 468, 385, 110, 'Thời điểm · Trạng thái\nThời điểm · Trạng thái', size=17)
        c.text(628, 277, 246, 'Xử lý đơn')
        c.note(628, 317, 246, 'Nhận đơn / Sẵn sàng / Xác nhận tiền', 90)
        c.note(628, 424, 246, 'Người giao / Cập nhật kết quả giao', 84)
        c.note(628, 525, 246, 'Huỷ / Kết thúc / Hoàn tiền theo điều kiện', 84)
    elif layout == 'pos':
        c.row(x, 211, w, ['Đơn 1', 'Đơn 2', 'Thêm tab đơn'], kind='bar')
        c.row(x, 276, 336, ['Tìm món', 'Danh mục'])
        for y in (340, 467, 594):
            c.cards(x, y, 336, ['Tên món · Giá', 'Tên món · Giá'], 112)
        c.text(579, 270, 295, 'Giỏ đơn đang soạn')
        c.box(579, 315, 295, 45, 'Tên tab · Xoá hết món', 'bar')
        c.fields(579, 379, 295, ['Kênh bán', 'Số điện thoại khách', 'Tên khách', 'Ghi chú đơn'], 60)
        c.note(579, 624, 295, 'Mã đơn sàn (khi ghi đơn sàn)', 44)
        c.box(579, 683, 295, 90, 'Dòng món / số lượng / giá\nTổng tiền', size=17)
        c.action(579, 790, 295, 'Lưu đơn')
    elif layout == 'adminform':
        c.text(x, 211, 391, 'Thông tin món')
        c.fields(x, 255, 391, ['Tên sản phẩm *', 'Mã món / đường dẫn', 'Danh mục / trạng thái', 'Giá bán trên website *', 'Mô tả'], 63)
        c.note(x, 578, 391, 'Thành phần nếu là combo', 48)
        c.box(x, 641, 391, 62, 'Nhóm lựa chọn  ·  Thêm nhóm')
        c.text(638, 211, 236, 'Ảnh sản phẩm')
        c.image(638, 255, 236, 184, 'ảnh sản phẩm')
        c.box(638, 454, 236, 72, 'Chọn ảnh / bỏ ảnh', size=17)
        c.box(638, 545, 236, 78, 'Giá riêng trên sàn / nhãn', size=17)
        c.action(x, 736, 232, 'Lưu sản phẩm')
    else:
        if layout == 'delivery':
            c.action(x, 210, 231, 'Bắt đầu / Kết thúc ca')
            c.cards(x, 273, w, ['Trạng thái ca', 'Đơn đang cầm', 'COD đang giữ'], 76, False)
            c.note(x, 367, w, 'Nếu COD đang giữ vượt ngưỡng: nhắc nộp tiền ở quầy.')
            c.text(x, 433, w, 'Đơn được phân công')
            y = 481
        else:
            y = 222
        c.box(x, y, w, 120, 'Mã đơn · Trạng thái\nNgười nhận · Gọi điện · Địa chỉ\nTóm tắt món · Tiền cần thu')
        c.note(x, y+137, w, 'Tuỳ trạng thái: Đã lấy hàng / Giao thành công / Báo giao thất bại', 59)
        if layout == 'deliveryshow':
            c.text(x, y+218, w, 'Món trong đơn')
            c.table(x, y+264, w, ['Món', 'SL'], [['Món A', '1'], ['Món B', '2']])
        else:
            c.note(x, y+217, w, 'Trạng thái rỗng: Chưa có đơn nào được phân công.')


HEIGHT = dict(home=1110, menu=852, product=882, cart=646, checkout=929, order=787, deals=722,
              news=842, article=884, contact=862, login=660, register=932, sent=476,
              forgot=574, reset=660, password=500, profile=980, history=610, address=797, points=868,
              dashboard=820, adminorders=610, adminproducts=610, stock=576, stats=912, adminorder=650,
              pos=867, adminform=812, delivery=777, deliveryshow=667)


def diagram(screen):
    group, code, title, _, _, layout, _ = screen
    narrow = layout.endswith('-mobile')
    layout = layout.removesuffix('-mobile')
    c = Canvas(f'{code} · {title}', 428 if narrow else 920, HEIGHT[layout])
    c.box(10, 8, c.width-20, c.height-18, kind='frame')
    c.text(24, 17, c.width-48, f'{code} · {title}', 22 if narrow else 25, 46)
    if group == 'web':
        web(c, layout, title)
    elif group == 'tai-khoan':
        account(c, layout, title)
    elif group in ('admin', 'giao-hang'):
        admin(c, group, layout, title)
    else:
        auth(c, layout, narrow)
    return c.page


def draw_files(screens):
    OUT.mkdir(parents=True, exist_ok=True)
    groups = defaultdict(list)
    for screen in screens:
        groups[screen[0]].append(diagram(screen))
    for group, pages in groups.items():
        root = ET.Element('mxfile', host='app.diagrams.net', compressed='false', pages=str(len(pages)))
        root.extend(pages)
        ET.indent(root, space='  ')
        path = OUT / f'{group}.drawio'
        ET.ElementTree(root).write(path, encoding='utf-8', xml_declaration=True)
        yield group, path, len(pages)


def intro_blocks(intro):
    for line in intro.splitlines():
        line = line.replace('`', '')
        if line.startswith('## '):
            yield True, line[3:]
        elif line and not line.startswith('# '):
            yield False, '• '+line[2:] if line.startswith('- ') else line


def export_drawio(path, target, count):
    from bao_cao_pdf import DRAWIO, fitz
    cmd = [DRAWIO, '-x', '-f', 'pdf', '-a', '--crop', '-o', str(target), str(path)]
    result = subprocess.run(cmd, capture_output=True, timeout=180)
    if not target.is_file():
        raise RuntimeError(f'Draw.io không xuất được {path.name}: {result.stderr.decode(errors="replace")}')
    doc = fitz.open(target)
    if len(doc) != count or any(not page.get_text().strip() for page in doc):
        doc.close()
        raise RuntimeError(f'Sai số trang hoặc có trang trống: {path.name}')
    return doc


def report_pdf(intro, screens, sources, folder):
    from bao_cao_pdf import BODY, FONTS, fitz, prepare_fonts

    prepare_fonts(folder)
    pdf = fitz.open()
    pdf.set_metadata({'title': TITLE, 'subject': 'Tiệm Ăn Vặt — wireframe', 'creator': 'xuat_uiux.py'})

    l, r = 2.5*72/2.54, 19*72/2.54
    ink = tuple(int(INK[i:i+2], 16)/255 for i in (1, 3, 5))
    fonts = {k: fitz.Font(fontfile=FONTS[k]) for k in ('tr', 'tb')}

    def paragraph(page, y, text, size=BODY, bold=False):
        key = 'tb' if bold else 'tr'
        out, current = [], ''
        for word in text.split():
            trial = (current+' '+word).strip()
            if current and fonts[key].text_length(trial, fontsize=size) > r-l:
                out.append(current)
                current = word
            else:
                current = trial
        out.append(current)
        for line in out:
            page.insert_text((l, y), line, fontname=key, fontfile=FONTS[key], fontsize=size, color=ink)
            y += size*1.22
        return y

    def new_page():
        page = pdf.new_page(width=595.276, height=841.89)
        num = str(len(pdf))
        page.insert_text(((page.rect.width-fonts['tr'].text_length(num, fontsize=11))/2, 808), num,
                         fontname='tr', fontfile=FONTS['tr'], fontsize=11, color=ink)
        return page

    page = new_page()
    y = paragraph(page, 88, TITLE, 28, True)
    y = paragraph(page, y+9, 'Tiệm Ăn Vặt · Wireframe từ prototype hiện có', 16)
    for heading, text in intro_blocks(intro):
        y = paragraph(page, y+(14 if heading else 6), text, 15 if heading else BODY, heading)
    assert y < 780, y
    page = new_page()
    paragraph(page, 76, 'Tra cứu hình theo nhóm', 22, True)
    y = 112
    for group, label in GROUPS.items():
        indices = [i for i, screen in enumerate(screens, 3) if screen[0] == group]
        y = paragraph(page, y, label, 16, True)
        line = f'{group}.drawio · Trang báo cáo {indices[0]}' + (f'–{indices[-1]}' if len(indices)>1 else '')
        y = paragraph(page, y+3, line)+22

    offsets = defaultdict(int)
    toc = [[1, 'Phạm vi và phương pháp', 1], [1, 'Tra cứu hình theo nhóm', 2]]
    for i, screen in enumerate(screens, 1):
        group, code, title, route, view, _, note = screen
        source = sources[group]
        index = offsets[group]
        offsets[group] += 1
        drawing = source[index]
        assert code in drawing.get_text(), (group, code)
        page = new_page()
        if index == 0:
            toc.append([1, GROUPS[group], page.number+1])
        toc.append([2, f'{code} · {title}', page.number+1])
        header = f'{code} · {title}'
        lines = [f'Nhóm: {GROUPS[group]}  ·  Tệp: {group}.drawio', f'Đường dẫn: {route}', f'View: app/Views/{view}.php']
        y = paragraph(page, 77, header, 21, True)+6
        for text in lines:
            y = paragraph(page, y, text, 12)
        ratio = drawing.rect.width/drawing.rect.height
        w = min(r-l, 484*ratio)
        h = w/ratio
        left = (l+r-w)/2
        top = y+12
        page.show_pdf_page(fitz.Rect(left, top, left+w, top+h), source, index)
        caption = f'Hình {i}. Khung giao diện {title.lower()} ({code}).'
        y = paragraph(page, top+h+23, caption, 12, True)
        y = paragraph(page, y+7, note)
        assert y < 780, (code, y)

    pdf.set_toc(toc)
    pdf.save(REPORT / f'{STEM}.pdf', garbage=4, deflate=True)
    pdf.close()


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--drawio-only', action='store_true')
    args = parser.parse_args()
    intro, screens = read_source()
    files = list(draw_files(screens))
    if not args.drawio_only:
        REPORT.mkdir(parents=True, exist_ok=True)
        with tempfile.TemporaryDirectory(prefix='uiux-') as temp:
            folder = Path(temp)
            sources = {}
            try:
                for group, path, count in files:
                    sources[group] = export_drawio(path, folder/f'{group}.pdf', count)
                report_pdf(intro, screens, sources, folder)
            finally:
                for source in sources.values():
                    source.close()
    print(f'{len(screens)} wireframes / {len(files)} Draw.io files')


if __name__ == '__main__':
    main()
