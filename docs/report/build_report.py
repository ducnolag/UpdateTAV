# -*- coding: utf-8 -*-
"""Sinh file báo cáo Word. Chạy:  python docs/report/build_report.py
Nội dung từng chương nằm trong các hàm bên dưới; mỗi khi làm xong một mô-đun thì bổ sung phần tương ứng.
File Word được SINH LẠI mỗi lần chạy, nên mọi sửa chữa nội dung cần làm ở file này (hoặc báo lại để cập nhật)."""
import io
import json
import os
import re
import sys

sys.path.insert(0, os.path.dirname(__file__))
from docx_helpers import Report  # noqa: E402
import figures  # noqa: E402

HERE = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.dirname(os.path.dirname(HERE))
IMG = os.path.join(HERE, 'img')
DIAGRAM = os.path.join(ROOT, 'docs', 'diagrams')
OUT = os.path.join(ROOT, 'docs', 'BaoCao-LapTrinhWeb.docx')

PROJECT = 'XÂY DỰNG WEBSITE BÁN HÀNG VÀ QUẢN LÝ CỬA HÀNG ĐỒ ĂN VẶT'
SHOP = 'Tiệm Ăn Vặt Ngon Nhất Thế Giới'

r = Report()


def img(name):
    return os.path.join(IMG, name)


def diagram(name):
    return os.path.join(DIAGRAM, name)


# Tài liệu tham khảo: tiếng Việt trước, tiếng Anh sau; trong mỗi nhóm xếp theo tên tác giả / tổ chức.
# Số thứ tự [n] được đánh tự động theo đúng thứ tự này; trong bài dùng cite('khoá') để số luôn khớp danh mục.
REFERENCES = [
    ('Tiếng Việt', [
        ('napas', 'Công ty Cổ phần Thanh toán Quốc gia Việt Nam (NAPAS), Đặc tả mã VietQR cho dịch vụ chuyển nhanh '
                  'NAPAS 247, https://vietqr.net, truy cập tháng 11/2026.'),
        ('sepay', 'SePay, Tài liệu tích hợp webhook SePay, https://docs.sepay.vn, truy cập tháng 11/2026.'),
    ]),
    ('Tiếng Anh', [
        ('cloudinary', 'Cloudinary, Upload API Reference, https://cloudinary.com/documentation/image_upload_api_reference, '
                       'truy cập tháng 11/2026.'),
        ('emvco', 'EMVCo, EMV QR Code Specification for Payment Systems: Merchant-Presented Mode, Version 1.1, EMVCo LLC, 2020.'),
        ('fowler', 'Martin Fowler, Patterns of Enterprise Application Architecture, Addison-Wesley, 2002.'),
        ('google', 'Google, Using OAuth 2.0 to Access Google APIs, https://developers.google.com/identity/protocols/oauth2, '
                   'truy cập tháng 11/2026.'),
        ('rfc6749', 'Dick Hardt (biên tập), The OAuth 2.0 Authorization Framework (RFC 6749), Internet Engineering Task Force, 2012.'),
        ('unslop', 'heydamir, unslop, GitHub, 2026.'),
        ('taste', 'Leonxlnx, taste-skill, GitHub, 2026.'),
        ('mariadb', 'MariaDB Foundation, MariaDB Server Documentation, https://mariadb.com/kb/en/documentation/, truy cập tháng 11/2026.'),
        ('owasp', 'OWASP Foundation, OWASP Top 10:2021, https://owasp.org/Top10/, 2021.'),
        ('impeccable', 'pbakaus, impeccable, GitHub, 2026.'),
        ('php', 'The PHP Group, PHP Manual, https://www.php.net/manual/, truy cập tháng 11/2026.'),
        ('plantuml', 'PlantUML, PlantUML Language Reference Guide, https://plantuml.com, truy cập tháng 11/2026.'),
    ]),
]
REF_NO = {key: n for n, key in enumerate((k for _, refs in REFERENCES for k, _ in refs), 1)}


def cite(*keys):
    return ', '.join(f'[{REF_NO[k]}]' for k in keys)


def snippet(rel_path, function_name):
    """Trích nguyên văn một phương thức PHP từ mã nguồn để báo cáo luôn khớp với code thật."""
    src = io.open(os.path.join(ROOT, rel_path), encoding='utf-8').read().split('\n')
    start = next(i for i, line in enumerate(src) if re.search(r'function\s+' + re.escape(function_name) + r'\s*\(', line))
    indent = len(src[start]) - len(src[start].lstrip())
    end = next(i for i in range(start + 1, len(src)) if src[i].startswith(' ' * indent + '}'))
    return '\n'.join(line[indent:] for line in src[start:end + 1])


def scenario(title, code, actor, pre, post, main, alt):
    r.table(f'Kịch bản ca sử dụng {title}', ['Mục', 'Nội dung'], [
        ['Mã ca sử dụng', code],
        ['Tác nhân', actor],
        ['Tiền điều kiện', pre],
        ['Hậu điều kiện', post],
        ['Luồng chính', '\n'.join(f'{i}. {s}' for i, s in enumerate(main, 1))],
        ['Luồng ngoại lệ', '\n'.join(alt)],
    ], widths=[3.5, 12.5])


def tests(caption, rows):
    r.table(caption, ['Mã', 'Ca kiểm thử', 'Kết quả mong đợi', 'Kết quả'], rows, widths=[1.5, 6.3, 6.4, 1.8], font_size=11)


def make_figures():
    """Cắt, ghép ảnh chụp màn hình (ảnh gốc trong img/ giữ nguyên) thành các hình bc-*.png cho báo cáo."""
    def i(n):
        return img(n)
    if not os.path.exists(i('trang-chu.png')):
        return
    figures.row(i('bc-trang-chu-truoc-sau.png'), [(i('truoc-trang-chu.png'), 0, 2400), (i('trang-chu.png'), 0, 2400)])
    figures.row(i('bc-trang-chu-mobile.png'), [(i('trang-chu-mobile.png'), 0, 1688), (i('trang-chu-mobile.png'), 1688, 1688),
                                               (i('trang-chu-mobile.png'), 3376, 1688)])
    figures.row(i('bc-thuc-don-truoc-sau.png'), [(i('truoc-san-pham.png'), 0, 2100), (i('san-pham.png'), 0, 2100)])
    figures.row(i('bc-chi-tiet-truoc-sau.png'), [(i('truoc-chi-tiet.png'), 0, 2000), (i('chi-tiet-san-pham.png'), 0, 2000)])
    figures.row(i('bc-mobile-mua-hang.png'), [(i('chi-tiet-san-pham-mobile.png'), 0, 844), (i('gio-hang-mobile.png'), 0, 1250),
                                              (i('them-nhanh.png'), 0, 844)])
    figures.grid(i('bc-tai-khoan.png'), [[(i('dang-nhap.png'), 0, 900), (i('dang-ky.png'), 0, 900)],
                                         [(i('quen-mat-khau.png'), 0, 900), (i('dat-lai-mat-khau.png'), 0, 900)]])
    figures.crop(i('bc-danh-gia.png'), i('chi-tiet-san-pham.png'), 2200, 330)
    figures.crop(i('bc-chi-tiet-tin.png'), i('chi-tiet-tin.png'), 0, 1700)
    figures.crop(i('bc-khuyen-mai.png'), i('khuyen-mai.png'), 0, 1700)


# =====================================================================================
# PHẦN ĐẦU
# =====================================================================================
def cover(inner=False):
    r.p('HỌC VIỆN NGÂN HÀNG', align='center', bold=True, size=14, after=0)
    r.p('KHOA CÔNG NGHỆ THÔNG TIN VÀ KINH TẾ SỐ', align='center', bold=True, size=14, after=0)
    r.p('----------------', align='center', after=60)
    r.p('BÁO CÁO BÀI TẬP LỚN', align='center', bold=True, size=20, after=6)
    r.p('HỌC PHẦN: LẬP TRÌNH WEB', align='center', bold=True, size=16, after=48)
    r.p('ĐỀ TÀI:', align='center', bold=True, size=14, after=6)
    r.p(PROJECT, align='center', bold=True, size=18, after=72)
    r.p('Giảng viên hướng dẫn: ..............................................', align='left', size=14, after=6)
    r.p('Mã lớp học phần: ......................................................', align='left', size=14, after=6)
    r.p('Nhóm sinh viên thực hiện: ........................................', align='left', size=14, after=6)
    if inner:
        r.table(None, ['STT', 'Họ và tên', 'Mã sinh viên'],
                [[i, '', ''] for i in range(1, 6)], widths=[1.5, 9, 5])
    r.p('', after=96 if not inner else 24)
    r.p('HÀ NỘI – 2026', align='center', bold=True, size=14)


def front_matter():
    cover()
    r.page_break()
    cover(inner=True)

    r.new_numbered_section('lowerRoman')
    r.front_title('THÔNG TIN CHUNG')
    for line in ('Tên đề tài: ' + PROJECT.capitalize(), 'Đơn vị triển khai: ' + SHOP,
                 'Ngày bắt đầu: 19/11/2026', 'Ngày kết thúc: 20/12/2026',
                 'Họ và tên sinh viên – Mã sinh viên: (xem danh sách thành viên ở trang bìa lót)',
                 'Người hướng dẫn: ', 'Ngày nộp báo cáo: '):
        r.p(line, align='left')

    r.page_break()
    r.front_title('MỨC ĐỘ ĐÓNG GÓP CỦA CÁC THÀNH VIÊN')
    r.table('Phân công công việc và mức độ đóng góp', ['STT', 'Mã SV', 'Họ tên', 'Công việc', 'Đóng góp'], [
        [1, '', '', 'Lõi MVC (Router, Middleware, Session, CSRF), mô-đun tài khoản, triển khai', ''],
        [2, '', '', 'Mô-đun sản phẩm, danh mục, tìm kiếm, đánh giá', ''],
        [3, '', '', 'Mô-đun giỏ hàng, đặt hàng, thanh toán, khuyến mãi, điểm thưởng', ''],
        [4, '', '', 'Trang quản trị, thống kê, bán tại quầy, tổng kết sàn, kho', ''],
        [5, '', '', 'Tin tức, liên hệ, trợ lý trả lời tự động, banner, kiểm thử, tổng hợp báo cáo', ''],
    ], widths=[1.2, 2.3, 3.5, 7.5, 2])
    r.todo('nhóm điền họ tên, mã sinh viên và tỷ lệ đóng góp của từng thành viên')

    r.page_break()
    r.front_title('LỜI CAM ĐOAN')
    r.p('Nhóm chúng em xin cam đoan kết quả đạt được trong báo cáo là sản phẩm nghiên cứu, tìm hiểu của chúng em. '
        'Trong toàn bộ nội dung của báo cáo, những điều được trình bày hoặc là của nhóm chúng em tìm hiểu hoặc là được '
        'tổng hợp từ nhiều nguồn tài liệu. Tất cả các tài liệu tham khảo đều có xuất xứ rõ ràng và được trích dẫn hợp pháp.')
    r.p('Chúng em xin hoàn toàn chịu trách nhiệm và chịu mọi hình thức kỷ luật theo quy định cho lời cam đoan của mình.')
    r.p('NHÓM SINH VIÊN THỰC HIỆN', align='right', bold=True)

    r.page_break()
    r.front_title('LỜI CẢM ƠN')
    r.p('Chúng em xin cảm ơn giảng viên học phần Lập trình Web đã hướng dẫn và góp ý cho nhóm trong suốt thời gian làm '
        'đề tài. Chúng em cũng cảm ơn chủ ' + SHOP + ' đã dành thời gian kể cho nhóm nghe cách tiệm nhận đơn, tính khuyến '
        'mãi, nhập hàng và cộng doanh thu cuối ngày. Nhờ những buổi trao đổi đó, nhóm em mới biết hệ thống cần làm gì và '
        'không cần làm gì.')
    r.p('Thời gian làm đề tài ngắn và kinh nghiệm của chúng em còn ít, nên báo cáo chắc chắn còn chỗ chưa ổn. Nhóm em '
        'mong nhận được góp ý của thầy cô.')

    r.page_break()
    r.front_title('MỤC LỤC')
    r.toc('TOC \\o "1-3" \\h \\z \\u')
    r.page_break()
    r.front_title('DANH MỤC BẢNG BIỂU')
    r.toc('TOC \\h \\z \\c "Bảng"')
    r.page_break()
    r.front_title('DANH MỤC HÌNH VẼ, ĐỒ THỊ')
    r.toc('TOC \\h \\z \\c "Hình"')
    r.page_break()
    r.front_title('DANH MỤC CÁC CHỮ VIẾT TẮT')
    r.table('Các chữ viết tắt', ['STT', 'Chữ viết tắt', 'Ý nghĩa'], [
        [1, 'API', 'Application Programming Interface: giao diện lập trình để hai phần mềm trao đổi dữ liệu'],
        [2, 'CDN', 'Content Delivery Network: mạng phân phối nội dung'],
        [3, 'CLS', 'Cumulative Layout Shift: chỉ số đo mức xô lệch bố cục khi trang đang tải'],
        [4, 'COD', 'Cash On Delivery: thanh toán khi nhận hàng'],
        [5, 'CSDL', 'Cơ sở dữ liệu'],
        [6, 'CSP', 'Content Security Policy: chính sách giới hạn nguồn script, ảnh, phông mà trang được tải'],
        [7, 'CSRF', 'Cross-Site Request Forgery: tấn công giả mạo yêu cầu từ trang khác'],
        [8, 'JSON', 'JavaScript Object Notation: định dạng dữ liệu dạng văn bản dùng cho các API'],
        [9, 'LCP', 'Largest Contentful Paint: thời điểm phần nội dung lớn nhất của trang hiện ra'],
        [10, 'MVC', 'Model – View – Controller: mô hình tách dữ liệu, giao diện và điều khiển'],
        [11, 'OAuth', 'Giao thức uỷ quyền, dùng cho đăng nhập bằng Google'],
        [12, 'PDO', 'PHP Data Objects: lớp truy cập CSDL của PHP'],
        [13, 'POS', 'Point Of Sale: màn hình bán hàng tại quầy'],
        [14, 'QR', 'Quick Response: mã vạch hai chiều, dùng cho chuyển khoản VietQR'],
        [15, 'SEO', 'Search Engine Optimization: tối ưu để công cụ tìm kiếm hiểu và hiển thị trang'],
        [16, 'SMTP', 'Simple Mail Transfer Protocol: giao thức gửi thư điện tử'],
        [17, 'SQL', 'Structured Query Language: ngôn ngữ truy vấn CSDL'],
        [18, 'UC', 'Use case: ca sử dụng'],
        [19, 'URL', 'Uniform Resource Locator: địa chỉ trang web'],
        [20, 'XSS', 'Cross-Site Scripting: tấn công chèn mã script vào trang'],
    ], widths=[1.5, 3.5, 11])


# =====================================================================================
# MỞ ĐẦU
# =====================================================================================
def introduction():
    r.new_numbered_section('decimal')
    r.h1('MỞ ĐẦU', new_page=False)
    r.h3('1. Lý do chọn đề tài')
    r.p('Phần lớn quán ăn nhỏ hiện nay nhận đơn qua ShopeeFood, GrabFood hay Xanh SM. Các ứng dụng này mang khách tới '
        'nhanh, nhưng mỗi đơn bị trừ hoa hồng, còn dữ liệu khách và đơn hàng thì nằm ở từng ứng dụng riêng. Muốn biết hôm '
        'nay bán được bao nhiêu, chủ quán phải mở từng nơi ra cộng lại.')
    r.p(SHOP + ' là một tiệm đang bán thật ở ngõ Trung Tiền, phường Khâm Thiên, quận Đống Đa, Hà Nội. Tiệm bán mì cay, mì trộn, đồ ăn vặt '
        'và đồ uống tại quầy và trên cả ba ứng dụng kể trên. Ở học phần Thiết kế Web, nhóm em đã làm giao diện website cho '
        'tiệm, nhưng đó mới là trang tĩnh: sản phẩm đọc từ một tệp JSON, giỏ hàng và tài khoản lưu trong trình duyệt, đặt '
        'hàng xong không có đơn nào được ghi lại. Vì vậy chúng em chọn làm tiếp phần phía máy chủ bằng PHP và MySQL để '
        'website dùng được thật, đồng thời đáp ứng yêu cầu của học phần Lập trình Web.')
    r.h3('2. Mục đích của đề tài')
    r.p('Mục đích đầu tiên là để khách đặt món trực tiếp trên website của tiệm: xem thực đơn, đặt hàng, thanh toán và '
        'theo dõi đơn. Thứ hai, chủ tiệm cần một trang quản trị để quản lý món, giá, khuyến mãi, đơn hàng, nhân viên, nhập '
        'hàng và tồn kho mà không phải nhờ người biết lập trình. Thứ ba, doanh thu của website, quầy và ba sàn cần được gom '
        'về một chỗ. Với nhóm em, đề tài cũng là dịp để tự tay làm những phần mà học phần yêu cầu: tổ chức mã theo MVC, '
        'làm việc với CSDL, quản lý phiên và bảo mật ứng dụng web.')
    r.h3('3. Phạm vi của đề tài')
    r.p('Hệ thống phục vụ bốn nhóm người dùng: khách vãng lai, thành viên, nhân viên và chủ cửa hàng. Về nghiệp vụ, đề tài '
        'gồm bán hàng trực tuyến trong ba quận tiệm nhận giao (Đống Đa, Hoàn Kiếm, Hai Bà Trưng), bán tại quầy, tổng kết '
        'doanh thu các sàn, nhập hàng và kiểm kho, quản lý nhân viên, tin tức và liên hệ.')
    r.p('Về kỹ thuật, nhóm em dùng PHP 8 thuần theo mô hình MVC có thêm hai lớp Service và Repository, CSDL MariaDB, cùng '
        'HTML, CSS và JavaScript. Khi phát triển, hệ thống chạy trên XAMPP; khi triển khai sẽ chạy trên một gói hosting PHP. '
        'Đề tài không làm ứng dụng di động, không làm chấm công, và không kết nối tự động với các sàn, vì các sàn chỉ mở '
        'giao diện lập trình cho đối tác đã ký hợp đồng.')
    r.h3('4. Kết cấu của đề tài')
    r.p('Ngoài phần Mở đầu, Kết luận và Tài liệu tham khảo, báo cáo có ba chương. Chương 1 giới thiệu bài toán, các giải '
        'pháp đã cân nhắc, kế hoạch làm và kết quả khảo sát quy trình của tiệm. Chương 2 phân tích và thiết kế hệ thống '
        'theo hướng đối tượng: ca sử dụng, kịch bản, biểu đồ hoạt động, tuần tự, lớp, thiết kế giao diện, CSDL và giả mã '
        'cho các chức năng khó. Chương 3 trình bày việc xây dựng từng mô-đun, công nghệ, quy trình làm việc của nhóm, kết '
        'quả kiểm thử và phần tự đánh giá.')


# =====================================================================================
# CHƯƠNG 1
# =====================================================================================
def chapter1():
    r.h1('CHƯƠNG 1. TÌM HIỂU BÀI TOÁN')
    r.h2('1.1. Giới thiệu bài toán')
    r.h3('1.1.1. Lý do chọn bài toán')
    r.p(SHOP + ' có 99 món chia thành năm nhóm: mì cay, mì trộn, đồ ăn vặt, đồ ăn kèm và đồ uống. Tiệm bán tại quầy và '
        'nhận đơn qua ba ứng dụng giao đồ ăn. Khi nói chuyện với chủ tiệm, nhóm em ghi lại ba điều chủ tiệm thấy bất tiện nhất.')
    r.p('Điều đầu tiên là phí. Mỗi đơn trên ứng dụng bị trừ hoa hồng, nên giá trên ứng dụng phải để cao hơn giá tại quầy. '
        'Tiệm muốn có một kênh riêng để khách quen đặt thẳng với giá tốt hơn. Điều thứ hai là số liệu bị chia nhỏ: đơn '
        'tại quầy ghi sổ, đơn của mỗi sàn nằm trong ứng dụng của sàn đó, cuối ngày chủ tiệm phải mở từng nơi để cộng. Điều '
        'thứ ba là việc nhập hàng và tồn kho nguyên liệu vẫn ghi tay, khi số đếm không khớp thì khó biết lệch ở đâu.')
    r.p('Trước đây tiệm đã thử dựng website trên Sapo. Phần bán hàng cơ bản chạy ổn, nhưng tiệm phải trả phí hằng tháng, '
        'nhiều tính năng phải mua thêm ứng dụng, và cách tính khuyến mãi theo khung giờ của tiệm không cấu hình được. Đó '
        'là lý do nhóm em chọn tự viết hệ thống.')

    r.h3('1.1.2. Đề xuất các giải pháp thực hiện')
    r.table('So sánh các giải pháp', ['Tiêu chí', 'Chỉ bán qua sàn', 'Thuê nền tảng có sẵn (Sapo)', 'Tự xây dựng website (đề xuất)'], [
        ['Chi phí', 'Phí hoa hồng trên từng đơn', 'Phí thuê hàng tháng và phí ứng dụng mở rộng', 'Phí hosting và tên miền'],
        ['Dữ liệu khách hàng', 'Thuộc về sàn', 'Thuộc về cửa hàng', 'Thuộc về cửa hàng'],
        ['Tuỳ biến nghiệp vụ', 'Không', 'Giới hạn theo nền tảng', 'Theo đúng quy trình của cửa hàng'],
        ['Gộp số liệu nhiều kênh', 'Không', 'Có, qua tích hợp trả phí', 'Có: chủ cửa hàng nhập tổng kết theo ngày'],
        ['Công sức ban đầu', 'Thấp', 'Thấp', 'Cao, do nhóm tự phát triển'],
    ], widths=[3.2, 3.6, 4.6, 4.6])
    r.p('Nhóm em chọn cách thứ ba: tự viết website bằng PHP thuần theo mô hình MVC, dùng MySQL/MariaDB. Tiệm vẫn bán '
        'trên các sàn như cũ, còn website là kênh bán trực tiếp và là nơi gom số liệu của mọi kênh.')

    r.h3('1.1.3. Đánh giá tính khả thi của hệ thống')
    r.p('Về kỹ thuật, PHP và MySQL chạy được trên hầu hết các gói hosting giá rẻ. Cả nhóm đã học HTML, CSS, JavaScript '
        'và có sẵn giao diện từ học phần trước. Những phần cần dịch vụ ngoài như đăng nhập Google, gửi thư hay mã VietQR '
        'đều có tài liệu công khai.')
    r.p('Về chi phí, tiệm chỉ phải trả tiền hosting và tên miền, thấp hơn phí thuê nền tảng, và đơn đặt qua website không '
        'mất hoa hồng. Về vận hành, tiệm nhỏ và chủ tiệm trực tiếp quản lý, nên trang quản trị được làm gọn: xác nhận một '
        'đơn hay nhập tổng kết một sàn chỉ mất vài lần bấm.')
    r.p('Về thời gian, nhóm có năm người và khoảng bốn tuần rưỡi. Chúng em chia chức năng thành hai đợt. Đợt 1 là những gì '
        'tiệm cần để bán hàng và quản lý hằng ngày, phải xong trong thời gian làm đề tài. Đợt 2 gồm nhập đơn sàn hàng loạt '
        'và xếp ca, để làm sau.')

    r.h3('1.1.4. Lập kế hoạch thực hiện')
    r.table('Kế hoạch thực hiện đề tài', ['Giai đoạn', 'Thời gian', 'Công việc', 'Kết quả'], [
        ['1. Khởi động', '19/11 – 22/11', 'Khảo sát cửa hàng, chốt chức năng, tạo kho mã nguồn, cài môi trường',
         'Danh sách chức năng, kế hoạch'],
        ['2. Phân tích, thiết kế', '23/11 – 29/11', 'Vẽ các biểu đồ, thiết kế CSDL, dựng khung MVC, chuyển giao diện sang PHP',
         'Tài liệu thiết kế, CSDL, khung ứng dụng'],
        ['3. Phía khách hàng', '30/11 – 06/12', 'Tài khoản, sản phẩm, giỏ hàng, đặt hàng, thanh toán',
         'Khách đặt được hàng'],
        ['4. Quản trị và cửa hàng', '07/12 – 13/12', 'Trang quản trị, khuyến mãi, bán tại quầy, tổng kết sàn, kho, thống kê',
         'Chủ cửa hàng vận hành được'],
        ['5. Hoàn thiện', '14/12 – 20/12', 'Kiểm thử, rà soát bảo mật, triển khai, hoàn thiện báo cáo',
         'Sản phẩm và báo cáo'],
    ], widths=[3.3, 2.8, 6.4, 3.5])
    r.p('Đây là kế hoạch lập lúc bắt đầu. Thực tế phần lõi xong sớm hơn nhiều, nhóm em ghi lại tiến độ thật ở mục 3.2.4.')

    r.h2('1.2. Tìm hiểu yêu cầu người dùng')
    r.h3('1.2.1. Kế hoạch xác định yêu cầu')
    r.table('Kế hoạch xác định yêu cầu người dùng', ['Phương pháp', 'Đối tượng', 'Nội dung thu thập'], [
        ['Phỏng vấn', 'Chủ cửa hàng', 'Cách nhận và xử lý đơn, cách tính khuyến mãi, cách nhập hàng, khó khăn hiện tại, mong muốn'],
        ['Quan sát', 'Hoạt động bán hàng tại quầy và trên ứng dụng của sàn', 'Các bước xử lý một đơn, thời gian, giấy tờ sử dụng'],
        ['Nghiên cứu tài liệu', 'Website cũ của cửa hàng trên nền tảng Sapo; website của các chuỗi đồ ăn nhanh',
         'Danh mục món, chính sách giao hàng, chương trình khuyến mãi, cách bố trí chức năng'],
        ['Kế thừa', 'Giao diện tĩnh nhóm đã làm ở học phần Thiết kế Web', 'Bố cục, màu sắc, nội dung các trang'],
    ], widths=[3, 5.5, 7.5])
    r.todo('nhóm bổ sung thông tin cụ thể: số nhân viên của tiệm, thời điểm các buổi phỏng vấn, ảnh hoặc biên bản phỏng vấn nếu có')

    r.h3('1.2.2. Các quy trình nghiệp vụ hiện tại')
    r.h4('a) Quy trình bán hàng tại quầy và qua sàn')
    r.table('Quy trình bán hàng hiện tại', ['Bước', 'Nội dung thực hiện', 'Người thực hiện', 'Hồ sơ, biểu mẫu'], [
        [1, 'Khách gọi món tại quầy, hoặc đơn mới xuất hiện trên ứng dụng nhà hàng của sàn', 'Khách hàng, sàn', 'Thực đơn; đơn trên ứng dụng'],
        [2, 'Xác nhận đơn, báo bếp chuẩn bị món', 'Nhân viên', 'Phiếu gọi món'],
        [3, 'Chế biến và đóng gói', 'Nhân viên bếp', ''],
        [4, 'Giao cho khách tại quầy hoặc giao cho tài xế của sàn', 'Nhân viên', 'Hoá đơn'],
        [5, 'Thu tiền (tại quầy) hoặc chờ sàn đối soát và chuyển tiền (đơn sàn)', 'Nhân viên, sàn', 'Bảng kê của sàn'],
        [6, 'Cuối ngày cộng doanh thu của quầy và của từng sàn', 'Chủ cửa hàng', 'Sổ ghi chép, báo cáo trên từng ứng dụng'],
    ], widths=[1.3, 7.2, 3.2, 4.3])
    r.h4('b) Quy trình đặt hàng trực tuyến trên website cũ')
    r.p('Trên website dựng bằng Sapo, khách chọn món, điền thông tin nhận hàng, chọn thanh toán khi nhận hàng, chuyển '
        'khoản qua mã QR tĩnh hoặc ví điện tử, rồi đặt đơn. Sau đó nhân viên gọi điện xác nhận. Với đơn chuyển khoản, khách '
        'gửi ảnh chụp màn hình giao dịch, nhân viên mở ứng dụng ngân hàng kiểm tra bằng tay. Tiệm chỉ giao trong ba quận '
        'Đống Đa, Hoàn Kiếm và Hai Bà Trưng.')
    r.h4('c) Quy trình nhập hàng và kiểm kho')
    r.table('Quy trình nhập hàng và kiểm kho hiện tại', ['Bước', 'Nội dung thực hiện', 'Người thực hiện', 'Hồ sơ, biểu mẫu'], [
        [1, 'Kiểm tra nguyên liệu sắp hết, lên danh sách cần mua', 'Chủ cửa hàng', 'Sổ ghi chép'],
        [2, 'Đặt hàng với nhà cung cấp, nhận hàng và thanh toán', 'Chủ cửa hàng', 'Hoá đơn của nhà cung cấp'],
        [3, 'Định kỳ đếm lại nguyên liệu, so với số đã ghi', 'Chủ cửa hàng, nhân viên', 'Sổ ghi chép'],
    ], widths=[1.3, 7.2, 3.2, 4.3])
    r.h4('d) Các chương trình khuyến mãi cửa hàng đang áp dụng')
    r.p('Tiệm đang chạy ba loại ưu đãi. Loại thứ nhất là mã giảm giá: giảm một số tiền khi đơn đạt ngưỡng, mã cho khách '
        'mới và mã miễn phí giao hàng. Loại thứ hai là giảm giá theo khung giờ cho một nhóm món, chẳng hạn đồ uống buổi '
        'chiều hay đồ ăn vặt sau 22 giờ 30. Loại thứ ba là mua món nhóm này được giảm món nhóm kia, cụ thể là mua mì được '
        'giảm nửa giá đồ uống. Ngoài ra tiệm muốn tích điểm và xếp hạng khách theo tổng chi tiêu.')

    r.h3('1.2.3. Đánh giá quy trình hiện tại và đề xuất cải tiến')
    r.table('Hạn chế của quy trình hiện tại và đề xuất cải tiến', ['Hạn chế', 'Đề xuất trong hệ thống mới'], [
        ['Xác nhận chuyển khoản thủ công qua ảnh chụp màn hình, chậm và dễ nhầm',
         'Mỗi đơn có mã VietQR riêng chứa sẵn số tiền và nội dung; hệ thống tự xác nhận khi tiền về và báo ngay cho khách'],
        ['Số liệu các kênh bán nằm rải rác', 'Mọi đơn đều gắn với một kênh bán; chủ cửa hàng nhập tổng kết từng sàn theo ngày, '
         'hệ thống nhắc khi còn thiếu và gộp vào báo cáo chung'],
        ['Khuyến mãi tính tay hoặc phụ thuộc ứng dụng trả phí', 'Chương trình khuyến mãi và mã giảm giá do chủ cửa hàng tự cấu hình, hệ thống tự tính'],
        ['Nhập hàng, tồn kho ghi sổ', 'Phiếu nhập hàng, sổ kho và phiếu kiểm kho trên hệ thống; tự trừ nguyên liệu khi bán; cảnh báo nguyên liệu sắp hết'],
        ['Giỏ hàng, tài khoản của bản giao diện cũ chỉ lưu trên trình duyệt', 'Tài khoản, giỏ hàng, đơn hàng lưu ở máy chủ; khách xem lại được trên mọi thiết bị'],
        ['Không phân quyền nhân viên', 'Mỗi nhân viên có tài khoản riêng theo vai trò; thao tác quan trọng được ghi nhật ký'],
    ], widths=[6.5, 9.5])
    r.p('Với hệ thống mới, một đơn trực tuyến đi qua các bước sau. Khách chọn món vào giỏ. Hệ thống kiểm tra khu vực giao, '
        'tính phí vận chuyển và áp khuyến mãi. Khách chọn cách thanh toán rồi đặt hàng. Nhân viên xác nhận, chuẩn bị và giao '
        'món. Khi đơn hoàn tất, khách được cộng điểm và kho tự trừ nguyên liệu. Khách vẫn tự huỷ được đơn khi tiệm chưa xác nhận.')


