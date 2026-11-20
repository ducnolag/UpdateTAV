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
        ('mariadb', 'MariaDB Foundation, MariaDB Server Documentation, https://mariadb.com/kb/en/documentation/, truy cập tháng 11/2026.'),
        ('owasp', 'OWASP Foundation, OWASP Top 10:2021, https://owasp.org/Top10/, 2021.'),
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
        [3, '', '', 'Mô-đun giỏ hàng, đặt hàng, thanh toán, khuyến mãi', ''],
        [4, '', '', 'Trang quản trị, thống kê, bán tại quầy, tổng kết sàn, kho', ''],
        [5, '', '', 'Tin tức, liên hệ, chatbot, pop-up, kiểm thử, tổng hợp báo cáo', ''],
    ], widths=[1.2, 2.3, 3.5, 7.5, 2])

    r.page_break()
    r.front_title('LỜI CAM ĐOAN')
    r.p('Nhóm chúng em xin cam đoan kết quả đạt được trong báo cáo là sản phẩm nghiên cứu, tìm hiểu của chúng em. '
        'Trong toàn bộ nội dung của báo cáo, những điều được trình bày hoặc là của nhóm chúng em tìm hiểu hoặc là được '
        'tổng hợp từ nhiều nguồn tài liệu. Tất cả các tài liệu tham khảo đều có xuất xứ rõ ràng và được trích dẫn hợp pháp.')
    r.p('Chúng em xin hoàn toàn chịu trách nhiệm và chịu mọi hình thức kỷ luật theo quy định cho lời cam đoan của mình.')
    r.p('NHÓM SINH VIÊN THỰC HIỆN', align='right', bold=True)

    r.page_break()
    r.front_title('LỜI CẢM ƠN')
    r.p('Nhóm chúng em xin gửi lời cảm ơn chân thành tới giảng viên hướng dẫn học phần Lập trình Web đã tận tình giảng dạy, '
        'định hướng và góp ý trong suốt quá trình nhóm thực hiện đề tài. Nhóm cũng xin cảm ơn chủ cửa hàng ' + SHOP +
        ' đã chia sẻ quy trình vận hành thực tế, giúp nhóm có cơ sở để phân tích và xây dựng hệ thống sát với nhu cầu sử dụng.')
    r.p('Do thời gian và kinh nghiệm còn hạn chế, báo cáo không tránh khỏi thiếu sót. Nhóm rất mong nhận được ý kiến đóng góp '
        'của thầy cô để sản phẩm được hoàn thiện hơn.')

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
        [1, 'CSDL', 'Cơ sở dữ liệu'],
        [2, 'MVC', 'Model – View – Controller: mô hình tách dữ liệu, giao diện và điều khiển'],
        [3, 'PDO', 'PHP Data Objects: lớp truy cập CSDL của PHP'],
        [4, 'SQL', 'Structured Query Language: ngôn ngữ truy vấn CSDL'],
        [5, 'CSRF', 'Cross-Site Request Forgery: tấn công giả mạo yêu cầu từ trang khác'],
        [6, 'XSS', 'Cross-Site Scripting: tấn công chèn mã script vào trang'],
        [7, 'OTP', 'One-Time Password: mã xác nhận dùng một lần (dùng khi đặt lại mật khẩu)'],
        [8, 'OAuth', 'Giao thức uỷ quyền, dùng cho đăng nhập bằng Google'],
        [9, 'SMTP', 'Simple Mail Transfer Protocol: giao thức gửi thư điện tử'],
        [10, 'COD', 'Cash On Delivery: thanh toán khi nhận hàng'],
        [11, 'QR', 'Quick Response: mã vạch hai chiều, dùng cho chuyển khoản VietQR'],
        [12, 'URL', 'Uniform Resource Locator: địa chỉ trang web'],
        [13, 'CDN', 'Content Delivery Network: mạng phân phối nội dung'],
        [14, 'UC', 'Use case: ca sử dụng'],
    ], widths=[1.5, 3.5, 11])


# =====================================================================================
# MỞ ĐẦU
# =====================================================================================
def introduction():
    r.new_numbered_section('decimal')
    r.h1('MỞ ĐẦU', new_page=False)
    r.h3('1. Lý do chọn đề tài')
    r.p('Thói quen đặt đồ ăn trực tuyến đã trở nên phổ biến, đặc biệt với nhóm khách hàng trẻ. Phần lớn cửa hàng ăn uống '
        'quy mô nhỏ hiện bán hàng qua các ứng dụng trung gian như ShopeeFood, GrabFood, Xanh SM. Các ứng dụng này giúp cửa '
        'hàng tiếp cận khách nhanh nhưng thu phí hoa hồng cao trên mỗi đơn, đồng thời dữ liệu khách hàng và đơn hàng nằm '
        'rải rác ở từng ứng dụng, chủ cửa hàng khó nắm được bức tranh chung.')
    r.p(SHOP + ' là một cửa hàng đang hoạt động thực tế, bán mì cay, mì trộn, đồ ăn vặt và đồ uống tại quầy và trên ba '
        'ứng dụng nói trên. Ở học phần Thiết kế Web, nhóm đã xây dựng giao diện website cho cửa hàng, nhưng sản phẩm mới '
        'dừng ở mức giao diện tĩnh: sản phẩm đọc từ file, giỏ hàng và tài khoản lưu trên trình duyệt, đơn hàng không được '
        'ghi nhận ở đâu. Vì vậy nhóm chọn đề tài phát triển tiếp thành một hệ thống hoàn chỉnh bằng PHP và MySQL, vừa đáp '
        'ứng yêu cầu của học phần Lập trình Web, vừa có thể đưa vào sử dụng tại cửa hàng.')
    r.h3('2. Mục đích của đề tài')
    r.bullets([
        'Xây dựng website bán hàng trực tuyến cho cửa hàng: khách xem thực đơn, đặt món, thanh toán và theo dõi đơn hàng.',
        'Xây dựng phân hệ quản trị giúp chủ cửa hàng quản lý sản phẩm, đơn hàng, khuyến mãi, khách hàng, nhân viên, '
        'nhập hàng và tồn kho.',
        'Tổng hợp doanh thu của mọi kênh bán (website, tại quầy, ShopeeFood, GrabFood, Xanh SM) về một nơi.',
        'Vận dụng kiến thức lập trình web phía máy chủ: mô hình MVC, làm việc với CSDL, phiên làm việc, bảo mật ứng dụng web.',
    ])
    r.h3('3. Phạm vi của đề tài')
    r.bullets([
        '**Đối tượng sử dụng:** khách vãng lai, thành viên, nhân viên và chủ cửa hàng.',
        '**Phạm vi nghiệp vụ:** bán hàng trực tuyến trong khu vực cửa hàng nhận giao (ba quận Đống Đa, Hoàn Kiếm, '
        'Hai Bà Trưng), bán tại quầy, tổng kết doanh thu các sàn, nhập hàng và kiểm kho, quản lý nhân viên.',
        '**Phạm vi kỹ thuật:** PHP thuần theo mô hình MVC mở rộng (Controller – Service – Repository), MySQL/MariaDB, '
        'HTML, CSS, JavaScript. Hệ thống chạy trên XAMPP ở môi trường phát triển và trên hosting PHP khi triển khai.',
        '**Ngoài phạm vi:** kết nối tự động với các sàn (các sàn chỉ mở giao diện lập trình cho đối tác đã ký kết), '
        'ứng dụng di động, chấm công nhân viên.',
    ])
    r.h3('4. Kết cấu của đề tài')
    r.p('Ngoài phần Mở đầu, Kết luận và Tài liệu tham khảo, báo cáo gồm ba chương:')
    r.bullets([
        '**Chương 1 – Tìm hiểu bài toán:** giới thiệu bài toán, giải pháp, tính khả thi, kế hoạch thực hiện và khảo sát '
        'quy trình nghiệp vụ của cửa hàng.',
        '**Chương 2 – Phân tích và thiết kế hệ thống:** phân tích theo hướng đối tượng (ca sử dụng, hoạt động, tuần tự, '
        'lớp), thiết kế giao diện, thiết kế CSDL và giả mã cho các chức năng quan trọng.',
        '**Chương 3 – Xây dựng và triển khai hệ thống:** kết quả xây dựng, các mô-đun, công nghệ, quy trình phát triển, '
        'kiểm thử và đánh giá hệ thống.',
    ])


# =====================================================================================
# CHƯƠNG 1
# =====================================================================================
def chapter1():
    r.h1('CHƯƠNG 1. TÌM HIỂU BÀI TOÁN')
    r.h2('1.1. Giới thiệu bài toán')
    r.h3('1.1.1. Lý do chọn bài toán')
    r.p(SHOP + ' kinh doanh năm nhóm sản phẩm chính: mì cay, mì trộn, đồ ăn vặt, đồ ăn kèm và đồ uống, với gần 100 món. '
        'Cửa hàng bán trực tiếp tại quầy và nhận đơn qua ba ứng dụng giao đồ ăn. Qua trao đổi với chủ cửa hàng, nhóm ghi '
        'nhận ba vấn đề chính:')
    r.bullets([
        '**Chi phí bán hàng qua sàn cao:** mỗi đơn trên ứng dụng bị trừ phí hoa hồng, nên giá bán trên ứng dụng phải cao '
        'hơn giá tại quầy. Cửa hàng muốn có kênh đặt hàng riêng để khách quen đặt trực tiếp với giá tốt hơn.',
        '**Dữ liệu phân tán:** đơn tại quầy, đơn của từng sàn nằm ở những nơi khác nhau. Cuối ngày chủ cửa hàng phải mở '
        'từng ứng dụng để cộng số liệu, dễ nhầm và mất thời gian.',
        '**Thiếu công cụ quản lý nội bộ:** nhập hàng, tồn kho nguyên liệu và thông tin nhân viên được ghi chép thủ công, '
        'khó đối chiếu khi có chênh lệch.',
    ])
    r.p('Trước đây cửa hàng đã dùng thử một nền tảng bán hàng có sẵn (Sapo) để dựng website. Nền tảng này đáp ứng tốt '
        'phần bán hàng cơ bản nhưng phải trả phí hàng tháng, nhiều tính năng phải cài thêm ứng dụng trả phí, và không tuỳ '
        'biến được theo cách vận hành riêng của cửa hàng. Đây là lý do nhóm chọn tự xây dựng hệ thống.')

    r.h3('1.1.2. Đề xuất các giải pháp thực hiện')
    r.table('So sánh các giải pháp', ['Tiêu chí', 'Chỉ bán qua sàn', 'Thuê nền tảng có sẵn (Sapo)', 'Tự xây dựng website (đề xuất)'], [
        ['Chi phí', 'Phí hoa hồng trên từng đơn', 'Phí thuê hàng tháng và phí ứng dụng mở rộng', 'Phí hosting và tên miền'],
        ['Dữ liệu khách hàng', 'Thuộc về sàn', 'Thuộc về cửa hàng', 'Thuộc về cửa hàng'],
        ['Tuỳ biến nghiệp vụ', 'Không', 'Giới hạn theo nền tảng', 'Theo đúng quy trình của cửa hàng'],
        ['Gộp số liệu nhiều kênh', 'Không', 'Có, qua tích hợp trả phí', 'Có: chủ cửa hàng nhập tổng kết theo ngày'],
        ['Công sức ban đầu', 'Thấp', 'Thấp', 'Cao, do nhóm tự phát triển'],
    ], widths=[3.2, 3.6, 4.6, 4.6])
    r.p('Nhóm chọn giải pháp tự xây dựng website bằng PHP thuần theo mô hình MVC kết hợp MySQL. Cửa hàng vẫn tiếp tục bán '
        'trên các sàn; website đóng vai trò kênh bán trực tiếp và là nơi tổng hợp số liệu của mọi kênh.')

    r.h3('1.1.3. Đánh giá tính khả thi của hệ thống')
    r.bullets([
        '**Về kỹ thuật:** PHP và MySQL là công nghệ phổ biến, chạy được trên hầu hết gói hosting giá rẻ; các thành viên '
        'đã học HTML, CSS, JavaScript và có sẵn giao diện từ học phần trước. Các chức năng cần dịch vụ ngoài (đăng nhập '
        'Google, gửi thư, mã VietQR) đều có tài liệu công khai.',
        '**Về kinh tế:** chi phí vận hành chỉ gồm hosting và tên miền, thấp hơn phí thuê nền tảng; mỗi đơn đặt qua '
        'website không mất phí hoa hồng.',
        '**Về vận hành:** cửa hàng nhỏ, chủ cửa hàng trực tiếp quản lý nên giao diện quản trị được thiết kế đơn giản, '
        'thao tác chính (xác nhận đơn, nhập tổng kết sàn) chỉ mất vài bước.',
        '**Về thời gian:** nhóm 5 người, thời gian khoảng 4,5 tuần. Nhóm chia chức năng thành hai đợt: đợt 1 gồm các '
        'chức năng cần cho bán hàng và quản lý cơ bản, hoàn thành trong thời gian làm đề tài; đợt 2 gồm các chức năng '
        'nâng cao, thực hiện sau.',
    ])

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

    r.h2('1.2. Tìm hiểu yêu cầu người dùng')
    r.h3('1.2.1. Kế hoạch xác định yêu cầu')
    r.table('Kế hoạch xác định yêu cầu người dùng', ['Phương pháp', 'Đối tượng', 'Nội dung thu thập'], [
        ['Phỏng vấn', 'Chủ cửa hàng', 'Cách nhận và xử lý đơn, cách tính khuyến mãi, cách nhập hàng, khó khăn hiện tại, mong muốn'],
        ['Quan sát', 'Hoạt động bán hàng tại quầy và trên ứng dụng của sàn', 'Các bước xử lý một đơn, thời gian, giấy tờ sử dụng'],
        ['Nghiên cứu tài liệu', 'Website cũ của cửa hàng trên nền tảng Sapo; website của các chuỗi đồ ăn nhanh',
         'Danh mục món, chính sách giao hàng, chương trình khuyến mãi, cách bố trí chức năng'],
        ['Kế thừa', 'Giao diện tĩnh nhóm đã làm ở học phần Thiết kế Web', 'Bố cục, màu sắc, nội dung các trang'],
    ], widths=[3, 5.5, 7.5])
    r.todo('nhóm bổ sung thông tin cụ thể của cửa hàng: địa chỉ, số nhân viên, thời điểm phỏng vấn, ảnh hoặc biên bản phỏng vấn nếu có')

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
    r.p('Trên website dựng bằng nền tảng có sẵn, khách chọn món, điền thông tin nhận hàng, chọn phương thức thanh toán '
        '(thanh toán khi nhận hàng, chuyển khoản qua mã QR tĩnh, ví điện tử) rồi đặt đơn. Nhân viên gọi điện xác nhận đơn. '
        'Với đơn chuyển khoản, khách gửi ảnh chụp màn hình và nhân viên kiểm tra tài khoản thủ công. Cửa hàng chỉ giao '
        'trong ba quận Đống Đa, Hoàn Kiếm và Hai Bà Trưng.')
    r.h4('c) Quy trình nhập hàng và kiểm kho')
    r.table('Quy trình nhập hàng và kiểm kho hiện tại', ['Bước', 'Nội dung thực hiện', 'Người thực hiện', 'Hồ sơ, biểu mẫu'], [
        [1, 'Kiểm tra nguyên liệu sắp hết, lên danh sách cần mua', 'Chủ cửa hàng', 'Sổ ghi chép'],
        [2, 'Đặt hàng với nhà cung cấp, nhận hàng và thanh toán', 'Chủ cửa hàng', 'Hoá đơn của nhà cung cấp'],
        [3, 'Định kỳ đếm lại nguyên liệu, so với số đã ghi', 'Chủ cửa hàng, nhân viên', 'Sổ ghi chép'],
    ], widths=[1.3, 7.2, 3.2, 4.3])
    r.h4('d) Các chương trình khuyến mãi cửa hàng đang áp dụng')
    r.bullets([
        'Mã giảm giá theo giá trị đơn: giảm theo ngưỡng chi tiêu; mã dành cho khách mới; mã miễn phí vận chuyển.',
        'Giảm giá theo khung giờ cho một nhóm món (ví dụ đồ uống buổi chiều, đồ ăn vặt buổi đêm).',
        'Mua món thuộc nhóm này được giảm giá món thuộc nhóm khác (mua mì được giảm giá nước).',
        'Tích điểm và xếp hạng thành viên theo tổng chi tiêu.',
    ])

    r.h3('1.2.3. Đánh giá quy trình hiện tại và đề xuất cải tiến')
    r.table('Hạn chế của quy trình hiện tại và đề xuất cải tiến', ['Hạn chế', 'Đề xuất trong hệ thống mới'], [
        ['Xác nhận chuyển khoản thủ công qua ảnh chụp màn hình, chậm và dễ nhầm',
         'Mỗi đơn có mã VietQR riêng chứa sẵn số tiền và nội dung; hệ thống tự xác nhận khi tiền về và báo ngay cho khách'],
        ['Số liệu các kênh bán nằm rải rác', 'Mọi đơn đều gắn với một kênh bán; chủ cửa hàng nhập tổng kết từng sàn theo ngày, '
         'hệ thống nhắc khi còn thiếu và gộp vào báo cáo chung'],
        ['Khuyến mãi tính tay hoặc phụ thuộc ứng dụng trả phí', 'Chương trình khuyến mãi và mã giảm giá do chủ cửa hàng tự cấu hình, hệ thống tự tính'],
        ['Nhập hàng, tồn kho ghi sổ', 'Phiếu nhập hàng, sổ kho và phiếu kiểm kho trên hệ thống; cảnh báo nguyên liệu sắp hết'],
        ['Giỏ hàng, tài khoản của bản giao diện cũ chỉ lưu trên trình duyệt', 'Tài khoản, giỏ hàng, đơn hàng lưu ở máy chủ; khách xem lại được trên mọi thiết bị'],
        ['Không phân quyền nhân viên', 'Mỗi nhân viên có tài khoản riêng theo vai trò; thao tác quan trọng được ghi nhật ký'],
    ], widths=[6.5, 9.5])
    r.p('Quy trình bán hàng trực tuyến mới của cửa hàng gồm các bước: khách chọn món vào giỏ hàng; hệ thống kiểm tra khu vực '
        'giao, tính phí vận chuyển và áp dụng khuyến mãi; khách chọn phương thức thanh toán và đặt hàng; nhân viên xác '
        'nhận, chuẩn bị và giao hàng; đơn hoàn tất thì khách được cộng điểm. Khách có thể huỷ đơn khi đơn chưa được xác nhận.')