# =====================================================================================
# CHƯƠNG 2
# =====================================================================================
USE_CASES = [
    # (mã, tên, tác nhân, đợt)
    ('UC01', 'Xem trang chủ, giới thiệu, chính sách, hướng dẫn', 'Khách vãng lai', 1),
    ('UC02', 'Xem và lọc sản phẩm theo danh mục', 'Khách vãng lai', 1),
    ('UC03', 'Tìm kiếm sản phẩm', 'Khách vãng lai', 1),
    ('UC04', 'Xem chi tiết sản phẩm và đánh giá', 'Khách vãng lai', 1),
    ('UC05', 'Xem khuyến mãi, tin tức', 'Khách vãng lai', 1),
    ('UC06', 'Quản lý giỏ hàng', 'Khách vãng lai', 1),
    ('UC07', 'Đăng ký tài khoản', 'Khách vãng lai', 1),
    ('UC08', 'Gửi liên hệ, hỏi trợ lý trả lời tự động', 'Khách vãng lai', 1),
    ('UC09', 'Đăng nhập (mật khẩu hoặc tài khoản Google)', 'Thành viên', 1),
    ('UC10', 'Quên mật khẩu (mã xác nhận qua email), đổi mật khẩu', 'Thành viên', 1),
    ('UC11', 'Quản lý hồ sơ và sổ địa chỉ', 'Thành viên', 1),
    ('UC12', 'Đặt hàng (giao tận nơi hoặc đến lấy)', 'Thành viên', 1),
    ('UC13', 'Áp mã giảm giá', 'Thành viên', 1),
    ('UC14', 'Thanh toán (COD, chuyển khoản VietQR, quét mã QR MoMo của tiệm)', 'Thành viên', 1),
    ('UC15', 'Theo dõi đơn hàng, huỷ đơn chưa xác nhận, đặt lại đơn cũ', 'Thành viên', 1),
    ('UC16', 'Đánh giá món đã mua, bình luận tin tức', 'Thành viên', 1),
    ('UC17', 'Xem điểm, hạng thành viên và đổi điểm lấy mã giảm giá', 'Thành viên', 1),
    ('UC18', 'Xử lý đơn online (xác nhận, chuẩn bị, giao, hoàn tất, huỷ)', 'Nhân viên', 1),
    ('UC19', 'Xác nhận thanh toán thủ công, hoàn tiền', 'Nhân viên', 1),
    ('UC20', 'Tạo đơn tại quầy, in hoá đơn', 'Nhân viên', 1),
    ('UC21', 'Bật/tắt món hết hàng', 'Nhân viên', 1),
    ('UC22', 'Lập phiếu nhập hàng, phiếu kiểm kho', 'Nhân viên', 1),
    ('UC23', 'Quản lý sản phẩm, danh mục, lựa chọn, combo', 'Chủ cửa hàng', 1),
    ('UC24', 'Cập nhật giá hàng loạt, giá theo kênh bán', 'Chủ cửa hàng', 1),
    ('UC25', 'Quản lý mã giảm giá và chương trình khuyến mãi', 'Chủ cửa hàng', 1),
    ('UC26', 'Quản lý tin tức, bình luận, banner, pop-up', 'Chủ cửa hàng', 1),
    ('UC27', 'Quản lý khách hàng, điểm, hạng', 'Chủ cửa hàng', 1),
    ('UC28', 'Quản lý nhân viên và phân quyền', 'Chủ cửa hàng', 1),
    ('UC29', 'Quản lý nhà cung cấp, nguyên liệu, định mức, tồn kho', 'Chủ cửa hàng', 1),
    ('UC30', 'Nhập tổng kết doanh thu sàn theo ngày và đối soát', 'Chủ cửa hàng', 1),
    ('UC31', 'Cấu hình khu vực giao, phí vận chuyển, kênh bán, giờ mở cửa', 'Chủ cửa hàng', 1),
    ('UC32', 'Xem thống kê doanh thu, giá vốn, lãi gộp', 'Chủ cửa hàng', 1),
    ('UC33', 'Duyệt đánh giá, xem liên hệ, xem nhật ký thao tác', 'Chủ cửa hàng', 1),
    ('UC34', 'Nhập đơn sàn hàng loạt từ file; kết nối tự động với sàn', 'Chủ cửa hàng', 2),
    ('UC35', 'Xếp ca và chấm công', 'Chủ cửa hàng', 2),
]


def chapter2_analysis():
    r.h1('CHƯƠNG 2. PHÂN TÍCH VÀ THIẾT KẾ HỆ THỐNG')
    r.p('Nhóm em phân tích hệ thống theo hướng đối tượng và dùng UML để mô hình hoá. Các biểu đồ được viết dưới dạng văn '
        f'bản bằng PlantUML {cite("plantuml")} và lưu cùng mã nguồn trong thư mục `docs/diagrams`. Cách này giúp chúng em '
        'sửa biểu đồ ngay khi mã thay đổi, thay vì vẽ lại từ đầu bằng công cụ kéo thả.')

    # ---------------- 2.1
    r.h2('2.1. Xác định tác nhân và ca sử dụng')
    r.h3('2.1.1. Các tác nhân của hệ thống')
    r.table('Các tác nhân của hệ thống', ['Tác nhân', 'Mô tả'], [
        ['Khách vãng lai', 'Người truy cập chưa đăng nhập: xem thực đơn, khuyến mãi, tin tức, cho món vào giỏ, gửi liên hệ, hỏi trợ lý, đăng ký'],
        ['Thành viên', 'Khách đã đăng nhập: có mọi quyền của khách vãng lai, đặt hàng, thanh toán, theo dõi đơn, đánh giá, bình luận, tích và đổi điểm'],
        ['Nhân viên', 'Xử lý đơn hàng, xác nhận tiền chuyển khoản, bán tại quầy, lập phiếu nhập hàng và kiểm kho'],
        ['Chủ cửa hàng', 'Có mọi quyền của nhân viên; quản lý sản phẩm, khuyến mãi, nội dung, kho, nhân viên, cấu hình và xem thống kê'],
        ['Google', 'Dịch vụ ngoài: xác thực người dùng khi đăng nhập bằng Google'],
        ['Dịch vụ báo giao dịch ngân hàng', 'Dịch vụ ngoài (SePay): báo cho hệ thống khi tài khoản của tiệm nhận được tiền'],
        ['Máy chủ thư', 'Dịch vụ ngoài: gửi mã đặt lại mật khẩu và thư xác nhận đơn hàng'],
    ], widths=[4.5, 11.5])
    r.p('ShopeeFood, GrabFood và Xanh SM không được coi là tác nhân. Hệ thống không nói chuyện trực tiếp với các sàn; mọi '
        'việc liên quan tới sàn đều do chủ cửa hàng hoặc nhân viên thao tác.')

    r.h3('2.1.2. Biểu đồ ca sử dụng')
    r.figure(diagram('usecase-tong-quat.png'), 'Biểu đồ ca sử dụng tổng quát', width_cm=14)
    r.table('Danh sách ca sử dụng', ['Mã', 'Ca sử dụng', 'Tác nhân chính', 'Đợt'],
            [[c, n, a, d] for c, n, a, d in USE_CASES], widths=[1.6, 9, 3.6, 1.4])
    r.p('Các ca sử dụng đợt 1 đã được làm trong thời gian thực hiện đề tài. Hai ca đợt 2 là hướng phát triển tiếp. Biểu '
        'đồ tổng quát ở trên chỉ gom theo nhóm chức năng, nên chúng em vẽ thêm ba biểu đồ chi tiết cho từng nhóm tác nhân. '
        'Trên các biểu đồ này, quan hệ <<include>> nghĩa là ca sử dụng luôn kéo theo ca kia, còn <<extend>> là phần chỉ '
        'xảy ra trong một số trường hợp.')
    r.figure(diagram('usecase-khach.png'), 'Biểu đồ ca sử dụng của khách vãng lai và thành viên', width_cm=15.5)
    r.p('Thành viên kế thừa mọi ca sử dụng của khách vãng lai. Đặt hàng luôn đi kèm Thanh toán, còn Áp mã giảm giá thì '
        'khách có thể làm hoặc không. Đăng nhập không vẽ thành quan hệ <<include>> với Đặt hàng mà là điều kiện trước: '
        'trang thanh toán chỉ mở được khi đã đăng nhập.')
    r.figure(diagram('usecase-nhan-vien.png'), 'Biểu đồ ca sử dụng của nhân viên', width_cm=14)
    r.p('Nhân viên chỉ làm những việc vận hành hằng ngày. Ở trang sản phẩm, nhân viên xem được danh sách và bật/tắt '
        '"tạm hết", nhưng không sửa được giá hay nội dung món. Ở kho, nhân viên xem tồn, lập phiếu nhập và phiếu kiểm kho; '
        'phần khai nguyên liệu, định mức và nhà cung cấp thuộc về chủ cửa hàng.')
    r.figure(diagram('usecase-chu-cua-hang.png'), 'Biểu đồ ca sử dụng của chủ cửa hàng', width_cm=13)

    # ---------------- 2.2
    r.h2('2.2. Kịch bản ca sử dụng')
    r.p('Dưới đây là kịch bản của các ca sử dụng có nhiều nhánh xử lý hoặc có ràng buộc nghiệp vụ đáng chú ý. Các ca chỉ '
        'đọc dữ liệu như xem danh sách món hay xem tin tức không được viết kịch bản riêng.')
    scenario('Đăng ký tài khoản', 'UC07', 'Khách vãng lai',
             'Khách chưa đăng nhập', 'Tài khoản được tạo; khách ở trạng thái đã đăng nhập',
             ['Khách mở trang Đăng ký, nhập họ tên, email, số điện thoại, mật khẩu',
              'Hệ thống kiểm tra dữ liệu và kiểm tra email chưa được dùng',
              'Hệ thống băm mật khẩu, tạo tài khoản và tạo phiên đăng nhập',
              'Giỏ hàng khách đã chọn trước đó được gộp vào tài khoản; khách được đưa về trang đang xem'],
             ['2a. Dữ liệu không hợp lệ (email sai dạng, mật khẩu dưới 8 ký tự hoặc thiếu chữ/số, số điện thoại sai): báo lỗi, giữ lại dữ liệu đã nhập',
              '2b. Email đã có tài khoản: báo lỗi, gợi ý đăng nhập hoặc dùng Quên mật khẩu'])
    scenario('Đăng nhập bằng mật khẩu', 'UC09', 'Thành viên',
             'Đã có tài khoản', 'Phiên đăng nhập được tạo; khách được đưa về trang định vào trước đó',
             ['Khách nhập email và mật khẩu', 'Hệ thống kiểm tra số lần đăng nhập sai gần đây',
              'Hệ thống so khớp mật khẩu với bản băm', 'Hệ thống tạo phiên mới và chuyển trang'],
             ['2a. Sai từ 5 lần trong 15 phút (theo email) hoặc 20 lần (theo địa chỉ IP): từ chối, yêu cầu thử lại sau',
              '3a. Email hoặc mật khẩu sai: ghi nhận một lần sai, báo lỗi chung không tiết lộ email có tồn tại hay không',
              '3b. Tài khoản bị khoá: báo liên hệ cửa hàng'])
    scenario('Đăng nhập bằng Google', 'UC09', 'Thành viên, Google',
             'Khách có tài khoản Google', 'Tài khoản được tạo hoặc liên kết; phiên đăng nhập được tạo',
             ['Khách bấm "Đăng nhập với Google"', 'Hệ thống sinh tham số state ngẫu nhiên, lưu vào phiên và chuyển khách sang Google',
              'Khách chọn tài khoản và đồng ý', 'Google chuyển khách về hệ thống kèm mã uỷ quyền và state',
              'Hệ thống đối chiếu state, đổi mã uỷ quyền lấy thông tin người dùng qua kết nối riêng với Google',
              'Hệ thống tìm tài khoản đã liên kết; nếu chưa có thì liên kết với tài khoản cùng email hoặc tạo tài khoản mới',
              'Hệ thống tạo phiên đăng nhập'],
             ['3a. Khách huỷ ở trang Google: quay lại trang đăng nhập kèm thông báo',
              '5a. State không khớp hoặc thông tin trả về không hợp lệ: từ chối đăng nhập',
              '6a. Tài khoản cùng email chưa từng xác thực email: xoá mật khẩu cũ của tài khoản đó trước khi liên kết, '
              'để người đã đăng ký hộ bằng email này không còn đăng nhập được'])
    scenario('Quên mật khẩu', 'UC10', 'Thành viên, Máy chủ thư',
             'Đã có tài khoản', 'Mật khẩu mới được lưu; mã xác nhận không dùng lại được',
             ['Khách nhập email ở trang Quên mật khẩu',
              'Hệ thống sinh mã 6 số, lưu bản băm với hạn dùng 10 phút, chuyển khách sang trang nhập mã rồi mới gửi thư',
              'Khách nhập mã nhận được trong thư và mật khẩu mới hai lần',
              'Hệ thống kiểm tra mã, lưu mật khẩu mới, đánh dấu email đã xác thực và vô hiệu mã'],
             ['2a. Email không có tài khoản, hoặc yêu cầu lại trong vòng 60 giây, hoặc quá 5 mã mỗi giờ: vẫn hiện cùng một thông báo, không gửi thư',
              '4a. Mã sai, đã quá hạn hoặc đã nhập sai 5 lần: báo lỗi chung, khách yêu cầu mã mới',
              '4b. Mật khẩu mới không đạt yêu cầu: báo lỗi, không tính là một lần nhập sai mã'])
    scenario('Quản lý sổ địa chỉ', 'UC11', 'Thành viên',
             'Đã đăng nhập', 'Sổ địa chỉ được cập nhật; luôn có đúng một địa chỉ mặc định nếu sổ không rỗng',
             ['Khách mở Tài khoản > Sổ địa chỉ',
              'Khách nhập tên người nhận, số điện thoại, địa chỉ và chọn khu vực giao trong danh sách tiệm đang giao',
              'Hệ thống khoá dòng người dùng, kiểm tra số địa chỉ hiện có rồi lưu; địa chỉ đầu tiên tự thành mặc định',
              'Khách có thể sửa, xoá hoặc chọn một địa chỉ khác làm mặc định',
              'Ở trang thanh toán, địa chỉ mặc định được chọn sẵn'],
             ['3a. Sổ đã có 10 địa chỉ: báo khách xoá bớt địa chỉ cũ',
              '3b. Khu vực không còn trong danh sách giao: báo chọn khu vực khác',
              '4a. Mã địa chỉ trên đường dẫn thuộc tài khoản khác: báo không tìm thấy, không sửa gì',
              '4b. Xoá địa chỉ mặc định: địa chỉ mới nhất còn lại thành mặc định'])
    scenario('Quản lý giỏ hàng', 'UC06', 'Khách vãng lai, Thành viên',
             'Món đang ở trạng thái còn bán', 'Giỏ hàng được cập nhật; số món trên biểu tượng giỏ hàng thay đổi theo',
             ['Khách chọn các lựa chọn của món (ví dụ độ cay), số lượng và bấm "Thêm vào giỏ"',
              'Hệ thống kiểm tra món còn bán, lựa chọn thuộc đúng món, số lựa chọn mỗi nhóm nằm trong giới hạn, số lượng từ 1 đến 50',
              'Hệ thống lưu dòng giỏ hàng: vào phiên làm việc nếu là khách vãng lai, vào CSDL nếu là thành viên; món trùng cả lựa chọn thì cộng số lượng',
              'Khách mở trang giỏ hàng; hệ thống tính giá từng dòng và tạm tính từ giá hiện tại trong CSDL',
              'Khách tăng, giảm số lượng hoặc xoá món; trang cập nhật thành tiền và tạm tính mà không tải lại'],
             ['2a. Thiếu lựa chọn bắt buộc, lựa chọn không thuộc món, số lượng không hợp lệ: từ chối kèm thông báo',
              '2b. Món tạm hết hoặc đã ẩn: từ chối',
              '4a. Món trong giỏ đã tạm hết hoặc lựa chọn không còn: dòng được đánh dấu không khả dụng và không tính vào tạm tính',
              '4b. Món đã bị ẩn hoặc xoá: dòng bị loại khỏi giỏ',
              'Khi khách đăng nhập: giỏ trong phiên được gộp vào giỏ của tài khoản rồi xoá khỏi phiên'])
    scenario('Đặt hàng', 'UC12', 'Thành viên, Máy chủ thư',
             'Đã đăng nhập; giỏ hàng có ít nhất một món còn bán; kênh website đang bật và đang trong giờ nhận đơn',
             'Đơn ở trạng thái "Chờ xác nhận" với các khoản tiền đã chốt; giỏ hàng rỗng; khách nhận thư xác nhận',
             ['Khách mở trang Thanh toán; hệ thống đọc giỏ và tính tạm tính, khuyến mãi, chiết khấu hạng, phí giao từ CSDL',
              'Khách chọn giao tận nơi (địa chỉ trong sổ hoặc nhập mới kèm khu vực) hoặc đến lấy tại tiệm',
              'Khách nhập mã giảm giá (tuỳ chọn); hệ thống kiểm tra và hiện lại bảng tiền',
              'Khách chọn phương thức thanh toán, nhập ghi chú và bấm "Đặt hàng"',
              'Hệ thống mở một giao dịch: khoá dòng người dùng, đọc lại giỏ, tính lại toàn bộ tiền, giữ lượt dùng mã, '
              'ghi đơn, chi tiết đơn (chép tên, lựa chọn, giá), lịch sử trạng thái, tạo yêu cầu chuyển khoản nếu chọn chuyển khoản, xoá giỏ',
              'Hệ thống chuyển khách tới trang đơn hàng, sau đó mới gửi thư xác nhận'],
             ['1a. Ngoài giờ nhận đơn hoặc chủ tiệm tạm tắt kênh website: hiện thông báo, nút đặt hàng bị khoá',
              '3a. Mã không tồn tại, hết hạn, hết lượt, chưa đủ giá trị tối thiểu (tính trên tiền hàng sau khuyến mãi), '
              'chỉ dành cho đơn đầu tiên, hoặc là mã đổi điểm khách chưa có trong ví: báo đúng lý do, không áp mã',
              '5a. Giỏ trống (ví dụ bấm đặt hàng hai lần), có món vừa hết hàng, mã vừa hết lượt hoặc khu vực ngừng giao: '
              'huỷ giao dịch, không ghi gì, báo lỗi để khách sửa',
              '5b. Hai giao dịch tranh chấp khoá: CSDL huỷ một giao dịch, khách được mời bấm đặt hàng lại',
              '6a. Gửi thư lỗi: chỉ ghi nhật ký, đơn vẫn hợp lệ'])
    scenario('Thanh toán chuyển khoản', 'UC14, UC19', 'Thành viên, Nhân viên, Dịch vụ báo giao dịch ngân hàng',
             'Đơn vừa đặt với một trong hai cách chuyển khoản; tiệm đã cấu hình cách đó',
             'Yêu cầu thanh toán "Đã thanh toán", đơn "Đã xác nhận"; hoặc yêu cầu hết hạn và đơn bị huỷ, lượt mã được trả lại',
             ['Hệ thống tạo yêu cầu thanh toán: số tiền bằng tổng đơn, nội dung chuyển khoản là mã đơn, hạn chờ 15 phút',
              'Với cách "Quét mã QR của tiệm (MoMo)", trang đơn hàng hiện ảnh mã QR, số tiền, nội dung cần ghi và đồng hồ đếm ngược',
              'Khách chuyển tiền rồi bấm "Tôi đã chuyển khoản"; hệ thống ghi thời điểm khách báo, từ đó đơn không còn tự huỷ',
              'Trang quản trị báo có đơn chờ kiểm tra tiền; nhân viên đối chiếu ví và bấm "Xác nhận đã nhận tiền"',
              'Hệ thống khoá đơn và yêu cầu, đánh dấu đã thanh toán, ghi người xác nhận, chuyển đơn sang "Đã xác nhận"',
              'Trang của khách (hỏi trạng thái 3 giây một lần) tự chuyển sang "Đã nhận thanh toán"'],
             ['2a. Với cách "Chuyển khoản ngân hàng (VietQR)": trang hiện mã VietQR có sẵn số tiền và nội dung; khi SePay báo tiền '
              'vào đủ và đúng nội dung, hệ thống tự xác nhận (bỏ qua bước 3–4)',
              '3a. Quá 15 phút mà khách chưa báo: lần kế tiếp đơn được mở (hoặc khi chạy lệnh dọn đơn), yêu cầu hết hạn, đơn bị huỷ, trả lượt mã',
              '4a. Tiền chưa về hoặc thiếu: nhân viên liên hệ khách, có thể huỷ đơn kèm lý do',
              '5a. Yêu cầu đã được xác nhận hoặc đã hết hạn (hai nhân viên bấm cùng lúc): lần thứ hai bị từ chối, không ghi gì thêm',
              '5b. Tiền về tài khoản ngân hàng nhưng sai nội dung: giao dịch nằm ở mục "chưa khớp", nhân viên gắn vào đúng đơn'])
    scenario('Đánh giá món đã mua', 'UC16', 'Thành viên',
             'Đã đăng nhập; có ít nhất một đơn "Hoàn tất" chứa món này',
             'Đánh giá được lưu; điểm trung bình và số lượt đánh giá của món được tính lại',
             ['Khách mở trang món hoặc trang đơn hàng đã hoàn tất, bấm "Đánh giá"',
              'Hệ thống kiểm tra khách có đơn hoàn tất chứa món mà chưa đánh giá món đó cho đơn đó',
              'Khách chọn số sao từ 1 đến 5 và viết nhận xét (không bắt buộc, tối đa 1000 ký tự)',
              'Hệ thống lưu đánh giá và tính lại điểm trung bình, số lượt đánh giá của món trong cùng một giao dịch'],
             ['2a. Khách chưa đăng nhập: mời đăng nhập',
              '2b. Khách chưa mua món, hoặc đơn chưa hoàn tất: báo chỉ đánh giá được sau khi nhận món',
              '2c. Đã đánh giá món này cho mọi đơn hoàn tất: báo đã đánh giá',
              'Chủ cửa hàng hoặc nhân viên ẩn một đánh giá không phù hợp: điểm của món được tính lại, không tính đánh giá bị ẩn'])
    scenario('Đổi điểm lấy mã giảm giá', 'UC17', 'Thành viên',
             'Đã đăng nhập; chủ cửa hàng đã tạo mã có "số điểm để đổi"',
             'Điểm bị trừ đúng giá đổi; sổ điểm có một dòng âm; ví mã có thêm một mã chưa dùng',
             ['Khách mở trang Điểm & ưu đãi: thấy số điểm, hạng hiện tại, số tiền còn thiếu để lên hạng kế tiếp, lịch sử điểm và các mã đổi được',
              'Khách bấm "Đổi" ở một mã',
              'Hệ thống mở giao dịch, kiểm tra mã còn hiệu lực và khách chưa giữ quá số lượt được dùng của mã',
              'Hệ thống trừ điểm bằng một câu lệnh có điều kiện "điểm hiện có ≥ giá đổi", ghi sổ điểm và thêm mã vào ví',
              'Khi đặt hàng, khách nhập mã này; hệ thống chỉ chấp nhận nếu ví còn mã chưa dùng và đánh dấu mã đã dùng cho đơn đó'],
             ['3a. Mã đã hết hạn hoặc bị tắt: báo không còn mở đổi điểm',
              '3b. Khách đã giữ đủ số mã được phép: từ chối',
              '4a. Không đủ điểm (kể cả khi hai lần bấm đổi chạy cùng lúc): câu lệnh trừ điểm không đổi dòng nào, giao dịch bị huỷ, điểm không bao giờ âm'])
    scenario('Xử lý đơn hàng', 'UC18', 'Nhân viên',
             'Nhân viên đã đăng nhập trang quản trị; có đơn ở trạng thái "Chờ xác nhận"',
             'Đơn ở trạng thái "Hoàn tất" (đã thanh toán, đã cộng điểm, đã trừ kho) hoặc "Đã huỷ"',
             ['Trang quản trị hỏi máy chủ 20 giây một lần; có đơn mới thì số đơn chờ trên thanh bên tăng và phát tiếng chuông',
              'Nhân viên mở chi tiết đơn: món, lựa chọn, ghi chú, các khoản tiền, thanh toán, lịch sử',
              'Nhân viên xác nhận đơn, in hoá đơn khổ 80 mm, chuyển "Đang chuẩn bị"',
              'Đơn giao tận nơi: giao cho người giao hàng và chuyển "Đang giao"; đơn đến lấy: bỏ qua bước này',
              'Nhân viên chuyển "Hoàn tất"; hệ thống đánh dấu đơn COD đã thu tiền, cộng số lượng đã bán, trừ nguyên liệu theo định mức, '
              'cộng chi tiêu và điểm, xét nâng hạng'],
             ['3a. Đơn chuyển khoản chưa nhận tiền: không chuyển tiếp được, phải xác nhận thanh toán trước',
              '3b. Bước chuyển không hợp lệ (ví dụ từ "Chờ xác nhận" sang "Hoàn tất"): từ chối',
              'Ở bất kỳ bước nào trước "Hoàn tất": nhân viên huỷ đơn kèm lý do; hệ thống trả lượt dùng mã và vô hiệu yêu cầu chuyển khoản còn chờ; '
              'đơn đã thanh toán thì sau khi hoàn tiền ngoài hệ thống, nhân viên ghi nhận "Đã hoàn tiền"'])
    scenario('Lập phiếu nhập hàng', 'UC22', 'Nhân viên',
             'Chủ cửa hàng đã khai nhà cung cấp và nguyên liệu',
             'Tồn của từng nguyên liệu tăng đúng số nhập; giá vốn bình quân được tính lại; sổ kho có dòng "nhập"',
             ['Nhân viên mở Kho > Nhập hàng > Tạo phiếu, chọn nhà cung cấp',
              'Nhân viên nhập từng dòng: nguyên liệu, số lượng (cho phép số lẻ, ví dụ 1,5 kg), đơn giá nhập',
              'Hệ thống kiểm tra dữ liệu, khoá các dòng nguyên liệu theo thứ tự mã tăng dần',
              'Với mỗi dòng: cộng tồn, tính giá vốn bình quân mới = (tồn cũ × giá cũ + số nhập × giá nhập) / (tồn cũ + số nhập), ghi sổ kho',
              'Hệ thống lưu phiếu với mã PN... và tổng tiền, ghi nhật ký thao tác'],
             ['2a. Thiếu nhà cung cấp, số lượng không dương, đơn giá sai dạng, một nguyên liệu xuất hiện hai lần: báo lỗi',
              '4a. Tồn cũ đang âm (đã bán trước khi nhập): coi tồn cũ là 0, giá vốn mới bằng giá nhập'])
    scenario('Lập phiếu kiểm kho', 'UC22', 'Nhân viên',
             'Có nguyên liệu trong kho',
             'Tồn hệ thống bằng số đếm thực tế; chênh lệch được ghi vào sổ kho kèm lý do',
             ['Nhân viên mở Kho > Kiểm kho > Tạo phiếu; màn hình liệt kê nguyên liệu và tồn hệ thống',
              'Nhân viên nhập số đếm thực tế cho những nguyên liệu đã đếm, ghi lý do nếu lệch',
              'Hệ thống khoá các dòng nguyên liệu, chụp lại tồn hệ thống ngay lúc lưu (không dùng số hiện trên màn hình)',
              'Với mỗi nguyên liệu có chênh lệch: ghi một dòng "điều chỉnh" vào sổ kho và đặt tồn bằng số thực tế'],
             ['2a. Không nhập số đếm nào: báo cần nhập ít nhất một nguyên liệu',
              '3a. Trong lúc đếm có đơn hoàn tất làm thay đổi tồn: chênh lệch vẫn tính theo tồn tại thời điểm lưu, nên không bị lệch kép'])
    scenario('Quản lý sản phẩm', 'UC23, UC24', 'Chủ cửa hàng',
             'Đăng nhập với vai trò chủ cửa hàng', 'Thông tin món, nhóm lựa chọn, giá theo kênh được lưu; thao tác được ghi nhật ký',
             ['Chủ cửa hàng mở danh sách sản phẩm, lọc theo danh mục, trạng thái hoặc tìm theo tên',
              'Chọn Thêm hoặc Sửa; nhập tên, danh mục, giá, mô tả, trạng thái, tải ảnh',
              'Khai báo các nhóm lựa chọn (ví dụ "Độ cay", số chọn tối thiểu và tối đa) và các lựa chọn kèm phụ thu',
              'Nhập giá riêng cho từng sàn (để trống thì dùng giá website)',
              'Hệ thống kiểm tra dữ liệu, lưu ảnh, ghi món, nhóm lựa chọn và giá theo kênh trong một giao dịch',
              'Khi cần đổi giá nhiều món: chọn danh mục, tăng/giảm theo % hoặc số tiền, xem trước bảng giá mới rồi bấm áp dụng'],
             ['2a. Tên đường dẫn trùng món khác, giá âm, thiếu danh mục: báo lỗi, giữ dữ liệu đã nhập',
              '2b. Ảnh không phải ảnh thật (kể cả tệp PHP đổi đuôi .jpg) hoặc lớn hơn 3 MB: từ chối',
              '3a. Sửa nhóm lựa chọn: lựa chọn còn giữ được cập nhật tại chỗ để không làm hỏng các giỏ hàng đang chứa món',
              '6a. Bảng giá đã thay đổi giữa lúc xem trước và lúc áp dụng: từ chối, yêu cầu xem trước lại',
              'Xoá món đã từng bán: món chỉ bị ẩn để đơn cũ và thống kê vẫn còn liên kết'])
    scenario('Nhập tổng kết doanh thu sàn', 'UC30', 'Chủ cửa hàng',
             'Đăng nhập với vai trò chủ cửa hàng; sàn đang bật trong cấu hình kênh bán',
             'Mỗi (sàn, ngày) có một dòng tổng kết; thống kê doanh thu gộp số liệu của sàn',
             ['Trang Tổng quan nhắc các ngày trong 7 ngày gần nhất mà một sàn chưa có tổng kết',
              'Chủ cửa hàng xem báo cáo cuối ngày trên ứng dụng nhà hàng của sàn',
              'Mở trang Tổng kết sàn, chọn sàn và ngày, nhập số đơn, doanh thu trước phí, phí sàn, số tiền sàn thực trả (nếu đã có)',
              'Hệ thống kiểm tra, tính phí theo % của kênh khi phí để trống, lưu hoặc cập nhật dòng (sàn, ngày), ghi nhật ký',
              'Bảng "ngày × sàn" hiện thực nhận dự kiến và chênh lệch với số tiền sàn thực trả'],
             ['4a. Ngày ở tương lai, phí lớn hơn doanh thu, có doanh thu nhưng số đơn bằng 0: báo lỗi',
              '4b. Ngày đó đã có tổng kết: dòng cũ được cập nhật (không tạo dòng thứ hai)',
              'Ngày đã có tổng kết thì các đơn sàn được ghi chi tiết ở màn hình bán hàng không được cộng thêm vào thống kê, tránh tính hai lần'])
    scenario('Gửi liên hệ', 'UC08', 'Khách vãng lai',
             'Không cần đăng nhập', 'Tin nhắn được lưu với trạng thái "Mới"; hộp thư quản trị hiện số tin chưa xử lý',
             ['Khách mở trang Liên hệ, nhập họ tên, email, số điện thoại (không bắt buộc) và nội dung',
              'Hệ thống kiểm tra số tin địa chỉ IP này đã gửi trong 10 phút',
              'Hệ thống kiểm tra dữ liệu (nội dung từ 10 đến 2000 ký tự) và lưu tin nhắn',
              'Nhân viên hoặc chủ cửa hàng đọc tin trong trang quản trị và đánh dấu "Đã xử lý"'],
             ['2a. Địa chỉ IP đã gửi 3 tin trong 10 phút: báo gửi quá nhiều, mời gọi điện cho tiệm',
              '2b. Ô bẫy ẩn trong form có dữ liệu (máy gửi tự động thường điền mọi ô): không lưu, nhưng vẫn báo gửi thành công để máy không biết bị chặn',
              '3a. Email sai dạng hoặc nội dung quá ngắn: báo lỗi, giữ dữ liệu đã nhập'])

    # ---------------- 2.3 – 2.5
    r.h2('2.3. Biểu đồ hoạt động')
    r.p('Mỗi biểu đồ hoạt động chia thành các làn theo người hoặc bộ phận thực hiện. Nhờ vậy người đọc thấy ngay bước nào '
        'do khách làm, bước nào hệ thống tự làm và bước nào cần nhân viên.')
    r.figure(diagram('hoatdong-quen-mat-khau.png'), 'Biểu đồ hoạt động: đặt lại mật khẩu bằng mã gửi qua email', width_cm=12)
    r.p('Ở quy trình đặt hàng, toàn bộ phần ghi CSDL nằm trong một giao dịch. Nếu một bước bị lỗi, giao dịch bị huỷ và '
        'không còn lại đơn dở dang hay lượt dùng mã bị trừ oan.')
    r.figure(diagram('hoatdong-dat-hang.png'), 'Biểu đồ hoạt động: đặt hàng trực tuyến', width_cm=12.5)
    r.p('Hình tiếp theo là cách "Quét mã QR của tiệm (MoMo)". Ảnh mã QR này là mã tĩnh, không chứa số tiền, và ví MoMo cá '
        'nhân không báo giao dịch cho hệ thống, nên việc kiểm tra tiền về phải do nhân viên làm. Cách "Chuyển khoản ngân '
        'hàng (VietQR)" thì không có làn nhân viên, vì SePay báo tiền về và hệ thống tự xác nhận (xem Hình về webhook ở mục 2.4).')
    r.figure(diagram('hoatdong-thanh-toan-qr.png'), 'Biểu đồ hoạt động: thanh toán bằng mã QR của tiệm', width_cm=13.5)
    r.figure(diagram('hoatdong-xu-ly-don.png'), 'Biểu đồ hoạt động: nhân viên xử lý đơn hàng', width_cm=14)
    r.p('Các sàn không cho cửa hàng nhỏ lấy đơn tự động, nên doanh thu sàn được đưa vào hệ thống bằng tổng kết cuối ngày '
        'do chủ cửa hàng nhập.')
    r.figure(diagram('hoatdong-tong-ket-san.png'), 'Biểu đồ hoạt động: nhập tổng kết doanh thu sàn theo ngày', width_cm=13.5)
    r.p('Quy trình kho có ba người tham gia. Chủ cửa hàng khai nguyên liệu và định mức một lần. Sau đó nhân viên nhập hàng, '
        'bán hàng và kiểm kho định kỳ, còn hệ thống tự cộng, trừ tồn và ghi sổ kho. Tồn được phép xuống dưới 0, vì thực tế '
        'tiệm vẫn bán khi chưa kịp nhập phiếu; nguyên liệu âm được đánh dấu để chủ tiệm kiểm tra.')
    r.figure(diagram('hoatdong-kho.png'), 'Biểu đồ hoạt động: nhập hàng, trừ kho khi bán và kiểm kho', width_cm=14)

    r.h2('2.4. Biểu đồ tuần tự')
    r.p('Biểu đồ tuần tự cho thấy các đối tượng trong mã nguồn (Controller, Service, Repository) gọi nhau theo thứ tự thời '
        'gian khi thực hiện một ca sử dụng. Tên lớp và tên phương thức trên biểu đồ là tên thật trong mã.')
    r.figure(diagram('tuantu-dang-nhap-google.png'), 'Biểu đồ tuần tự: đăng nhập bằng Google')
    r.p('Khi đặt hàng, CheckoutService gọi lại PricingService bên trong giao dịch chứ không dùng con số đã hiện ở trang '
        'thanh toán. Lượt dùng mã được giữ bằng một câu UPDATE có điều kiện "còn lượt" trước khi ghi đơn (bước 13). Thứ tự '
        'này có lý do. Lúc đầu nhóm em ghi đơn trước rồi mới giữ lượt. Khi thử cho hai khách cùng tranh lượt cuối của một '
        'mã, việc ghi đơn có cột coupon_id khiến mỗi giao dịch giữ một khoá đọc trên dòng mã, sau đó cả hai cùng xin khoá '
        f'ghi và InnoDB báo khoá chết (deadlock) {cite("mariadb")}. Đổi lên giữ lượt trước thì giao dịch thứ hai chỉ phải '
        'chờ, rồi nhận kết quả "mã vừa hết lượt".')
    r.figure(diagram('tuantu-dat-hang.png'), 'Biểu đồ tuần tự: đặt hàng')
    r.p('Xác nhận thanh toán dùng cách hỏi định kỳ (polling) thay cho kết nối thời gian thực, vì hosting PHP thông thường '
        'không giữ được kết nối lâu. Trang của khách hỏi trạng thái 3 giây một lần; trang quản trị hỏi số đơn chờ 20 giây một lần.')
    r.figure(diagram('tuantu-xac-nhan-thanh-toan.png'), 'Biểu đồ tuần tự: khách báo đã chuyển khoản và nhân viên xác nhận')
    r.p(f'Với mã VietQR, dịch vụ SePay gọi webhook của hệ thống mỗi khi tài khoản ngân hàng của tiệm nhận tiền {cite("sepay")}. '
        'Webhook không có mã CSRF nên được xác thực bằng khoá API riêng. Trường hợp nào không chắc chắn (thiếu tiền, sai '
        'nội dung, đơn đã quá hạn) thì giao dịch được để lại cho nhân viên xem, hệ thống không tự đánh dấu là đã trả.')
    r.figure(diagram('tuantu-webhook-vietqr.png'), 'Biểu đồ tuần tự: xử lý webhook báo giao dịch ngân hàng', width_cm=14)

    r.h2('2.5. Biểu đồ lớp')
    r.p('Vẽ tất cả các lớp vào một hình thì chữ quá nhỏ, nên nhóm em tách làm ba hình. Hai hình đầu là các lớp thực thể '
        '(Model), mỗi lớp ứng với một bảng trong CSDL; lớp nào thuộc hình kia thì chỉ ghi tên để thấy liên kết. Hình thứ ba '
        'là tầng nghiệp vụ (Service) của phần bán hàng và các đối tượng giá trị mà chúng truyền cho nhau.')
    r.figure(diagram('lop-thuc-the-ban-hang.png'), 'Biểu đồ lớp thực thể: đơn hàng, thanh toán, kênh bán', width_cm=14.5)
    r.figure(diagram('lop-thuc-the-san-pham.png'), 'Biểu đồ lớp thực thể: người dùng, sản phẩm, khuyến mãi', width_cm=12.5)
    r.figure(diagram('lop-dich-vu.png'), 'Biểu đồ lớp tầng nghiệp vụ bán hàng', width_cm=13)
    r.table('Trách nhiệm của các lớp nghiệp vụ chính', ['Lớp', 'Trách nhiệm'], [
        ['CheckoutService', 'Dựng trang thanh toán, áp mã cho bản xem trước, tạo đơn trong một giao dịch, gửi thư xác nhận'],
        ['PricingService', 'Tính mọi khoản tiền của một giỏ: khuyến mãi tự động, chiết khấu hạng, mã giảm giá, phí giao; '
         'có thêm hàm tính cho đơn tại quầy; trả về PriceBreakdown'],
        ['CartService', 'Giỏ hàng trong phiên hoặc CSDL; kiểm tra lựa chọn; tính giá từng dòng (CartLine) từ CSDL'],
        ['OrderService', 'Vòng đời đơn: chuyển trạng thái và các việc kéo theo, khách huỷ, đặt lại, tạo đơn tại quầy, huỷ đơn quá hạn thanh toán'],
        ['PaymentService', 'Hai cách chuyển khoản; khách báo đã chuyển, nhân viên xác nhận, ghi nhận giao dịch ngân hàng, gắn giao dịch chưa khớp, hoàn tiền'],
        ['VietQrService', 'Sinh chuỗi mã VietQR theo chuẩn EMVCo kèm mã kiểm tra CRC16'],
        ['BankWebhookProvider, SepayWebhook', 'Giao diện chung cho dịch vụ báo giao dịch; SepayWebhook xác thực khoá API và đọc dữ liệu của SePay'],
        ['AdminPosService', 'Bán tại quầy và ghi đơn sàn: giá theo kênh, khuyến mãi và mã giảm giá tại quầy, phí sàn'],
        ['ReviewService', 'Kiểm tra quyền đánh giá, lưu đánh giá, ẩn/hiện và tính lại điểm của món'],
        ['LoyaltyService', 'Trang điểm của khách: số dư, hạng, tiến độ lên hạng, sổ điểm, ví mã; đổi điểm lấy mã'],
        ['AddressService', 'Sổ địa chỉ: thêm, sửa, xoá, đặt mặc định, giới hạn 10 địa chỉ'],
        ['InventoryService', 'Nhà cung cấp, nguyên liệu, định mức, phiếu nhập, phiếu kiểm kho, trừ kho khi đơn hoàn tất, giá vốn ước tính'],
        ['PostService, AdminPostService', 'Tin tức và bình luận phía khách; soạn bài, đăng/gỡ, duyệt bình luận phía quản trị'],
        ['BannerService, ContactService', 'Banner trình chiếu và pop-up; tin nhắn liên hệ có chống gửi hàng loạt'],
        ['AssistantService, OfferService', 'Trợ lý trả lời tự động bằng dữ liệu thật; diễn giải các ưu đãi đang chạy cho khách đọc'],
        ['RecentOrdersService', 'Danh sách đơn gần đây không có dữ liệu cá nhân, có lưu đệm 60 giây'],
    ], widths=[4.6, 11.4], font_size=11)
    r.p('Mọi lớp Service nhận Repository qua hàm khởi tạo, có giá trị mặc định. Khi cần kiểm thử riêng một lớp, chúng em '
        'có thể truyền vào một đối tượng giả thay cho Repository thật.')

    # ---------------- 2.6
    r.h2('2.6. Thiết kế giao diện')
    r.h3('2.6.1. Các nhóm giao diện')
    r.table('Các nhóm giao diện', ['Nhóm giao diện', 'Người dùng', 'Đặc điểm'], [
        ['Giao diện cửa hàng', 'Khách vãng lai, thành viên', 'Giữ chất quán vỉa hè của website gốc (thanh cam, tiêu đề đỏ chữ hoa, ảnh của tiệm) trên một hệ thiết kế '
         'thống nhất; ưu tiên điện thoại; header, footer, ngăn kéo giỏ hàng, khung trợ lý dùng chung'],
        ['Giao diện tài khoản', 'Khách vãng lai, thành viên', 'Trang đăng nhập, đăng ký riêng; khu vực tài khoản có thanh điều hướng: '
         'hồ sơ, đơn hàng, điểm và ưu đãi, sổ địa chỉ'],
        ['Giao diện quản trị', 'Nhân viên, chủ cửa hàng', 'Bố cục thanh bên trái và vùng nội dung; ưu tiên bảng dữ liệu và thao tác nhanh'],
    ], widths=[3.8, 4, 8.2])
    r.p('Giao diện phía khách được làm lại ba lần trước khi chủ tiệm đồng ý; quá trình đó, hệ thiết kế và ảnh chụp các '
        'trang chính được trình bày ở mục 3.2.15. Trang quản trị dùng một bố cục riêng, đơn giản hơn, vì người dùng là chủ '
        'tiệm và nhân viên làm việc nhiều giờ trên máy tính.')
    r.h3('2.6.2. Bản đồ giao diện')
    r.p('Địa chỉ trang được đặt bằng tiếng Việt không dấu và đọc lên là hiểu. Bản tĩnh cũ dùng đường dẫn theo tên tệp, '
        'ví dụ `/page/category/detail/detail.htm?id=1`, nay trở thành `/san-pham/mi-cay-hai-san`. Những địa chỉ `/page/...` '
        'cũ vẫn mở được vì máy chủ chuyển hướng hẳn (mã 301) sang địa chỉ mới.')
    r.table('Bản đồ giao diện và địa chỉ trang', ['Nhóm', 'Trang', 'Địa chỉ'], [
        ['Cửa hàng', 'Trang chủ', '/'],
        ['Cửa hàng', 'Giới thiệu, phương thức mua hàng', '/gioi-thieu, /phuong-thuc-mua-hang'],
        ['Cửa hàng', 'Chính sách, hướng dẫn', '/chinh-sach/{ten}, /huong-dan/{ten}'],
        ['Cửa hàng', 'Danh sách sản phẩm, theo danh mục', '/san-pham, /san-pham/danh-muc/{danh-muc}'],
        ['Cửa hàng', 'Chi tiết sản phẩm, gửi đánh giá', '/san-pham/{ten-mon}, /san-pham/{ten-mon}/danh-gia'],
        ['Cửa hàng', 'Khuyến mãi', '/khuyen-mai'],
        ['Cửa hàng', 'Tin tức, chi tiết tin, bình luận', '/tin-tuc, /tin-tuc/{ten-bai}, /tin-tuc/{ten-bai}/binh-luan'],
        ['Cửa hàng', 'Liên hệ', '/lien-he'],
        ['Mua hàng', 'Giỏ hàng, thanh toán, trang đơn hàng', '/gio-hang, /thanh-toan, /don-hang/{ma-don}'],
        ['Tài khoản', 'Đăng nhập, đăng ký, đăng nhập Google', '/dang-nhap, /dang-ky, /dang-nhap/google'],
        ['Tài khoản', 'Quên mật khẩu, nhập mã xác nhận', '/quen-mat-khau, /quen-mat-khau/xac-nhan'],
        ['Tài khoản', 'Hồ sơ, đơn hàng của tôi', '/tai-khoan, /tai-khoan/don-hang'],
        ['Tài khoản', 'Điểm và ưu đãi, sổ địa chỉ', '/tai-khoan/diem, /tai-khoan/dia-chi'],
        ['API (JSON)', 'Trợ lý, gợi ý món, thực đơn, đơn gần đây', '/api/tro-ly, /api/goi-y-mon, /api/thuc-don, /api/don-hang-gan-day'],
        ['Quản trị', 'Bảng điều khiển và các trang quản lý', '/admin, /admin/{chuc-nang}'],
    ], widths=[2.6, 6.4, 7])


TABLE_PURPOSE = {
    'A. Tài khoản – thành viên': [
        ('users', 'Người dùng: khách hàng, nhân viên, chủ cửa hàng'),
        ('user_identities', 'Tài khoản bên ngoài (Google) đã liên kết với người dùng'),
        ('password_reset_codes', 'Mã 6 số đặt lại mật khẩu gửi qua email (chỉ lưu bản băm)'),
        ('login_attempts', 'Các lần đăng nhập sai, dùng để khoá tạm'),
        ('membership_tiers', 'Hạng thành viên và quyền lợi'),
        ('point_transactions', 'Sổ điểm: mỗi lần cộng, trừ điểm'),
        ('addresses', 'Sổ địa chỉ nhận hàng của thành viên'),
        ('delivery_zones', 'Khu vực nhận giao và phí vận chuyển'),
    ],
    'B. Sản phẩm': [
        ('categories', 'Danh mục món, có danh mục cha – con'),
        ('products', 'Món ăn, đồ uống, combo'),
        ('product_options', 'Nhóm lựa chọn của món (độ cay, nhóm món của combo)'),
        ('product_option_choices', 'Các giá trị trong một nhóm lựa chọn'),
        ('product_channel_prices', 'Giá bán riêng theo từng kênh'),
    ],
    'C. Bán hàng': [
        ('sales_channels', 'Kênh bán: website, tại quầy, các sàn'),
        ('cart_items', 'Món trong giỏ hàng của thành viên'),
        ('orders', 'Đơn hàng của mọi kênh'),
        ('order_items', 'Chi tiết đơn, lưu tên và giá tại thời điểm mua'),
        ('order_status_history', 'Lịch sử thay đổi trạng thái đơn'),
        ('payments', 'Yêu cầu thanh toán chuyển khoản của đơn'),
        ('bank_transactions', 'Giao dịch tiền vào do dịch vụ ngân hàng báo về'),
        ('coupons', 'Mã giảm giá'),
        ('coupon_usages', 'Lượt sử dụng mã giảm giá'),
        ('user_coupons', 'Ví mã: mã giảm giá khách đổi bằng điểm'),
        ('promotions', 'Chương trình khuyến mãi tự áp dụng'),
        ('reviews', 'Đánh giá món của khách đã mua'),
        ('channel_daily_summaries', 'Tổng kết doanh thu từng sàn theo ngày'),
    ],
    'D. Nội dung': [
        ('posts', 'Bài viết tin tức'),
        ('post_comments', 'Bình luận bài viết'),
        ('banners', 'Ảnh trình chiếu trang chủ và pop-up'),
        ('contacts', 'Tin nhắn khách gửi từ trang Liên hệ'),
    ],
    'E. Kho – nhập hàng': [
        ('suppliers', 'Nhà cung cấp'),
        ('ingredients', 'Nguyên liệu, tồn kho và giá vốn bình quân'),
        ('product_ingredients', 'Định mức nguyên liệu của món'),
        ('purchase_orders', 'Phiếu nhập hàng'),
        ('purchase_order_items', 'Chi tiết phiếu nhập'),
        ('stock_counts', 'Phiếu kiểm kho'),
        ('stock_count_items', 'Chi tiết phiếu kiểm kho'),
        ('stock_movements', 'Sổ kho: mọi thay đổi tồn'),
    ],
    'F. Nhân viên – hệ thống': [
        ('staff_profiles', 'Thông tin bổ sung của nhân viên'),
        ('activity_logs', 'Nhật ký thao tác trong trang quản trị'),
        ('settings', 'Cấu hình chung của cửa hàng'),
    ],
}

COLUMN_NOTES = {
    'users': {
        'id': 'Mã người dùng', 'full_name': 'Họ tên', 'email': 'Email, dùng để đăng nhập', 'phone': 'Số điện thoại',
        'password_hash': 'Mật khẩu đã băm; để trống nếu chỉ đăng nhập bằng Google', 'avatar_url': 'Ảnh đại diện',
        'role': 'Vai trò: khách hàng, nhân viên, chủ cửa hàng', 'status': 'Đang hoạt động hoặc bị khoá',
        'tier_id': 'Hạng thành viên', 'points': 'Số điểm hiện có (không bao giờ âm)', 'total_spent': 'Tổng chi tiêu của các đơn đã hoàn tất',
        'email_verified_at': 'Thời điểm xác thực email', 'created_at': 'Thời điểm tạo tài khoản',
    },
    'password_reset_codes': {
        'id': 'Mã bản ghi', 'user_id': 'Người dùng yêu cầu đặt lại mật khẩu', 'code_hash': 'Bản băm HMAC-SHA256 của mã 6 số',
        'attempts': 'Số lần nhập sai', 'expires_at': 'Thời điểm hết hạn', 'used_at': 'Thời điểm đã dùng',
        'created_at': 'Thời điểm tạo',
    },
    'addresses': {
        'id': 'Mã địa chỉ', 'user_id': 'Thành viên sở hữu', 'receiver_name': 'Tên người nhận', 'phone': 'Số điện thoại người nhận',
        'address_line': 'Số nhà, ngõ, đường', 'zone_id': 'Khu vực giao (quyết định phí giao)', 'is_default': 'Địa chỉ mặc định',
    },
    'point_transactions': {
        'id': 'Mã dòng', 'user_id': 'Thành viên', 'order_id': 'Đơn được cộng điểm (trống với dòng đổi điểm)',
        'points': 'Số điểm: dương là cộng, âm là trừ', 'reason': 'Lý do, ví dụ "Tích điểm đơn hàng TAV..."', 'created_at': 'Thời điểm',
    },
    'products': {
        'id': 'Mã món', 'category_id': 'Danh mục', 'name': 'Tên món', 'slug': 'Tên không dấu dùng trên địa chỉ trang',
        'description': 'Mô tả', 'price': 'Giá bán trên website (đồng)', 'price_old': 'Giá trước khi giảm',
        'image_url': 'Đường dẫn ảnh', 'image_public_id': 'Mã ảnh trên dịch vụ lưu ảnh', 'is_combo': 'Là combo',
        'status': 'Đang bán, tạm hết hoặc ẩn', 'sold_count': 'Số lượng đã bán', 'rating_avg': 'Điểm đánh giá trung bình (tính lại khi có đánh giá)',
        'rating_count': 'Số lượt đánh giá đang hiển thị', 'created_at': 'Thời điểm tạo',
    },
    'cart_items': {
        'id': 'Mã dòng giỏ hàng', 'user_id': 'Thành viên sở hữu giỏ', 'product_id': 'Món',
        'choice_ids': 'Mã các lựa chọn, sắp tăng dần, ví dụ "3,17"', 'quantity': 'Số lượng', 'note': 'Ghi chú cho món',
        'updated_at': 'Lần cập nhật cuối',
    },
    'orders': {
        'id': 'Mã đơn (nội bộ)', 'code': 'Mã đơn hiển thị, ví dụ TAV7K3MPQ2X, dùng trên địa chỉ trang và nội dung chuyển khoản',
        'channel_id': 'Kênh bán: website, tại quầy, sàn', 'external_code': 'Mã đơn trên sàn (đơn sàn ghi chi tiết)',
        'user_id': 'Thành viên đặt đơn; trống với đơn tại quầy, đơn sàn', 'staff_id': 'Nhân viên tạo hoặc xử lý đơn',
        'fulfillment': 'Giao tận nơi hoặc đến lấy', 'receiver_name': 'Tên người nhận', 'phone': 'Số điện thoại người nhận',
        'address': 'Địa chỉ giao', 'zone_id': 'Khu vực giao (quyết định phí giao)', 'note': 'Ghi chú của khách',
        'subtotal': 'Tổng tiền hàng', 'promotion_discount': 'Giảm từ chương trình tự động và hạng thành viên',
        'coupon_discount': 'Giảm từ mã giảm giá', 'shipping_fee': 'Phí giao hàng', 'shipping_discount': 'Giảm phí giao (mã miễn phí giao)',
        'channel_fee': 'Phí sàn thu của tiệm', 'total': 'Số tiền khách phải trả', 'coupon_id': 'Mã giảm giá đã dùng',
        'points_earned': 'Điểm cộng khi đơn hoàn tất',
        'payment_method': 'cod; bank_qr (VietQR, tự xác nhận); momo_qr (ảnh QR của tiệm, nhân viên xác nhận); cash, channel cho đơn tại quầy, đơn sàn',
        'payment_status': 'Chưa thanh toán, đã thanh toán, đã hoàn tiền', 'status': 'Trạng thái xử lý của đơn',
        'cancel_reason': 'Lý do huỷ', 'created_at': 'Thời điểm đặt', 'updated_at': 'Lần cập nhật cuối',
    },
    'order_items': {
        'id': 'Mã dòng', 'order_id': 'Đơn hàng', 'product_id': 'Món (trống nếu món đã bị xoá)',
        'product_name': 'Tên món tại thời điểm mua', 'options_text': 'Tên các lựa chọn tại thời điểm mua',
        'choice_ids': 'Mã các lựa chọn, dùng khi đặt lại đơn', 'note': 'Ghi chú của khách cho món',
        'unit_price': 'Đơn giá đã gồm phụ thu lựa chọn', 'quantity': 'Số lượng', 'line_total': 'Thành tiền',
    },
    'payments': {
        'id': 'Mã yêu cầu thanh toán', 'order_id': 'Đơn hàng', 'method': 'bank_qr (VietQR) hoặc momo_qr (ảnh QR của tiệm)',
        'transfer_content': 'Nội dung khách phải ghi khi chuyển (mặc định là mã đơn)', 'amount': 'Số tiền phải chuyển',
        'status': 'Đang chờ, đã thanh toán, hết hạn, đã hoàn tiền', 'expires_at': 'Hạn chờ thanh toán',
        'customer_notified_at': 'Lúc khách bấm "Tôi đã chuyển khoản"; có giá trị thì đơn không tự huỷ',
        'paid_at': 'Thời điểm xác nhận đã nhận tiền', 'confirmed_by': 'Nhân viên xác nhận; trống nếu hệ thống tự xác nhận',
        'refunded_at': 'Thời điểm ghi nhận hoàn tiền', 'refund_note': 'Ghi chú hoàn tiền', 'created_at': 'Thời điểm tạo',
    },
    'bank_transactions': {
        'id': 'Mã bản ghi', 'provider': 'Dịch vụ báo giao dịch (sepay)', 'provider_txn_id': 'Mã giao dịch phía dịch vụ',
        'amount': 'Số tiền vào', 'content': 'Nội dung chuyển khoản', 'received_at': 'Thời điểm ngân hàng ghi nhận',
        'raw_payload': 'Dữ liệu gốc dịch vụ gửi (để đối chiếu)', 'payment_id': 'Yêu cầu thanh toán đã khớp; trống: chưa khớp',
        'created_at': 'Thời điểm hệ thống nhận',
    },
    'coupons': {
        'id': 'Mã bản ghi', 'code': 'Mã khách nhập, ví dụ MUC20', 'description': 'Mô tả hiển thị',
        'type': 'Giảm %, giảm số tiền, miễn phí giao', 'value': 'Số % hoặc số tiền; với miễn phí giao là mức miễn tối đa',
        'min_order': 'Tiền hàng tối thiểu (sau khuyến mãi)', 'max_discount': 'Mức giảm tối đa (mã %)',
        'usage_limit': 'Tổng số lượt dùng; trống: không giới hạn', 'per_user_limit': 'Số lượt mỗi khách',
        'used_count': 'Số lượt đã dùng', 'new_customer_only': 'Chỉ cho đơn đầu tiên',
        'points_cost': 'Số điểm để đổi mã; trống: mã công khai', 'starts_at': 'Bắt đầu', 'ends_at': 'Kết thúc',
        'is_active': 'Đang bật',
    },
    'user_coupons': {
        'id': 'Mã bản ghi', 'user_id': 'Thành viên', 'coupon_id': 'Mã đã đổi bằng điểm',
        'used_order_id': 'Đơn đã dùng mã; trống: mã còn trong ví', 'created_at': 'Thời điểm đổi',
    },
    'promotions': {
        'id': 'Mã bản ghi', 'name': 'Tên chương trình', 'type': 'Giảm theo danh mục, hoặc mua X giảm Y',
        'discount_percent': 'Phần trăm giảm', 'target_category_id': 'Danh mục được giảm',
        'trigger_category_id': 'Danh mục phải mua kèm (chỉ với mua X giảm Y)',
        'daily_start': 'Giờ bắt đầu trong ngày', 'daily_end': 'Giờ kết thúc; nhỏ hơn giờ bắt đầu nghĩa là qua nửa đêm',
        'starts_at': 'Ngày bắt đầu', 'ends_at': 'Ngày kết thúc', 'is_active': 'Đang bật',
    },
    'reviews': {
        'id': 'Mã đánh giá', 'product_id': 'Món được đánh giá', 'user_id': 'Khách viết', 'order_id': 'Đơn hoàn tất chứa món',
        'rating': 'Số sao từ 1 đến 5', 'comment': 'Nhận xét (không bắt buộc)', 'is_visible': 'Đang hiển thị (quản trị ẩn được)',
        'created_at': 'Thời điểm viết',
    },
    'ingredients': {
        'id': 'Mã nguyên liệu', 'name': 'Tên', 'unit': 'Đơn vị: gói, kg, lít, chai...', 'stock_qty': 'Tồn hiện tại, có thể âm',
        'min_qty': 'Ngưỡng cảnh báo sắp hết', 'avg_cost': 'Giá vốn bình quân một đơn vị (đồng)',
    },
    'product_ingredients': {
        'product_id': 'Món', 'ingredient_id': 'Nguyên liệu', 'quantity': 'Lượng nguyên liệu cho một phần món',
    },
    'purchase_orders': {
        'id': 'Mã bản ghi', 'code': 'Mã phiếu nhập, dạng PN...', 'supplier_id': 'Nhà cung cấp', 'staff_id': 'Người lập phiếu',
        'total': 'Tổng tiền phiếu', 'note': 'Ghi chú', 'received_at': 'Thời điểm nhận hàng',
    },
    'purchase_order_items': {
        'id': 'Mã dòng', 'purchase_order_id': 'Phiếu nhập', 'ingredient_id': 'Nguyên liệu', 'quantity': 'Số lượng nhập',
        'unit_cost': 'Đơn giá nhập',
    },
    'stock_counts': {
        'id': 'Mã bản ghi', 'code': 'Mã phiếu kiểm kho, dạng KK...', 'staff_id': 'Người kiểm', 'note': 'Ghi chú',
        'created_at': 'Thời điểm lưu phiếu',
    },
    'stock_count_items': {
        'id': 'Mã dòng', 'stock_count_id': 'Phiếu kiểm kho', 'ingredient_id': 'Nguyên liệu',
        'system_qty': 'Tồn hệ thống lúc lưu phiếu', 'actual_qty': 'Số đếm thực tế', 'reason': 'Lý do chênh lệch',
    },
    'stock_movements': {
        'id': 'Mã dòng sổ kho', 'ingredient_id': 'Nguyên liệu', 'type': 'Nhập, xuất, điều chỉnh',
        'quantity': 'Lượng thay đổi; âm khi giảm tồn', 'ref_type': 'Chứng từ gốc: phiếu nhập, đơn hàng, phiếu kiểm kho',
        'ref_id': 'Mã chứng từ gốc', 'note': 'Diễn giải', 'staff_id': 'Người thực hiện', 'created_at': 'Thời điểm',
    },
    'posts': {
        'id': 'Mã bài', 'category': 'Chuyên mục', 'title': 'Tiêu đề', 'slug': 'Tên không dấu trên địa chỉ trang',
        'thumbnail_url': 'Ảnh đại diện bài', 'excerpt': 'Tóm tắt', 'content': 'Nội dung', 'author_id': 'Người viết',
        'is_published': 'Đã đăng hay bản nháp', 'published_at': 'Thời điểm đăng',
    },
    'post_comments': {
        'id': 'Mã bình luận', 'post_id': 'Bài viết', 'user_id': 'Thành viên bình luận', 'content': 'Nội dung (2 đến 1000 ký tự)',
        'is_visible': 'Đang hiển thị (quản trị ẩn được)', 'created_at': 'Thời điểm gửi',
    },
    'banners': {
        'id': 'Mã banner', 'type': 'Ảnh trình chiếu trang chủ hoặc pop-up', 'title': 'Tiêu đề (dùng làm chữ thay thế cho ảnh)',
        'image_url': 'Đường dẫn ảnh', 'link': 'Liên kết khi bấm: đường dẫn nội bộ hoặc https', 'sort_order': 'Thứ tự hiển thị',
        'is_active': 'Đang bật',
    },
    'contacts': {
        'id': 'Mã tin nhắn', 'name': 'Họ tên người gửi', 'email': 'Email', 'phone': 'Số điện thoại (không bắt buộc)',
        'message': 'Nội dung', 'status': 'Mới hoặc đã xử lý', 'created_at': 'Thời điểm gửi',
    },
}