# =====================================================================================
# CHƯƠNG 2
# =====================================================================================
USE_CASES = [
    # (mã, tên, tác nhân, đợt)
    ('UC01', 'Xem trang chủ, giới thiệu, chính sách', 'Khách vãng lai', 1),
    ('UC02', 'Xem và lọc sản phẩm theo danh mục', 'Khách vãng lai', 1),
    ('UC03', 'Tìm kiếm sản phẩm', 'Khách vãng lai', 1),
    ('UC04', 'Xem chi tiết sản phẩm và đánh giá', 'Khách vãng lai', 1),
    ('UC05', 'Xem khuyến mãi, tin tức', 'Khách vãng lai', 1),
    ('UC06', 'Quản lý giỏ hàng', 'Khách vãng lai', 1),
    ('UC07', 'Đăng ký tài khoản', 'Khách vãng lai', 1),
    ('UC08', 'Gửi liên hệ, hỏi chatbot', 'Khách vãng lai', 1),
    ('UC09', 'Đăng nhập (mật khẩu hoặc tài khoản Google)', 'Thành viên', 1),
    ('UC10', 'Quên mật khẩu (mã xác nhận qua email), đổi mật khẩu', 'Thành viên', 1),
    ('UC11', 'Quản lý hồ sơ và sổ địa chỉ', 'Thành viên', 1),
    ('UC12', 'Đặt hàng (giao tận nơi hoặc đến lấy)', 'Thành viên', 1),
    ('UC13', 'Áp mã giảm giá', 'Thành viên', 1),
    ('UC14', 'Thanh toán (COD, chuyển khoản VietQR)', 'Thành viên', 1),
    ('UC15', 'Theo dõi đơn hàng, huỷ đơn chưa xác nhận, đặt lại đơn cũ', 'Thành viên', 1),
    ('UC16', 'Đánh giá món đã mua, bình luận tin tức', 'Thành viên', 1),
    ('UC17', 'Xem điểm, hạng thành viên và đổi điểm', 'Thành viên', 1),
    ('UC18', 'Xử lý đơn online (xác nhận, chuẩn bị, giao, hoàn tất, huỷ)', 'Nhân viên', 1),
    ('UC19', 'Xác nhận thanh toán thủ công, hoàn tiền', 'Nhân viên', 1),
    ('UC20', 'Tạo đơn tại quầy, in hoá đơn', 'Nhân viên', 1),
    ('UC21', 'Bật/tắt món hết hàng', 'Nhân viên', 1),
    ('UC22', 'Lập phiếu nhập hàng, phiếu kiểm kho', 'Nhân viên', 1),
    ('UC23', 'Quản lý sản phẩm, danh mục, lựa chọn, combo', 'Chủ cửa hàng', 1),
    ('UC24', 'Cập nhật giá hàng loạt, giá theo kênh bán', 'Chủ cửa hàng', 1),
    ('UC25', 'Quản lý mã giảm giá và chương trình khuyến mãi', 'Chủ cửa hàng', 1),
    ('UC26', 'Quản lý tin tức, banner, pop-up', 'Chủ cửa hàng', 1),
    ('UC27', 'Quản lý khách hàng, điểm, hạng', 'Chủ cửa hàng', 1),
    ('UC28', 'Quản lý nhân viên và phân quyền', 'Chủ cửa hàng', 1),
    ('UC29', 'Quản lý nhà cung cấp, nguyên liệu, tồn kho', 'Chủ cửa hàng', 1),
    ('UC30', 'Nhập tổng kết doanh thu sàn theo ngày và đối soát', 'Chủ cửa hàng', 1),
    ('UC31', 'Cấu hình khu vực giao, phí vận chuyển, kênh bán, giờ mở cửa', 'Chủ cửa hàng', 1),
    ('UC32', 'Xem thống kê doanh thu theo ngày, kênh, sản phẩm', 'Chủ cửa hàng', 1),
    ('UC33', 'Duyệt đánh giá, bình luận, liên hệ; xem nhật ký thao tác', 'Chủ cửa hàng', 1),
    ('UC34', 'Nhập đơn sàn hàng loạt từ file; kết nối tự động với sàn', 'Chủ cửa hàng', 2),
    ('UC35', 'Xếp ca và chấm công', 'Chủ cửa hàng', 2),
]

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
        ('payments', 'Yêu cầu thanh toán trực tuyến của đơn'),
        ('bank_transactions', 'Giao dịch tiền vào do dịch vụ ngân hàng báo về'),
        ('coupons', 'Mã giảm giá'),
        ('coupon_usages', 'Lượt sử dụng mã giảm giá'),
        ('user_coupons', 'Mã giảm giá khách đổi bằng điểm'),
        ('promotions', 'Chương trình khuyến mãi tự áp dụng'),
        ('reviews', 'Đánh giá món của khách đã mua'),
        ('channel_daily_summaries', 'Tổng kết doanh thu từng sàn theo ngày'),
    ],
    'D. Nội dung': [
        ('posts', 'Bài viết tin tức'),
        ('post_comments', 'Bình luận bài viết'),
        ('banners', 'Ảnh trình chiếu và pop-up'),
        ('contacts', 'Liên hệ khách gửi'),
    ],
    'E. Kho – nhập hàng': [
        ('suppliers', 'Nhà cung cấp'),
        ('ingredients', 'Nguyên liệu và tồn kho'),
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
        'password_hash': 'Mật khẩu đã băm; để trống nếu chỉ đăng nhập bằng Google hoặc OTP', 'avatar_url': 'Ảnh đại diện',
        'role': 'Vai trò: khách hàng, nhân viên, chủ cửa hàng', 'status': 'Đang hoạt động hoặc bị khoá',
        'tier_id': 'Hạng thành viên', 'points': 'Số điểm hiện có', 'total_spent': 'Tổng chi tiêu của các đơn đã hoàn tất',
        'email_verified_at': 'Thời điểm xác thực email', 'created_at': 'Thời điểm tạo tài khoản',
    },
    'password_reset_codes': {
        'id': 'Mã bản ghi', 'user_id': 'Người dùng yêu cầu đặt lại mật khẩu', 'code_hash': 'Bản băm HMAC-SHA256 của mã 6 số',
        'attempts': 'Số lần nhập sai', 'expires_at': 'Thời điểm hết hạn', 'used_at': 'Thời điểm đã dùng',
        'created_at': 'Thời điểm tạo',
    },
    'products': {
        'id': 'Mã món', 'category_id': 'Danh mục', 'name': 'Tên món', 'slug': 'Tên không dấu dùng trên địa chỉ trang',
        'description': 'Mô tả', 'price': 'Giá bán trên website (đồng)', 'price_old': 'Giá trước khi giảm',
        'image_url': 'Đường dẫn ảnh', 'image_public_id': 'Mã ảnh trên dịch vụ lưu ảnh', 'is_combo': 'Là combo',
        'status': 'Đang bán, tạm hết hoặc ẩn', 'sold_count': 'Số lượng đã bán', 'rating_avg': 'Điểm đánh giá trung bình',
        'rating_count': 'Số lượt đánh giá', 'created_at': 'Thời điểm tạo',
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
        'points_earned': 'Điểm cộng khi đơn hoàn tất', 'payment_method': 'Phương thức thanh toán',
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
        'id': 'Mã yêu cầu thanh toán', 'order_id': 'Đơn hàng', 'method': 'Cách chuyển khoản',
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
    'promotions': {
        'id': 'Mã bản ghi', 'name': 'Tên chương trình', 'type': 'Giảm theo danh mục, hoặc mua X giảm Y',
        'discount_percent': 'Phần trăm giảm', 'target_category_id': 'Danh mục được giảm',
        'trigger_category_id': 'Danh mục phải mua kèm (chỉ với mua X giảm Y)',
        'daily_start': 'Giờ bắt đầu trong ngày', 'daily_end': 'Giờ kết thúc; nhỏ hơn giờ bắt đầu nghĩa là qua nửa đêm',
        'starts_at': 'Ngày bắt đầu', 'ends_at': 'Ngày kết thúc', 'is_active': 'Đang bật',
    },
}


def scenario(title, code, actor, pre, post, main, alt):
    r.table(f'Kịch bản ca sử dụng {title}', ['Mục', 'Nội dung'], [
        ['Mã ca sử dụng', code],
        ['Tác nhân', actor],
        ['Tiền điều kiện', pre],
        ['Hậu điều kiện', post],
        ['Luồng chính', '\n'.join(f'{i}. {s}' for i, s in enumerate(main, 1))],
        ['Luồng ngoại lệ', '\n'.join(alt)],
    ], widths=[3.5, 12.5])