def chapter2_data(schema):
    # ---------------- 2.7
    r.h2('2.7. Thiết kế cơ sở dữ liệu')
    r.h3('2.7.1. Mô hình dữ liệu logic')
    total = sum(len(v) for v in TABLE_PURPOSE.values())
    assert total == len(schema), f'TABLE_PURPOSE có {total} bảng, CSDL có {len(schema)} bảng'
    r.p(f'CSDL có {len(schema)} bảng, chia thành sáu nhóm theo nghiệp vụ. Khi thiết kế, nhóm em phải chọn cách làm ở một '
        'số chỗ, và lý do của từng lựa chọn được ghi dưới đây.')
    r.p('Thứ nhất, mọi kênh bán dùng chung một bảng đơn hàng. Bảng `orders` có cột kênh bán, mã đơn trên sàn và phí sàn, '
        'nên đơn website, đơn tại quầy và đơn sàn được thống kê cùng một câu truy vấn. Thứ hai, chi tiết đơn chép lại tên '
        'món, tên lựa chọn và giá lúc mua. Nếu sau này chủ tiệm đổi tên hay đổi giá món thì các đơn cũ vẫn giữ đúng như khi '
        'khách đặt. Ngược lại, giỏ hàng (`cart_items`) không lưu giá; giá luôn được tính lại từ bảng sản phẩm, nên không ai '
        'sửa được giá từ phía trình duyệt.')
    r.p('Combo không có bảng riêng. Một combo là một sản phẩm có các nhóm lựa chọn với số chọn tối thiểu và tối đa, giống '
        'cách món thường có nhóm "Độ cay". Tiền được lưu bằng số nguyên (đồng) để tránh sai số của số thực, còn số lượng '
        'nguyên liệu dùng kiểu DECIMAL(12,3) vì có những thứ tính theo 0,25 kg hay 1,5 lít.')
    r.p('Điểm thưởng và tồn kho được thiết kế theo cùng một ý: cột số dư ở bảng chính (`users.points`, `ingredients.stock_qty`) '
        'đi kèm một bảng sổ ghi mọi lần thay đổi (`point_transactions`, `stock_movements`). Khi số dư có vấn đề, chủ tiệm mở '
        'sổ ra là biết nó thay đổi lúc nào, vì đơn hay phiếu nào.')
    rows = []
    for group, tables in TABLE_PURPOSE.items():
        for name, purpose in tables:
            rows.append([group, name, purpose])
    r.table('Danh sách các bảng của cơ sở dữ liệu', ['Nhóm', 'Tên bảng', 'Mục đích'], rows, widths=[3.6, 4.6, 7.8], font_size=11)
    r.p('Các sơ đồ quan hệ dưới đây vẽ theo ký pháp "chân chim": một vạch là "đúng một", vòng tròn là "có thể không có", '
        'chân chim là "nhiều". Dấu * trước tên cột cho biết cột bắt buộc (NOT NULL). Sơ đồ được sinh tự động từ cấu trúc '
        'CSDL thật bằng tệp `docs/report/gen_erd.py`, chia theo nhóm nghiệp vụ; bảng thuộc nhóm khác được tô xám và chỉ ghi '
        'khoá chính. Các khoá ngoại ghi người thao tác (nhân viên xử lý đơn, người xác nhận tiền, người lập phiếu, người '
        'viết bài) đều trỏ tới `users`; chúng em không vẽ đường nối cho các cột này để hình đỡ rối. Bảng `categories` có cột '
        '`parent_id` trỏ về chính nó để làm danh mục cha – con.')
    r.figure(diagram('erd-tai-khoan.png'), 'Sơ đồ quan hệ nhóm bảng tài khoản – thành viên', width_cm=11)
    r.figure(diagram('erd-san-pham.png'), 'Sơ đồ quan hệ nhóm bảng sản phẩm – khuyến mãi – giỏ hàng', width_cm=12.5)
    r.figure(diagram('erd-ban-hang.png'), 'Sơ đồ quan hệ nhóm bảng đơn hàng – thanh toán – kênh bán', width_cm=12.2)
    r.figure(diagram('erd-noi-dung.png'), 'Sơ đồ quan hệ nhóm bảng nội dung và đánh giá', width_cm=12)
    r.figure(diagram('erd-kho.png'), 'Sơ đồ quan hệ nhóm bảng kho – nhập hàng', width_cm=13.5)

    r.h3('2.7.2. Mô hình dữ liệu vật lý')
    r.p('CSDL chạy trên MariaDB với bộ máy lưu trữ InnoDB, vì InnoDB có giao dịch, khoá dòng và khoá ngoại. Bảng mã là '
        'utf8mb4 để lưu đủ tiếng Việt và biểu tượng cảm xúc trong bình luận. Dưới đây là cấu trúc các bảng chính; toàn bộ '
        'lệnh tạo bảng nằm trong tệp `database/schema.sql`.')
    for table, notes in COLUMN_NOTES.items():
        body = []
        for col in schema[table]:
            cons = []
            if col['key'] == 'PRI':
                cons.append('Khoá chính')
            if col['fk']:
                cons.append('Khoá ngoại → ' + col['fk'])
            if col['key'] == 'UNI':
                cons.append('Duy nhất')
            if not col['nullable'] and col['key'] != 'PRI':
                cons.append('Bắt buộc')
            col_type = col['type'].replace("','", "', '")      # cho kiểu enum dài xuống dòng được trong ô
            body.append([col['name'], col_type, ', '.join(cons), notes.get(col['name'], '')])
        r.table(f'Cấu trúc bảng {table}', ['Tên trường', 'Kiểu dữ liệu', 'Ràng buộc', 'Mô tả'], body,
                widths=[3.6, 3.9, 3.5, 5], font_size=11)
    r.p('Ngoài khoá chính và khoá ngoại, một số khoá duy nhất nhiều cột giữ đúng luật nghiệp vụ ngay trong CSDL. Khoá '
        '`bank_transactions (provider, provider_txn_id)` bảo đảm mỗi giao dịch ngân hàng chỉ được ghi một lần dù SePay báo '
        'lặp. Khoá `orders (channel_id, external_code)` chặn việc ghi một mã đơn sàn hai lần. Khoá '
        '`channel_daily_summaries (channel_id, summary_date)` để mỗi sàn mỗi ngày chỉ có một dòng tổng kết. Khoá '
        '`reviews (product_id, user_id, order_id)` để mỗi món của mỗi đơn chỉ được đánh giá một lần. Còn '
        '`cart_items (user_id, product_id, choice_ids)` gộp cùng món, cùng lựa chọn vào một dòng giỏ.')
    r.p('Khi tách chuyển khoản thành hai cách, nhóm em thêm giá trị `momo_qr` vào kiểu ENUM của `orders.payment_method` và '
        '`payments.method`. CSDL tạo từ trước chỉ cần chạy hai lệnh `ALTER TABLE ... MODIFY` (ghi trong README), dữ liệu cũ '
        'không phải chuyển đổi.')

    # ---------------- 2.8
    r.h2('2.8. Thiết kế giả mã')
    r.p('Phần này viết giả mã cho những chức năng có nhiều điều kiện hoặc phải chạy đúng khi nhiều người thao tác cùng lúc.')
    r.h3('2.8.1. Đăng nhập bằng mật khẩu có giới hạn số lần thử')
    r.code('''HÀM đăng_nhập(email, mật_khẩu):
    NẾU số_lần_sai(email, 15 phút) >= 5 HOẶC số_lần_sai(IP, 15 phút) >= 20:
        BÁO LỖI "Nhập sai quá nhiều lần, thử lại sau 15 phút"
    người_dùng ← tìm_theo_email(email)
    NẾU người_dùng tồn tại VÀ có mật khẩu:
        hợp_lệ ← so_khớp_băm(mật_khẩu, người_dùng.mật_khẩu_băm)
    NGƯỢC LẠI:
        băm(mật_khẩu)       // tốn thời gian như nhau, không lộ email có tồn tại
        hợp_lệ ← SAI
    NẾU KHÔNG hợp_lệ:
        ghi_một_lần_sai(email, địa_chỉ_IP)
        BÁO LỖI "Email hoặc mật khẩu không đúng"
    NẾU người_dùng bị khoá:  BÁO LỖI "Tài khoản đã bị khoá"
    xoá_các_lần_sai(email)
    đổi_mã_phiên(); lưu người_dùng vào phiên
    TRẢ VỀ "thành công"''')
    r.h3('2.8.2. Đặt lại mật khẩu bằng mã xác nhận')
    r.code('''HÀM đặt_lại_mật_khẩu(email, mã_nhập, mật_khẩu_mới):
    kiểm_tra_độ_mạnh(mật_khẩu_mới)   // làm trước: sai dạng không làm mất lượt
    người_dùng ← tìm_theo_email(email)
    bản_ghi ← mã còn hiệu lực mới nhất (chưa dùng, chưa quá 10 phút)
    NẾU không có bản_ghi HOẶC bản_ghi.số_lần_sai >= 5:
        BÁO LỖI "Mã không đúng hoặc đã hết hạn"
    NẾU HMAC(mã_nhập, khoá_bí_mật) ≠ bản_ghi.mã_băm:   // so sánh thời gian cố định
        tăng bản_ghi.số_lần_sai
        BÁO LỖI "Mã không đúng hoặc đã hết hạn"
    lưu băm(mật_khẩu_mới); đánh dấu email đã xác thực
    đánh dấu bản_ghi đã dùng; xoá các lần đăng nhập sai của email''')
    r.h3('2.8.3. Gộp giỏ hàng khi đăng nhập')
    r.code('''HÀM gộp_giỏ_khi_đăng_nhập(mã_thành_viên):
    giỏ_phiên ← các dòng giỏ hàng đang lưu trong phiên
    NẾU giỏ_phiên rỗng: KẾT THÚC
    BẮT ĐẦU GIAO DỊCH
        VỚI MỖI dòng (món, lựa_chọn, số_lượng, ghi_chú) TRONG giỏ_phiên:
            NẾU thành viên đã có dòng (món, lựa_chọn):
                số_lượng_mới ← NHỎ NHẤT(số_lượng_cũ + số_lượng, 50)
                cập nhật dòng đó
            NGƯỢC LẠI NẾU thành viên chưa đủ 50 dòng:
                thêm dòng mới vào bảng cart_items
    KẾT THÚC GIAO DỊCH
    xoá giỏ_phiên; tính lại số món hiển thị trên biểu tượng giỏ hàng''')
    r.h3('2.8.4. Tính tiền đơn hàng')
    r.p('Trang thanh toán (bản xem trước), bước ghi đơn và màn hình bán tại quầy gọi cùng một hàm, nên con số khách thấy '
        'và con số lưu vào đơn luôn khớp. Không khoản giảm nào làm tiền âm. Khi tính phần trăm, tiền lẻ được làm tròn '
        'xuống đến đồng.')
    r.code('''HÀM tính_tiền(các_dòng, khách, cách_nhận, khu_vực, mã_nhập, thời_điểm):
    các_dòng ← các dòng còn bán được
    tạm_tính ← Σ dòng.đơn_giá × dòng.số_lượng
    // a) Chương trình tự động: mỗi dòng chỉ hưởng MỘT chương trình giảm nhiều nhất
    các_CT ← chương trình đang bật, trong khoảng ngày, giờ hiện tại trong khung giờ
             // giờ kết thúc < giờ bắt đầu: khung giờ qua nửa đêm (22:30 – 02:30)
    VỚI MỖI dòng:
        CT_hợp_lệ ← các_CT có danh mục được giảm chứa món của dòng
                    (loại "mua X giảm Y": giỏ phải có món thuộc danh mục X)
        NẾU có: giảm_KM += làm_tròn_xuống(thành_tiền × max(CT_hợp_lệ.%) / 100)
    // b) Ưu đãi hạng thành viên, có mức trần (khách lẻ tại quầy: bỏ qua)
    cơ_sở ← tạm_tính − giảm_KM
    giảm_hạng ← NHỎ NHẤT(làm_tròn_xuống(cơ_sở × hạng.% / 100), hạng.mức_trần)
    tiền_hàng ← tạm_tính − giảm_KM − giảm_hạng
    // c) Phí giao theo khu vực (đơn đến lấy: 0)
    phí_giao ← (cách_nhận = giao tận nơi) ? khu_vực.phí : 0
    // d) Một mã giảm giá
    NẾU mã_nhập khác rỗng:
        mã ← tìm mã
        KIỂM TRA lần lượt: tồn tại; đang bật; trong thời hạn;
            mã đổi điểm phải có trong ví; mã khách mới chỉ cho đơn đầu tiên;
            còn lượt chung; còn lượt của khách; tiền_hàng ≥ mã.đơn_tối_thiểu
        NẾU sai một điều kiện: ghi lý do vào lỗi_mã (không ném lỗi), bỏ qua mã
        NẾU mã.loại = miễn phí giao:
            giảm_phí ← NHỎ NHẤT(mã.giá_trị, phí_giao)
        NGƯỢC LẠI:
            giảm_mã ← (loại %) ? tiền_hàng × mã.giá_trị / 100 : mã.giá_trị
            giảm_mã ← NHỎ NHẤT(giảm_mã, mã.mức_tối_đa, tiền_hàng)
    tổng ← LỚN NHẤT(0, tiền_hàng − giảm_mã + phí_giao − giảm_phí)
    TRẢ VỀ bảng chi tiết (tạm_tính, các khoản giảm, phí_giao, tổng, lỗi_mã)''')
    r.h3('2.8.5. Ghi đơn hàng trong một giao dịch')
    r.code('''HÀM đặt_hàng(khách, dữ_liệu_form):
    NẾU kênh website tắt HOẶC ngoài giờ nhận đơn: BÁO LỖI
    kiểm tra cách nhận, phương thức thanh toán, ghi chú
    // form KHÔNG mang bất kỳ con số tiền nào
    BẮT ĐẦU GIAO DỊCH
        khoá dòng người dùng (SELECT ... FOR UPDATE)  // bấm 2 lần: chạy lần lượt
        giỏ ← đọc lại giỏ từ CSDL
        NẾU giỏ rỗng HOẶC có món không còn bán: HUỶ GIAO DỊCH, BÁO LỖI
        người_nhận ← địa chỉ trong sổ hoặc form (khu vực phải còn giao)
        bảng_tiền ← tính_tiền(giỏ, khách, cách_nhận, khu_vực, mã, bây giờ)
        NẾU có mã mà bảng_tiền.lỗi_mã khác rỗng: HUỶ GIAO DỊCH, BÁO lỗi_mã
        NẾU có mã:
            UPDATE coupons SET used_count = used_count + 1
             WHERE id = mã.id
               AND (usage_limit IS NULL OR used_count < usage_limit)
            NẾU không dòng nào bị đổi: HUỶ GIAO DỊCH, BÁO "mã vừa hết lượt"
        ghi đơn (mã đơn ngẫu nhiên, thử lại nếu trùng) với số tiền của bảng_tiền
        VỚI MỖI dòng giỏ:
            ghi chi tiết đơn (chép tên món, tên lựa chọn, đơn giá, thành tiền)
        ghi lịch sử "Chờ xác nhận"; ghi lượt dùng mã (và mã trong ví đã dùng)
        NẾU chọn bank_qr HOẶC momo_qr:
            tạo yêu cầu thanh toán (nội dung = mã đơn, hạn 15 phút)
        NẾU khách tick "lưu địa chỉ" VÀ sổ chưa đủ 10: thêm vào sổ địa chỉ
        xoá giỏ
    KẾT THÚC GIAO DỊCH
    trả trang đơn hàng; SAU KHI TRẢ: gửi thư xác nhận''')
    r.h3('2.8.6. Xác nhận thanh toán chuyển khoản')
    r.code('''HÀM khách_báo_đã_chuyển(yêu_cầu):
    BẮT ĐẦU GIAO DỊCH
        khoá đơn; khoá yêu_cầu        // mọi nơi đều khoá theo thứ tự đơn → yêu cầu
        NẾU yêu_cầu hết chờ HOẶC đơn đã huỷ HOẶC đã quá hạn: BÁO LỖI
        yêu_cầu.lúc_khách_báo ← bây giờ    // từ đây đơn không tự huỷ khi hết giờ
        ghi lịch sử "Khách báo đã chuyển khoản"
    KẾT THÚC GIAO DỊCH

HÀM nhân_viên_xác_nhận(yêu_cầu, nhân_viên):
    BẮT ĐẦU GIAO DỊCH
        khoá đơn; khoá yêu_cầu
        NẾU yêu_cầu không còn chờ: BÁO LỖI    // lần bấm thứ hai bị từ chối
        NẾU đơn đã huỷ: BÁO LỖI
        yêu_cầu ← đã thanh toán; yêu_cầu.người_xác_nhận ← nhân_viên
        đơn.thanh_toán ← đã thanh toán
        NẾU đơn đang "Chờ xác nhận": đơn ← "Đã xác nhận"; ghi lịch sử
    KẾT THÚC GIAO DỊCH

HÀM huỷ_đơn_quá_hạn():   // khi đơn được mở, hoặc lệnh bin/expire-payments.php
    VỚI MỖI yêu_cầu đang chờ, khách chưa báo, đã quá hạn:
        trong một giao dịch: khoá đơn, khoá yêu_cầu, kiểm tra lại
        yêu_cầu ← hết hạn; đơn ← đã huỷ ("Hết hạn thanh toán")
        trả lại lượt dùng mã''')
    r.h3('2.8.7. Xử lý webhook báo giao dịch ngân hàng')
    r.code('''HÀM nhận_webhook(tiêu_đề, nội_dung):
    NẾU chưa cấu hình khoá HOẶC Authorization ≠ "Apikey " + khoá:
        TRẢ VỀ 401                       // so sánh với thời gian cố định
    giao_dịch ← đọc nội_dung JSON
    NẾU không đọc được: ghi nhật ký, TRẢ VỀ 200
    NẾU không phải tiền vào: TRẢ VỀ 200 ("ignored")
    BẮT ĐẦU GIAO DỊCH
        thêm vào bank_transactions
        NẾU trùng khoá duy nhất (provider, provider_txn_id):
            TRẢ VỀ 200 ("duplicate")     // dịch vụ báo lặp
        nội_dung_gọn ← chỉ giữ chữ và số, viết hoa
        yêu_cầu ← yêu cầu bank_qr có nội dung nằm trong nội_dung_gọn
        NẾU không có yêu_cầu: để chưa khớp
        khoá đơn; khoá yêu_cầu
        NẾU yêu_cầu không còn chờ HOẶC đơn đã huỷ: để chưa khớp
        NẾU quá hạn lúc ngân hàng ghi nhận: cho hết hạn, huỷ đơn; để chưa khớp
        NẾU số_tiền < yêu_cầu.số_tiền: để chưa khớp   // nhân viên xử lý
        yêu_cầu ← đã thanh toán; gắn giao dịch với yêu_cầu
        đơn.thanh_toán ← đã thanh toán; ghi lịch sử
    KẾT THÚC GIAO DỊCH
    TRẢ VỀ 200 {"success": true}    // luôn báo đã nhận để dịch vụ không gửi lại''')
    r.h3('2.8.8. Nhập hàng theo giá vốn bình quân và trừ kho khi bán')
    r.p('Số lượng nguyên liệu được đổi ra số nguyên phần nghìn trước khi tính (1,5 kg thành 1500), nên phép cộng trừ tồn '
        'không bị sai số. Giá vốn bình quân được làm tròn đến đồng.')
    r.code('''HÀM lập_phiếu_nhập(nhà_cung_cấp, các_dòng):     // mỗi dòng: nguyên liệu, SL, giá nhập
    kiểm tra: có nhà cung cấp, mỗi nguyên liệu chỉ một dòng, SL > 0, tối đa 100 dòng
    BẮT ĐẦU GIAO DỊCH
        khoá các dòng nguyên liệu theo mã tăng dần    // cùng thứ tự với trừ kho
        ghi phiếu (mã PN..., tổng = Σ làm_tròn(SL × giá nhập))
        VỚI MỖI dòng:
            tồn_cũ ← LỚN NHẤT(0, nguyên_liệu.tồn)    // tồn âm coi như 0
            giá_mới ← làm_tròn((tồn_cũ × giá_cũ + SL × giá_nhập) / (tồn_cũ + SL))
            tồn ← tồn + SL; giá_vốn ← giá_mới
            ghi sổ kho: loại "nhập", tham chiếu phiếu
    KẾT THÚC GIAO DỊCH

HÀM trừ_kho_theo_đơn(đơn):         // gọi BÊN TRONG giao dịch hoàn tất đơn
    nhu_cầu ← Σ (định_mức của món × SL món) theo từng nguyên liệu, xếp theo mã
    NẾU nhu_cầu rỗng HOẶC đơn này đã trừ kho rồi: KẾT THÚC
    VỚI MỖI nguyên liệu TRONG nhu_cầu:
        tồn ← tồn − lượng                  // cho phép âm: bán trước, nhập sau
        ghi sổ kho: loại "xuất", tham chiếu đơn''')
    r.h3('2.8.9. Đổi điểm lấy mã giảm giá')
    r.code('''HÀM đổi_điểm(khách, mã):
    BẮT ĐẦU GIAO DỊCH
        NẾU mã không có giá điểm HOẶC mã không còn hiệu lực: BÁO LỖI
        NẾU số mã này khách đang giữ trong ví >= mã.lượt_mỗi_khách: BÁO LỖI
        UPDATE users SET points = points − mã.giá_điểm
         WHERE id = khách AND points >= mã.giá_điểm
        NẾU không dòng nào bị đổi: HUỶ GIAO DỊCH, BÁO "không đủ điểm"
        ghi sổ điểm: −mã.giá_điểm, lý do "Đổi điểm lấy mã ..."
        thêm mã vào ví (user_coupons, chưa dùng)
    KẾT THÚC GIAO DỊCH
    NẾU CSDL báo khoá chết hoặc chờ khoá quá lâu: BÁO "hệ thống bận, bấm lại"''')
    r.p('Điều kiện `points >= giá_điểm` nằm ngay trong câu UPDATE chứ không kiểm tra trước bằng một câu SELECT. Nếu khách '
        'bấm đổi hai lần thật nhanh, câu UPDATE thứ hai sẽ thấy số điểm đã bị trừ và không đổi dòng nào, nên điểm không '
        'bao giờ bị trừ quá số dư.')


# =====================================================================================
# CHƯƠNG 3
# =====================================================================================
COMMITS = [
    ('19/11 19:21', 'Khởi tạo khung MVC, lược đồ CSDL, trang chủ lấy dữ liệu từ MySQL'),
    ('19/11 20:44', 'CSDL bản 2 và tách khung thành Controller – Service – Repository – Middleware'),
    ('19/11 21:02', 'Mô-đun tài khoản: đăng ký, đăng nhập bằng mật khẩu, Google, quên mật khẩu, hồ sơ'),
    ('19/11 21:09', 'Bộ sinh báo cáo Word và nội dung báo cáo cho phần đã làm'),
    ('19/11 21:33', 'Trang sản phẩm (danh sách, danh mục, tìm kiếm, chi tiết) và giỏ hàng phía máy chủ'),
    ('19/11 21:57', 'Bỏ đăng nhập bằng mã email; quên mật khẩu bằng mã 6 số; gửi thư sau khi trả trang'),
    ('19/11 22:20', 'Đặt hàng, khuyến mãi, thanh toán QR và khung trang quản trị'),
    ('19/11 22:55', 'Quản trị: đơn hàng, bán tại quầy, tổng kết sàn, thống kê'),
    ('20/11 00:46', 'Khôi phục giao diện cũ phía khách theo yêu cầu của chủ tiệm'),
    ('20/11 19:16', 'Đưa ảnh nội dung ra khỏi Git, chuyển vào public/uploads'),
    ('20/11 19:47', 'Báo cáo: biểu đồ UML, kịch bản, giả mã, kiểm thử, đánh giá'),
    ('20/11 19:54', 'Tin tức, liên hệ, trợ lý, đánh giá, điểm thưởng, sổ địa chỉ, hai cách chuyển khoản, khuyến mãi tại quầy, kho'),
]