def chapter2(schema):
    r.h1('CHƯƠNG 2. PHÂN TÍCH VÀ THIẾT KẾ HỆ THỐNG')
    r.p('Nhóm phân tích hệ thống theo phương pháp hướng đối tượng, sử dụng ngôn ngữ mô hình hoá UML: biểu đồ ca sử dụng, '
        'kịch bản ca sử dụng, biểu đồ hoạt động, biểu đồ tuần tự và biểu đồ lớp. Các biểu đồ được viết dưới dạng văn bản '
        f'bằng PlantUML {cite("plantuml")} và lưu cùng mã nguồn (thư mục `docs/diagrams`), nên sửa và vẽ lại được khi hệ thống thay đổi.')

    # ---------------- 2.1
    r.h2('2.1. Xác định tác nhân và ca sử dụng')
    r.h3('2.1.1. Các tác nhân của hệ thống')
    r.table('Các tác nhân của hệ thống', ['Tác nhân', 'Mô tả'], [
        ['Khách vãng lai', 'Người truy cập chưa đăng nhập: xem thực đơn, khuyến mãi, tin tức, cho món vào giỏ, đăng ký'],
        ['Thành viên', 'Khách đã đăng nhập: có mọi quyền của khách vãng lai, đặt hàng, thanh toán, theo dõi đơn, đánh giá, tích điểm'],
        ['Nhân viên', 'Xử lý đơn hàng, bán tại quầy, lập phiếu nhập hàng và kiểm kho'],
        ['Chủ cửa hàng', 'Có mọi quyền của nhân viên; quản lý sản phẩm, khuyến mãi, nội dung, nhân viên, cấu hình và xem thống kê'],
        ['Google', 'Dịch vụ ngoài: xác thực người dùng khi đăng nhập bằng Google'],
        ['Dịch vụ báo giao dịch ngân hàng', 'Dịch vụ ngoài: báo cho hệ thống khi tài khoản cửa hàng nhận được tiền'],
        ['Máy chủ thư', 'Dịch vụ ngoài: gửi mã đặt lại mật khẩu và thư xác nhận đơn hàng'],
    ], widths=[4.5, 11.5])
    r.p('Các sàn ShopeeFood, GrabFood và Xanh SM không phải là tác nhân trực tiếp: do chưa có kết nối giữa hệ thống với '
        'các sàn, người thao tác với hệ thống cho phần việc liên quan đến sàn là chủ cửa hàng.')

    r.h3('2.1.2. Biểu đồ ca sử dụng')
    r.figure(diagram('usecase-tong-quat.png'), 'Biểu đồ ca sử dụng tổng quát', width_cm=14)
    r.table('Danh sách ca sử dụng', ['Mã', 'Ca sử dụng', 'Tác nhân chính', 'Đợt'],
            [[c, n, a, d] for c, n, a, d in USE_CASES], widths=[1.6, 9, 3.6, 1.4])
    r.p('Đợt 1 gồm các ca sử dụng được xây dựng trong thời gian thực hiện đề tài. Đợt 2 là hướng phát triển tiếp theo.')
    r.p('Biểu đồ tổng quát chỉ thể hiện các nhóm chức năng. Ba biểu đồ dưới đây tách theo từng nhóm tác nhân, ghi rõ mã ca '
        'sử dụng và các quan hệ <<include>> (ca sử dụng luôn kéo theo ca kia) và <<extend>> (ca sử dụng mở rộng, chỉ xảy ra '
        'trong một số trường hợp).')
    r.figure(diagram('usecase-khach.png'), 'Biểu đồ ca sử dụng của khách vãng lai và thành viên', width_cm=15.5)
    r.p('Thành viên kế thừa mọi ca sử dụng của khách vãng lai. Ca Đặt hàng luôn bao gồm ca Thanh toán; ca Áp mã giảm giá '
        'là phần mở rộng tuỳ chọn của Đặt hàng. Đăng nhập là điều kiện trước của Đặt hàng (trang thanh toán yêu cầu đăng nhập).')
    r.figure(diagram('usecase-nhan-vien.png'), 'Biểu đồ ca sử dụng của nhân viên', width_cm=14)
    r.p('Nhân viên chỉ được vào các chức năng vận hành hằng ngày: xử lý đơn, xác nhận thanh toán, bán tại quầy, bật/tắt món tạm hết. '
        'Ở trang sản phẩm, nhân viên chỉ xem danh sách và đổi trạng thái "tạm hết", không sửa được giá hay nội dung món.')
    r.figure(diagram('usecase-chu-cua-hang.png'), 'Biểu đồ ca sử dụng của chủ cửa hàng', width_cm=13)

    # ---------------- 2.2
    r.h2('2.2. Kịch bản ca sử dụng')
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
              'ghi đơn, chi tiết đơn (chép tên, lựa chọn, giá), lịch sử trạng thái, tạo yêu cầu chuyển khoản nếu chọn QR, xoá giỏ',
              'Hệ thống chuyển khách tới trang đơn hàng, sau đó mới gửi thư xác nhận'],
             ['1a. Ngoài giờ nhận đơn hoặc chủ tiệm tạm tắt kênh website: hiện thông báo, nút đặt hàng bị khoá',
              '3a. Mã không tồn tại, hết hạn, hết lượt, chưa đủ giá trị tối thiểu (tính trên tiền hàng sau khuyến mãi), '
              'chỉ dành cho đơn đầu tiên, hoặc là mã đổi điểm khách chưa có: báo đúng lý do, không áp mã',
              '5a. Giỏ trống (ví dụ bấm đặt hàng hai lần), có món vừa hết hàng, mã vừa hết lượt hoặc khu vực ngừng giao: '
              'huỷ giao dịch, không ghi gì, báo lỗi để khách sửa',
              '5b. Hai giao dịch tranh chấp khoá: CSDL huỷ một giao dịch, khách được mời bấm đặt hàng lại',
              '6a. Gửi thư lỗi: chỉ ghi nhật ký, đơn vẫn hợp lệ'])
    scenario('Thanh toán chuyển khoản qua mã QR', 'UC14, UC19', 'Thành viên, Nhân viên, Dịch vụ báo giao dịch ngân hàng',
             'Đơn vừa đặt với phương thức chuyển khoản; tiệm đã cấu hình ảnh mã QR hoặc tài khoản nhận',
             'Yêu cầu thanh toán "Đã thanh toán", đơn "Đã xác nhận"; hoặc yêu cầu hết hạn và đơn bị huỷ, lượt mã được trả lại',
             ['Hệ thống tạo yêu cầu thanh toán: số tiền bằng tổng đơn, nội dung chuyển khoản là mã đơn, hạn chờ 15 phút',
              'Trang đơn hàng hiện mã QR, số tiền, nội dung cần ghi và đồng hồ đếm ngược',
              'Khách chuyển tiền rồi bấm "Tôi đã chuyển khoản"; hệ thống ghi thời điểm khách báo, từ đó đơn không còn tự huỷ',
              'Trang quản trị báo có đơn chờ kiểm tra tiền; nhân viên đối chiếu tài khoản và bấm "Xác nhận đã nhận tiền"',
              'Hệ thống khoá đơn và yêu cầu, đánh dấu đã thanh toán, ghi người xác nhận, chuyển đơn sang "Đã xác nhận"',
              'Trang của khách (hỏi trạng thái 3 giây một lần) tự chuyển sang "Đã nhận thanh toán"'],
             ['1a. Mã VietQR sinh theo từng đơn: khi dịch vụ ngân hàng báo tiền vào đủ và đúng nội dung, hệ thống tự xác nhận (bỏ qua bước 3–4)',
              '3a. Quá 15 phút mà khách chưa báo: lần kế tiếp đơn được mở (hoặc khi chạy lệnh dọn đơn), yêu cầu hết hạn, đơn bị huỷ, trả lượt mã',
              '4a. Tiền chưa về hoặc thiếu: nhân viên liên hệ khách, có thể huỷ đơn kèm lý do',
              '5a. Yêu cầu đã được xác nhận hoặc đã hết hạn (hai nhân viên bấm cùng lúc): lần thứ hai bị từ chối, không ghi gì thêm',
              '5b. Tiền về nhưng sai nội dung: giao dịch nằm ở mục "chưa khớp", nhân viên gắn vào đúng đơn'])
    scenario('Xử lý đơn hàng', 'UC18', 'Nhân viên',
             'Nhân viên đã đăng nhập trang quản trị; có đơn ở trạng thái "Chờ xác nhận"',
             'Đơn ở trạng thái "Hoàn tất" (đã thanh toán, đã cộng điểm cho khách) hoặc "Đã huỷ"',
             ['Trang quản trị hỏi máy chủ 20 giây một lần; có đơn mới thì số đơn chờ trên thanh bên tăng và phát tiếng chuông',
              'Nhân viên mở chi tiết đơn: món, lựa chọn, ghi chú, các khoản tiền, thanh toán, lịch sử',
              'Nhân viên xác nhận đơn, in hoá đơn khổ 80 mm, chuyển "Đang chuẩn bị"',
              'Đơn giao tận nơi: giao cho người giao hàng và chuyển "Đang giao"; đơn đến lấy: bỏ qua bước này',
              'Nhân viên chuyển "Hoàn tất"; hệ thống đánh dấu đơn COD đã thu tiền, cộng số lượng đã bán, cộng chi tiêu và điểm, xét nâng hạng'],
             ['3a. Đơn chuyển khoản chưa nhận tiền: không chuyển tiếp được, phải xác nhận thanh toán trước',
              '3b. Bước chuyển không hợp lệ (ví dụ từ "Chờ xác nhận" sang "Hoàn tất"): từ chối',
              'Ở bất kỳ bước nào trước "Hoàn tất": nhân viên huỷ đơn kèm lý do; hệ thống trả lượt dùng mã và vô hiệu yêu cầu chuyển khoản còn chờ; '
              'đơn đã thanh toán thì sau khi hoàn tiền ngoài hệ thống, nhân viên ghi nhận "Đã hoàn tiền"'])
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
    r.todo('kịch bản các ca sử dụng của các mô-đun đang hoàn thiện: đánh giá món, đổi điểm, sổ địa chỉ, nhập hàng – kiểm kho, '
           'tin tức – liên hệ – chatbot')

    # ---------------- 2.3 – 2.5
    r.h2('2.3. Biểu đồ hoạt động')
    r.p('Mỗi biểu đồ hoạt động chia thành các làn theo người hoặc bộ phận thực hiện, thể hiện thứ tự các bước và các điểm rẽ nhánh '
        'của một quy trình nghiệp vụ.')
    r.figure(diagram('hoatdong-quen-mat-khau.png'), 'Biểu đồ hoạt động: đặt lại mật khẩu bằng mã gửi qua email', width_cm=12)
    r.p('Quy trình đặt hàng trực tuyến: phần ghi CSDL nằm trọn trong một giao dịch, nên lỗi ở bất kỳ bước nào cũng không để lại '
        'đơn dở dang hay lượt dùng mã bị trừ oan.')
    r.figure(diagram('hoatdong-dat-hang.png'), 'Biểu đồ hoạt động: đặt hàng trực tuyến', width_cm=12.5)
    r.p('Quy trình thanh toán chuyển khoản bằng ảnh mã QR của tiệm có ba bên tham gia. Vì ảnh mã QR tĩnh không chứa số tiền và '
        'ví điện tử không báo giao dịch cho hệ thống, bước xác nhận tiền về do nhân viên làm.')
    r.figure(diagram('hoatdong-thanh-toan-qr.png'), 'Biểu đồ hoạt động: thanh toán chuyển khoản qua mã QR', width_cm=13.5)
    r.figure(diagram('hoatdong-xu-ly-don.png'), 'Biểu đồ hoạt động: nhân viên xử lý đơn hàng', width_cm=14)
    r.p('Các sàn không cung cấp giao diện lập trình cho cửa hàng nhỏ, nên doanh thu sàn được đưa vào hệ thống bằng tổng kết '
        'cuối ngày do chủ cửa hàng nhập:')
    r.figure(diagram('hoatdong-tong-ket-san.png'), 'Biểu đồ hoạt động: nhập tổng kết doanh thu sàn theo ngày', width_cm=13.5)
    r.todo('biểu đồ hoạt động nhập hàng và kiểm kho (mô-đun đang hoàn thiện)')

    r.h2('2.4. Biểu đồ tuần tự')
    r.p('Biểu đồ tuần tự thể hiện các đối tượng trong mã nguồn (Controller, Service, Repository) trao đổi thông điệp theo thời '
        'gian khi thực hiện một ca sử dụng. Tên lớp và tên phương thức trên biểu đồ trùng với mã nguồn.')
    r.figure(diagram('tuantu-dang-nhap-google.png'), 'Biểu đồ tuần tự: đăng nhập bằng Google')
    r.p('Khi đặt hàng, CheckoutService gọi lại PricingService bên trong giao dịch thay vì dùng con số đã hiện ở trang thanh toán. '
        'Lượt dùng mã được giữ bằng một câu UPDATE có điều kiện "còn lượt" trước khi ghi đơn (bước 13). Khi kiểm thử hai '
        'khách cùng tranh lượt cuối của một mã, cách làm ban đầu (ghi đơn trước rồi mới giữ lượt) khiến InnoDB phát hiện '
        'khoá chết (deadlock) và huỷ một giao dịch; đổi thứ tự như hiện tại thì giao dịch thứ hai chỉ chờ rồi nhận kết quả '
        f'"hết lượt" {cite("mariadb")}.')
    r.figure(diagram('tuantu-dat-hang.png'), 'Biểu đồ tuần tự: đặt hàng')
    r.p('Xác nhận thanh toán dùng cơ chế hỏi định kỳ (polling) thay cho kết nối thời gian thực, phù hợp với hosting PHP '
        'thông thường: trang của khách hỏi trạng thái 3 giây một lần, trang quản trị hỏi số đơn chờ 20 giây một lần.')
    r.figure(diagram('tuantu-xac-nhan-thanh-toan.png'), 'Biểu đồ tuần tự: khách báo đã chuyển khoản và nhân viên xác nhận')
    r.p('Với mã VietQR sinh theo đơn, dịch vụ SePay gọi webhook của hệ thống mỗi khi tài khoản nhận tiền '
        f'{cite("sepay")}. Webhook không có mã CSRF nên được xác thực bằng khoá API riêng; mọi trường hợp không chắc chắn đều '
        'để nhân viên xử lý chứ không tự đánh dấu đã trả.')
    r.figure(diagram('tuantu-webhook-vietqr.png'), 'Biểu đồ tuần tự: xử lý webhook báo giao dịch ngân hàng', width_cm=14)

    r.h2('2.5. Biểu đồ lớp')
    r.p('Biểu đồ lớp được chia làm ba hình cho dễ đọc. Hai hình đầu là các lớp thực thể (Model), mỗi lớp tương ứng một bảng '
        'trong CSDL; lớp thuộc hình khác chỉ ghi tên để thể hiện liên kết. Hình thứ ba là tầng nghiệp vụ (Service) và các đối '
        'tượng giá trị chúng trao đổi.')
    r.figure(diagram('lop-thuc-the-ban-hang.png'), 'Biểu đồ lớp thực thể: đơn hàng, thanh toán, kênh bán', width_cm=14.5)
    r.figure(diagram('lop-thuc-the-san-pham.png'), 'Biểu đồ lớp thực thể: người dùng, sản phẩm, khuyến mãi', width_cm=12.5)
    r.figure(diagram('lop-dich-vu.png'), 'Biểu đồ lớp tầng nghiệp vụ', width_cm=13)
    r.table('Trách nhiệm của các lớp nghiệp vụ chính', ['Lớp', 'Trách nhiệm'], [
        ['CheckoutService', 'Dựng trang thanh toán, áp mã cho bản xem trước, tạo đơn trong một giao dịch, gửi thư xác nhận'],
        ['PricingService', 'Tính mọi khoản tiền của một giỏ: khuyến mãi tự động, chiết khấu hạng, mã giảm giá, phí giao; trả về PriceBreakdown'],
        ['CartService', 'Giỏ hàng trong phiên hoặc CSDL; kiểm tra lựa chọn; tính giá từng dòng (CartLine) từ CSDL'],
        ['OrderService', 'Vòng đời đơn: chuyển trạng thái và các việc kéo theo, khách huỷ, đặt lại, tạo đơn tại quầy, huỷ đơn quá hạn thanh toán'],
        ['PaymentService', 'Yêu cầu chuyển khoản, khách báo đã chuyển, nhân viên xác nhận, ghi nhận giao dịch ngân hàng, gắn giao dịch chưa khớp, hoàn tiền'],
        ['VietQrService', 'Sinh chuỗi mã VietQR theo chuẩn EMVCo kèm mã kiểm tra CRC16'],
        ['BankWebhookProvider, SepayWebhook', 'Giao diện chung cho dịch vụ báo giao dịch; SepayWebhook xác thực khoá API và đọc dữ liệu của SePay'],
        ['AdminPosService', 'Bán tại quầy và ghi đơn sàn: giá theo kênh, phí sàn'],
    ], widths=[4.6, 11.4], font_size=11)
    r.p('Mọi lớp Service nhận Repository qua hàm khởi tạo (có giá trị mặc định), nên khi kiểm thử có thể thay bằng đối tượng giả. '
        'AdminSummaryService và AdminStatsService (tổng kết sàn, thống kê) chỉ đọc ghi qua Repository của mình nên không vẽ trên hình.')

    # ---------------- 2.6
    r.h2('2.6. Thiết kế giao diện')
    r.h3('2.6.1. Các nhóm giao diện')
    r.table('Các nhóm giao diện', ['Nhóm giao diện', 'Người dùng', 'Đặc điểm'], [
        ['Giao diện cửa hàng', 'Khách vãng lai, thành viên', 'Kế thừa giao diện đã thiết kế ở học phần Thiết kế Web: màu cam chủ đạo, '
         'hiển thị tốt trên điện thoại; có header, footer, chatbot dùng chung'],
        ['Giao diện tài khoản', 'Khách vãng lai, thành viên', 'Trang riêng không có header để tập trung vào thao tác đăng nhập, đăng ký'],
        ['Giao diện quản trị', 'Nhân viên, chủ cửa hàng', 'Bố cục thanh bên trái và vùng nội dung; ưu tiên bảng dữ liệu và thao tác nhanh'],
    ], widths=[3.8, 4, 8.2])
    r.h3('2.6.2. Bản đồ giao diện')
    r.p('Địa chỉ các trang được đặt bằng tiếng Việt không dấu, có nghĩa, thay cho kiểu đường dẫn theo tên file của bản tĩnh cũ '
        '(ví dụ `/page/category/detail/detail.htm?id=1` trở thành `/san-pham/mi-cay-hai-san`).')
    r.table('Bản đồ giao diện và địa chỉ trang', ['Nhóm', 'Trang', 'Địa chỉ'], [
        ['Cửa hàng', 'Trang chủ', '/'],
        ['Cửa hàng', 'Giới thiệu, liên hệ, chính sách', '/gioi-thieu, /lien-he, /chinh-sach/{ten}'],
        ['Cửa hàng', 'Danh sách sản phẩm, theo danh mục', '/san-pham, /san-pham/danh-muc/{danh-muc}'],
        ['Cửa hàng', 'Chi tiết sản phẩm', '/san-pham/{ten-mon}'],
        ['Cửa hàng', 'Khuyến mãi, tin tức, chi tiết tin', '/khuyen-mai, /tin-tuc, /tin-tuc/{ten-bai}'],
        ['Mua hàng', 'Giỏ hàng, thanh toán, trang chờ thanh toán', '/gio-hang, /thanh-toan, /don-hang/{ma-don}'],
        ['Tài khoản', 'Đăng nhập, đăng ký', '/dang-nhap, /dang-ky'],
        ['Tài khoản', 'Đăng nhập bằng mã email', '/dang-nhap/otp, /dang-nhap/otp/xac-nhan'],
        ['Tài khoản', 'Quên và đặt lại mật khẩu', '/quen-mat-khau, /dat-lai-mat-khau/{ma}'],
        ['Tài khoản', 'Hồ sơ, đơn hàng của tôi', '/tai-khoan, /tai-khoan/don-hang'],
        ['Quản trị', 'Bảng điều khiển và các trang quản lý', '/admin, /admin/{chuc-nang}'],
    ], widths=[2.6, 6.4, 7])

    # ---------------- 2.7
    r.h2('2.7. Thiết kế cơ sở dữ liệu')
    r.h3('2.7.1. Mô hình dữ liệu logic')
    total = sum(len(v) for v in TABLE_PURPOSE.values())
    r.p(f'CSDL gồm {len(schema)} bảng, chia thành sáu nhóm theo nghiệp vụ. Một số quyết định thiết kế chính:')
    r.bullets([
        '**Một bảng đơn hàng cho mọi kênh bán.** Bảng `orders` có cột kênh bán, mã đơn trên sàn và phí sàn, nên đơn website, '
        'đơn tại quầy và đơn sàn được thống kê chung.',
        '**Chi tiết đơn lưu tên và giá tại thời điểm mua.** Khi sản phẩm đổi tên, đổi giá, các đơn cũ không bị thay đổi.',
        '**Giỏ hàng không lưu giá.** Bảng `cart_items` chỉ lưu món, lựa chọn và số lượng; giá luôn được tính lại từ bảng sản phẩm.',
        '**Combo dùng lại cấu trúc lựa chọn.** Một combo là một sản phẩm có các nhóm lựa chọn với số chọn tối thiểu và tối đa.',
        '**Mỗi giao dịch ngân hàng chỉ được ghi một lần.** Bảng `bank_transactions` có khoá duy nhất theo nhà cung cấp và mã giao dịch.',
        '**Điểm thành viên có sổ điểm.** Mỗi lần cộng, trừ điểm là một dòng trong `point_transactions`; cột điểm ở bảng người dùng là số dư.',
        '**Tiền tệ lưu bằng số nguyên** (đồng), tránh sai số của số thực.',
    ])
    rows = []
    for group, tables in TABLE_PURPOSE.items():
        for name, purpose in tables:
            rows.append([group, name, purpose])
    assert total == len(schema), f'TABLE_PURPOSE có {total} bảng, CSDL có {len(schema)} bảng'
    r.table('Danh sách các bảng của cơ sở dữ liệu', ['Nhóm', 'Tên bảng', 'Mục đích'], rows, widths=[3.6, 4.6, 7.8], font_size=11)
    r.p('Sơ đồ quan hệ được vẽ theo ký pháp "chân chim": một vạch là "đúng một", vòng tròn là "có thể không có", chân chim là '
        '"nhiều". Dấu * trước tên cột là cột bắt buộc (NOT NULL). Sơ đồ được sinh tự động từ cấu trúc CSDL thật (tệp '
        '`docs/report/gen_erd.py`) và chia theo nhóm nghiệp vụ; bảng thuộc nhóm khác được tô xám và chỉ ghi khoá chính. Các khoá '
        'ngoại ghi người thao tác (`orders.staff_id`, `payments.confirmed_by`, `order_status_history.changed_by`, '
        '`channel_daily_summaries.created_by`, cùng trỏ tới `users`) không vẽ đường nối cho đỡ rối. Danh mục có danh mục cha '
        '(`categories.parent_id` trỏ về chính bảng `categories`).')
    r.figure(diagram('erd-tai-khoan.png'), 'Sơ đồ quan hệ nhóm bảng tài khoản – thành viên', width_cm=11)
    r.figure(diagram('erd-san-pham.png'), 'Sơ đồ quan hệ nhóm bảng sản phẩm – khuyến mãi – giỏ hàng', width_cm=12.5)
    r.figure(diagram('erd-ban-hang.png'), 'Sơ đồ quan hệ nhóm bảng đơn hàng – thanh toán – kênh bán', width_cm=12.2)
    r.todo('sơ đồ quan hệ nhóm bảng nội dung (tin tức, liên hệ, banner) và kho – nhập hàng, khi các mô-đun này hoàn thiện')

    r.h3('2.7.2. Mô hình dữ liệu vật lý')
    r.p('CSDL được cài đặt trên MariaDB với bộ máy lưu trữ InnoDB (hỗ trợ giao dịch và khoá ngoại), bảng mã utf8mb4. '
        'Dưới đây là cấu trúc các bảng chính; toàn bộ lệnh tạo bảng nằm trong file `database/schema.sql`.')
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
    r.p('Ngoài khoá chính và khoá ngoại, một số ràng buộc duy nhất nhiều cột giữ đúng nghiệp vụ ngay ở tầng CSDL: '
        '`bank_transactions (provider, provider_txn_id)` để mỗi giao dịch ngân hàng chỉ ghi một lần; '
        '`orders (channel_id, external_code)` để một mã đơn sàn không bị ghi hai lần; '
        '`channel_daily_summaries (channel_id, summary_date)` để mỗi sàn mỗi ngày chỉ có một dòng tổng kết; '
        '`cart_items (user_id, product_id, choice_ids)` để cùng món cùng lựa chọn chỉ có một dòng giỏ.')

    # ---------------- 2.8
    r.h2('2.8. Thiết kế giả mã')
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
    r.p('Trang thanh toán (bản xem trước) và bước ghi đơn gọi cùng một hàm, nên con số khách thấy và con số lưu vào đơn luôn '
        'theo một cách tính. Mỗi khoản giảm không làm tiền âm; tiền lẻ khi tính phần trăm được làm tròn xuống đến đồng.')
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
    // b) Ưu đãi hạng thành viên, có mức trần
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
        NẾU chọn chuyển khoản:
            tạo yêu cầu thanh toán (nội dung = mã đơn, hạn 15 phút)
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
        yêu_cầu ← yêu cầu có nội dung chuyển khoản nằm trong nội_dung_gọn
        NẾU không có yêu_cầu: để chưa khớp
        khoá đơn; khoá yêu_cầu
        NẾU yêu_cầu không còn chờ HOẶC đơn đã huỷ: để chưa khớp
        NẾU quá hạn lúc ngân hàng ghi nhận: cho hết hạn, huỷ đơn; để chưa khớp
        NẾU số_tiền < yêu_cầu.số_tiền: để chưa khớp   // nhân viên xử lý
        yêu_cầu ← đã thanh toán; gắn giao dịch với yêu_cầu
        đơn.thanh_toán ← đã thanh toán; ghi lịch sử
    KẾT THÚC GIAO DỊCH
    TRẢ VỀ 200 {"success": true}    // luôn báo đã nhận để dịch vụ không gửi lại''')