def chapter3_build(schema):
    r.h1('CHƯƠNG 3. XÂY DỰNG VÀ TRIỂN KHAI HỆ THỐNG')
    r.h2('3.1. Xây dựng giao diện và cơ sở dữ liệu')
    r.p('Việc đầu tiên nhóm em làm là chuyển giao diện tĩnh sang các tệp giao diện PHP. Ở bản cũ, phần đầu trang, chân '
        'trang và khung chat được tải bằng JavaScript sau khi trang hiện ra, nên có lúc trang bị nháy. Bây giờ các phần này '
        'là thành phần dùng chung và được ghép ở máy chủ. Trạng thái đăng nhập trên đầu trang cũng do máy chủ quyết định.')
    r.p(f'CSDL được tạo từ tệp `database/schema.sql`, gồm {len(schema)} bảng và '
        f'{sum(1 for t in schema.values() for c in t if c["fk"])} khoá ngoại. Dữ liệu cũ được nạp lại bằng ba tệp lệnh: '
        '`database/seed.php` chuyển 5 danh mục và 99 món cùng các lựa chọn như độ cay từ tệp JSON của bản tĩnh; '
        '`database/seed_promotions.php` nạp các mã giảm giá và chương trình khuyến mãi thật của tiệm; '
        '`database/seed_content.php` nạp banner, pop-up và các bài tin tức. Chạy lại các tệp này không tạo dữ liệu trùng.')

    r.h2('3.2. Xây dựng các mô-đun của hệ thống')
    r.h3('3.2.1. Kiến trúc tổng thể')
    r.p(f'Hệ thống theo mô hình MVC, có thêm hai lớp Service và Repository {cite("fowler")} và một lớp Middleware chạy '
        'trước Controller. Bản khung đầu tiên chỉ có ba lớp Model – View – Controller; ngay trong buổi đầu, nhóm em tách thêm '
        'các lớp này, trước khi viết mô-đun đầu tiên. Khi mỗi lớp chỉ làm một việc, luật nghiệp vụ như cách tính tiền nằm '
        'ở một chỗ duy nhất, và năm người sửa cùng lúc ít khi đụng vào cùng một tệp.')
    r.table('Các lớp trong kiến trúc của hệ thống', ['Lớp', 'Thư mục', 'Nhiệm vụ'], [
        ['Cổng vào', 'public/index.php', 'Điểm vào duy nhất của mọi yêu cầu; chỉ thư mục public được lộ ra web'],
        ['Router', 'app/Core, config/routes.php', 'Ánh xạ địa chỉ trang tới Controller; kiểm tra mã CSRF với mọi yêu cầu POST'],
        ['Middleware', 'app/Middleware', 'Kiểm tra đăng nhập và vai trò trước khi vào Controller'],
        ['Controller', 'app/Controllers', 'Nhận dữ liệu từ yêu cầu, gọi Service, chọn giao diện trả về; không chứa câu lệnh SQL'],
        ['Service', 'app/Services', 'Luật nghiệp vụ: đăng nhập, tính giá, khuyến mãi, đặt hàng, kho...'],
        ['Repository', 'app/Repositories', 'Toàn bộ câu lệnh SQL, dùng PDO với câu lệnh chuẩn bị sẵn'],
        ['Model', 'app/Models', 'Đối tượng dữ liệu (người dùng, sản phẩm, đơn hàng...)'],
        ['View', 'app/Views', 'Giao diện; mọi dữ liệu in ra đều được mã hoá ký tự đặc biệt'],
    ], widths=[2.6, 4.6, 8.8])
    r.p('Một yêu cầu đi qua các bước: trình duyệt gửi yêu cầu tới `public/index.php`, Router tìm tuyến phù hợp, kiểm tra '
        'mã CSRF nếu là POST, chạy Middleware, rồi gọi Controller. Controller gọi Service, Service gọi Repository để đọc '
        'ghi CSDL. Kết quả đi ngược lại và được View dựng thành trang HTML, hoặc trả về JSON với các API.')
    r.code(snippet('app/Core/Router.php', 'dispatch'), 'Mã nguồn bộ định tuyến: kiểm tra CSRF và chạy middleware trước controller')

    r.h3('3.2.2. Các mô-đun chính và cách tương tác')
    r.table('Các mô-đun chính của hệ thống', ['Mô-đun', 'Chức năng', 'Tương tác với', 'Trạng thái'], [
        ['Tài khoản', 'Đăng ký, đăng nhập (mật khẩu, Google), quên mật khẩu bằng mã 6 số qua email, hồ sơ, đổi mật khẩu',
         'Mọi mô-đun cần biết người dùng; Máy chủ thư; Google', 'Đã xong'],
        ['Sản phẩm, đánh giá', 'Danh mục, danh sách, tìm kiếm, chi tiết với nhóm lựa chọn; đánh giá của khách đã mua', 'Giỏ hàng, Đặt hàng, Quản trị', 'Đã xong'],
        ['Giỏ hàng', 'Thêm, sửa, xoá món; giỏ trong phiên hoặc CSDL; gộp giỏ khi đăng nhập', 'Sản phẩm, Đặt hàng', 'Đã xong'],
        ['Đặt hàng', 'Tạo đơn trong một giao dịch, thư xác nhận, theo dõi, khách huỷ khi chưa xác nhận, đặt lại đơn cũ',
         'Giỏ hàng, Khuyến mãi, Thanh toán, Kho', 'Đã xong'],
        ['Khuyến mãi', 'Chương trình tự động theo danh mục, khung giờ, mua kèm; mã giảm giá ba loại; chiết khấu hạng; dùng cả tại quầy',
         'Đặt hàng, Bán tại quầy', 'Đã xong'],
        ['Thanh toán', 'COD; chuyển khoản VietQR tự xác nhận qua SePay; quét mã QR MoMo của tiệm, nhân viên xác nhận; hết hạn, hoàn tiền',
         'Đặt hàng, Quản trị, dịch vụ ngân hàng', 'Đã xong'],
        ['Thành viên', 'Tích điểm và nâng hạng khi đơn hoàn tất; đổi điểm lấy mã, ví mã; sổ địa chỉ', 'Đặt hàng, Khuyến mãi', 'Đã xong'],
        ['Quản trị', 'Sản phẩm, giá theo kênh, giá hàng loạt, mã, khuyến mãi, khách hàng, hạng, nhân viên, cấu hình, nhật ký, đơn hàng',
         'Mọi mô-đun', 'Đã xong'],
        ['Vận hành cửa hàng', 'Bán tại quầy, ghi đơn sàn, in hoá đơn, tổng kết sàn theo ngày, thống kê, giá vốn và lãi gộp',
         'Đặt hàng, Sản phẩm, Kho', 'Đã xong'],
        ['Kho – nhập hàng', 'Nhà cung cấp, nguyên liệu, định mức, phiếu nhập, kiểm kho, sổ kho, tự trừ kho khi bán', 'Đặt hàng, Thống kê', 'Đã xong'],
        ['Nội dung', 'Tin tức, bình luận, banner, pop-up, liên hệ, giới thiệu, chính sách, hướng dẫn, trang khuyến mãi', 'Quản trị', 'Đã xong'],
        ['Trợ lý và API', 'Trợ lý trả lời tự động, gợi ý món, thực đơn rút gọn, đơn gần đây', 'Sản phẩm, Khuyến mãi, Cấu hình', 'Đã xong'],
        ['Giao diện phía khách', 'Hệ thiết kế thống nhất, ngăn kéo giỏ hàng, bảng chọn món, ảnh WebP nhiều cỡ, khả năng tiếp cận, '
         'SEO, robots.txt và sitemap.xml', 'Mọi trang phía khách', 'Đã xong'],
        ['Trình sửa giao diện', '65 ảnh và chữ của giao diện sửa được trong quản trị, có trả về mặc định', 'Giao diện phía khách, Cấu hình',
         'Đã xong'],
    ], widths=[3, 5.8, 4.8, 2.4], font_size=11)

    r.h3('3.2.3. Công nghệ sử dụng')
    r.table('Công nghệ sử dụng và lý do lựa chọn', ['Thành phần', 'Công nghệ', 'Lý do chọn', 'Phương án đã cân nhắc'], [
        ['Ngôn ngữ máy chủ', 'PHP 8 thuần', 'Đúng nội dung học phần; hiểu rõ từng lớp xử lý; chạy trên mọi hosting giá rẻ',
         'Laravel: nhiều tính năng sẵn có nhưng che mất cơ chế bên dưới, khó giải thích khi bảo vệ'],
        ['CSDL', 'MySQL/MariaDB, InnoDB', 'Có giao dịch và khoá ngoại; có sẵn trong XAMPP và hosting', 'SQLite: không phù hợp nhiều người ghi đồng thời'],
        ['Truy cập CSDL', 'PDO, câu lệnh chuẩn bị sẵn', 'Chống chèn mã SQL; tắt chế độ giả lập để tham số được gửi tách khỏi câu lệnh', 'mysqli'],
        ['Giao diện', 'HTML, CSS, JavaScript thuần; phông tự lưu; một tệp biểu tượng SVG', 'Trang nhẹ, không phụ thuộc thư viện '
         'ngoài; kiểm soát được từng chi tiết', 'Bootstrap, Swiper, Font Awesome (bản cũ dùng, đã gỡ ở phía khách)'],
        ['Đăng nhập ngoài', f'Google OAuth 2.0 / OpenID Connect {cite("rfc6749", "google")}', 'Khách không phải tạo mật khẩu mới', 'Facebook: phải xét duyệt ứng dụng'],
        ['Gửi thư', 'SMTP của Gmail qua kết nối mã hoá', 'Miễn phí, đủ cho quy mô cửa hàng; nhóm tự viết lớp gửi thư', 'Dịch vụ gửi thư trả phí'],
        ['Thanh toán', f'VietQR theo chuẩn EMVCo {cite("napas", "emvco")}; webhook SePay {cite("sepay")}',
         'Mã QR do hệ thống tự sinh, không cần cổng thanh toán; SePay báo tiền vào qua webhook', 'VNPAY: phải đăng ký doanh nghiệp, phí theo giao dịch'],
        ['Lưu ảnh', f'Thư mục `public/uploads` hoặc Cloudinary {cite("cloudinary")}', 'Chọn bằng cấu hình; Cloudinary tự nén ảnh và phân phối qua CDN',
         'Lưu ảnh trong kho mã nguồn (cách cũ)'],
        ['Quản lý mã nguồn', 'Git, GitHub', 'Làm việc nhóm, theo dõi lịch sử thay đổi', ''],
    ], widths=[2.8, 3.6, 5.6, 4], font_size=11)

    r.h3('3.2.4. Quy trình phát triển')
    r.p('Nhóm em làm theo vòng lặp một tuần theo tinh thần Scrum. Đầu tuần cả nhóm chọn chức năng sẽ làm, cuối tuần chạy '
        'thử trên máy chủ thử nghiệm và cùng xem lại mã. Mỗi khi xong một mô-đun, người làm ghi nhận một lần (commit) lên '
        'Git kèm mô tả bằng tiếng Việt không dấu.')
    r.p('Kế hoạch ở mục 1.1.4 dự kiến phần phía khách xong vào đầu tháng 12. Thực tế khung MVC và CSDL được dựng ngay buổi '
        'đầu, nên các mô-đun bán hàng và quản trị xong sớm, trong hai ngày 19 và 20/11. Các Sprint còn lại được dành cho '
        'giao diện, kiểm thử trên nhiều trình duyệt và điện thoại, triển khai và bàn giao.')
    r.table('Các vòng phát triển (Sprint) và kết quả', ['Sprint', 'Thời gian', 'Mục tiêu', 'Kết quả'], [
        ['1', '19/11 – 22/11', 'CSDL 41 bảng, khung MVC, toàn bộ mô-đun bán hàng, quản trị, kho, nội dung, trợ lý', 'Hoàn thành'],
        ['2', '23/11 – 29/11', 'Làm lại giao diện phía khách theo góp ý của chủ tiệm (ba bản và một lượt tinh chỉnh), trình sửa '
         'giao diện, robots.txt và sitemap.xml, chụp ảnh màn hình, đo tốc độ', 'Hoàn thành'],
        ['3', '30/11 – 06/12', 'Kiểm thử toàn hệ thống trên nhiều trình duyệt và điện thoại, rà soát bảo mật', 'Kế hoạch'],
        ['4', '07/12 – 13/12', 'Triển khai lên hosting có HTTPS, chuyển ảnh lên Cloudinary, chạy thử cấu hình Apache', 'Kế hoạch'],
        ['5', '14/12 – 20/12', 'Hướng dẫn chủ cửa hàng sử dụng, hoàn thiện báo cáo', 'Kế hoạch'],
    ], widths=[1.6, 3, 8.8, 2.6], font_size=11)
    r.p('Lịch sử commit trên nhánh chính cho thấy thứ tự các phần được làm:')
    r.table('Lịch sử ghi nhận mã nguồn trên nhánh chính', ['Thời điểm', 'Nội dung'],
            [[t, c] for t, c in COMMITS], widths=[2.8, 13.2], font_size=11)

    # ---------------- mô-đun tài khoản
    r.h3('3.2.5. Mô-đun tài khoản')
    r.p('Khách đăng nhập được bằng email và mật khẩu hoặc bằng tài khoản Google. Trang đăng nhập và đăng ký có chung bố cục: '
        'nửa trái là dải cam với ảnh món, nửa phải là form, phía trên form có hai nút chuyển qua lại. Đăng ký xong là đăng nhập luôn, không phải chờ thư xác thực. Bản đầu của mô-đun có '
        'thêm cách đăng nhập bằng mã gửi qua email; sau đó nhóm em bỏ cách này để luồng đăng nhập gọn hơn, và chỉ dùng mã '
        'email cho việc quên mật khẩu.')
    r.figure(img('bc-tai-khoan.png'), 'Đăng nhập, đăng ký (hàng trên); quên mật khẩu, nhập mã và mật khẩu mới (hàng dưới)', width_cm=15.5)
    r.p('Gửi thư qua SMTP mất vài giây. Nếu gửi xong mới trả trang thì khách phải ngồi chờ, và trong lúc đó phiên làm việc '
        'bị khoá nên khách mở thêm trang khác cũng bị treo. Vì vậy hàm `defer()` đóng phiên, đẩy phản hồi về trình duyệt '
        'trước, rồi mới kết nối tới máy chủ thư.')
    r.code(snippet('app/helpers.php', 'defer'), 'Mã nguồn hàm chạy việc chậm sau khi đã trả phản hồi')
    r.p(f'Các biện pháp bảo mật của mô-đun được đối chiếu với các nhóm rủi ro của OWASP {cite("owasp")}:')
    r.table('Biện pháp bảo mật trong mô-đun tài khoản', ['Rủi ro', 'Biện pháp'], [
        ['Lộ mật khẩu khi CSDL bị lộ', f'Mật khẩu băm bằng `password_hash` (bcrypt) {cite("php")}; mã đặt lại mật khẩu chỉ lưu bản băm HMAC-SHA256 '
         'với khoá bí mật của ứng dụng'],
        ['Dò mật khẩu', 'Khoá tạm 15 phút sau 5 lần sai theo email hoặc 20 lần theo địa chỉ IP; mật khẩu tối thiểu 8 ký tự, có chữ và số'],
        ['Dò mã đặt lại mật khẩu', 'Mã có hạn 10 phút, tối đa 5 lần nhập sai, dùng một lần; gửi lại cách nhau 60 giây, tối đa 5 mã mỗi giờ'],
        ['Giả mạo yêu cầu (CSRF)', 'Mọi form POST kèm mã bí mật của phiên; Router từ chối yêu cầu thiếu hoặc sai mã (mã lỗi 419)'],
        ['Chiếm phiên', 'Đổi mã phiên khi đăng nhập và đăng xuất; cookie phiên đặt HttpOnly, SameSite=Lax và Secure khi chạy HTTPS'],
        ['Dò danh sách tài khoản', 'Thông báo đăng nhập sai và quên mật khẩu giống nhau dù email có tồn tại hay không'],
        ['Đăng ký hộ bằng email của người khác', 'Chủ email lấy lại tài khoản bằng Quên mật khẩu (mật khẩu cũ bị thay); khi đăng nhập Google vào tài khoản chưa xác thực email, mật khẩu cũ bị xoá'],
        ['Giả mạo luồng Google', 'Tham số state ngẫu nhiên gắn với phiên; kiểm tra nơi cấp, nơi nhận và hạn dùng của thông tin trả về'],
        ['Chèn mã script (XSS)', 'Mọi dữ liệu in ra giao diện đi qua hàm `e()` (htmlspecialchars)'],
        ['Chuyển hướng tuỳ ý', 'Sau đăng nhập chỉ chuyển về đường dẫn nội bộ'],
    ], widths=[4.5, 11.5], font_size=11)
    r.code(snippet('app/Services/AuthService.php', 'loginWithPassword'), 'Mã nguồn xử lý đăng nhập bằng mật khẩu (AuthService)')
    r.code(snippet('app/Core/Csrf.php', 'verify'), 'Mã nguồn kiểm tra mã CSRF')
    r.code(snippet('app/Repositories/UserRepository.php', 'findByIdentity'), 'Mã nguồn truy vấn bằng câu lệnh chuẩn bị sẵn (UserRepository)')

    # ---------------- mô-đun sản phẩm
    r.h3('3.2.6. Mô-đun sản phẩm và đánh giá')
    r.p('Danh sách và chi tiết sản phẩm giờ được dựng ở máy chủ từ CSDL. Bản cũ tải một tệp JSON rồi dùng JavaScript vẽ '
        'ra từng thẻ món, nên lúc mới mở trang là một vùng trắng và công cụ tìm kiếm không đọc được nội dung.')
    r.p('Trang danh sách (`/san-pham`, `/san-pham/danh-muc/{danh-muc}`) có thanh danh mục, năm kiểu sắp xếp (bán chạy, mới '
        'nhất, giá tăng, giá giảm, tên), hai kiểu xem lưới và danh sách, mỗi trang 12 món. Ô tìm kiếm yêu cầu món phải chứa '
        'đủ các từ khoá trong tên hoặc mô tả, món có tên chứa nguyên cụm từ được xếp lên trước. Ký tự đại diện như % hay _ '
        'do người dùng gõ vào bị vô hiệu hoá. Trang chi tiết (`/san-pham/{ten-mon}`) hiện ảnh, giá, mô tả, các nhóm lựa '
        'chọn đọc từ CSDL theo số chọn tối thiểu và tối đa, món cùng danh mục và đánh giá của khách. Món tạm hết vẫn hiện '
        'nhưng không có nút thêm vào giỏ; món đã ẩn hoặc thuộc danh mục đã tắt thì trả về trang 404.')
    r.p('Ảnh chụp trang thực đơn và trang chi tiết món, đặt cạnh bản gốc, nằm ở mục 3.2.15.')
    r.p('Mệnh đề ORDER BY không truyền được bằng tham số của câu lệnh chuẩn bị sẵn. Vì thế giá trị sắp xếp trên địa chỉ '
        'trang chỉ được dùng để tra trong một bảng cố định trong mã; giá trị lạ đều quay về kiểu mặc định.')
    r.code(snippet('app/Repositories/ProductRepository.php', 'search'), 'Mã nguồn truy vấn danh sách sản phẩm có lọc, tìm kiếm, sắp xếp và phân trang')
    r.p('Đánh giá chỉ mở cho người đã thật sự ăn món. Khách phải có một đơn ở trạng thái "Hoàn tất" chứa món đó, và mỗi món '
        'của mỗi đơn chỉ được đánh giá một lần (khoá duy nhất trên bộ ba món, khách, đơn). Ô đánh giá ở trang món hiện thông '
        'báo khác nhau tuỳ trường hợp: chưa đăng nhập, chưa mua, đơn chưa hoàn tất, đã đánh giá rồi. Ở trang đơn hàng đã '
        'hoàn tất, món nào còn đánh giá được thì có nút "Đánh giá".')
    r.figure(img('bc-danh-gia.png'), 'Khu vực đánh giá ở trang chi tiết món khi khách chưa đăng nhập', width_cm=14)
    r.p('Cột `rating_avg` và `rating_count` của bảng sản phẩm không được cộng dồn từng lần. Mỗi khi có đánh giá mới, hoặc '
        'quản trị ẩn hay hiện lại một đánh giá, hệ thống tính lại hai cột này từ các đánh giá đang hiển thị, trong cùng giao '
        'dịch với thao tác đó. Nhờ vậy điểm của món không bị lệch dần theo thời gian.')
    r.code(snippet('app/Repositories/ReviewRepository.php', 'recomputeProductRating'), 'Mã nguồn tính lại điểm đánh giá của món')

    # ---------------- mô-đun giỏ hàng
    r.h3('3.2.7. Mô-đun giỏ hàng')
    r.p('Trước khi làm giỏ hàng, nhóm em so sánh bốn chỗ có thể lưu giỏ:')
    r.table('So sánh các cách lưu giỏ hàng', ['Cách lưu', 'Ưu điểm', 'Nhược điểm'], [
        ['localStorage của trình duyệt (bản cũ)', 'Dễ làm', 'Máy chủ không biết giỏ; giá sửa được ở trình duyệt; đổi thiết bị là mất'],
        ['Cookie', 'Máy chủ không phải lưu', 'Giới hạn khoảng 4 KB; người dùng sửa được; gửi kèm mọi yêu cầu'],
        ['Phiên làm việc (session)', 'Dữ liệu ở máy chủ, không ghi CSDL', 'Mất khi hết phiên; không theo khách sang thiết bị khác'],
        ['Bảng trong CSDL', 'Bền, đồng bộ nhiều thiết bị, thống kê được', 'Tốn truy vấn; lưu cả giỏ của khách chỉ ghé qua thì sinh dữ liệu rác'],
    ], widths=[4.2, 4.6, 7.2])
    r.p('Chúng em kết hợp hai cách cuối. Khách chưa đăng nhập thì giỏ nằm trong phiên ở máy chủ, không ghi CSDL cho người '
        'chỉ ghé xem. Thành viên thì giỏ nằm trong bảng `cart_items`, mở điện thoại hay máy tính đều thấy. Lúc khách đăng '
        'nhập, giỏ trong phiên được gộp vào giỏ của tài khoản trong một giao dịch. Cookie chỉ giữ mã phiên.')
    r.p('Giỏ hàng không lưu giá. Mỗi lần hiển thị, giá từng dòng được tính lại từ CSDL bằng giá món cộng phụ thu của các '
        'lựa chọn. Không có trường nào trong yêu cầu gửi lên mang giá, nên khách không có cách nào sửa giá. Số món trên '
        'biểu tượng giỏ hàng được nhớ trong phiên để các trang khác không phải truy vấn giỏ.')
    r.figure(img('gio-hang.png'), 'Trang giỏ hàng', width_cm=12)
    r.code(snippet('app/Services/CartService.php', 'mergeGuestCartIntoUser'), 'Mã nguồn gộp giỏ hàng của khách vào tài khoản khi đăng nhập')

    # ---------------- đặt hàng – thanh toán
    r.h3('3.2.8. Mô-đun đặt hàng, khuyến mãi và thanh toán')
    r.p('Mọi con số của đơn hàng được máy chủ tính từ CSDL lúc đặt; không trường nào gửi lên mang giá, giảm giá hay tổng '
        'tiền. Thứ tự tính là chương trình khuyến mãi tự động (mỗi dòng chỉ nhận mức tốt nhất), chiết khấu hạng thành viên '
        'có mức trần, một mã giảm giá, rồi phí giao theo khu vực (giả mã ở mục 2.8.4). Việc ghi đơn chạy trong một giao dịch '
        'như ở mục 2.8.5. Bảng dưới là các ưu đãi thật của tiệm đang được cấu hình trong hệ thống.')
    r.table('Các chương trình ưu đãi thật của cửa hàng được cấu hình trong hệ thống', ['Loại', 'Tên / mã', 'Nội dung'], [
        ['Tự động, theo khung giờ', 'Xế chiều nạp mood', 'Giảm 8% nhóm Đồ uống từ 13:30 đến 17:30'],
        ['Tự động, qua nửa đêm', 'Cú đêm diệt mồi', 'Giảm 15% nhóm Ăn vặt từ 22:30 đến 02:30 hôm sau'],
        ['Tự động, mua X giảm Y', 'Mỳ trộn không khô, mỳ cay không cay', 'Mua mì cay hoặc mì trộn được giảm 50% đồ uống'],
        ['Mã giảm số tiền', 'MUC10, MUC20, MUC30', 'Giảm 10.000 / 20.000 / 30.000 đ cho tiền hàng từ 99.000 / 169.000 / 249.000 đ'],
        ['Mã giảm %', 'CHAOBANMOI', 'Giảm 10%, tối đa 30.000 đ, chỉ cho đơn đầu tiên'],
        ['Mã miễn phí giao', 'THITOTNHA', 'Giảm phí giao tối đa 15.000 đ cho tiền hàng từ 49.000 đ'],
    ], widths=[4, 4.8, 7.2], font_size=11)
    r.p('Chương trình "Cú đêm diệt mồi" chạy từ 22:30 tối hôm trước đến 02:30 sáng hôm sau, nên không so sánh giờ theo '
        'kiểu bắt đầu ≤ giờ ≤ kết thúc được. Hàm kiểm tra khung giờ xử lý riêng trường hợp giờ kết thúc nhỏ hơn giờ bắt đầu: '
        'khi đó thời điểm hợp lệ nếu nó từ giờ bắt đầu trở đi hoặc trước giờ kết thúc. Cả hai mốc đều tính là trong khung.')
    r.code(snippet('app/Services/PricingService.php', 'inDailyWindow'), 'Mã nguồn kiểm tra khung giờ khuyến mãi, kể cả khung giờ qua nửa đêm')
    r.p('Về thanh toán, khách chọn một trong ba cách: thanh toán khi nhận hàng (COD), "Chuyển khoản ngân hàng (VietQR)" và '
        '"Quét mã QR của tiệm (MoMo)". Hai cách chuyển khoản dùng mã khác nhau trong CSDL (`bank_qr` và `momo_qr`) và chỉ '
        'hiện ra khi chủ tiệm đã cấu hình đủ: VietQR cần mã ngân hàng, số tài khoản và tên chủ tài khoản; MoMo cần ảnh mã '
        'QR nhận tiền. Cấu hình cả hai thì khách được chọn.')
    r.figure(img('thanh-toan.png'), 'Trang thanh toán', width_cm=12)
    r.p(f'Với VietQR, hệ thống tự sinh chuỗi dữ liệu mã QR theo chuẩn EMVCo {cite("emvco")} mà NAPAS áp dụng cho VietQR '
        f'{cite("napas")}. Mỗi trường gồm mã trường, độ dài và giá trị. Trường 38 chứa mã định danh của NAPAS, mã BIN ngân '
        'hàng và số tài khoản nhận; trường 54 là số tiền; trường 62 chứa nội dung chuyển khoản, tức mã đơn. Cuối chuỗi là '
        'mã kiểm tra CRC-16/CCITT (đa thức 0x1021, giá trị đầu 0xFFFF). Nhóm em kiểm tra hàm CRC bằng bộ dữ liệu chuẩn của '
        'thuật toán này: chuỗi "123456789" phải cho kết quả 29B1. Khách quét mã bằng ứng dụng ngân hàng thì số tài khoản, '
        f'số tiền và nội dung được điền sẵn. Khi tiền về, SePay gọi webhook {cite("sepay")} và đơn được xác nhận tự động.')
    r.code(snippet('app/Services/VietQrService.php', 'crc16'), 'Mã nguồn tính mã kiểm tra CRC-16/CCITT của mã VietQR')
    r.p('Với ảnh mã QR MoMo của tiệm, mã là mã tĩnh nên khách phải tự gõ số tiền và nội dung. Trang đơn hàng hiện ảnh mã, '
        'số tiền, mã đơn cần ghi vào lời nhắn và đồng hồ đếm ngược 15 phút. Chuyển xong, khách bấm "Tôi đã chuyển khoản"; '
        'từ lúc đó đơn không tự huỷ nữa. Nhân viên mở ví kiểm tra rồi bấm xác nhận, đơn chuyển sang "Đã xác nhận" và trang '
        'của khách tự cập nhật. Khách không bấm báo trong 15 phút thì đơn bị huỷ và lượt dùng mã được trả lại. Việc huỷ '
        'này không cần tác vụ định kỳ: hệ thống kiểm tra mỗi khi đơn được mở, ngoài ra có lệnh `php bin/expire-payments.php` '
        'để dọn những đơn không ai mở lại.')
    r.figure(img('cho-thanh-toan.png'), 'Trang đơn hàng đang chờ thanh toán bằng mã QR', width_cm=13)
    r.code(snippet('app/Services/PaymentService.php', 'confirmManually'), 'Mã nguồn nhân viên xác nhận đã nhận tiền')

    # ---------------- thành viên
    r.h3('3.2.9. Điểm thưởng, ví mã và sổ địa chỉ')
    r.p('Khi một đơn của thành viên hoàn tất, khách được cộng điểm bằng phần nguyên của tổng tiền chia cho mức chi tiêu '
        'cho 1 điểm (đang đặt 10.000 đ), tổng chi tiêu tăng thêm và hệ thống xét nâng hạng. Trang "Điểm & ưu đãi" '
        '(`/tai-khoan/diem`) cho khách xem số điểm, hạng hiện tại, thanh tiến độ và số tiền còn thiếu để lên hạng kế tiếp, '
        'lịch sử điểm 20 dòng mỗi trang, các mã đổi được và ví mã đã đổi.')
    r.p('Mã đổi điểm là mã giảm giá bình thường được chủ tiệm gán thêm "số điểm để đổi". Khi khách bấm đổi, việc trừ điểm, '
        'ghi sổ điểm và thêm mã vào ví nằm trong một giao dịch. Câu lệnh trừ điểm có sẵn điều kiện số dư đủ, nên hai lần bấm '
        'đổi cùng lúc cũng không làm điểm âm. Mã trong ví chỉ dùng được bởi chính chủ, và khi đặt hàng thành công thì mã được '
        'đánh dấu đã dùng cho đơn đó.')
    r.code(snippet('app/Repositories/LoyaltyRepository.php', 'deductPoints'), 'Mã nguồn trừ điểm có điều kiện số dư')
    r.figure(img('diem-thanh-vien.png'), 'Trang điểm và ưu đãi của thành viên', width_cm=12)
    r.p('Sổ địa chỉ (`/tai-khoan/dia-chi`) lưu tối đa 10 địa chỉ, mỗi địa chỉ gắn với một khu vực tiệm đang giao. Địa chỉ '
        'mặc định được chọn sẵn ở trang thanh toán, nên khách quen đặt lại chỉ cần vài lần bấm. Mọi thao tác sửa, xoá, đặt '
        'mặc định đều tìm địa chỉ theo cặp (mã địa chỉ, mã khách), nên đổi số trên đường dẫn để sửa địa chỉ của người khác '
        'sẽ chỉ nhận được thông báo không tìm thấy. Các thao tác ghi khoá dòng người dùng trước, để hai lần bấm cùng lúc '
        'không vượt quá 10 địa chỉ hay làm mất địa chỉ mặc định.')
    r.figure(img('so-dia-chi.png'), 'Trang sổ địa chỉ', width_cm=12)
    r.figure(img('tai-khoan.png'), 'Trang hồ sơ trong khu vực tài khoản', width_cm=12)

    # ---------------- quản trị
    r.h3('3.2.10. Phân hệ quản trị và vận hành cửa hàng')
    r.p('Phân hệ quản trị dành cho chủ cửa hàng và nhân viên. Mỗi tuyến đường được gắn bộ lọc vai trò: chưa đăng nhập thì '
        'bị chuyển tới trang đăng nhập, khách thường thì nhận lỗi 403. Bộ lọc đọc lại tài khoản từ CSDL ở mỗi yêu cầu, nên '
        'nhân viên vừa bị khoá hoặc hạ quyền sẽ mất quyền ngay ở lần bấm tiếp theo. Các thao tác thay đổi dữ liệu được ghi '
        'vào nhật ký thao tác.')
    r.table('Các chức năng của phân hệ quản trị', ['Chức năng', 'Vai trò', 'Điểm đáng chú ý'], [
        ['Tổng quan', 'Chủ, nhân viên', 'Số đơn chờ, doanh thu hôm nay, nguyên liệu sắp hết hoặc âm kho, nhắc các ngày chưa nhập tổng kết sàn'],
        ['Sản phẩm, danh mục', 'Chủ (nhân viên: chỉ bật/tắt tạm hết)', 'Nhóm lựa chọn có số chọn tối thiểu/tối đa; giá riêng theo sàn; '
         'món đã bán thì xoá thành ẩn'],
        ['Giá hàng loạt', 'Chủ', 'Tăng/giảm theo % hoặc số tiền, làm tròn; xem trước rồi mới áp dụng trong một giao dịch; '
         'bảng giá đã đổi so với lúc xem trước thì từ chối'],
        ['Mã giảm giá, khuyến mãi', 'Chủ', 'Ba loại mã, có thể gán số điểm để đổi; chương trình theo danh mục, khung giờ, mua kèm'],
        ['Khách hàng, hạng thành viên', 'Chủ', 'Xem chi tiêu, điểm, đơn của khách; khoá tài khoản; cấu hình hạng và mức trần chiết khấu'],
        ['Nhân viên', 'Chủ', 'Tạo tài khoản theo vai trò chủ/nhân viên, khoá, đặt lại mật khẩu'],
        ['Cấu hình', 'Chủ', 'Thông tin tiệm, giờ nhận đơn, khu vực giao và phí, kênh bán và % phí sàn, tài khoản VietQR, ảnh mã QR, mẫu hoá đơn'],
        ['Đơn hàng', 'Chủ, nhân viên', 'Lọc theo trạng thái, kênh, ngày; tự hỏi đơn mới 20 giây/lần, phát chuông (sau lần bấm đầu tiên vì '
         'trình duyệt chặn âm thanh tự phát); xác nhận thanh toán; hoàn tiền; giá vốn ước tính của đơn'],
        ['Giao dịch chưa khớp', 'Chủ, nhân viên', 'Tiền về sai nội dung: gắn vào đơn đang chờ, không gắn được nếu thiếu tiền'],
        ['In hoá đơn', 'Chủ, nhân viên', 'Khổ giấy 80 mm theo đúng mẫu hoá đơn giấy của tiệm, có dòng số tiền bằng chữ'],
        ['Bán tại quầy', 'Chủ, nhân viên', 'Giá theo kênh; tại quầy được áp khuyến mãi và mã giảm giá; đơn sàn tính phí sàn; đơn ghi thẳng "Hoàn tất"'],
        ['Tổng kết sàn', 'Chủ', 'Một dòng mỗi sàn mỗi ngày; đối soát với tiền sàn thực trả; nhắc ngày còn thiếu'],
        ['Thống kê', 'Chủ', 'Doanh thu theo ngày, kênh, món bán chạy; giá vốn và lãi gộp ước tính; không tính trùng số liệu sàn'],
        ['Đánh giá, bình luận, liên hệ', 'Chủ, nhân viên (bình luận: chủ)', 'Ẩn/hiện đánh giá và bình luận; đọc và đánh dấu đã xử lý tin liên hệ'],
        ['Tin tức, banner, pop-up', 'Chủ', 'Soạn bài, đăng hoặc để nháp; banner trình chiếu và pop-up có ảnh, liên kết, thứ tự'],
        ['Kho', 'Chủ, nhân viên', 'Xem mục 3.2.11'],
        ['Nhật ký thao tác', 'Chủ', 'Ai làm gì, lúc nào, trên đối tượng nào'],
    ], widths=[3.6, 3.4, 9], font_size=11)
    r.p(f'Ảnh sản phẩm, banner và ảnh bài viết được lưu trong thư mục `public/uploads` hoặc trên Cloudinary {cite("cloudinary")}, '
        'tuỳ cấu hình. Loại tệp được xác định bằng nội dung thật chứ không theo đuôi tệp, dung lượng tối đa 3 MB.')
    r.figure(img('admin-tong-quan.png'), 'Bảng điều khiển quản trị', width_cm=14)
    r.figure(img('admin-san-pham.png'), 'Quản lý sản phẩm', width_cm=14)
    r.figure(img('admin-don-hang.png'), 'Quản lý đơn hàng', width_cm=14)
    r.figure(img('admin-chi-tiet-don.png'), 'Chi tiết đơn hàng và các thao tác xử lý', width_cm=14)
    r.figure(img('admin-ban-hang.png'), 'Bán tại quầy', width_cm=14)
    r.figure(img('admin-tong-ket-san.png'), 'Tổng kết doanh thu các sàn theo ngày', width_cm=14)
    r.figure(img('admin-thong-ke.png'), 'Thống kê doanh thu', width_cm=14)
    r.figure(img('hoa-don-in.png'), 'Hoá đơn in theo mẫu của cửa hàng', width_cm=7)
    r.p('Màn hình bán tại quầy dùng lại đúng hàm tính tiền của website. Đơn kênh "Tại quầy" được áp chương trình khuyến mãi '
        'tự động và một mã giảm giá nếu nhân viên nhập, nhưng không có chiết khấu hạng và không dùng được mã đổi điểm hay mã '
        'khách mới, vì tại quầy hệ thống không biết khách là ai. Đơn sàn thì bán đúng giá niêm yết trên sàn, không giảm. Mỗi '
        'khi nhân viên đổi món hoặc nhập mã, màn hình gọi một API để tính thử, nên các dòng giảm giá hiện ra trước khi thu tiền.')
    r.p('Phần này có một lỗi khoá chết mà nhóm em chỉ thấy khi cho hai máy bán tại quầy cùng lưu đơn có chung một món. Khi '
        'ghi dòng món, InnoDB kiểm tra khoá ngoại tới bảng `products` và giữ khoá đọc trên dòng món đó. Lúc hoàn tất đơn, '
        'hệ thống cộng số lượng đã bán vào cùng dòng món, tức là phải xin khoá ghi. Hai giao dịch cùng giữ khoá đọc rồi cùng '
        'chờ nhau nên CSDL huỷ một bên. Cách sửa là khoá các dòng món theo mã tăng dần ngay đầu giao dịch, trước khi ghi '
        'dòng đơn; giao dịch thứ hai khi đó chỉ phải chờ giao dịch thứ nhất xong.')
    r.code(snippet('app/Repositories/OrderRepository.php', 'lockProducts'), 'Mã nguồn khoá các dòng món trước khi ghi đơn tại quầy')
    r.p('Thống kê gộp hai nguồn số liệu của sàn: đơn sàn do nhân viên ghi chi tiết ở màn hình bán hàng, và tổng kết cuối '
        'ngày. Với mỗi (sàn, ngày) đã có tổng kết, câu truy vấn chỉ lấy số tổng kết và bỏ qua các đơn chi tiết của ngày đó, '
        'để một đơn không bị tính hai lần.')
    r.code(snippet('app/Repositories/AdminStatsRepository.php', 'dailyByChannel'), 'Mã nguồn gộp doanh thu theo ngày và kênh, không tính trùng số liệu sàn')

    r.h4('Trình sửa giao diện')
    r.p('Chủ tiệm hỏi nhóm em: ảnh trên website được lưu ở đâu, và muốn đổi logo hay một dòng chữ ở trang chủ thì có phải '
        'nhờ người sửa mã không. Câu trả lời là ảnh được lưu thành tệp, trong thư mục `public/uploads` hoặc trên '
        'Cloudinary, còn CSDL chỉ lưu đường dẫn tới tệp. Trước đây món, danh mục, banner, pop-up, bài viết và ảnh mã QR '
        'đã sửa được trong trang quản trị, nhưng logo, ảnh và chữ cố định của giao diện thì vẫn nằm trong mã. Vì vậy nhóm '
        'em làm thêm trang Quản trị > Giao diện (`/admin/giao-dien`, chỉ chủ tiệm), tương tự phần cài đặt giao diện của '
        'Sapo. Từ đây mọi thứ khách nhìn thấy trên website đều sửa được trong trang quản trị.')
    r.p('Trang này có 65 trường chia thành 8 tab: Thương hiệu (logo, logo nhỏ, biểu tượng tab trình duyệt, ảnh khi chia sẻ '
        'link, ảnh thay thế khi món chưa có ảnh), Trang chủ, Người lập tiệm, Giới thiệu, Khuyến mãi và mua hàng, Chân '
        'trang, Nút nổi và trợ lý, Trang đăng nhập. Mỗi trường lưu thành một dòng trong bảng `settings` với khoá dạng '
        '`theme.<tên trường>`, nên CSDL không phải thêm bảng hay cột. Trường nào chưa sửa thì không có dòng nào và website '
        'dùng giá trị mặc định; các giá trị mặc định chép đúng nội dung đang hiện, nên giao diện không đổi cho tới khi chủ '
        'tiệm sửa. Lớp ThemeRegistry là nơi duy nhất khai báo khoá, nhãn, giá trị mặc định và luật kiểm tra của các '
        'trường; ThemeService và ThemeRepository lo phần đọc ghi, còn giao diện gọi các hàm `theme()`, `theme_img()` và '
        '`theme_img_attrs()`.')
    r.p('Ảnh tải lên đi qua ImageStorage với luật riêng cho từng loại. Ảnh chụp nhận JPG, PNG hoặc WebP, tối đa 3 MB và '
        'phải đủ độ rộng tối thiểu. Logo chỉ nhận PNG hoặc WebP; nhóm em không nhận SVG vì chưa có cách làm sạch an toàn '
        'cho mã có thể nhúng trong tệp SVG. Biểu tượng tab phải là PNG hoặc ICO vuông từ 32 đến 512 điểm ảnh. Ảnh mới được '
        'tạo bản WebP thu nhỏ, ảnh cũ bị xoá, mỗi trường có nút trả về mặc định, và mọi thay đổi được ghi nhật ký thao tác. '
        'Khi làm phần này nhóm em phát hiện một lỗi cũ: ảnh danh mục tải lên trong trang quản trị không bao giờ hiện ra '
        'ngoài website, vì câu truy vấn danh mục không lấy cột `image_url`. Lỗi đã được sửa.')
    r.figure(img('admin-giao-dien.png'), 'Trình sửa giao diện, tab Thương hiệu', width_cm=14)

    # ---------------- kho
    r.h3('3.2.11. Mô-đun kho và giá vốn')
    r.p('Mô-đun kho thay cho cuốn sổ ghi tay của tiệm. Chủ tiệm khai nhà cung cấp, nguyên liệu (đơn vị, ngưỡng cảnh báo) '
        'và định mức của từng món, ví dụ một phần mì cay hải sản dùng bao nhiêu gói mì, bao nhiêu gam hải sản. Nhân viên '
        'được lập phiếu nhập và phiếu kiểm kho, xem tồn và sổ kho của từng nguyên liệu.')
    r.p('Mỗi phiếu nhập cộng tồn và tính lại giá vốn bình quân của nguyên liệu theo công thức (tồn cũ × giá cũ + số nhập × '
        'giá nhập) / (tồn cũ + số nhập). Ví dụ đang có 10 gói giá 5.000 đ, nhập thêm 5 gói giá 6.500 đ thì giá vốn mới là '
        '(10 × 5.000 + 5 × 6.500) / 15 = 5.500 đ. Khi một đơn chuyển sang "Hoàn tất", dù là đơn website hay đơn tại quầy, hệ '
        'thống trừ nguyên liệu theo định mức nhân số lượng món, ngay trong giao dịch hoàn tất đơn. Phiếu kiểm kho thì chụp '
        'lại tồn hệ thống lúc lưu, ghi phần chênh lệch thành một dòng điều chỉnh và đặt tồn bằng số đếm thực tế.')
    r.p('Mọi thay đổi tồn đều có một dòng trong sổ kho `stock_movements`, kèm loại chứng từ và mã chứng từ. Vì vậy tổng các '
        'dòng sổ kho của một nguyên liệu luôn bằng tồn hiện tại, và khi số lệch thì chủ tiệm lần ngược được tới đơn hay '
        'phiếu gây ra. Tồn được phép âm, vì ở quán ăn chuyện bán trước rồi mới nhập phiếu là bình thường; nguyên liệu âm '
        'được tô đỏ ở màn hình kho và trang Tổng quan để chủ tiệm kiểm tra.')
    r.code(snippet('app/Services/InventoryService.php', 'deductForOrder'), 'Mã nguồn trừ nguyên liệu theo định mức khi đơn hoàn tất')
    r.p('Từ giá vốn bình quân và định mức, hệ thống ước tính giá vốn của từng đơn (hiện ở trang chi tiết đơn) và giá vốn, '
        'lãi gộp của các đơn hoàn tất trong khoảng ngày (hiện ở trang Thống kê), kèm tỷ lệ doanh thu đã có định mức. Đây chỉ '
        'là số ước tính, vì hệ thống dùng định mức và giá vốn ở thời điểm xem chứ không lưu lại giá vốn của từng lần bán.')
    r.p('Hai hình dưới được chụp trên CSDL thử nghiệm khi chủ tiệm chưa nhập nguyên liệu nào, nên màn hình đang ở trạng '
        'thái trống. Ở trạng thái này hệ thống không cho lập phiếu nhập mà chỉ dẫn tới chỗ khai nhà cung cấp và nguyên liệu.')
    r.figure(img('admin-kho.png'), 'Màn hình tồn kho khi tiệm chưa khai nguyên liệu', width_cm=14)
    r.figure(img('admin-nhap-hang.png'), 'Màn hình tạo phiếu nhập: hệ thống nhắc khai nhà cung cấp và nguyên liệu trước', width_cm=14)

    # ---------------- nội dung
    r.h3('3.2.12. Mô-đun nội dung')
    r.p('Ở bản tĩnh cũ, tin tức, banner, pop-up và trang khuyến mãi đều viết cứng trong HTML hoặc JavaScript. Muốn thêm '
        'một bài tin, chủ tiệm phải nhờ người sửa mã. Giờ toàn bộ nằm trong CSDL và được quản lý ở trang quản trị.')
    r.p('Tin tức (`/tin-tuc`) có chuyên mục, phân trang 6 bài, bài liên quan và bình luận. Chỉ thành viên đã đăng nhập mới '
        'bình luận được; bình luận dài từ 2 đến 1000 ký tự, mỗi tài khoản phải cách 30 giây mới gửi tiếp được, và chủ tiệm '
        'có thể ẩn bình luận không phù hợp. Nội dung bình luận được in ra qua hàm mã hoá ký tự đặc biệt, nên một bình luận '
        'chứa thẻ script chỉ hiện ra dưới dạng chữ.')
    r.figure(img('tin-tuc.png'), 'Trang tin tức', width_cm=12)
    r.figure(img('bc-chi-tiet-tin.png'), 'Trang chi tiết bài viết (phần đầu)', width_cm=11)
    r.p('Banner trình chiếu trang chủ và pop-up quảng cáo có ảnh, liên kết, thứ tự và trạng thái bật/tắt. Mỗi pop-up chỉ '
        'hiện một lần mỗi ngày trên một trình duyệt. Liên kết của banner phải là đường dẫn nội bộ bắt đầu bằng "/" hoặc địa chỉ '
        'https; những dạng như `javascript:...` hay `//ten-mien-khac` (trình duyệt hiểu là trang ngoài) đều bị từ chối.')
    r.code(snippet('app/Services/BannerService.php', 'cleanLink'), 'Mã nguồn kiểm tra liên kết của banner')
    r.p('Trang Liên hệ lưu tin nhắn vào CSDL thay vì chỉ hiện thông báo như bản cũ. Để chặn máy gửi tự động, form có một ô '
        'bẫy bị ẩn với người thật; ô này có dữ liệu thì tin không được lưu nhưng trang vẫn báo thành công. Mỗi địa chỉ IP '
        'gửi tối đa 3 tin trong 10 phút. Việc đếm theo IP lưu trong các tệp nhỏ ở `storage/cache`, tên tệp là bản băm của '
        'khoá nên không lộ địa chỉ IP.')
    r.figure(img('lien-he.png'), 'Trang liên hệ', width_cm=12)
    r.p('Các trang Giới thiệu, Phương thức mua hàng, năm trang chính sách và hai trang hướng dẫn được chuyển thành giao diện '
        'PHP với địa chỉ mới. Mọi địa chỉ `/page/...html` cũ được chuyển hướng 301 sang địa chỉ tương ứng, kể cả ba bài tin '
        'cũ dạng `news-detail.html?id=N`, nên liên kết đã chia sẻ trên mạng xã hội vẫn mở được. Trang Khuyến mãi giờ đọc mã '
        'giảm giá và chương trình đang chạy từ CSDL, nên luôn khớp với số tiền được giảm khi đặt hàng.')
    r.figure(img('bc-khuyen-mai.png'), 'Trang khuyến mãi đọc mã giảm giá và chương trình từ cơ sở dữ liệu (phần đầu)', width_cm=11)
    r.p('Trong lúc chuyển, nhóm em gỡ những nội dung không có thật của bản cũ. Trang Giới thiệu cũ có mục lời nhận xét của '
        'khách, nhưng đó không phải lời của khách thật và ảnh đại diện được lấy từ dịch vụ ảnh mẫu (pravatar.cc). Mục này '
        'đã được bỏ. Các mã giảm giá trước đây viết cứng trong HTML của trang Khuyến mãi và trong câu trả lời của khung '
        'chat, nên mỗi lần đổi mã lại phải sửa mã nguồn; giờ cả hai nơi đều đọc từ CSDL.')

    # ---------------- trợ lý
    r.h3('3.2.13. Trợ lý trả lời tự động và các API')
    r.p('Khung chat của bản cũ dò vài từ khoá ngay trong trình duyệt, đọc món từ tệp JSON tĩnh, còn câu trả lời về ưu đãi '
        'hay số điện thoại thì viết sẵn trong JavaScript. Bây giờ khung chat gọi API '
        '`/api/tro-ly?q=...`. Máy chủ bỏ dấu câu hỏi, so với tám nhóm từ khoá (giờ mở cửa, giao hàng, thanh toán, khuyến '
        'mãi, cách đặt, huỷ đơn, liên hệ, thực đơn) rồi lấy câu trả lời từ dữ liệu thật: giờ mở cửa và số điện thoại trong '
        'cấu hình, khu vực giao và phí trong bảng khu vực, các cách thanh toán đang bật, các ưu đãi đang chạy. Câu hỏi không '
        'thuộc nhóm nào thì được coi là tên món và tìm trong thực đơn, trả về tối đa 5 món. Nếu vẫn không tìm thấy, trợ lý '
        'nói thẳng là chưa có câu trả lời và mời khách gọi cho tiệm. Trợ lý không bao giờ tự đặt ra thông tin.')
    r.figure(img('chatbot.png'), 'Khung trợ lý: câu trả lời kèm thẻ món có nút thêm nhanh', width_cm=14)
    r.p('Mỗi phiên được hỏi tối đa 20 câu mỗi phút. Ngoài ra có `/api/goi-y-mon` chọn ngẫu nhiên một món đang bán cho nút '
        '"Hôm nay ăn gì?" và `/api/thuc-don` trả về thực đơn rút gọn, cho phép trình duyệt giữ lại 60 giây.')
    r.p('API `/api/don-hang-gan-day` cấp dữ liệu cho thông báo nhỏ "vừa có khách đặt món..." ở góc màn hình. API chỉ lấy '
        'tối đa 5 đơn thật đã được xác nhận trong 24 giờ qua và không trả về dữ '
        'liệu cá nhân nào: thay cho tên khách là "Khách ở <khu vực giao>" hoặc "Khách tại quầy", đơn sàn không được đưa '
        'vào. Kết quả truy vấn được lưu đệm 60 giây trong một tệp, nên dù trang được mở nhiều thì CSDL cũng chỉ bị hỏi mỗi '
        'phút một lần; số phút "cách đây" vẫn được tính lại theo giờ hiện tại.')

    # ---------------- ảnh
    r.h3('3.2.14. Quản lý ảnh nội dung')
    r.p('Ảnh món, banner, ảnh bài viết và ảnh mã QR nhận tiền được tách khỏi kho mã nguồn và để trong thư mục '
        '`public/uploads` (thư mục này không được Git theo dõi). Trước đó kho mã nguồn chứa 136 tệp ảnh nội dung, còn ảnh do chủ tiệm '
        'tải lên ở trang quản trị thì vốn không thể đồng bộ qua Git. Để chuyển ảnh giữa các máy, '
        'nhóm em viết lệnh `php bin/media.php pack` đóng gói thư mục ảnh thành một tệp zip và `php bin/media.php unpack` '
        'giải nén mà không ghi đè ảnh đã có. Khi triển khai, lệnh `php bin/media-cloudinary.php` chạy thử trước (chỉ in ra '
        'những ảnh sẽ được tải lên), thêm tuỳ chọn `--apply` thì mới tải lên Cloudinary và ghi địa chỉ mới vào CSDL.')

    # ---------------- giao diện
    r.h3('3.2.15. Giao diện và tối ưu phi chức năng')
    r.p('Giao diện phía khách là phần nhóm em phải làm đi làm lại nhiều nhất. Bản dựng lại đầu tiên theo hướng tối giản bị '
        'chủ tiệm từ chối vì "nhìn không ra quán ăn". Bản thứ hai bị chê là "phèn, rõ dấu vết AI": chấm trạng thái ở khắp '
        'nơi, dòng nào cũng có một biểu tượng đứng trước, tiêu đề nào cũng kèm một dòng phụ đề, góc bo quá tròn. Bản cuối '
        'thứ ba quay lại với chất quán vỉa hè của website gốc: thanh trên cùng màu cam, tiêu đề mục viết hoa màu đỏ như "SẢN '
        'PHẨM BÁN CHẠY NHẤT" hay "HÔM NAY ĂN GÌ?", banner và ảnh món do chính tiệm làm, tất cả dựng trên một hệ thiết kế '
        'thống nhất. Chủ tiệm khen bản này nhưng thấy còn "vuông vức" và màu quá nặng, nên nhóm em tinh chỉnh thêm một '
        'lượt nữa; phần tinh chỉnh được trình bày ở mục e.')
    r.p(f'Ba bộ hướng dẫn được dùng để soát lại giao diện {cite("unslop", "taste", "impeccable")}. Với unslop, nhóm em đi '
        'qua danh sách các dấu hiệu "giao diện do AI làm" trên từng trang ở hai độ rộng 390 và 1366 điểm ảnh rồi gỡ từng '
        'dấu hiệu một. Bộ impeccable có thang chấm dựa trên các nguyên tắc khả dụng của Nielsen; nhóm em chấm theo cách rút '
        'gọn, một người tự chấm trong một lượt. Điểm của bản thứ hai và bản thứ ba được ghi trong bảng dưới. Một số chỗ nhóm em '
        'cố ý làm khác các hướng dẫn này theo yêu cầu của chủ tiệm: giữ thanh trình chiếu banner, pop-up, nút chat, thông '
        'báo nhỏ ở góc màn hình và kiểu tiêu đề chữ đậm.')
    r.table('Điểm tự đánh giá theo thang của bộ impeccable', ['Trang', 'Bản thứ hai (bị từ chối)', 'Bản thứ ba'], [
        ['Trang chủ', '21/32', '26/32'],
        ['Thực đơn', '27/40', '31/40'],
        ['Chi tiết món', '28/40', '31/40'],
        ['Thanh toán', '29/40', '32/40'],
    ], widths=[5, 5.5, 5.5])

    r.h4('a) Hệ thiết kế')
    r.p('Sau lượt tinh chỉnh cuối, giao diện chỉ còn một màu chủ đạo là đỏ tương cà #C8102E, dùng cho nút hành động, giá '
        'và tiêu đề; trên nền trắng tỷ lệ tương phản là 5,9:1. Phần lớn diện tích là trắng và kem #FFF6EC, ảnh món đặt trên '
        'nền kem đậm hơn #FDEBD6. Thanh thông tin trên cùng vẫn giữ màu cam của website gốc, chân trang dùng màu sô-cô-la '
        'ấm #2A1712, và dải đỏ "HÔM NAY ĂN GÌ?" là khối màu tràn viền duy nhất trên trang chủ. Viền ô nhập dùng màu '
        '#A8907C để đạt tỷ lệ 3:1 với nền theo tiêu chí 1.4.11 của WCAG. Mọi cặp chữ – nền đều đạt mức AA.')
    r.p('Tiêu đề, nút và giá dùng phông Oswald 700 viết hoa; nội dung dùng Be Vietnam Pro 400 và 600. Cả ba tệp phông '
        'được lưu ngay trên máy chủ, chỉ gồm bộ ký tự tiếng Việt cần dùng, tổng cộng khoảng 70 KB. Độ bo góc đi theo một '
        'thang cố định 8, 12, 16, 24 điểm ảnh và dạng viên thuốc, mỗi mức có một vai trò: viên thuốc cho nút hành động và '
        'nút lọc, hình tròn cho nút chỉ có biểu tượng (như nút "+"), 16 cho các mặt nền. Thẻ món nền trắng, ảnh bo 12 điểm '
        'ảnh, bóng đổ chỉ hiện khi rê chuột. Nhóm em gỡ 125 chỗ dùng biểu tượng chỉ để trang trí; biểu tượng chỉ còn ở nơi '
        'nó mang nghĩa, và tất cả nằm trong một tệp SVG dùng chung, thay cho hai phiên bản Font Awesome và Bootstrap của bản '
        'cũ. Điểm nhận diện riêng của giao diện là bộ chọn độ cay 8 cấp, tô màu từ kem nhạt tới đỏ đậm theo từng cấp.')

    r.h4('b) Bố cục các trang chính')
    r.p('Trang chủ đi từ trên xuống như sau: thanh trình chiếu banner (kéo vuốt bằng CSS scroll-snap, phần JavaScript chỉ '
        '1,3 KB, có nút tạm dừng), dải đặt hàng với tiêu đề chính màu đỏ, giờ nhận đơn, khu vực giao và nút xem thực đơn, '
        'các ô ảnh danh mục, lưới món bán chạy có nút "+" tròn để thêm nhanh, dải đỏ "HÔM NAY ĂN GÌ?", các phiếu giảm giá '
        'và danh sách chương trình khuyến mãi, phần ảnh tiệm và thông tin giao hàng, phần giới thiệu bốn người sáng lập, '
        'cuối cùng là tin tức.')
    r.figure(img('bc-trang-chu-truoc-sau.png'), 'Trang chủ: bản gốc (trái) và bản cuối cùng (phải), phần đầu trang', width_cm=15.5)
    r.figure(img('bc-trang-chu-mobile.png'), 'Trang chủ trên điện thoại (390 điểm ảnh), ba đoạn liên tiếp từ đầu trang', width_cm=13)
    r.p('Trang thực đơn có hàng tab danh mục chữ hoa, tab đang xem được gạch chân đỏ. Hàng tab dính trên đầu khi cuộn và '
        'tự đổi tab theo mục đang hiện trên màn hình. Lưới món có 2, 3 hoặc 4 cột tuỳ độ rộng màn hình. Trang chi tiết món có '
        'ảnh lớn, bộ chọn độ cay, nút tăng giảm số lượng, tổng tiền cập nhật ngay khi đổi lựa chọn, thanh mua dính dưới đáy '
        'trên điện thoại, và phần đánh giá. Món có lựa chọn bắt buộc khi bấm "+" ở lưới sẽ mở một bảng trượt từ dưới lên để '
        'chọn độ cay trước khi vào giỏ.')
    r.figure(img('bc-thuc-don-truoc-sau.png'), 'Trang thực đơn: bản gốc (trái) và bản cuối cùng (phải)', width_cm=15.5)
    r.figure(img('bc-chi-tiet-truoc-sau.png'), 'Trang chi tiết món: bản gốc (trái) và bản cuối cùng (phải)', width_cm=15.5)
    r.figure(img('bc-mobile-mua-hang.png'), 'Trên điện thoại: chi tiết món, giỏ hàng và bảng chọn độ cay khi thêm nhanh', width_cm=14)
    r.p('Giỏ hàng mở thành ngăn kéo bên phải mà không rời trang; trên điện thoại có thêm thanh giỏ hàng dính dưới đáy, hiện '
        'số món và tạm tính. Trang thanh toán chia thành các phần đánh số, ngăn cách bằng đường kẻ màu mực: chọn giao tận '
        'nơi hay đến lấy, địa chỉ, cách thanh toán (COD, VietQR, mã QR MoMo, cách nào chủ tiệm đã cấu hình mới hiện), mã '
        'giảm giá, bảng tiền cập nhật ngay; trên điện thoại nút đặt hàng dính dưới đáy. Các thành phần cũ mà chủ tiệm muốn '
        'giữ vẫn còn: pop-up quảng cáo hiện một lần mỗi ngày, khung trợ lý có thẻ món kèm nút thêm nhanh, thông báo đơn gần '
        'đây lấy từ đơn thật, và nút "Hôm nay ăn gì?" chọn ngẫu nhiên một món.')
    r.figure(img('popup.png'), 'Pop-up quảng cáo lấy từ banner do chủ tiệm quản lý', width_cm=13)
    r.p('Ảnh món giờ có nhiều bản WebP với độ rộng từ 320 đến 1600 điểm ảnh, trình duyệt tự chọn bản vừa với màn hình qua '
        'thuộc tính srcset. Lệnh `php bin/images.php` tạo các bản này cho ảnh có sẵn, còn ảnh tải lên ở trang quản trị được '
        'tạo bản thu nhỏ ngay lúc tải. Lớp tương thích với bản tĩnh cũ (thư mục `public/src`, `public/page`, tệp '
        '`/data/product.json` và CompatController) đã được gỡ hẳn.')

    r.h4('c) Tốc độ tải trang')
    r.p('Tốc độ được đo trên điện thoại giả lập 390×844 điểm ảnh, mạng "Fast 4G" (độ trễ 150 ms, 9 Mbps), CPU chậm đi 4 lần, '
        'tắt bộ đệm, mỗi trang đo 3 lần. Cột "Bản gốc" là website tĩnh ban đầu. Số yêu cầu và dung lượng ảnh sau khi tối ưu '
        'được đo ở bản dựng lại đầu tiên; các bản sau giữ nguyên cách tổ chức tệp nên các con số này không đổi đáng kể. Số đo '
        'của lượt tinh chỉnh cuối ở mục e.')
    r.table('Tốc độ tải trang trước và sau khi làm lại giao diện', ['Trang', 'LCP bản gốc', 'LCP bản thứ ba', 'Số yêu cầu', 'Ảnh tải về'], [
        ['Trang chủ', '8,1 – 8,4 s', '1,34 – 2,26 s', '92 → 24', '10,6 MB → 272 KB'],
        ['Thực đơn', '6,0 – 6,2 s', '1,76 – 2,28 s', '84 → 25', '3,6 MB → 251 KB'],
        ['Chi tiết món', '1,7 s', '1,63 – 2,23 s', '84 → 21', '1,68 MB → 186 KB'],
        ['Thanh toán', '1,9 – 2,2 s', '1,61 – 1,77 s', '74 → 17', ''],
    ], widths=[2.8, 2.9, 3.1, 2.8, 4.4], font_size=11)
    r.p('Ở cả bốn trang, chỉ số dịch chuyển bố cục (CLS) bằng 0. Mỗi trang tải khoảng 12–14 KB JavaScript và 13–14 KB CSS '
        'sau khi nén, phông chữ tổng cộng 71 KB. Thời gian từ lúc bấm tới lúc màn hình đổi đều dưới 200 ms: mở bảng chọn độ '
        'cay 96–144 ms, thêm nhanh 56–120 ms, thêm vào giỏ ở trang món 40–176 ms, đổi cách nhận hàng ở trang thanh toán '
        '88–128 ms. Sau khi trang tải xong không còn tác vụ nào chạy quá 200 ms.')
    r.p('Cũng phải nói thẳng hai điểm chưa tốt. Trang chi tiết món vốn đã nhanh ở bản gốc, nên bản cuối không nhanh hơn rõ '
        'rệt; có lần đo còn chậm hơn một chút. Trang thực đơn hiện cả 99 món trên một trang, nên trước khi tải xong có một '
        'tác vụ dựng trang dài 467–557 ms. Các số đo này lấy trên máy chủ phát triển chỉ chạy một luồng; khi triển khai lên '
        'hosting thật cần đo lại.')

    r.h4('d) Khả năng tiếp cận, tìm kiếm và bảo mật phía trình duyệt')
    r.p('Các hộp thoại (giỏ hàng, bảng chọn món, khung chat, pop-up) giữ phím Tab ở bên trong, đóng được bằng phím Esc và '
        'trả con trỏ về đúng nút đã mở chúng. Khi thêm món vào giỏ, trình đọc màn hình được báo qua vùng aria-live. Vùng bấm '
        'trên điện thoại rộng tối thiểu 44 điểm ảnh, mọi ô nhập có nhãn và thông báo lỗi gắn với ô qua aria-describedby, '
        'thanh trình chiếu có nút dừng, và các hiệu ứng chuyển động được tắt khi người dùng bật chế độ giảm chuyển động. Một '
        'kịch bản kiểm tra tự động chạy trên 23 trang ở hai độ rộng 390 và 1366 điểm ảnh không còn phát hiện nút thiếu tên, '
        'ảnh thiếu chữ thay thế, ô nhập thiếu nhãn, tiêu đề nhảy cấp, chữ thiếu tương phản hay trang bị tràn ngang; lỗi '
        'tràn duy nhất tìm thấy là bảng ở trang chính sách đổi trả và đã được sửa.')
    r.p('Mỗi trang có tiêu đề, mô tả, địa chỉ chuẩn (canonical) và thẻ Open Graph riêng để chia sẻ lên mạng xã hội đẹp hơn. '
        'Dữ liệu có cấu trúc JSON-LD được gắn theo loại trang: Restaurant cho tiệm, Product cho món, BlogPosting cho bài '
        'viết và BreadcrumbList cho đường dẫn. Các trang giỏ hàng, thanh toán, tài khoản được đánh dấu noindex để công cụ '
        'tìm kiếm không đưa vào kết quả. Hai tệp `/robots.txt` và `/sitemap.xml` được sinh từ CSDL mỗi khi có yêu cầu: '
        'sơ đồ trang hiện liệt kê khoảng 120 địa chỉ (trang tĩnh, danh mục, món, bài viết), còn robots.txt chặn các '
        'đường dẫn riêng tư như /admin, /gio-hang, /thanh-toan, /tai-khoan, /don-hang, /api/ và trang kết quả tìm kiếm.')
    r.p('Trang phía khách không còn đoạn mã JavaScript nào viết trực tiếp trong HTML, nên tệp cấu hình Apache đặt được chính '
        'sách nguồn nội dung (CSP) chặt cho các trang này: chỉ chạy script từ chính website và cdnjs (thư viện vẽ mã VietQR). '
        'Trang quản trị còn dùng Font Awesome và một số thuộc tính onclick nên vẫn phải cho phép script nội tuyến. Cấu hình '
        'này chưa được chạy thử trên máy chủ Apache thật.')

    r.h4('e) Lượt tinh chỉnh cuối')
    r.p('Với bản thứ ba, chủ tiệm nhận xét là đã đúng hướng nhưng các khối còn vuông vức và màu đỏ, cam phủ quá nhiều. '
        'Trước khi sửa, nhóm em xem cách trình bày của website Jollibee Việt Nam, The Pizza Company, Lotteria và Trà sữa Đô '
        'Đô, chỉ để học cách phối màu và bố cục chứ không lấy nội dung; website KFC Việt Nam chặn trình duyệt không giao diện '
        'nên không xem được. Điểm chung của các trang này là chỉ một màu thương hiệu mạnh, phần còn lại rất nhiều trắng và '
        'kem, thẻ món lấy ảnh làm chính và bo tròn, nút dạng viên thuốc. Nhóm em áp dụng đúng những điểm đó (mục a) và giữ '
        'nguyên bố cục các trang.')
    r.p('Sau khi sửa, nhóm em chạy lại kiểm tra trên 12 trang ở 11 kích thước màn hình: 360, 390, 414, 768, 820, 1024, '
        '1280, 1366, 1440, 1920 điểm ảnh và điện thoại xoay ngang 844×390. Không trang nào bị tràn ngang hay có hai thanh '
        'dính đè lên nhau; thanh điều hướng ở 1024 điểm ảnh không còn xuống dòng; các thanh dính đáy chừa khoảng cho thanh '
        'điều khiển của iPhone; cột phụ bên cạnh chỉ hiện từ 1440 điểm ảnh trở lên.')
    r.table('Điểm tự đánh giá theo từng tiêu chí, trước và sau lượt tinh chỉnh cuối', ['Tiêu chí', 'Bản thứ ba', 'Bản cuối cùng'], [
        ['Phân cấp thông tin', '7/10', '8/10'],
        ['Màu sắc', '6/10', '8/10'],
        ['Nhất quán hình khối', '5/10', '8/10'],
        ['Khoảng cách', '7/10', '8/10'],
        ['Chữ', '7/10', '8/10'],
        ['Thích ứng màn hình', '7/10', '9/10'],
        ['Khả năng tiếp cận', '8/10', '9/10'],
        ['Hiệu năng', '9/10', '9/10'],
        ['Nhận diện thương hiệu', '8/10', '8/10'],
    ], widths=[6, 5, 5], font_size=11)
    r.p('Tốc độ của hai bản được đo cạnh nhau trong cùng một ngày, mỗi trang 6 lần, cùng điều kiện điện thoại giả lập như '
        'mục c. Hôm đó máy đo chạy chậm hơn, nên con số tuyệt đối cao hơn bảng ở mục c; chỉ nên so hai cột trong cùng bảng '
        'này với nhau.')
    r.table('Trung vị LCP của bản thứ ba và bản cuối cùng, đo cùng ngày', ['Trang', 'Bản thứ ba', 'Bản cuối cùng'], [
        ['Trang chủ', '1,65 s', '1,57 s'],
        ['Thực đơn', '3,11 s', '2,84 s'],
        ['Chi tiết món', '2,40 s', '2,57 s'],
    ], widths=[6, 5, 5], font_size=11)
    r.p('Trang chi tiết món chậm hơn 0,17 giây, nằm trong mức dao động giữa các lần đo. CLS vẫn bằng 0 ở mọi trang, thời '
        'gian phản hồi thao tác 72–152 ms. Kịch bản kiểm thử giao diện chạy đạt 25/25 ca, kiểm tra khả năng tiếp cận ở 390 '
        'và 1366 điểm ảnh không còn lỗi.')