# =====================================================================================
# CHƯƠNG 3
# =====================================================================================
def chapter3(schema):
    r.h1('CHƯƠNG 3. XÂY DỰNG VÀ TRIỂN KHAI HỆ THỐNG')
    r.h2('3.1. Xây dựng giao diện và cơ sở dữ liệu')
    r.p('Giao diện cửa hàng được chuyển từ bản tĩnh sang các tệp giao diện PHP. Phần đầu trang, chân trang và chatbot được '
        'tách thành các thành phần dùng chung và ghép ở máy chủ, thay cho cách tải bằng JavaScript của bản cũ. Trạng thái '
        'đăng nhập trên đầu trang do máy chủ quyết định.')
    r.figure(img('trang-chu.png'), 'Trang chủ, mục "Sản phẩm bán chạy" lấy từ cơ sở dữ liệu', width_cm=11)
    r.p(f'CSDL được tạo từ file `database/schema.sql` gồm {len(schema)} bảng và '
        f'{sum(1 for t in schema.values() for c in t if c["fk"])} khoá ngoại. Dữ liệu sản phẩm của bản tĩnh cũ (5 danh mục, '
        '99 món cùng các lựa chọn như độ cay) được chuyển vào CSDL bằng tệp lệnh `database/seed.php`.')

    r.h2('3.2. Xây dựng các mô-đun của hệ thống')
    r.h3('3.2.1. Kiến trúc tổng thể')
    r.p(f'Hệ thống theo mô hình MVC và bổ sung hai lớp Service và Repository {cite("fowler")}, cùng lớp Middleware chạy trước Controller. '
        'Mỗi lớp chỉ làm một việc, nhờ đó mã nguồn dễ đọc, dễ kiểm thử và nhiều người cùng làm ít bị chồng chéo.')
    r.table('Các lớp trong kiến trúc của hệ thống', ['Lớp', 'Thư mục', 'Nhiệm vụ'], [
        ['Cổng vào', 'public/index.php', 'Điểm vào duy nhất của mọi yêu cầu; chỉ thư mục public được lộ ra web'],
        ['Router', 'app/Core, config/routes.php', 'Ánh xạ địa chỉ trang tới Controller; kiểm tra mã CSRF với mọi yêu cầu POST'],
        ['Middleware', 'app/Middleware', 'Kiểm tra đăng nhập và vai trò trước khi vào Controller'],
        ['Controller', 'app/Controllers', 'Nhận dữ liệu từ yêu cầu, gọi Service, chọn giao diện trả về; không chứa câu lệnh SQL'],
        ['Service', 'app/Services', 'Luật nghiệp vụ: đăng nhập, tính giá, khuyến mãi, đặt hàng'],
        ['Repository', 'app/Repositories', 'Toàn bộ câu lệnh SQL, dùng PDO với câu lệnh chuẩn bị sẵn'],
        ['Model', 'app/Models', 'Đối tượng dữ liệu (người dùng, sản phẩm, đơn hàng)'],
        ['View', 'app/Views', 'Giao diện; mọi dữ liệu in ra đều được mã hoá ký tự đặc biệt'],
    ], widths=[2.6, 4.6, 8.8])
    r.p('Luồng xử lý một yêu cầu: trình duyệt gửi yêu cầu → `public/index.php` → Router tìm tuyến phù hợp → kiểm tra CSRF '
        '(nếu là POST) → Middleware → Controller → Service → Repository → CSDL; kết quả đi ngược lại và được View dựng thành trang HTML.')
    r.code(snippet('app/Core/Router.php', 'dispatch'), 'Mã nguồn bộ định tuyến: kiểm tra CSRF và chạy middleware trước controller')

    r.h3('3.2.2. Các mô-đun chính và cách tương tác')
    r.table('Các mô-đun chính của hệ thống', ['Mô-đun', 'Chức năng', 'Tương tác với', 'Trạng thái'], [
        ['Tài khoản', 'Đăng ký, đăng nhập (mật khẩu, Google), quên mật khẩu bằng mã 6 số qua email, hồ sơ, đổi mật khẩu',
         'Mọi mô-đun cần biết người dùng; Máy chủ thư; Google', 'Đã xong'],
        ['Sản phẩm', 'Danh mục, danh sách, tìm kiếm, sắp xếp, phân trang, chi tiết với nhóm lựa chọn', 'Giỏ hàng, Khuyến mãi, Quản trị', 'Đã xong'],
        ['Đánh giá món', 'Khách đã mua đánh giá món; chủ tiệm duyệt', 'Sản phẩm, Đặt hàng', 'Đang hoàn thiện'],
        ['Giỏ hàng', 'Thêm, sửa, xoá món; giỏ trong phiên hoặc CSDL; gộp giỏ khi đăng nhập', 'Sản phẩm, Đặt hàng', 'Đã xong'],
        ['Đặt hàng', 'Tạo đơn trong một giao dịch, thư xác nhận, theo dõi, khách huỷ khi chưa xác nhận, đặt lại đơn cũ',
         'Giỏ hàng, Khuyến mãi, Thanh toán, Máy chủ thư', 'Đã xong'],
        ['Khuyến mãi', 'Chương trình tự động theo danh mục, khung giờ, mua kèm; mã giảm giá ba loại; chiết khấu hạng', 'Đặt hàng, Quản trị', 'Đã xong'],
        ['Thanh toán', 'COD; chuyển khoản bằng ảnh mã QR của tiệm (nhân viên xác nhận); VietQR theo đơn tự xác nhận qua SePay; '
         'hết hạn, hoàn tiền', 'Đặt hàng, Quản trị, dịch vụ ngân hàng', 'Đã xong'],
        ['Thành viên', 'Tích điểm và nâng hạng khi đơn hoàn tất', 'Đặt hàng', 'Đã xong'],
        ['Thành viên (mở rộng)', 'Đổi điểm lấy mã, ví mã, sổ địa chỉ', 'Khuyến mãi, Đặt hàng', 'Đang hoàn thiện'],
        ['Quản trị', 'Sản phẩm, danh mục, giá theo kênh, giá hàng loạt, mã, khuyến mãi, khách hàng, hạng, nhân viên, cấu hình, '
         'nhật ký, đơn hàng', 'Mọi mô-đun', 'Đã xong'],
        ['Vận hành cửa hàng', 'Bán tại quầy, ghi đơn sàn, in hoá đơn, tổng kết sàn theo ngày, thống kê', 'Đặt hàng, Sản phẩm', 'Đã xong'],
        ['Kho – nhập hàng', 'Nhà cung cấp, nguyên liệu, phiếu nhập, kiểm kho', 'Sản phẩm', 'Đang hoàn thiện'],
        ['Nội dung', 'Tin tức, bình luận, liên hệ, banner, pop-up, chatbot', 'Quản trị', 'Đang hoàn thiện'],
    ], widths=[3, 5.8, 4.8, 2.4], font_size=11)
    r.todo('cập nhật cột Trạng thái khi các mô-đun đang hoàn thiện được bàn giao')

    r.h3('3.2.3. Công nghệ sử dụng')
    r.table('Công nghệ sử dụng và lý do lựa chọn', ['Thành phần', 'Công nghệ', 'Lý do chọn', 'Phương án đã cân nhắc'], [
        ['Ngôn ngữ máy chủ', 'PHP 8 thuần', 'Đúng nội dung học phần; hiểu rõ từng lớp xử lý; chạy trên mọi hosting giá rẻ',
         'Laravel: nhiều tính năng sẵn có nhưng che mất cơ chế bên dưới, khó giải thích khi bảo vệ'],
        ['CSDL', 'MySQL/MariaDB, InnoDB', 'Có giao dịch và khoá ngoại; có sẵn trong XAMPP và hosting', 'SQLite: không phù hợp nhiều người ghi đồng thời'],
        ['Truy cập CSDL', 'PDO, câu lệnh chuẩn bị sẵn', 'Chống chèn mã SQL; tắt chế độ giả lập để tham số được gửi tách khỏi câu lệnh', 'mysqli'],
        ['Giao diện', 'HTML, CSS, JavaScript, Swiper, Font Awesome', 'Kế thừa giao diện đã có', 'Bootstrap'],
        ['Đăng nhập ngoài', f'Google OAuth 2.0 / OpenID Connect {cite("rfc6749", "google")}', 'Khách không phải tạo mật khẩu mới', 'Facebook: phải xét duyệt ứng dụng'],
        ['Gửi thư', 'SMTP của Gmail qua kết nối mã hoá', 'Miễn phí, đủ cho quy mô cửa hàng; nhóm tự viết lớp gửi thư', 'Dịch vụ gửi thư trả phí'],
        ['Thanh toán', f'VietQR theo chuẩn EMVCo {cite("napas", "emvco")}; webhook SePay {cite("sepay")}',
         'Mã QR do hệ thống tự sinh, không cần cổng thanh toán; SePay báo tiền vào qua webhook, phí thấp', 'VNPAY: phải đăng ký doanh nghiệp, phí theo giao dịch'],
        ['Lưu ảnh', f'Thư mục `public/uploads` hoặc Cloudinary {cite("cloudinary")}', 'Chọn bằng cấu hình; Cloudinary tự nén ảnh và phân phối qua CDN',
         'Lưu ảnh trong kho mã nguồn (cách cũ)'],
        ['Quản lý mã nguồn', 'Git, GitHub', 'Làm việc nhóm, theo dõi lịch sử thay đổi', ''],
    ], widths=[2.8, 3.6, 5.6, 4], font_size=11)

    r.h3('3.2.4. Quy trình phát triển')
    r.p('Nhóm làm việc theo hướng lặp, chia thành các vòng một tuần theo tinh thần Scrum: đầu tuần chọn chức năng, cuối tuần '
        'chạy thử và rà soát. Mã nguồn quản lý bằng Git; mỗi mô-đun hoàn thành là một lần ghi nhận (commit) có mô tả.')
    r.p('Thực tế, phần lõi của hệ thống được làm nhanh hơn kế hoạch ở mục 1.1.4: ngay Sprint 1 nhóm đã hoàn thành khung MVC, '
        'CSDL, các mô-đun bán hàng và phần lớn phân hệ quản trị. Các Sprint sau được dùng cho mô-đun mở rộng, kiểm thử và triển khai.')
    r.table('Các vòng phát triển (Sprint) và kết quả', ['Sprint', 'Thời gian', 'Mục tiêu', 'Kết quả'], [
        ['1', '19/11 – 22/11', 'Khảo sát; CSDL 41 bảng; khung MVC; tài khoản; sản phẩm; giỏ hàng; đặt hàng, khuyến mãi, thanh toán QR; '
         'quản trị (đơn hàng, sản phẩm, mã, khuyến mãi, khách hàng, nhân viên, cấu hình), bán tại quầy, tổng kết sàn, thống kê',
         'Hoàn thành'],
        ['2', '23/11 – 29/11', 'Đánh giá món, đổi điểm và ví mã, sổ địa chỉ; tách hai phương thức chuyển khoản; giao diện cuối cùng',
         'Đang thực hiện'],
        ['3', '30/11 – 06/12', 'Kho – nhập hàng (nhà cung cấp, nguyên liệu, phiếu nhập, kiểm kho); tin tức, liên hệ, banner, chatbot', 'Kế hoạch'],
        ['4', '07/12 – 13/12', 'Kiểm thử toàn hệ thống, rà soát bảo mật, kiểm thử trên nhiều trình duyệt và thiết bị', 'Kế hoạch'],
        ['5', '14/12 – 20/12', 'Triển khai lên hosting, hướng dẫn chủ cửa hàng sử dụng, hoàn thiện báo cáo', 'Kế hoạch'],
    ], widths=[1.6, 3, 8.8, 2.6], font_size=11)
    r.todo('cập nhật cột Kết quả khi kết thúc mỗi Sprint')
    r.todo('ảnh chụp bảng công việc (GitHub Projects hoặc Trello) và lịch sử commit')

    # ---------------- mô-đun tài khoản
    r.h3('3.2.5. Mô-đun tài khoản')
    r.p('Mô-đun cung cấp hai cách đăng nhập: email và mật khẩu, hoặc tài khoản Google. Trang đăng nhập và đăng ký dùng chung một '
        'giao diện hai bảng trượt. Đăng ký xong khách được đăng nhập ngay. Khi quên mật khẩu, khách nhận mã 6 số qua email rồi '
        'nhập mã cùng mật khẩu mới trên một trang.')
    r.figure(img('dang-nhap.png'), 'Trang đăng nhập', width_cm=13)
    r.figure(img('dang-ky.png'), 'Trang đăng ký', width_cm=13)
    r.figure(img('quen-mat-khau.png'), 'Trang quên mật khẩu: nhập email để nhận mã', width_cm=13)
    r.figure(img('dat-lai-mat-khau.png'), 'Trang nhập mã xác nhận và mật khẩu mới', width_cm=13)
    r.p('Thư chứa mã được gửi sau khi trang đã trả về cho trình duyệt: phiên làm việc được đóng, phản hồi được đẩy đi, rồi máy chủ '
        'mới kết nối tới máy chủ thư. Nhờ vậy khách không phải chờ vài giây gửi thư, và yêu cầu kế tiếp của khách không bị khoá phiên chặn lại.')
    r.code(snippet('app/helpers.php', 'defer'), 'Mã nguồn hàm chạy việc chậm sau khi đã trả phản hồi')
    r.p(f'Các biện pháp bảo mật được áp dụng trong mô-đun, đối chiếu theo các nhóm rủi ro của OWASP {cite("owasp")}:')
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
    r.h3('3.2.6. Mô-đun sản phẩm')
    r.p('Danh sách và chi tiết sản phẩm được dựng hoàn toàn ở máy chủ từ CSDL, thay cho cách tải file dữ liệu rồi dựng bằng '
        'JavaScript của bản cũ. Nhờ đó nội dung hiển thị ngay khi tải trang và công cụ tìm kiếm đọc được.')
    r.bullets([
        '**Danh sách** (`/san-pham`, `/san-pham/danh-muc/{danh-muc}`): thanh danh mục kèm số món, sắp xếp (bán chạy, mới nhất, '
        'giá tăng, giá giảm, tên), hai kiểu xem lưới và danh sách, phân trang 12 món mỗi trang.',
        '**Tìm kiếm** (`/san-pham?q=...`): món phải chứa đủ các từ khoá trong tên hoặc mô tả; món có tên chứa nguyên cụm từ được '
        'xếp trước. Ký tự đại diện do người dùng nhập được vô hiệu hoá.',
        '**Chi tiết** (`/san-pham/{ten-mon}`): đường dẫn, ảnh, giá, mô tả, các nhóm lựa chọn đọc từ CSDL (chọn một hoặc chọn nhiều '
        'theo số chọn tối thiểu và tối đa của nhóm), số lượng, món cùng danh mục, đánh giá của khách đã mua.',
        '**Món tạm hết** vẫn hiển thị nhưng không có nút thêm vào giỏ; món đã ẩn hoặc thuộc danh mục đã tắt trả về trang 404.',
    ])
    r.figure(img('san-pham.png'), 'Trang danh sách sản phẩm', width_cm=12)
    r.figure(img('chi-tiet-san-pham.png'), 'Trang chi tiết sản phẩm với nhóm lựa chọn "Độ cay"', width_cm=12)
    r.p('Mệnh đề sắp xếp không truyền được bằng tham số của câu lệnh chuẩn bị sẵn, nên giá trị sắp xếp trên địa chỉ trang chỉ '
        'được dùng để tra trong một bảng cố định; mọi giá trị lạ đều quay về mặc định.')
    r.code(snippet('app/Repositories/ProductRepository.php', 'search'), 'Mã nguồn truy vấn danh sách sản phẩm có lọc, tìm kiếm, sắp xếp và phân trang')

    # ---------------- mô-đun giỏ hàng
    r.h3('3.2.7. Mô-đun giỏ hàng')
    r.p('Nhóm cân nhắc bốn cách lưu giỏ hàng trước khi thiết kế:')
    r.table('So sánh các cách lưu giỏ hàng', ['Cách lưu', 'Ưu điểm', 'Nhược điểm'], [
        ['localStorage của trình duyệt (bản cũ)', 'Dễ làm', 'Máy chủ không biết giỏ; giá sửa được ở trình duyệt; đổi thiết bị là mất'],
        ['Cookie', 'Máy chủ không phải lưu', 'Giới hạn khoảng 4 KB; người dùng sửa được; gửi kèm mọi yêu cầu'],
        ['Phiên làm việc (session)', 'Dữ liệu ở máy chủ, không ghi CSDL', 'Mất khi hết phiên; không theo khách sang thiết bị khác'],
        ['Bảng trong CSDL', 'Bền, đồng bộ nhiều thiết bị, thống kê được', 'Tốn truy vấn; lưu cả giỏ của khách chỉ ghé qua thì sinh dữ liệu rác'],
    ], widths=[4.2, 4.6, 7.2])
    r.p('Hệ thống dùng mô hình kết hợp, tương tự cách các sàn thương mại điện tử gắn giỏ hàng với tài khoản:')
    r.bullets([
        '**Khách chưa đăng nhập:** giỏ nằm trong phiên làm việc ở máy chủ, không ghi CSDL cho người chỉ ghé xem.',
        '**Thành viên:** giỏ nằm trong bảng `cart_items`, mở thiết bị nào cũng thấy.',
        '**Khi đăng nhập:** giỏ trong phiên được gộp vào giỏ của tài khoản trong một giao dịch.',
        '**Cookie** chỉ giữ mã phiên, không chứa dữ liệu giỏ hàng.',
        '**Giỏ hàng không lưu giá:** mỗi lần hiển thị, giá từng dòng được tính lại từ CSDL (giá món cộng phụ thu của các lựa chọn). '
        'Không có trường nào trong yêu cầu gửi lên mang giá, nên khách không thể sửa giá.',
        '**Số món trên biểu tượng giỏ hàng** được nhớ trong phiên, các trang thông thường không phải truy vấn giỏ.',
    ])
    r.figure(img('gio-hang.png'), 'Trang giỏ hàng', width_cm=12)
    r.code(snippet('app/Services/CartService.php', 'mergeGuestCartIntoUser'), 'Mã nguồn gộp giỏ hàng của khách vào tài khoản khi đăng nhập')

    # ---------------- đặt hàng – thanh toán
    r.h3('3.2.8. Mô-đun đặt hàng, khuyến mãi và thanh toán')
    r.p('Mọi con số của đơn hàng được tính ở máy chủ từ CSDL tại thời điểm đặt; không trường nào của yêu cầu gửi lên mang giá, '
        'giảm giá hay tổng tiền. Thứ tự tính: chương trình khuyến mãi tự động (mỗi dòng chỉ nhận mức tốt nhất), chiết khấu hạng '
        'thành viên (có mức trần), một mã giảm giá, rồi phí giao hàng theo khu vực (giả mã ở mục 2.8.4). Việc đặt hàng chạy trong một '
        'giao dịch: khoá dòng người dùng, đọc lại giỏ, tính lại giá, giữ lượt dùng mã, ghi đơn và chi tiết đơn, xoá giỏ (mục 2.8.5).')
    r.table('Các chương trình ưu đãi thật của cửa hàng được cấu hình trong hệ thống', ['Loại', 'Tên / mã', 'Nội dung'], [
        ['Tự động, theo khung giờ', 'Xế chiều nạp mood', 'Giảm 8% nhóm Đồ uống từ 13:30 đến 17:30'],
        ['Tự động, qua nửa đêm', 'Cú đêm diệt mồi', 'Giảm 15% nhóm Ăn vặt từ 22:30 đến 02:30 hôm sau'],
        ['Tự động, mua X giảm Y', 'Mỳ trộn không khô, mỳ cay không cay', 'Mua mì cay hoặc mì trộn được giảm 50% đồ uống'],
        ['Mã giảm số tiền', 'MUC10, MUC20, MUC30', 'Giảm 10.000 / 20.000 / 30.000 đ cho tiền hàng từ 99.000 / 169.000 / 249.000 đ'],
        ['Mã giảm %', 'CHAOBANMOI', 'Giảm 10%, tối đa 30.000 đ, chỉ cho đơn đầu tiên'],
        ['Mã miễn phí giao', 'THITOTNHA', 'Giảm phí giao tối đa 15.000 đ cho tiền hàng từ 49.000 đ'],
    ], widths=[4, 4.8, 7.2], font_size=11)
    r.p('Khung giờ qua nửa đêm được xử lý bằng cách so sánh giờ dạng chuỗi "HH:MM:SS": nếu giờ kết thúc nhỏ hơn giờ bắt đầu thì '
        'thời điểm hợp lệ là "từ giờ bắt đầu trở đi HOẶC đến giờ kết thúc". Hai mốc đều được tính là trong khung giờ.')
    r.code(snippet('app/Services/PricingService.php', 'inDailyWindow'), 'Mã nguồn kiểm tra khung giờ khuyến mãi, kể cả khung giờ qua nửa đêm')
    r.figure(img('thanh-toan.png'), 'Trang thanh toán', width_cm=12)
    r.p('**Thanh toán.** Khách chọn thanh toán khi nhận hàng (COD) hoặc chuyển khoản. Với chuyển khoản bằng ảnh mã QR của tiệm '
        '(mã MoMo tĩnh), trang đơn hàng hiện mã QR, số tiền và mã đơn cần ghi vào lời nhắn, kèm đồng hồ chờ 15 phút. Khách chuyển '
        'xong bấm "Tôi đã chuyển khoản"; từ lúc này đơn không còn tự huỷ. Nhân viên kiểm tra tiền về rồi xác nhận, đơn chuyển sang '
        '"Đã xác nhận" và trang của khách tự cập nhật. Khách không báo trong thời gian chờ thì đơn tự huỷ và lượt dùng mã giảm giá '
        'được trả lại. Việc huỷ đơn quá hạn không cần tác vụ định kỳ (cron): hệ thống kiểm tra mỗi khi đơn được mở, và có thêm lệnh '
        '`php bin/expire-payments.php` để dọn những đơn không ai mở lại.')
    r.figure(img('cho-thanh-toan.png'), 'Trang chờ thanh toán chuyển khoản', width_cm=12)
    r.code(snippet('app/Services/PaymentService.php', 'confirmManually'), 'Mã nguồn nhân viên xác nhận đã nhận tiền')
    r.p(f'**Mã VietQR theo từng đơn.** Hệ thống tự sinh chuỗi dữ liệu mã QR theo chuẩn EMVCo {cite("emvco")} do NAPAS áp dụng '
        f'cho VietQR {cite("napas")}: mỗi trường gồm mã trường, độ dài và giá trị (TLV); trường 38 chứa mã định danh NAPAS, mã BIN '
        'ngân hàng và số tài khoản nhận; trường 54 là số tiền; trường 62 chứa nội dung chuyển khoản; cuối chuỗi là mã kiểm tra '
        'CRC-16/CCITT (đa thức 0x1021, giá trị đầu 0xFFFF). Hàm tính CRC được kiểm tra bằng bộ dữ liệu chuẩn: chuỗi "123456789" '
        'cho kết quả 29B1. Ứng dụng ngân hàng quét mã sẽ điền sẵn tài khoản, số tiền và nội dung, khách không phải gõ tay. Khi tiền '
        f'về, dịch vụ SePay gọi webhook của hệ thống {cite("sepay")} và đơn được xác nhận tự động (mục 2.8.7).')
    r.code(snippet('app/Services/VietQrService.php', 'crc16'), 'Mã nguồn tính mã kiểm tra CRC-16/CCITT của mã VietQR')
    r.todo('mô tả cuối cùng của hai phương thức chuyển khoản tách riêng (chuyển khoản ngân hàng VietQR và ví MoMo) '
           'cùng ảnh chụp trang chọn phương thức, sau khi hoàn thiện')

    # ---------------- quản trị
    r.h3('3.2.9. Phân hệ quản trị và vận hành cửa hàng')
    r.p('Phân hệ quản trị dành cho chủ cửa hàng và nhân viên. Mỗi tuyến đường được gắn bộ lọc vai trò: khách chưa đăng nhập bị '
        'chuyển tới trang đăng nhập, khách thường nhận mã lỗi 403. Bộ lọc đọc lại tài khoản từ CSDL ở mỗi yêu cầu, nên nhân viên '
        'vừa bị khoá hoặc hạ quyền mất quyền ngay ở yêu cầu kế tiếp. Các thao tác thay đổi dữ liệu được ghi vào nhật ký thao tác.')
    r.table('Các chức năng của phân hệ quản trị', ['Chức năng', 'Vai trò', 'Điểm đáng chú ý'], [
        ['Tổng quan', 'Chủ, nhân viên', 'Số đơn chờ, doanh thu hôm nay, nhắc các ngày chưa nhập tổng kết sàn'],
        ['Sản phẩm, danh mục', 'Chủ (nhân viên: chỉ bật/tắt tạm hết)', 'Nhóm lựa chọn có số chọn tối thiểu/tối đa; giá riêng theo sàn; '
         'món đã bán thì xoá thành ẩn'],
        ['Giá hàng loạt', 'Chủ', 'Tăng/giảm theo % hoặc số tiền, làm tròn; xem trước rồi mới áp dụng trong một giao dịch; '
         'bảng giá đã đổi so với lúc xem trước thì từ chối'],
        ['Mã giảm giá, khuyến mãi', 'Chủ', 'Ba loại mã; chương trình theo danh mục, khung giờ, mua kèm; bật/tắt nhanh'],
        ['Khách hàng, hạng thành viên', 'Chủ', 'Xem chi tiêu, điểm, đơn của khách; khoá tài khoản; cấu hình hạng và mức trần chiết khấu'],
        ['Nhân viên', 'Chủ', 'Tạo tài khoản theo vai trò chủ/nhân viên, khoá, đặt lại mật khẩu'],
        ['Cấu hình', 'Chủ', 'Thông tin tiệm, giờ nhận đơn, khu vực giao và phí, kênh bán và % phí sàn, ảnh mã QR, mẫu hoá đơn'],
        ['Đơn hàng', 'Chủ, nhân viên', 'Lọc theo trạng thái, kênh, ngày; tự hỏi đơn mới 20 giây/lần, phát chuông (sau lần tương tác '
         'đầu tiên vì trình duyệt chặn âm thanh tự phát); xác nhận thanh toán; ghi nhận hoàn tiền'],
        ['Giao dịch chưa khớp', 'Chủ, nhân viên', 'Tiền về sai nội dung: gắn vào đơn đang chờ, không gắn được nếu thiếu tiền'],
        ['In hoá đơn', 'Chủ, nhân viên', 'Khổ giấy 80 mm theo đúng mẫu hoá đơn giấy của tiệm, có dòng số tiền bằng chữ'],
        ['Bán tại quầy', 'Chủ, nhân viên', 'Chọn kênh (tại quầy hoặc một sàn), giá theo kênh, phí sàn = tổng × % phí của kênh, đơn ghi '
         'thẳng "Hoàn tất"'],
        ['Tổng kết sàn', 'Chủ', 'Một dòng mỗi sàn mỗi ngày; đối soát với tiền sàn thực trả; nhắc ngày còn thiếu'],
        ['Thống kê', 'Chủ', 'Doanh thu theo ngày, kênh, món bán chạy; ngày đã có tổng kết sàn thì không cộng thêm đơn sàn chi tiết'],
        ['Nhật ký thao tác', 'Chủ', 'Ai làm gì, lúc nào, trên đối tượng nào'],
    ], widths=[3.6, 3.4, 9], font_size=11)
    r.p(f'**Ảnh sản phẩm** được lưu trong thư mục `public/uploads` của máy chủ hoặc trên Cloudinary {cite("cloudinary")}, chọn bằng '
        'cấu hình. Loại tệp được xác định bằng nội dung thật (không tin đuôi tệp), dung lượng tối đa 3 MB. Ảnh nội dung không nằm '
        'trong kho mã nguồn; lệnh `php bin/media.php` đóng gói và giải nén thư mục ảnh khi chuyển máy hoặc triển khai.')
    r.figure(img('admin-tong-quan.png'), 'Bảng điều khiển quản trị', width_cm=14)
    r.figure(img('admin-san-pham.png'), 'Quản lý sản phẩm', width_cm=14)
    r.figure(img('admin-don-hang.png'), 'Quản lý đơn hàng', width_cm=14)
    r.figure(img('admin-chi-tiet-don.png'), 'Chi tiết đơn hàng và các thao tác xử lý', width_cm=14)
    r.figure(img('admin-ban-hang.png'), 'Bán tại quầy', width_cm=14)
    r.figure(img('admin-tong-ket-san.png'), 'Tổng kết doanh thu các sàn theo ngày', width_cm=14)
    r.figure(img('admin-thong-ke.png'), 'Thống kê doanh thu', width_cm=14)
    r.figure(img('hoa-don-in.png'), 'Hoá đơn in theo mẫu của cửa hàng', width_cm=7)
    r.p('Thống kê gộp hai nguồn số liệu của sàn: đơn sàn được nhân viên ghi chi tiết ở màn hình bán hàng và tổng kết cuối ngày. '
        'Để không tính hai lần, với mỗi (sàn, ngày) đã có tổng kết, câu truy vấn chỉ lấy số tổng kết và bỏ qua các đơn chi tiết:')
    r.code(snippet('app/Repositories/AdminStatsRepository.php', 'dailyByChannel'), 'Mã nguồn gộp doanh thu theo ngày và kênh, không tính trùng số liệu sàn')

    r.todo('giao diện cuối cùng và số liệu tốc độ — cập nhật sau khi hoàn thiện giao diện')

    r.todo('các mô-đun đang hoàn thiện: đánh giá món, đổi điểm và ví mã, sổ địa chỉ, nhập hàng – kiểm kho, tin tức – liên hệ – chatbot (mô tả, ảnh giao diện, mã nguồn tiêu biểu)')

    # ---------------- 3.3
    r.h2('3.3. Kiểm thử hệ thống')
    r.p('Nhóm kiểm thử chức năng theo phương pháp hộp đen: với mỗi chức năng, xác định dữ liệu vào, kết quả mong đợi và so với '
        'kết quả thực tế khi chạy trên máy chủ thử nghiệm. Các ca kiểm thử dưới đây được chạy bằng cách gửi yêu cầu HTTP thật '
        'tới hệ thống; thư xác nhận được gửi thật qua máy chủ thư.')
    r.table('Kết quả kiểm thử mô-đun tài khoản', ['Mã', 'Ca kiểm thử', 'Kết quả mong đợi', 'Kết quả'], [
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
    ], widths=[1.5, 5.3, 7.4, 1.8], font_size=11)
    r.table('Kết quả kiểm thử mô-đun sản phẩm', ['Mã', 'Ca kiểm thử', 'Kết quả mong đợi', 'Kết quả'], [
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
    ], widths=[1.5, 5.3, 7.4, 1.8], font_size=11)
    r.table('Kết quả kiểm thử mô-đun giỏ hàng', ['Mã', 'Ca kiểm thử', 'Kết quả mong đợi', 'Kết quả'], [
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
    ], widths=[1.5, 5.3, 7.4, 1.8], font_size=11)
    r.p('Với các ca phụ thuộc thời điểm (khung giờ khuyến mãi), hàm tính tiền nhận thời điểm làm tham số nên được gọi trực tiếp '
        'với các mốc giờ cần thử. Các ca tranh chấp được thử bằng cách gửi hai yêu cầu HTTP cùng lúc từ hai phiên khác nhau.')
    r.table('Kết quả kiểm thử mô-đun đặt hàng và tính tiền', ['Mã', 'Ca kiểm thử', 'Kết quả mong đợi', 'Kết quả'], [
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
    ], widths=[1.5, 6.3, 6.4, 1.8], font_size=11)
    r.table('Kết quả kiểm thử mô-đun thanh toán', ['Mã', 'Ca kiểm thử', 'Kết quả mong đợi', 'Kết quả'], [
        ['TT01', 'Đặt đơn chọn chuyển khoản QR', 'Tạo yêu cầu thanh toán: số tiền bằng tổng đơn, nội dung là mã đơn, hạn 15 phút; '
         'trang hiện mã QR và đồng hồ đếm ngược', 'Đạt'],
        ['TT02', 'Khách bấm "Tôi đã chuyển khoản"', 'Ghi thời điểm báo; quá 15 phút đơn không tự huỷ; trang quản trị hiện đơn ở mục chờ kiểm tra tiền', 'Đạt'],
        ['TT03', 'Nhân viên bấm "Xác nhận đã nhận tiền"', 'Thanh toán "Đã thanh toán", ghi người xác nhận, đơn "Đã xác nhận"; '
         'trang của khách tự cập nhật', 'Đạt'],
        ['TT04', 'Xác nhận lần thứ hai cho cùng yêu cầu', 'Từ chối "không còn ở trạng thái chờ"; không ghi thêm lịch sử', 'Đạt'],
        ['TT05', 'Không báo chuyển khoản, để quá hạn rồi mở lại trang đơn', 'Yêu cầu hết hạn; đơn bị huỷ "Hết hạn thanh toán"; '
         'lượt dùng mã được trả lại', 'Đạt'],
        ['TT06', 'Hàm CRC của mã VietQR với chuỗi "123456789"', 'Kết quả 29B1 (giá trị kiểm tra chuẩn của CRC-16/CCITT-FALSE)', 'Đạt'],
        ['TT07', 'Gọi webhook không có hoặc sai khoá API', 'Mã 401; không ghi giao dịch', 'Đạt'],
        ['TT08', 'Webhook báo giao dịch tiền ra', 'Bỏ qua, trả 200', 'Đạt'],
        ['TT09', 'Gửi lại cùng một giao dịch (trùng mã giao dịch)', 'Chỉ ghi một lần; lần sau trả 200 và không xử lý lại', 'Đạt'],
        ['TT10', 'Webhook tiền vào ít hơn số phải trả', 'Giao dịch được lưu ở trạng thái chưa khớp; đơn vẫn chưa thanh toán', 'Đạt'],
        ['TT11', 'Webhook tiền vào đủ, nội dung có thêm chữ và dấu do ngân hàng chèn', 'Đơn tự chuyển "Đã thanh toán"; giao dịch gắn với yêu cầu', 'Đạt'],
        ['TT12', 'Webhook đến khi yêu cầu đã quá hạn; nội dung không khớp đơn nào', 'Giao dịch để chưa khớp cho nhân viên xử lý', 'Đạt'],
    ], widths=[1.5, 6.3, 6.4, 1.8], font_size=11)
    r.table('Kết quả kiểm thử phân hệ quản trị', ['Mã', 'Ca kiểm thử', 'Kết quả mong đợi', 'Kết quả'], [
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
        ['QT11', 'So số liệu trang thống kê với truy vấn SQL độc lập', 'Số đơn, doanh thu theo ngày và kênh trùng khớp; ngày có tổng kết sàn '
         'không bị cộng thêm đơn sàn chi tiết', 'Đạt'],
    ], widths=[1.5, 6.3, 6.4, 1.8], font_size=11)
    r.todo('kiểm thử các mô-đun đang hoàn thiện (đánh giá, đổi điểm, sổ địa chỉ, kho, nội dung); kiểm thử trên nhiều trình duyệt và thiết bị')

    r.h2('3.4. Đánh giá hệ thống')
    r.h3('3.4.1. So sánh với các hệ thống tương tự')
    r.p('Nhóm so sánh hệ thống với ba cách bán hàng trực tuyến mà cửa hàng đã dùng hoặc có thể chọn: website dựng trên nền tảng '
        'Sapo cửa hàng từng dùng, các ứng dụng giao đồ ăn (ShopeeFood, GrabFood) và website riêng của các chuỗi đồ ăn nhanh lớn '
        '(như Jollibee, Lotteria). So sánh dựa trên chức năng mà người dùng nhìn thấy và mô hình chi phí công bố công khai, không '
        'dựa trên số liệu nội bộ của các bên.')
    r.table('So sánh hệ thống với các giải pháp tương tự',
            ['Tiêu chí', 'Website trên Sapo (cũ)', 'ShopeeFood, GrabFood', 'Website chuỗi lớn', 'Hệ thống của nhóm'], [
        ['Đặt món, giỏ hàng, theo dõi đơn', 'Có', 'Có, trong ứng dụng của sàn', 'Có', 'Có; đặt lại đơn cũ đúng lựa chọn'],
        ['Món có lựa chọn (độ cay, combo)', 'Hạn chế theo mẫu biến thể', 'Có', 'Có', 'Có; nhóm lựa chọn tối thiểu/tối đa, phụ thu'],
        ['Khuyến mãi theo khung giờ, mua kèm', 'Cần ứng dụng bổ sung', 'Theo chương trình của sàn', 'Có', 'Có; khung giờ qua nửa đêm, '
         'mua X giảm Y, chiết khấu hạng'],
        ['Xác nhận chuyển khoản', 'Thủ công qua ảnh chụp', 'Sàn thu tiền', 'Cổng thanh toán', 'VietQR tự xác nhận qua webhook; '
         'mã QR tĩnh do nhân viên xác nhận'],
        ['Gộp doanh thu nhiều kênh', 'Qua tích hợp trả phí', 'Chỉ kênh của sàn', 'Không cần (một kênh)', 'Có: website, tại quầy, '
         'tổng kết từng sàn theo ngày'],
        ['Bán tại quầy, in hoá đơn', 'Có (gói bán hàng)', 'Không', 'Hệ thống riêng', 'Có; hoá đơn 80 mm theo mẫu của tiệm'],
        ['Chi phí', 'Phí thuê hằng tháng, phí ứng dụng', 'Hoa hồng trên từng đơn', 'Đầu tư lớn', 'Hosting và tên miền'],
        ['Sở hữu dữ liệu khách hàng', 'Cửa hàng (trên nền tảng)', 'Sàn', 'Doanh nghiệp', 'Cửa hàng, CSDL riêng'],
        ['Tuỳ biến theo quy trình', 'Trong giới hạn nền tảng', 'Không', 'Cao (đội ngũ riêng)', 'Cao; mã nguồn của nhóm'],
        ['Tiếp cận khách mới', 'Thấp', 'Rất cao', 'Cao (thương hiệu)', 'Thấp; dựa vào khách quen'],
    ], widths=[3.4, 3, 3, 2.8, 3.8], font_size=10)
    r.p('Hệ thống không thay thế được các sàn ở khả năng tiếp cận khách mới, nên cửa hàng vẫn bán song song trên sàn. Điểm mạnh '
        'của hệ thống là kênh đặt hàng trực tiếp không mất hoa hồng cho khách quen, nghiệp vụ khớp với cách vận hành riêng của cửa '
        'hàng, và một nơi duy nhất tổng hợp doanh thu mọi kênh.')

    r.h3('3.4.2. Khả năng mở rộng')
    r.p('Với quy mô hiện tại (một cửa hàng, vài chục đến vài trăm đơn mỗi ngày), hệ thống chạy được trên một gói hosting PHP dùng '
        'chung: không cần tiến trình chạy nền, không cần tác vụ định kỳ (việc huỷ đơn quá hạn chạy khi đơn được mở), cập nhật '
        'trạng thái bằng cách hỏi định kỳ thay cho kết nối thời gian thực. Các thao tác tốn thời gian như gửi thư được chạy sau khi '
        'đã trả trang cho khách.')
    r.table('Những thay đổi cần thiết khi lượng truy cập tăng', ['Thành phần', 'Hiện tại', 'Khi tải lớn hơn'], [
        ['Phiên làm việc', 'Lưu tệp trên máy chủ (mặc định của PHP)', 'Chuyển sang Redis hoặc bảng CSDL để chạy nhiều máy chủ ứng dụng sau bộ cân bằng tải'],
        ['Bộ đệm', 'Số món trong giỏ nhớ trong phiên; trang dựng mới mỗi lần', 'Lưu đệm danh mục, thực đơn, cấu hình (APCu hoặc Redis) và '
         'xoá đệm khi chủ tiệm sửa'],
        ['Ảnh', 'Thư mục `public/uploads` hoặc Cloudinary', 'Bật Cloudinary để ảnh được nén, đổi kích thước và phân phối qua CDN'],
        ['CSDL', 'Một máy chủ MariaDB; chỉ mục cho các truy vấn đơn hàng theo trạng thái, khách, kênh và ngày',
         'Tách bản sao chỉ đọc cho trang thống kê và danh sách sản phẩm; bản chính chỉ nhận ghi'],
        ['Cập nhật trạng thái', 'Hỏi định kỳ 3 giây (khách), 20 giây (quản trị)', 'Server-Sent Events hoặc WebSocket để giảm số yêu cầu'],
        ['Tác vụ chậm', 'Chạy sau khi trả trang trong cùng tiến trình PHP', 'Hàng đợi công việc (ví dụ gửi thư, xử lý webhook) với tiến trình xử lý riêng'],
        ['Tính tiền, đặt hàng', 'Một giao dịch, khoá theo khách và theo mã giảm giá', 'Giữ nguyên: khoá ở mức dòng nên các khách khác nhau không chờ nhau'],
    ], widths=[3, 5.5, 7.5], font_size=11)
    r.p('Về mã nguồn, kiến trúc Controller – Service – Repository giúp thêm chức năng mà ít ảnh hưởng phần cũ. Ví dụ dịch vụ báo '
        'giao dịch ngân hàng được trừu tượng hoá qua giao diện `BankWebhookProvider`, nên thêm một nhà cung cấp khác (như payOS) '
        'chỉ cần viết một lớp mới; phương thức thanh toán, kênh bán, khu vực giao đều là dữ liệu cấu hình chứ không viết cứng.')

    r.h3('3.4.3. Các tiêu chuẩn bảo mật đã áp dụng')
    r.p(f'Nhóm đối chiếu các biện pháp bảo mật của hệ thống với danh sách mười nhóm rủi ro OWASP Top 10:2021 {cite("owasp")}. '
        'Bảng dưới chỉ liệt kê biện pháp đã có trong mã nguồn và đã được kiểm thử ở mục 3.3.')
    r.table('Đối chiếu biện pháp bảo mật với OWASP Top 10:2021', ['Nhóm rủi ro', 'Biện pháp trong hệ thống'], [
        ['A01 Broken Access Control', 'Middleware kiểm tra đăng nhập và vai trò ở mọi tuyến quản trị, đọc lại tài khoản từ CSDL mỗi yêu cầu; '
         'đơn hàng chỉ trả về cho đúng chủ đơn (đơn người khác coi như không tồn tại); mã đơn ngẫu nhiên 8 ký tự, không đoán được'],
        ['A02 Cryptographic Failures', 'Mật khẩu băm bcrypt; mã đặt lại mật khẩu lưu bản băm HMAC-SHA256; cookie phiên Secure khi chạy HTTPS; '
         'khoá bí mật (Google, SMTP, SePay, Cloudinary) nằm trong tệp .env ngoài kho mã nguồn'],
        ['A03 Injection', 'Mọi câu SQL dùng PDO với câu lệnh chuẩn bị sẵn, tắt giả lập; mệnh đề sắp xếp chọn từ danh sách cố định; '
         'mọi dữ liệu in ra giao diện được mã hoá ký tự đặc biệt (chống XSS)'],
        ['A04 Insecure Design', 'Giá và tổng tiền luôn tính ở máy chủ; đặt hàng, xác nhận thanh toán, hoàn tiền chạy trong giao dịch với khoá '
         'dòng; giới hạn số lần đăng nhập sai và số lần gửi mã'],
        ['A05 Security Misconfiguration', 'Chỉ thư mục `public` được phục vụ ra web; thư mục ảnh tải lên chặn chạy mã PHP; '
         'thông báo lỗi chi tiết chỉ hiện ở môi trường phát triển'],
        ['A06 Vulnerable and Outdated Components', 'Phía máy chủ không dùng thư viện bên ngoài (không có Composer), chỉ dùng PHP 8 và các phần mở rộng có sẵn; thư viện giao diện (Font Awesome, Swiper, qrcode-generator) tải từ CDN theo phiên bản ghi trong đường dẫn. Hạn chế: chưa gắn mã kiểm tra toàn vẹn (Subresource Integrity) cho các tệp này'],
        ['A07 Identification and Authentication Failures', 'Đổi mã phiên khi đăng nhập, đăng xuất; khoá tạm khi nhập sai nhiều lần; '
         'thông báo lỗi không tiết lộ email có tồn tại; luồng Google kiểm tra state, nơi cấp, nơi nhận, hạn dùng'],
        ['A08 Software and Data Integrity Failures', 'Webhook xác thực bằng khoá API so sánh thời gian cố định; mỗi giao dịch ngân hàng ghi '
         'một lần (khoá duy nhất); bảng giá hàng loạt chỉ áp dụng khi khớp dấu vân tay của bản xem trước'],
        ['A09 Security Logging and Monitoring Failures', 'Nhật ký thao tác quản trị; lịch sử trạng thái đơn ghi người thực hiện; '
         'giao dịch ngân hàng không khớp được ghi nhật ký lỗi để nhân viên kiểm tra'],
        ['A10 Server-Side Request Forgery', 'Máy chủ chỉ gọi ra các địa chỉ cố định (Google, SMTP, Cloudinary); không có chức năng tải '
         'nội dung từ địa chỉ do người dùng nhập'],
    ], widths=[4.6, 11.4], font_size=11)
    r.p('Mọi form gửi bằng phương thức POST đều kèm mã CSRF gắn với phiên (trừ webhook, được xác thực bằng khoá riêng). Ảnh tải '
        'lên được xác định loại bằng nội dung thật, giới hạn 3 MB, đổi tên ngẫu nhiên khi lưu. Tệp cấu hình máy chủ Apache '
        '(nén, lưu đệm, chính sách nguồn nội dung CSP và các tiêu đề bảo mật) đã được viết nhưng chưa được chạy thử trên Apache.')

    r.h3('3.4.4. Khả năng đa ngôn ngữ và tích hợp')
    r.p('**Đa ngôn ngữ.** Hệ thống hiện chỉ có giao diện tiếng Việt vì khách của cửa hàng là người Việt. Chữ trên giao diện và '
        'thông báo lỗi đang viết trực tiếp trong View và Service. Để hỗ trợ thêm ngôn ngữ, nhóm dự kiến: (1) đưa mọi chuỗi giao '
        'diện vào tệp ngôn ngữ theo khoá (ví dụ `lang/vi.php`, `lang/en.php`) và thay bằng hàm dịch `__(\'khoá\')`; (2) chọn ngôn '
        'ngữ theo tiền tố đường dẫn (`/en/...`) hoặc lựa chọn của người dùng lưu trong phiên; (3) thêm bảng dịch cho nội dung '
        'trong CSDL (tên, mô tả món, danh mục) theo cặp (bản ghi, ngôn ngữ); (4) định dạng tiền và ngày theo ngôn ngữ. CSDL đã '
        'dùng bảng mã utf8mb4 nên lưu được mọi ngôn ngữ.')
    r.p('**Tích hợp.** Hệ thống đã tích hợp với các dịch vụ ngoài sau, mỗi dịch vụ được bọc trong một lớp riêng để dễ thay thế:')
    r.table('Các dịch vụ ngoài đã tích hợp', ['Dịch vụ', 'Mục đích', 'Cách tích hợp'], [
        ['Google OAuth 2.0 / OpenID Connect', 'Đăng nhập bằng tài khoản Google', f'Luồng mã uỷ quyền {cite("rfc6749", "google")}; '
         'đổi mã lấy id_token qua kết nối máy chủ – máy chủ'],
        ['Máy chủ thư SMTP (Gmail)', 'Gửi mã đặt lại mật khẩu, thư xác nhận đơn', 'Lớp gửi thư tự viết, kết nối mã hoá; gửi sau khi đã trả trang'],
        ['VietQR (NAPAS)', 'Mã QR chuyển khoản có sẵn số tiền, nội dung', f'Sinh chuỗi theo chuẩn EMVCo {cite("emvco", "napas")}, không gọi dịch vụ ngoài'],
        ['SePay', 'Báo giao dịch tiền vào tài khoản ngân hàng', f'Webhook có khoá API {cite("sepay")}; qua giao diện BankWebhookProvider'],
        ['Cloudinary', 'Lưu và phân phối ảnh', f'Gọi API tải lên có chữ ký {cite("cloudinary")}; bật/tắt bằng cấu hình'],
        ['ShopeeFood, GrabFood, Xanh SM', 'Doanh thu từ sàn', 'Không có giao diện lập trình cho cửa hàng nhỏ: nhập tổng kết theo ngày, '
         'hoặc ghi chi tiết đơn ở màn hình bán hàng'],
    ], widths=[3.8, 4.6, 7.6], font_size=11)