def chapter3_test_and_review():
    # ---------------- 3.3
    r.h2('3.3. Kiểm thử hệ thống')
    r.p('Nhóm em kiểm thử chức năng theo phương pháp hộp đen: với mỗi chức năng, ghi ra dữ liệu vào, kết quả mong đợi, rồi '
        'chạy trên máy chủ thử nghiệm và so với kết quả thực tế. Phần lớn các ca được chạy bằng cách gửi yêu cầu HTTP thật '
        'tới hệ thống; thư xác nhận được gửi thật qua máy chủ thư.')
    r.p('Những ca phụ thuộc thời điểm, như khung giờ khuyến mãi, được thử bằng cách gọi thẳng hàm tính tiền với thời điểm '
        'truyền vào, vì không thể chờ tới đúng 17:30:01 để bấm. Các ca tranh chấp được thử bằng cách gửi hai yêu cầu cùng '
        'lúc từ hai phiên khác nhau. Kết quả được đối chiếu với CSDL sau mỗi ca.')
    tests('Kết quả kiểm thử mô-đun tài khoản', [
        ['TK01', 'Mở trang tài khoản khi chưa đăng nhập', 'Chuyển tới trang đăng nhập', 'Đạt'],
        ['TK02', 'Gửi form đăng nhập không có mã CSRF', 'Từ chối, mã lỗi 419', 'Đạt'],
        ['TK03', 'Đăng ký với mật khẩu 3 ký tự', 'Báo "Mật khẩu phải từ 8 đến 72 ký tự"', 'Đạt'],
        ['TK04', 'Đăng ký hợp lệ', 'Tạo tài khoản, đăng nhập luôn, về trang chủ; header hiện "Tài khoản", "Đăng xuất"', 'Đạt'],
        ['TK05', 'Đăng ký lại bằng email đã có', 'Báo "Email này đã được đăng ký"', 'Đạt'],
        ['TK06', 'Đăng xuất rồi mở trang tài khoản', 'Chuyển tới trang đăng nhập', 'Đạt'],
        ['TK07', 'Đăng nhập đúng mật khẩu', 'Đăng nhập, về trang định vào trước đó', 'Đạt'],
        ['TK08', 'Nhập sai mật khẩu 5 lần liên tiếp', 'Lần thứ 6 báo "nhập sai quá nhiều lần", kể cả khi nhập đúng', 'Đạt'],
        ['TK09', 'Quên mật khẩu với email có và không có tài khoản', 'Hai trường hợp hiện cùng một thông báo; trang trả về dưới 0,1 giây, thư gửi sau', 'Đạt'],
        ['TK10', 'Nhập sai mã xác nhận', 'Báo "Mã không đúng hoặc đã hết hạn", tăng số lần sai', 'Đạt'],
        ['TK11', 'Nhập đúng mã nhưng mật khẩu mới quá ngắn', 'Báo lỗi mật khẩu, không tính là một lần sai mã', 'Đạt'],
        ['TK12', 'Nhập đúng mã và mật khẩu mới hợp lệ', 'Mật khẩu cũ không đăng nhập được, mật khẩu mới đăng nhập được', 'Đạt'],
        ['TK13', 'Bấm "Đăng nhập với Google"', 'Chuyển sang Google kèm client_id, redirect_uri, state; chọn tài khoản xong thì đăng nhập', 'Đạt'],
        ['TK14', 'Gọi địa chỉ nhận kết quả Google với state sai', 'Từ chối, quay lại trang đăng nhập', 'Đạt'],
        ['TK15', 'Khách thường vào trang chỉ dành cho chủ cửa hàng', 'Từ chối, mã lỗi 403', 'Đạt'],
    ])
    tests('Kết quả kiểm thử mô-đun sản phẩm', [
        ['SP01', 'Mở trang danh sách', '12 món mỗi trang; trang 2 hiện các món khác; trang 9 còn 3 món', 'Đạt'],
        ['SP02', 'Số trang vượt quá hoặc không phải số', 'Hiện trang cuối hoặc trang 1', 'Đạt'],
        ['SP03', 'Lọc theo từng danh mục', 'Số món khớp CSDL: 9, 11, 36, 23, 20', 'Đạt'],
        ['SP04', 'Tìm "mì cay" (có dấu và không dấu)', '15 món, các món tên "Mì cay…" đứng trước', 'Đạt'],
        ['SP05', 'Tìm từ không có', 'Hiện thông báo không tìm thấy', 'Đạt'],
        ['SP06', 'Từ khoá chứa %, _, câu lệnh SQL, thẻ script', 'Không lỗi; ký tự được vô hiệu hoá khi hiển thị', 'Đạt'],
        ['SP07', 'Từng kiểu sắp xếp', 'Món đầu tiên đúng theo tiêu chí; kiểu lạ quay về mặc định', 'Đạt'],
        ['SP08', 'Địa chỉ món hoặc danh mục không tồn tại', 'Trang 404', 'Đạt'],
        ['SP09', 'Chi tiết món có lựa chọn', 'Hiện nhóm "Độ cay" 8 mức, 8 món liên quan', 'Đạt'],
        ['SP10', 'Món ẩn, món tạm hết, danh mục tắt', 'Ẩn: 404; tạm hết: không có nút mua; danh mục tắt: ẩn các món', 'Đạt'],
    ])
    tests('Kết quả kiểm thử đánh giá món', [
        ['DG01', 'Khách chưa đăng nhập mở ô đánh giá', 'Hiện "Đăng nhập để đánh giá món bạn đã mua", không có form', 'Đạt'],
        ['DG02', 'Thành viên chưa từng mua món', 'Báo chỉ khách đã mua và nhận món mới đánh giá được; gửi thẳng yêu cầu POST cũng bị từ chối', 'Đạt'],
        ['DG03', 'Thành viên có đơn chứa món nhưng đơn chưa hoàn tất', 'Báo "Đánh giá sau khi nhận món"', 'Đạt'],
        ['DG04', 'Thành viên có đơn hoàn tất chứa món', 'Lưu được; điểm trung bình và số lượt của món tính lại đúng', 'Đạt'],
        ['DG05', 'Đánh giá lần hai cùng món, cùng đơn', 'Báo đã đánh giá món này cho đơn đó', 'Đạt'],
        ['DG06', 'Gửi kèm mã đơn của người khác', 'Từ chối: chỉ đánh giá được món có trong đơn của mình', 'Đạt'],
        ['DG07', 'Số sao 0 hoặc 6; nhận xét dài hơn 1000 ký tự', 'Từ chối kèm thông báo', 'Đạt'],
        ['DG08', 'Quản trị ẩn rồi hiện lại một đánh giá', 'Điểm của món bỏ đánh giá bị ẩn, rồi tính lại khi hiện', 'Đạt'],
    ])
    tests('Kết quả kiểm thử mô-đun giỏ hàng', [
        ['GH01', 'Thêm món không có lựa chọn; thêm món có lựa chọn hợp lệ', 'Thành công, số món trên giỏ tăng', 'Đạt'],
        ['GH02', 'Thêm lại đúng món và lựa chọn đó', 'Cộng dồn số lượng vào dòng cũ', 'Đạt'],
        ['GH03', 'Thiếu lựa chọn bắt buộc', 'Từ chối (mã 422): "Vui lòng chọn Độ cay."', 'Đạt'],
        ['GH04', 'Lựa chọn của món khác; chọn 2 trong nhóm chỉ cho chọn 1', 'Từ chối (mã 422)', 'Đạt'],
        ['GH05', 'Số lượng 0, 51, chữ, số thập phân, số âm', 'Từ chối (mã 422)', 'Đạt'],
        ['GH06', 'Thêm dòng thứ 51', 'Từ chối; dòng thứ 50 vẫn thêm được', 'Đạt'],
        ['GH07', 'Gửi yêu cầu không có mã CSRF', 'Từ chối (mã 419)', 'Đạt'],
        ['GH08', 'Gửi kèm trường giá trong yêu cầu', 'Bị bỏ qua, giá vẫn lấy từ CSDL', 'Đạt'],
        ['GH09', 'Đổi giá món trong CSDL khi món đang ở trong giỏ', 'Tải lại giỏ hiện giá mới', 'Đạt'],
        ['GH10', 'Khách thêm món rồi đăng nhập', 'Món chuyển vào bảng cart_items; giỏ trong phiên rỗng', 'Đạt'],
        ['GH11', 'Đăng xuất rồi đăng nhập lại', 'Đăng xuất: giỏ hiện 0; đăng nhập: các món trở lại', 'Đạt'],
        ['GH12', 'Gộp 48 vào dòng đang có 4', 'Số lượng dừng ở 50', 'Đạt'],
        ['GH13', 'Món trong giỏ chuyển sang tạm hết hoặc ẩn', 'Tạm hết: đánh dấu, không tính tiền; ẩn: bị loại khỏi giỏ', 'Đạt'],
    ])
    tests('Kết quả kiểm thử mô-đun đặt hàng và tính tiền', [
        ['DH01', '"Xế chiều nạp mood" (Đồ uống −8%, 13:30–17:30) lúc 13:29:59 và 13:30:00', '13:29:59 không giảm; 13:30:00 giảm 8% các dòng đồ uống', 'Đạt'],
        ['DH02', 'Cùng chương trình lúc 17:30:00 và 17:30:01', '17:30:00 vẫn giảm (mốc cuối tính là trong khung); 17:30:01 không giảm', 'Đạt'],
        ['DH03', '"Cú đêm diệt mồi" (Ăn vặt −15%, 22:30–02:30, qua nửa đêm) lúc 22:30, 02:30 và 02:31',
         '22:30 và 02:30 giảm 15%; 02:31 không giảm', 'Đạt'],
        ['DH04', 'Mua X giảm Y: đồ uống không kèm mì; đồ uống kèm mì cay', 'Không kèm mì: không giảm; kèm mì cay: đồ uống giảm 50%', 'Đạt'],
        ['DH05', 'Một dòng đồ uống trúng hai chương trình (8% và 50%)', 'Chỉ nhận chương trình giảm nhiều nhất (50%), không cộng dồn', 'Đạt'],
        ['DH06', 'Thành viên thuộc hạng có chiết khấu và mức trần, đơn đủ lớn để vượt trần', 'Chiết khấu hạng dừng đúng ở mức trần', 'Đạt'],
        ['DH07', 'Mã % CHAOBANMOI cho đơn đầu tiên, rồi cho đơn thứ hai', 'Đơn đầu giảm 10% (tối đa 30.000 đ); đơn sau báo "chỉ dành cho đơn hàng đầu tiên"', 'Đạt'],
        ['DH08', 'Mã MUC20 (tối thiểu 169.000 đ) với tạm tính 184.950 đ, tiền hàng sau khuyến mãi 154.275 đ',
         'Từ chối; thông báo nêu rõ tiền hàng sau khuyến mãi là 154.275 đ', 'Đạt'],
        ['DH09', 'Mã THITOTNHA với phí giao lớn hơn 15.000 đ; dùng cho đơn đến lấy',
         'Giảm phí giao đúng 15.000 đ (mức trần); đơn đến lấy: báo mã chỉ giảm phí giao', 'Đạt'],
        ['DH10', 'Mã không tồn tại, đang tắt, chưa đến ngày, hết hạn, hết lượt chung, hết lượt của khách, mã đổi điểm chưa có trong ví',
         'Mỗi trường hợp báo đúng lý do; tổng tiền không đổi', 'Đạt'],
        ['DH11', 'Sửa form đặt hàng, thêm các trường subtotal, discount, total, price với giá trị tuỳ ý',
         'Các trường bị bỏ qua; đơn lưu tổng 165.575 đ đúng như máy chủ tính', 'Đạt'],
        ['DH12', 'Đặt hàng khi giỏ trống; khi giỏ có món vừa chuyển tạm hết; khi ngoài giờ nhận đơn',
         'Cả ba bị từ chối kèm thông báo; không đơn nào được tạo', 'Đạt'],
        ['DH13', 'Gửi đồng thời hai yêu cầu "Đặt hàng" từ cùng một tài khoản', 'Chỉ một đơn được tạo; yêu cầu sau báo giỏ hàng trống', 'Đạt'],
        ['DH14', 'Hai khách gửi đồng thời đơn dùng lượt cuối của cùng một mã', 'Một khách đặt được; khách kia nhận "mã vừa hết lượt"; '
         'không xảy ra khoá chết', 'Đạt'],
        ['DH15', 'Khách huỷ đơn đang "Chờ xác nhận"; huỷ đơn đã được xác nhận', 'Đơn chờ: huỷ được, trả lượt mã; đơn đã xác nhận: từ chối', 'Đạt'],
        ['DH16', 'Đặt lại một đơn cũ có món kèm lựa chọn và ghi chú', 'Món vào giỏ với đúng lựa chọn, ghi chú; giá theo giá hiện tại', 'Đạt'],
        ['DH17', 'Hoàn tất một đơn COD của thành viên', 'Đơn chuyển "Đã thanh toán"; tăng số lượng đã bán; cộng điểm = phần nguyên '
         '(tổng tiền ÷ mức chi tiêu cho 1 điểm); xét nâng hạng', 'Đạt'],
    ])
    tests('Kết quả kiểm thử mô-đun thanh toán', [
        ['TT01', 'Chủ tiệm cấu hình cả tài khoản VietQR và ảnh mã QR MoMo; rồi gỡ từng cấu hình', 'Có cả hai: trang thanh toán hiện COD, '
         '"Chuyển khoản ngân hàng (VietQR)", "Quét mã QR của tiệm (MoMo)"; gỡ cấu hình nào thì cách đó biến mất', 'Đạt'],
        ['TT02', 'Đặt đơn chọn MoMo', 'Tạo yêu cầu thanh toán momo_qr: số tiền bằng tổng đơn, nội dung là mã đơn, hạn 15 phút; '
         'trang hiện ảnh mã QR và đồng hồ đếm ngược', 'Đạt'],
        ['TT03', 'Đặt đơn chọn VietQR', 'Tạo yêu cầu bank_qr; trang hiện mã VietQR có sẵn số tiền và nội dung', 'Đạt'],
        ['TT04', 'Khách bấm "Tôi đã chuyển khoản"', 'Ghi thời điểm báo; quá 15 phút đơn không tự huỷ; trang quản trị hiện đơn ở mục chờ kiểm tra tiền', 'Đạt'],
        ['TT05', 'Nhân viên bấm "Xác nhận đã nhận tiền"', 'Thanh toán "Đã thanh toán", ghi người xác nhận, đơn "Đã xác nhận"; '
         'trang của khách tự cập nhật', 'Đạt'],
        ['TT06', 'Xác nhận lần thứ hai cho cùng yêu cầu', 'Từ chối "không còn ở trạng thái chờ"; không ghi thêm lịch sử', 'Đạt'],
        ['TT07', 'Không báo chuyển khoản, để quá hạn rồi mở lại trang đơn', 'Yêu cầu hết hạn; đơn bị huỷ "Hết hạn thanh toán"; '
         'lượt dùng mã được trả lại', 'Đạt'],
        ['TT08', 'Hàm CRC của mã VietQR với chuỗi "123456789"', 'Kết quả 29B1 (giá trị kiểm tra chuẩn của CRC-16/CCITT-FALSE)', 'Đạt'],
        ['TT09', 'Gọi webhook không có hoặc sai khoá API', 'Mã 401; không ghi giao dịch', 'Đạt'],
        ['TT10', 'Webhook báo giao dịch tiền ra', 'Bỏ qua, trả 200', 'Đạt'],
        ['TT11', 'Gửi lại cùng một giao dịch (trùng mã giao dịch)', 'Chỉ ghi một lần; lần sau trả 200 và không xử lý lại', 'Đạt'],
        ['TT12', 'Webhook tiền vào ít hơn số phải trả', 'Giao dịch được lưu ở trạng thái chưa khớp; đơn vẫn chưa thanh toán', 'Đạt'],
        ['TT13', 'Webhook tiền vào đủ, nội dung có thêm chữ và dấu do ngân hàng chèn', 'Đơn tự chuyển "Đã thanh toán"; giao dịch gắn với yêu cầu', 'Đạt'],
        ['TT14', 'Webhook đến khi yêu cầu đã quá hạn; nội dung không khớp đơn nào', 'Giao dịch để chưa khớp cho nhân viên xử lý', 'Đạt'],
    ])
    tests('Kết quả kiểm thử điểm thưởng và sổ địa chỉ', [
        ['DD01', 'Đổi điểm lấy một mã khi đủ điểm', 'Điểm bị trừ đúng giá đổi; sổ điểm có dòng âm; ví có thêm mã chưa dùng', 'Đạt'],
        ['DD02', 'Đổi khi thiếu điểm', 'Từ chối; điểm, sổ điểm, ví không đổi', 'Đạt'],
        ['DD03', 'Gửi đồng thời nhiều yêu cầu đổi khi số điểm chỉ đủ đổi một lần', 'Chỉ một yêu cầu thành công; điểm không âm; '
         'ví chỉ thêm một mã', 'Đạt'],
        ['DD04', 'Dùng mã đổi điểm khi đặt hàng; dùng lại mã đó lần nữa', 'Lần đầu được giảm, mã trong ví được đánh dấu đã dùng; '
         'lần sau báo mã chưa có trong ví hoặc đã dùng', 'Đạt'],
        ['DC01', 'Thêm địa chỉ đầu tiên; thêm địa chỉ thứ 11', 'Địa chỉ đầu tiên tự thành mặc định; địa chỉ thứ 11 bị từ chối', 'Đạt'],
        ['DC02', 'Sửa, xoá, đặt mặc định với mã địa chỉ của tài khoản khác', 'Báo không tìm thấy; địa chỉ của người kia không bị đổi', 'Đạt'],
        ['DC03', 'Xoá địa chỉ mặc định', 'Địa chỉ mới nhất còn lại thành mặc định', 'Đạt'],
        ['DC04', 'Mở trang thanh toán khi có địa chỉ mặc định', 'Địa chỉ mặc định được chọn sẵn, phí giao theo khu vực của địa chỉ đó', 'Đạt'],
    ])
    tests('Kết quả kiểm thử phân hệ quản trị và bán tại quầy', [
        ['QT01', 'Mở trang quản trị khi chưa đăng nhập', 'Mã 302, chuyển tới trang đăng nhập', 'Đạt'],
        ['QT02', 'Khách thường mở trang quản trị', 'Mã 403', 'Đạt'],
        ['QT03', 'Nhân viên mở trang đơn hàng, bán tại quầy; mở trang mã giảm giá, nhân viên, thống kê',
         'Đơn hàng, bán tại quầy: được; các trang chỉ dành cho chủ cửa hàng: 403', 'Đạt'],
        ['QT04', 'Chủ cửa hàng mở mọi trang quản trị', 'Được', 'Đạt'],
        ['QT05', 'Chủ cửa hàng khoá tài khoản một nhân viên đang đăng nhập', 'Ở yêu cầu kế tiếp nhân viên mất phiên, phải đăng nhập lại và bị từ chối', 'Đạt'],
        ['QT06', 'Gửi form quản trị không có mã CSRF', 'Mã 419', 'Đạt'],
        ['QT07', 'Cập nhật giá hàng loạt: so bảng xem trước với giá trong CSDL sau khi áp dụng', 'Trùng khớp từng món', 'Đạt'],
        ['QT08', 'Tải ảnh là tệp PHP đổi đuôi .jpg; tải ảnh lớn hơn 3 MB', 'Cả hai bị từ chối', 'Đạt'],
        ['QT09', 'In hoá đơn của đơn có tạm tính 116.100 đ, giảm 13.068 đ, phí giao 15.000 đ',
         'Tổng 118.032 đ; dòng bằng chữ "Một trăm mười tám nghìn không trăm ba mươi hai đồng"', 'Đạt'],
        ['QT10', 'Bán tại quầy kênh ShopeeFood (phí sàn 25,5%), tổng 78.650 đ', 'Phí sàn = làm tròn(78.650 × 25,5%) = 20.056 đ; '
         'đơn "Hoàn tất", "Đã thanh toán"', 'Đạt'],
        ['QT11', 'Bán tại quầy kênh "Tại quầy", tạm tính 141.300 đ, có món được khuyến mãi tự động 18.000 đ',
         'Tổng 141.300 − 18.000 = 123.300 đ; tính thử và đơn đã lưu cùng số tiền', 'Đạt'],
        ['QT12', 'Cùng đơn đó, nhân viên nhập thêm mã MUC10', 'Tổng 113.300 đ; lượt dùng mã được giữ khi lưu đơn', 'Đạt'],
        ['QT13', 'Nhập mã CHAOBANMOI hoặc mã đổi điểm ở màn hình bán tại quầy', 'Từ chối: mã gắn với tài khoản khách chỉ dùng trên website', 'Đạt'],
        ['QT14', 'Hai máy bán tại quầy cùng lưu đơn có chung một món', 'Cả hai đơn được lưu, đơn sau chờ đơn trước; không còn lỗi khoá chết', 'Đạt'],
        ['QT15', 'So số liệu trang thống kê với truy vấn SQL độc lập', 'Số đơn, doanh thu theo ngày và kênh trùng khớp; ngày có tổng kết sàn '
         'không bị cộng thêm đơn sàn chi tiết', 'Đạt'],
        ['QT16', 'Khách chưa đăng nhập, khách thường, nhân viên, chủ tiệm mở /admin/giao-dien', '302, 403, 403; chỉ chủ tiệm vào được', 'Đạt'],
        ['QT17', 'Lưu trình sửa giao diện không có mã CSRF', 'Mã 419', 'Đạt'],
        ['QT18', 'Chữ quá dài; bỏ trống trường bắt buộc; link Messenger thuộc tên miền lạ', 'Từ chối kèm thông báo đúng trường', 'Đạt'],
        ['QT19', 'Tải lên tệp PHP đổi đuôi ảnh, ảnh GIF có chèn mã PHP, ảnh quá 3 MB, ảnh nhỏ hơn độ rộng tối thiểu, logo SVG',
         'Tất cả bị từ chối', 'Đạt'],
        ['QT20', 'So HTML của 12 trang khi bảng settings không có dòng theme nào với website trước khi có trình sửa', 'Giống hệt nhau', 'Đạt'],
        ['QT21', 'Sửa một ảnh và một dòng chữ rồi bấm trả về mặc định', 'Website hiện nội dung mới, sau đó trở lại như cũ; ảnh đã tải bị xoá', 'Đạt'],
    ])
    tests('Kết quả kiểm thử mô-đun kho', [
        ['KHO01', 'Nhập 5 gói giá 6.500 đ cho nguyên liệu đang có 10 gói giá vốn 5.000 đ', 'Tồn 15 gói; giá vốn mới (10×5.000 + 5×6.500)/15 = 5.500 đ', 'Đạt'],
        ['KHO02', 'Phiếu nhập có một nguyên liệu ở hai dòng; số lượng 0; số lượng có 4 chữ số thập phân', 'Từ chối kèm thông báo', 'Đạt'],
        ['KHO03', 'Hoàn tất đơn website và đơn tại quầy có món đã khai định mức', 'Tồn giảm đúng định mức × số lượng; sổ kho có dòng "xuất" tham chiếu đơn', 'Đạt'],
        ['KHO04', 'Trừ kho làm tồn xuống dưới 0', 'Vẫn trừ; nguyên liệu được đánh dấu âm kho ở màn hình kho và trang Tổng quan', 'Đạt'],
        ['KHO05', 'Lập phiếu kiểm kho với số đếm khác tồn hệ thống', 'Ghi dòng điều chỉnh bằng phần chênh lệch; tồn bằng số đếm', 'Đạt'],
        ['KHO06', 'Sau một loạt phiếu nhập, đơn hoàn tất và kiểm kho: cộng các dòng sổ kho của từng nguyên liệu', 'Tổng sổ kho bằng tồn hiện tại', 'Đạt'],
        ['KHO07', 'Nhân viên mở trang khai nguyên liệu, định mức, nhà cung cấp', 'Mã 403; trang tồn kho, phiếu nhập, kiểm kho thì vào được', 'Đạt'],
    ])
    tests('Kết quả kiểm thử nội dung, trợ lý và địa chỉ cũ', [
        ['ND01', 'Lưu banner với liên kết "javascript:alert(1)" và "//evil.com"', 'Cả hai bị từ chối; "/khuyen-mai" và "https://..." được chấp nhận', 'Đạt'],
        ['ND02', 'Bình luận tin tức chứa thẻ <script>', 'Thẻ hiện ra dưới dạng chữ, không chạy', 'Đạt'],
        ['ND03', 'Gửi hai bình luận cách nhau dưới 30 giây', 'Bình luận thứ hai bị từ chối', 'Đạt'],
        ['ND04', 'Gửi form liên hệ có dữ liệu ở ô bẫy ẩn', 'Trang báo thành công nhưng không có tin nào được lưu', 'Đạt'],
        ['ND05', 'Gửi 4 tin liên hệ hợp lệ từ cùng một IP trong 10 phút', 'Ba tin đầu được lưu; tin thứ tư bị chặn kèm thông báo', 'Đạt'],
        ['ND06', 'Mở các địa chỉ /page/... cũ (giới thiệu, tin tức, khuyến mãi, chính sách, hướng dẫn, news-detail.html?id=1)',
         'Mã 301 tới đúng địa chỉ mới', 'Đạt'],
        ['TL01', 'Hỏi "Tiệm mở cửa mấy giờ?"', 'Trả lời giờ nhận đơn 10:30 đến 4:00 sáng hôm sau theo cấu hình', 'Đạt'],
        ['TL02', 'Hỏi "ship đến quận nào, phí bao nhiêu"', 'Liệt kê Đống Đa, Hoàn Kiếm, Hai Bà Trưng và phí giao theo bảng khu vực', 'Đạt'],
        ['TL03', 'Hỏi "thanh toan bang momo duoc khong" (không dấu)', 'Liệt kê các cách thanh toán đang bật', 'Đạt'],
        ['TL04', 'Hỏi "có mã giảm giá nào không"', 'Liệt kê các mã đang chạy đọc từ CSDL, kèm điều kiện', 'Đạt'],
        ['TL05', 'Hỏi "làm sao để đặt hàng"', 'Các bước đặt hàng và liên kết tới trang hướng dẫn', 'Đạt'],
        ['TL06', 'Hỏi "muốn huỷ đơn thì làm thế nào"', 'Chỉ huỷ được khi đơn "Chờ xác nhận"; sau đó gọi số của tiệm', 'Đạt'],
        ['TL07', 'Hỏi "số điện thoại của tiệm"', 'Địa chỉ, điện thoại, email, mạng xã hội lấy từ cấu hình', 'Đạt'],
        ['TL08', 'Hỏi "có bán pizza không"', 'Không bịa câu trả lời: báo chưa có câu trả lời, mời xem thực đơn hoặc gọi tiệm', 'Đạt'],
        ['TL09', 'Hỏi "mì cay hải sản"', 'Không trúng nhóm từ khoá nào nên tìm món: trả về thẻ món và liên kết xem tất cả kết quả', 'Đạt'],
        ['TL10', 'Gọi API đơn gần đây', 'Chỉ có nhãn khu vực, tên món, số phút; không có tên, số điện thoại hay địa chỉ của khách', 'Đạt'],
    ])
    tests('Kết quả kiểm thử giao diện và yêu cầu phi chức năng', [
        ['GD01', 'Bấm "+" ở thẻ món không có lựa chọn bắt buộc', 'Món vào giỏ ngay; số trên biểu tượng giỏ tăng; trình đọc màn hình được báo qua aria-live', 'Đạt'],
        ['GD02', 'Bấm "+" ở món có lựa chọn bắt buộc (độ cay)', 'Mở bảng chọn từ dưới lên; chưa chọn độ cay thì không thêm được; tổng tiền đổi theo số lượng', 'Đạt'],
        ['GD03', 'Mở ngăn kéo giỏ hàng, tăng giảm số lượng, xoá món', 'Thành tiền và tạm tính cập nhật ngay, không tải lại trang', 'Đạt'],
        ['GD04', 'Xem trang ở độ rộng 390 điểm ảnh khi giỏ có món', 'Thanh giỏ hàng dính dưới đáy, hiện số món và tạm tính', 'Đạt'],
        ['GD05', 'Mở trang chủ hai lần trong cùng một ngày', 'Pop-up chỉ hiện ở lần đầu', 'Đạt'],
        ['GD06', 'Hỏi khung trợ lý "món nào bán chạy?" rồi bấm "+" ở thẻ món', 'Có câu trả lời kèm thẻ món; món được thêm vào giỏ', 'Đạt'],
        ['GD07', 'Có và không có đơn được xác nhận trong 24 giờ qua', 'Có đơn: hiện thông báo đơn gần đây không kèm dữ liệu cá nhân; không có: không hiện gì', 'Đạt'],
        ['GD08', 'Dùng bàn phím trong ngăn kéo giỏ, bảng chọn món, khung chat', 'Tab không thoát ra ngoài hộp thoại; Esc đóng; con trỏ trở về nút đã mở', 'Đạt'],
        ['GD09', 'Tắt JavaScript rồi thêm món vào giỏ', 'Form gửi bằng POST thông thường; món vẫn vào giỏ', 'Đạt'],
        ['GD10', 'Mở 23 trang phía khách, theo dõi các yêu cầu tải tệp', 'Không có tệp nào trả về lỗi 404', 'Đạt'],
        ['GD11', 'Mở 23 trang phía khách, theo dõi bảng điều khiển của trình duyệt', 'Không có lỗi JavaScript', 'Đạt'],
        ['GD12', 'Đo tương phản các cặp màu chữ – nền', 'Tất cả đạt mức AA; nút đỏ chữ trắng 5,9:1, chữ trắng trên nền mực 18:1', 'Đạt'],
        ['GD13', 'Kiểm tra tự động 23 trang ở 390 và 1366 điểm ảnh', 'Không thiếu nhãn, chữ thay thế, không nhảy cấp tiêu đề, không tràn ngang', 'Đạt'],
        ['GD14', 'Bấm nút dừng của thanh trình chiếu; bật chế độ giảm chuyển động', 'Banner dừng chuyển; các hiệu ứng chuyển động được tắt', 'Đạt'],
        ['GD15', '12 trang ở 11 kích thước màn hình từ 360 đến 1920 điểm ảnh và 844×390 xoay ngang',
         'Không tràn ngang, không thanh dính đè nhau, thanh điều hướng không xuống dòng ở 1024', 'Đạt'],
        ['GD16', 'Đo tương phản viền ô nhập với nền', 'Đạt 3:1 (tiêu chí 1.4.11 của WCAG)', 'Đạt'],
        ['GD17', 'Mở /robots.txt và /sitemap.xml', 'robots.txt chặn các đường dẫn riêng tư; sơ đồ trang có khoảng 120 địa chỉ lấy từ CSDL', 'Đạt'],
    ])
    r.p('Các ca kiểm thử giao diện ở trên mới được chạy trên Chrome (chế độ không giao diện, giả lập cả màn hình điện '
        'thoại). Nhóm em chưa thử trên Firefox, Safari và trên điện thoại thật; việc này nằm trong Sprint 3. Riêng phần tính '
        'tiền, đặt hàng và thanh toán được kiểm thử qua yêu cầu HTTP nên không phụ thuộc trình duyệt.')

    # ---------------- 3.4
    r.h2('3.4. Đánh giá hệ thống')
    r.h3('3.4.1. So sánh với các hệ thống tương tự')
    r.p('Nhóm em đặt hệ thống cạnh ba cách bán hàng trực tuyến mà tiệm đã dùng hoặc có thể chọn: website trên Sapo mà tiệm '
        'từng dùng, các ứng dụng giao đồ ăn (ShopeeFood, GrabFood) và website riêng của các chuỗi lớn như Jollibee, Lotteria. '
        'Việc so sánh dựa trên những gì người dùng nhìn thấy và mô hình chi phí công khai, không dựa trên số liệu nội bộ của '
        'các bên.')
    r.table('So sánh hệ thống với các giải pháp tương tự',
            ['Tiêu chí', 'Website trên Sapo (cũ)', 'ShopeeFood, GrabFood', 'Website chuỗi lớn', 'Hệ thống của nhóm'], [
        ['Đặt món, giỏ hàng, theo dõi đơn', 'Có', 'Có, trong ứng dụng của sàn', 'Có', 'Có; đặt lại đơn cũ đúng lựa chọn'],
        ['Món có lựa chọn (độ cay, combo)', 'Hạn chế theo mẫu biến thể', 'Có', 'Có', 'Có; nhóm lựa chọn tối thiểu/tối đa, phụ thu'],
        ['Khuyến mãi theo khung giờ, mua kèm', 'Cần ứng dụng bổ sung', 'Theo chương trình của sàn', 'Có', 'Có; khung giờ qua nửa đêm, '
         'mua X giảm Y, chiết khấu hạng'],
        ['Xác nhận chuyển khoản', 'Thủ công qua ảnh chụp', 'Sàn thu tiền', 'Cổng thanh toán', 'VietQR tự xác nhận qua webhook; '
         'mã QR MoMo do nhân viên xác nhận'],
        ['Tích điểm, đổi điểm', 'Tuỳ gói dịch vụ', 'Theo chương trình của sàn', 'Có', 'Có; ví mã đổi bằng điểm'],
        ['Gộp doanh thu nhiều kênh', 'Qua tích hợp trả phí', 'Chỉ kênh của sàn', 'Không cần (một kênh)', 'Có: website, tại quầy, '
         'tổng kết từng sàn theo ngày'],
        ['Kho nguyên liệu, giá vốn', 'Tuỳ gói dịch vụ', 'Không', 'Hệ thống riêng', 'Có; định mức, giá vốn bình quân, tự trừ khi bán'],
        ['Chi phí', 'Phí thuê hằng tháng, phí ứng dụng', 'Hoa hồng trên từng đơn', 'Đầu tư lớn', 'Hosting và tên miền'],
        ['Sở hữu dữ liệu khách hàng', 'Cửa hàng (trên nền tảng)', 'Sàn', 'Doanh nghiệp', 'Cửa hàng, CSDL riêng'],
        ['Tuỳ biến theo quy trình', 'Trong giới hạn nền tảng', 'Không', 'Cao (đội ngũ riêng)', 'Cao; mã nguồn của nhóm'],
        ['Tiếp cận khách mới', 'Thấp', 'Rất cao', 'Cao (thương hiệu)', 'Thấp; dựa vào khách quen'],
    ], widths=[3.4, 3, 3, 2.8, 3.8], font_size=10)
    r.p('Hệ thống của nhóm em không thể thay các sàn trong việc tìm khách mới, nên tiệm vẫn bán song song trên sàn. Thứ hệ '
        'thống làm được là cho khách quen một kênh đặt trực tiếp không mất hoa hồng, chạy đúng các chương trình ưu đãi riêng '
        'của tiệm, và gom doanh thu, giá vốn của mọi kênh về một chỗ.')

    r.h3('3.4.2. Khả năng mở rộng')
    r.p('Với quy mô hiện tại, một tiệm với vài chục đến vài trăm đơn mỗi ngày, hệ thống chạy được trên một gói hosting PHP '
        'dùng chung. Nó không cần tiến trình chạy nền hay tác vụ định kỳ: đơn quá hạn được huỷ khi có người mở, trạng thái '
        'được cập nhật bằng cách hỏi định kỳ, việc gửi thư chạy sau khi đã trả trang. Những chỗ được gọi nhiều như API đơn '
        'gần đây có lưu đệm bằng tệp, và giới hạn số lần gửi theo IP cũng lưu bằng tệp, nên không cần thêm phần mềm nào.')
    r.p('Nếu lượng truy cập tăng mạnh, một số thành phần sẽ phải thay đổi như trong bảng dưới. Phần đặt hàng thì giữ được: '
        'các khoá đều ở mức dòng (dòng người dùng, dòng mã giảm giá, dòng món), nên hai khách khác nhau đặt hai đơn không '
        'phải chờ nhau.')
    r.table('Những thay đổi cần thiết khi lượng truy cập tăng', ['Thành phần', 'Hiện tại', 'Khi tải lớn hơn'], [
        ['Phiên làm việc', 'Lưu tệp trên máy chủ (mặc định của PHP)', 'Chuyển sang Redis hoặc bảng CSDL để chạy nhiều máy chủ ứng dụng sau bộ cân bằng tải'],
        ['Bộ đệm, giới hạn tần suất', 'Tệp nhỏ trong storage/cache trên một máy chủ', 'Redis dùng chung cho mọi máy chủ; thêm lưu đệm thực đơn, danh mục, cấu hình'],
        ['Ảnh', 'Thư mục `public/uploads` hoặc Cloudinary', 'Bật Cloudinary để ảnh được nén, đổi kích thước và phân phối qua CDN'],
        ['CSDL', 'Một máy chủ MariaDB; chỉ mục cho các truy vấn đơn hàng theo trạng thái, khách, kênh và ngày',
         'Tách bản sao chỉ đọc cho trang thống kê và danh sách sản phẩm; bản chính chỉ nhận ghi'],
        ['Cập nhật trạng thái', 'Hỏi định kỳ 3 giây (khách), 20 giây (quản trị)', 'Server-Sent Events hoặc WebSocket để giảm số yêu cầu'],
        ['Tác vụ chậm', 'Chạy sau khi trả trang trong cùng tiến trình PHP', 'Hàng đợi công việc (gửi thư, xử lý webhook) với tiến trình xử lý riêng'],
    ], widths=[3, 5.5, 7.5], font_size=11)
    r.p('Về mã nguồn, kiến trúc Controller – Service – Repository giúp thêm chức năng mà ít đụng tới phần cũ. Ví dụ dịch vụ '
        'báo giao dịch ngân hàng đi qua giao diện `BankWebhookProvider`, nên muốn thêm một nhà cung cấp khác như payOS chỉ '
        'cần viết thêm một lớp. Phương thức thanh toán, kênh bán, khu vực giao đều là dữ liệu cấu hình chứ không viết cứng '
        'trong mã. Khi làm khuyến mãi tại quầy, nhóm em chỉ thêm một hàm bọc quanh hàm tính tiền có sẵn chứ không viết lại.')

    r.h3('3.4.3. Các tiêu chuẩn bảo mật đã áp dụng')
    r.p(f'Nhóm em đối chiếu các biện pháp bảo mật của hệ thống với mười nhóm rủi ro trong OWASP Top 10:2021 {cite("owasp")}. '
        'Bảng dưới chỉ ghi những biện pháp đã có trong mã nguồn và đã được kiểm thử ở mục 3.3.')
    r.table('Đối chiếu biện pháp bảo mật với OWASP Top 10:2021', ['Nhóm rủi ro', 'Biện pháp trong hệ thống'], [
        ['A01 Broken Access Control', 'Middleware kiểm tra đăng nhập và vai trò ở mọi tuyến quản trị, đọc lại tài khoản từ CSDL mỗi yêu cầu; '
         'đơn hàng, địa chỉ, ví mã chỉ trả về cho đúng chủ (của người khác coi như không tồn tại); chỉ người đã mua mới đánh giá được; '
         'mã đơn ngẫu nhiên 8 ký tự, không đoán được'],
        ['A02 Cryptographic Failures', 'Mật khẩu băm bcrypt; mã đặt lại mật khẩu lưu bản băm HMAC-SHA256; cookie phiên Secure khi chạy HTTPS; '
         'khoá bí mật (Google, SMTP, SePay, Cloudinary) nằm trong tệp .env ngoài kho mã nguồn'],
        ['A03 Injection', 'Mọi câu SQL dùng PDO với câu lệnh chuẩn bị sẵn, tắt giả lập; mệnh đề sắp xếp chọn từ danh sách cố định; '
         'mọi dữ liệu in ra giao diện, kể cả bình luận và nhận xét, được mã hoá ký tự đặc biệt (chống XSS)'],
        ['A04 Insecure Design', 'Giá và tổng tiền luôn tính ở máy chủ; đặt hàng, đổi điểm, xác nhận thanh toán, nhập kho chạy trong giao '
         'dịch với khoá dòng; trừ điểm bằng câu lệnh có điều kiện số dư; giới hạn số lần đăng nhập sai, gửi mã, gửi liên hệ, bình luận, hỏi trợ lý'],
        ['A05 Security Misconfiguration', 'Chỉ thư mục `public` được phục vụ ra web; thư mục ảnh tải lên tắt PHP và chỉ phục vụ tệp ảnh; '
         'thông báo lỗi chi tiết chỉ hiện khi bật chế độ phát triển; trang phía khách có chính sách CSP không cho script nội tuyến'],
        ['A06 Vulnerable and Outdated Components', 'Phía máy chủ không dùng thư viện bên ngoài (không có Composer), chỉ dùng PHP 8 và các '
         'phần mở rộng có sẵn; phía khách đã bỏ Bootstrap, Swiper, Font Awesome, phông và biểu tượng lưu ngay trên máy chủ. '
         'Còn thư viện vẽ mã VietQR (phía khách) và Font Awesome (trang quản trị) tải từ cdnjs theo phiên bản ghi trong đường '
         'dẫn; hạn chế: chưa gắn mã kiểm tra toàn vẹn (Subresource Integrity) cho hai tệp này'],
        ['A07 Identification and Authentication Failures', 'Đổi mã phiên khi đăng nhập, đăng xuất; khoá tạm khi nhập sai nhiều lần; '
         'thông báo lỗi không tiết lộ email có tồn tại; luồng Google kiểm tra state, nơi cấp, nơi nhận, hạn dùng'],
        ['A08 Software and Data Integrity Failures', 'Webhook xác thực bằng khoá API so sánh thời gian cố định; mỗi giao dịch ngân hàng ghi '
         'một lần (khoá duy nhất); bảng giá hàng loạt chỉ áp dụng khi khớp dấu vân tay của bản xem trước'],
        ['A09 Security Logging and Monitoring Failures', 'Nhật ký thao tác quản trị; lịch sử trạng thái đơn ghi người thực hiện; sổ điểm và '
         'sổ kho ghi mọi thay đổi; giao dịch ngân hàng không khớp được ghi nhật ký lỗi để nhân viên kiểm tra'],
        ['A10 Server-Side Request Forgery', 'Máy chủ chỉ gọi ra các địa chỉ cố định (Google, SMTP, Cloudinary); liên kết banner chỉ nhận '
         'đường dẫn nội bộ hoặc https; không có chức năng tải nội dung từ địa chỉ do người dùng nhập'],
    ], widths=[4.6, 11.4], font_size=11)
    r.p('Ngoài bảng trên, mọi form gửi bằng POST đều kèm mã CSRF gắn với phiên; riêng webhook thì xác thực bằng khoá riêng. '
        'Ảnh tải lên được xác định loại bằng nội dung thật, tối đa 3 MB, và được đổi tên ngẫu nhiên khi lưu. Form liên hệ có '
        'ô bẫy và giới hạn 3 tin mỗi 10 phút cho mỗi IP. Tệp cấu hình Apache (nén, lưu đệm, chính sách nguồn nội dung CSP và '
        'các tiêu đề bảo mật) đã được viết nhưng chưa được chạy thử trên Apache thật.')

    r.h3('3.4.4. Khả năng đa ngôn ngữ và tích hợp')
    r.p('Hiện hệ thống chỉ có tiếng Việt, vì khách của tiệm là người Việt. Chữ trên giao diện và các thông báo lỗi đang '
        'viết thẳng trong View và Service. Nếu cần thêm tiếng Anh, nhóm em sẽ làm theo bốn bước. Đầu tiên, đưa mọi chuỗi giao '
        'diện vào tệp ngôn ngữ theo khoá (ví dụ `lang/vi.php`, `lang/en.php`) và thay bằng một hàm dịch. Sau đó chọn ngôn ngữ '
        'theo tiền tố đường dẫn (`/en/...`) hoặc theo lựa chọn lưu trong phiên. Phần nội dung trong CSDL như tên món, mô tả, '
        'bài viết cần thêm bảng bản dịch theo cặp (bản ghi, ngôn ngữ). Cuối cùng là định dạng tiền và ngày theo ngôn ngữ. '
        'CSDL đã dùng utf8mb4 nên lưu được mọi ngôn ngữ, và trợ lý cũng cần thêm bộ từ khoá tiếng Anh.')
    r.p('Hệ thống đã tích hợp với các dịch vụ ngoài trong bảng dưới. Mỗi dịch vụ được bọc trong một lớp riêng, nên muốn đổi '
        'nhà cung cấp chỉ phải sửa lớp đó.')
    r.table('Các dịch vụ ngoài đã tích hợp', ['Dịch vụ', 'Mục đích', 'Cách tích hợp'], [
        ['Google OAuth 2.0 / OpenID Connect', 'Đăng nhập bằng tài khoản Google', f'Luồng mã uỷ quyền {cite("rfc6749", "google")}; '
         'đổi mã lấy id_token qua kết nối máy chủ – máy chủ'],
        ['Máy chủ thư SMTP (Gmail)', 'Gửi mã đặt lại mật khẩu, thư xác nhận đơn', 'Lớp gửi thư tự viết, kết nối mã hoá; gửi sau khi đã trả trang'],
        ['VietQR (NAPAS)', 'Mã QR chuyển khoản có sẵn số tiền, nội dung', f'Sinh chuỗi theo chuẩn EMVCo {cite("emvco", "napas")}, không gọi dịch vụ ngoài'],
        ['SePay', 'Báo giao dịch tiền vào tài khoản ngân hàng', f'Webhook có khoá API {cite("sepay")}; qua giao diện BankWebhookProvider'],
        ['Cloudinary', 'Lưu và phân phối ảnh', f'Gọi API tải lên có chữ ký {cite("cloudinary")}; bật/tắt bằng cấu hình; '
         'lệnh bin/media-cloudinary.php chuyển ảnh cũ'],
        ['ShopeeFood, GrabFood, Xanh SM', 'Doanh thu từ sàn', 'Không có giao diện lập trình cho cửa hàng nhỏ: nhập tổng kết theo ngày, '
         'hoặc ghi chi tiết đơn ở màn hình bán hàng'],
    ], widths=[3.8, 4.6, 7.6], font_size=11)
    r.p('Theo chiều ngược lại, hệ thống cũng mở một số API JSON (`/api/tro-ly`, `/api/goi-y-mon`, `/api/thuc-don`, '
        '`/api/don-hang-gan-day`). Hiện các API này phục vụ chính giao diện của tiệm, nhưng sau này một ứng dụng di động hay '
        'một trang đối tác cũng có thể gọi tới.')


def conclusion_and_references():
    r.h1('KẾT LUẬN')
    r.h3('1. Kết quả đạt được')
    r.p('Từ một giao diện tĩnh của học phần Thiết kế Web, nhóm em đã làm thành một hệ thống web chạy được cho một tiệm đang '
        'bán thật. Mã được viết bằng PHP 8 không dùng framework, chia thành Controller, Service, Repository và Middleware, '
        'CSDL MariaDB có 41 bảng.')
    r.p('Phía khách, người dùng xem và tìm món, cho món vào giỏ, đăng ký hoặc đăng nhập bằng Google, đặt hàng giao tận nơi '
        'hoặc đến lấy, rồi trả bằng tiền mặt, VietQR hay mã QR MoMo của tiệm. Sau khi nhận món, khách đánh giá được món đã '
        'mua, tích điểm và đổi điểm lấy mã giảm giá, lưu sẵn địa chỉ cho lần sau. Các ưu đãi đang chạy ở tiệm, kể cả '
        'chương trình buổi đêm kéo qua 0 giờ và chương trình mua mì giảm nửa giá nước, đều được tính tự động ở máy chủ.')
    r.p('Phía cửa hàng, chủ tiệm và nhân viên có một trang quản trị đủ cho công việc hằng ngày: nhận và xử lý đơn có '
        'chuông báo, xác nhận tiền chuyển khoản, in hoá đơn đúng mẫu giấy của tiệm, bán tại quầy, nhập tổng kết từng sàn, '
        'quản lý kho với giá vốn bình quân, xem doanh thu, giá vốn và lãi gộp của mọi kênh ở một chỗ. Tin tức, banner, '
        'trang khuyến mãi và trợ lý trả lời tự động đều đọc từ CSDL, nên chủ tiệm tự cập nhật được mà không cần sửa mã.')
    r.p('Giao diện phía khách được làm lại ba lần mới được chủ tiệm chấp nhận. Bản cuối giữ được chất riêng của tiệm '
        'nhưng nhẹ hơn nhiều: trang chủ từ 92 yêu cầu và 10,6 MB ảnh còn 24 yêu cầu và khoảng 272 KB ảnh, thời gian hiện '
        'nội dung chính trên điện thoại giả lập từ hơn 8 giây xuống khoảng 1,3 đến 2,3 giây. Cuối cùng, với trình sửa giao '
        'diện, chủ tiệm tự đổi được mọi ảnh và chữ trên website mà không cần tới người lập trình.')
    r.p('Phần chúng em học được nhiều nhất là xử lý khi nhiều người thao tác cùng lúc. Hai lỗi khoá chết, một ở bước giữ '
        'lượt mã giảm giá và một ở màn hình bán tại quầy, chỉ lộ ra khi cố tình gửi hai yêu cầu song song. Sửa xong hai lỗi '
        'đó, nhóm em hiểu rõ hơn vì sao thứ tự khoá dòng trong giao dịch lại quan trọng. Ngoài ra các thành viên cũng nắm '
        'được cách tự làm những phần mà framework thường làm sẵn: định tuyến, phiên làm việc, mã CSRF, truy cập CSDL an '
        'toàn, và tích hợp dịch vụ ngoài qua OAuth, SMTP, webhook.')
    r.h3('2. Hạn chế')
    r.p('Hệ thống chưa kết nối tự động được với ShopeeFood, GrabFood và Xanh SM vì các sàn chỉ mở giao diện lập trình cho '
        'đối tác đã ký hợp đồng. Doanh thu sàn vẫn phải nhập tay mỗi ngày, nên số liệu chỉ đủ khi chủ tiệm nhập đều. Với mã '
        'QR MoMo tĩnh, ví cá nhân không báo giao dịch cho hệ thống, nên nhân viên vẫn phải mở ví để xác nhận; chỉ đơn trả '
        'bằng VietQR mới được xác nhận tự động.')
    r.p('Hệ thống mới chạy trên môi trường phát triển. Tệp cấu hình Apache gồm nén, lưu đệm, CSP và các tiêu đề bảo mật đã '
        'viết nhưng chưa chạy thử trên máy chủ Apache thật. Các ca kiểm thử ở mục 3.3 được chạy bằng yêu cầu HTTP và lệnh '
        'thủ công, chưa có bộ kiểm thử tự động lưu trong kho mã nguồn để chạy lại sau mỗi lần sửa. Giá vốn trên đơn và trên '
        'trang thống kê là số ước tính theo định mức và giá vốn hiện tại, không phải giá vốn tại đúng thời điểm bán. Trạng '
        'thái đơn được cập nhật bằng cách hỏi định kỳ chứ chưa phải thời gian thực, và giao diện mới có tiếng Việt.')
    r.p('Về giao diện, các ca kiểm thử mới chạy trên Chrome; Firefox, Safari và điện thoại thật chưa được thử. Một phần '
        'hình ảnh vẫn phải chờ chủ tiệm cung cấp: ảnh món chụp sạch không dính logo, một bản logo nhỏ gọn hơn, banner '
        'thiết kế vừa khung nền cam và ảnh cho từng danh mục. Hiện giao diện đang dùng tạm ảnh có sẵn của tiệm.')
    r.h3('3. Hướng phát triển')
    r.p('Trong thời gian tới, nhóm em muốn làm thêm chức năng nhập đơn sàn hàng loạt từ tệp xuất của ứng dụng nhà hàng, để '
        'chủ tiệm không phải gõ tổng kết bằng tay. Khi tiệm đăng ký được cổng thanh toán hoặc dịch vụ báo giao dịch cho ví, '
        'cách trả bằng MoMo có thể tự xác nhận như VietQR. Hệ thống cũng cần được triển khai lên hosting có HTTPS, chạy thử '
        'cấu hình Apache và đặt lịch chạy lệnh dọn đơn quá hạn. Về chất lượng mã, việc nên làm trước là viết bộ kiểm thử '
        'tự động bằng PHPUnit cho phần tính tiền, đặt hàng, thanh toán và kho. Xa hơn là xếp ca, chấm công nhân viên và hỗ '
        'trợ tiếng Anh theo hướng đã nêu ở mục 3.4.4.')

    r.h1('TÀI LIỆU THAM KHẢO')
    for group, refs in REFERENCES:
        r.p(group, bold=True, align='left')
        if group == 'Tiếng Việt':
            r.todo('giáo trình, bài giảng của học phần Lập trình Web và các tài liệu tiếng Việt khác nhóm đã dùng '
                   '(chèn vào đầu nhóm này rồi đánh lại số tự động)')
        for key, text in refs:
            r.p(f'[{REF_NO[key]}] {text}', align='left')

    r.h1('PHỤ LỤC')
    r.p('Mã nguồn: kho GitHub riêng của nhóm (tiem-an-vat-ngon-nhat-the-gioi). Hướng dẫn cài đặt và chạy hệ thống nằm '
        'trong tệp README.md của kho.', align='left')
    r.p('Mã nguồn các biểu đồ UML (PlantUML) nằm trong thư mục `docs/diagrams`; các sơ đồ quan hệ CSDL được sinh từ cấu '
        'trúc CSDL thật bằng lệnh `python docs/report/gen_erd.py`.', align='left')
    r.p('Các lệnh vận hành: `php bin/expire-payments.php` dọn đơn chuyển khoản quá hạn; `php bin/media.php pack` và '
        '`php bin/media.php unpack <tệp.zip>` đóng gói, giải nén ảnh nội dung; `php bin/media-cloudinary.php --apply` '
        'chuyển ảnh lên Cloudinary.', align='left')


def main():
    schema = json.load(io.open(os.path.join(HERE, 'schema.json'), encoding='utf-8'))
    make_figures()
    front_matter()
    introduction()
    chapter1()
    chapter2_analysis()
    chapter2_data(schema)
    chapter3_build(schema)
    chapter3_test_and_review()
    conclusion_and_references()
    r.save(OUT)
    print('Đã ghi', OUT)


if __name__ == '__main__':
    main()