def conclusion_and_references():
    r.h1('KẾT LUẬN')
    r.h3('1. Kết quả đạt được')
    r.p('Nhóm đã phát triển giao diện tĩnh của học phần Thiết kế Web thành một hệ thống web hoàn chỉnh bằng PHP 8 theo mô hình '
        'MVC mở rộng (Controller – Service – Repository – Middleware) và MariaDB, phục vụ một cửa hàng đang hoạt động thực tế. '
        'Các kết quả chính:')
    r.bullets([
        '**Phía khách hàng:** xem và tìm món, giỏ hàng lưu ở máy chủ, đăng ký, đăng nhập bằng mật khẩu hoặc Google, quên mật khẩu '
        'bằng mã qua email, đặt hàng giao tận nơi hoặc đến lấy, theo dõi, huỷ và đặt lại đơn.',
        '**Khuyến mãi đúng như cửa hàng đang áp dụng:** chương trình theo danh mục và khung giờ (kể cả qua nửa đêm), mua kèm '
        'được giảm, chiết khấu hạng thành viên có mức trần, ba loại mã giảm giá; mọi khoản tiền tính ở máy chủ.',
        '**Thanh toán:** COD; chuyển khoản bằng ảnh mã QR của tiệm với bước khách báo và nhân viên xác nhận; mã VietQR sinh theo '
        'từng đơn và tự xác nhận qua webhook; tự huỷ đơn quá hạn và trả lượt dùng mã.',
        '**Phân hệ quản trị:** sản phẩm, giá theo kênh, giá hàng loạt, mã và chương trình khuyến mãi, khách hàng, hạng, nhân viên, '
        'cấu hình, nhật ký; xử lý đơn có báo đơn mới, in hoá đơn theo mẫu của tiệm; bán tại quầy; tổng kết sàn theo ngày và thống '
        'kê gộp mọi kênh mà không tính trùng.',
        '**Chất lượng:** đặt hàng và thanh toán chạy trong giao dịch, chịu được bấm trùng và tranh chấp lượt dùng mã; các biện pháp '
        'bảo mật được đối chiếu với OWASP Top 10:2021; các ca kiểm thử ở mục 3.3 đều đạt.',
    ])
    r.p('Qua đề tài, các thành viên nắm được cách tổ chức một ứng dụng web phía máy chủ không dùng framework: định tuyến, phiên '
        'làm việc, bảo vệ CSRF, truy cập CSDL an toàn, giao dịch và khoá dòng, tích hợp dịch vụ ngoài qua OAuth, SMTP và webhook.')
    r.h3('2. Hạn chế')
    r.bullets([
        'Không kết nối tự động được với ShopeeFood, GrabFood, Xanh SM vì các sàn chỉ mở giao diện lập trình cho đối tác đã ký '
        'kết; doanh thu sàn vẫn phải nhập tay theo ngày nên phụ thuộc vào sự đều đặn của chủ cửa hàng.',
        'Với mã QR MoMo tĩnh, ví điện tử không báo giao dịch cho hệ thống nên việc xác nhận tiền về vẫn do nhân viên làm thủ công; '
        'chỉ mã VietQR theo đơn mới tự xác nhận được.',
        'Tệp cấu hình Apache (nén, lưu đệm, CSP, tiêu đề bảo mật) chưa được chạy thử trên máy chủ Apache thật; hệ thống mới chạy '
        'trên môi trường phát triển.',
        'Các ca kiểm thử được chạy bằng yêu cầu HTTP và lệnh thủ công; chưa có bộ kiểm thử tự động lưu trong kho mã nguồn để chạy '
        'lại sau mỗi lần sửa.',
        'Cập nhật trạng thái bằng cách hỏi định kỳ, chưa dùng kết nối thời gian thực; giao diện chỉ có tiếng Việt.',
        'Một số mô-đun (đánh giá món, đổi điểm, sổ địa chỉ, kho, tin tức – liên hệ – chatbot) đang được hoàn thiện tại thời điểm viết.',
    ])
    r.h3('3. Hướng phát triển')
    r.bullets([
        'Nhập đơn sàn hàng loạt từ tệp xuất của ứng dụng nhà hàng; kết nối trực tiếp khi sàn mở giao diện lập trình.',
        'Thay mã QR MoMo tĩnh bằng cổng thanh toán hoặc dịch vụ báo giao dịch của ví để tự xác nhận như VietQR.',
        'Triển khai lên hosting có HTTPS, chạy thử cấu hình Apache, đặt lịch chạy lệnh dọn đơn quá hạn.',
        'Viết bộ kiểm thử tự động (PHPUnit) cho phần tính tiền, đặt hàng và thanh toán.',
        'Xếp ca và chấm công nhân viên; thông báo đơn mới qua ứng dụng nhắn tin; hỗ trợ tiếng Anh theo hướng ở mục 3.4.4.',
    ])
    r.todo('quá trình làm việc của nhóm và cập nhật kết quả của các mô-đun đang hoàn thiện')

    r.h1('TÀI LIỆU THAM KHẢO')
    for group, refs in REFERENCES:
        r.p(group, bold=True, align='left')
        if group == 'Tiếng Việt':
            r.todo('giáo trình, bài giảng của học phần Lập trình Web và các tài liệu tiếng Việt khác nhóm đã dùng '
                   '(chèn vào đầu nhóm này rồi đánh lại số tự động)')
        for key, text in refs:
            r.p(f'[{REF_NO[key]}] {text}', align='left')

    r.h1('PHỤ LỤC')
    r.p('Mã nguồn: kho GitHub riêng của nhóm (tiem-an-vat-ngon-nhat-the-gioi).', align='left')
    r.p('Hướng dẫn cài đặt và chạy hệ thống: tệp README.md trong kho mã nguồn.', align='left')
    r.p('Mã nguồn các biểu đồ UML (PlantUML): thư mục `docs/diagrams`; sơ đồ quan hệ CSDL được sinh từ cấu trúc CSDL thật bằng '
        '`python docs/report/gen_erd.py`.', align='left')
    r.p('Lệnh dọn đơn chuyển khoản quá hạn: `php bin/expire-payments.php`; đóng gói và giải nén ảnh nội dung: `php bin/media.php`.',
        align='left')


def main():
    schema = json.load(io.open(os.path.join(HERE, 'schema.json'), encoding='utf-8'))
    front_matter()
    introduction()
    chapter1()
    chapter2(schema)
    chapter3(schema)
    conclusion_and_references()
    r.save(OUT)
    print('Đã ghi', OUT)


if __name__ == '__main__':
    main()
