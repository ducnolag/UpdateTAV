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
        'kịch bản ca sử dụng, biểu đồ hoạt động, biểu đồ tuần tự và biểu đồ lớp.')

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
    r.todo('kịch bản các ca sử dụng Đặt hàng, Thanh toán, Xử lý đơn, Quản lý sản phẩm, Nhập tổng kết sàn '
           '(viết khi hoàn thành mô-đun tương ứng)')

    # ---------------- 2.3 – 2.5
    r.h2('2.3. Biểu đồ hoạt động')
    r.figure(diagram('hoatdong-quen-mat-khau.png'), 'Biểu đồ hoạt động: đặt lại mật khẩu bằng mã gửi qua email', width_cm=11)
    r.todo('biểu đồ hoạt động đặt hàng online, thanh toán VietQR, xử lý đơn, tổng kết sàn, nhập hàng và kiểm kho')

    r.h2('2.4. Biểu đồ tuần tự')
    r.figure(diagram('tuantu-dang-nhap-google.png'), 'Biểu đồ tuần tự: đăng nhập bằng Google')
    r.todo('biểu đồ tuần tự đặt hàng, thanh toán VietQR, xử lý đơn')

    r.h2('2.5. Biểu đồ lớp')
    r.todo('biểu đồ lớp (vẽ sau khi hoàn thành các mô-đun bán hàng)')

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
    r.figure(diagram('erd-tong-quat.png'), 'Sơ đồ quan hệ giữa các bảng')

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
            body.append([col['name'], col['type'], ', '.join(cons), notes.get(col['name'], '')])
        r.table(f'Cấu trúc bảng {table}', ['Tên trường', 'Kiểu dữ liệu', 'Ràng buộc', 'Mô tả'], body,
                widths=[3.6, 3.9, 3.5, 5], font_size=11)
    r.todo('cấu trúc các bảng orders, order_items, payments, bank_transactions, coupons, promotions '
           '(bổ sung khi hoàn thành mô-đun tương ứng)')

    # ---------------- 2.8
    r.h2('2.8. Thiết kế giả mã')
    r.h3('2.8.1. Đăng nhập bằng mật khẩu có giới hạn số lần thử')
    r.code('''HÀM đăng_nhập(email, mật_khẩu):
    NẾU số_lần_sai(email, 15 phút) >= 5 HOẶC số_lần_sai(địa_chỉ_IP, 15 phút) >= 20:
        BÁO LỖI "Nhập sai quá nhiều lần, thử lại sau 15 phút"
    người_dùng ← tìm_theo_email(email)
    NẾU người_dùng tồn tại VÀ có mật khẩu:
        hợp_lệ ← so_khớp_băm(mật_khẩu, người_dùng.mật_khẩu_băm)
    NGƯỢC LẠI:
        băm(mật_khẩu)            // vẫn tốn thời gian như nhau để không lộ email có tồn tại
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
    kiểm_tra_độ_mạnh(mật_khẩu_mới)            // làm trước để mật khẩu sai dạng không làm mất lượt thử mã
    người_dùng ← tìm_theo_email(email)
    bản_ghi ← mã còn hiệu lực mới nhất của người_dùng (chưa dùng, chưa quá 10 phút)
    NẾU không có bản_ghi HOẶC bản_ghi.số_lần_sai >= 5:
        BÁO LỖI "Mã không đúng hoặc đã hết hạn"
    NẾU HMAC(mã_nhập, khoá_bí_mật) ≠ bản_ghi.mã_băm:      // so sánh với thời gian cố định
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
    r.todo('giả mã tính khuyến mãi, tạo đơn hàng trong một giao dịch, xác nhận thanh toán VietQR')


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
    r.p('Hệ thống theo mô hình MVC và bổ sung hai lớp Service và Repository [1], cùng lớp Middleware chạy trước Controller. '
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
        ['Tài khoản', 'Đăng ký, đăng nhập (mật khẩu, Google), quên mật khẩu bằng mã qua email, hồ sơ', 'Mọi mô-đun cần biết người dùng; Máy chủ thư; Google', 'Đã xong'],
        ['Sản phẩm', 'Danh mục, danh sách, tìm kiếm, chi tiết, đánh giá', 'Giỏ hàng, Khuyến mãi, Quản trị', 'Đã xong'],
        ['Giỏ hàng', 'Thêm, sửa, xoá món; gộp giỏ khi đăng nhập', 'Sản phẩm, Khuyến mãi, Đặt hàng', 'Đã xong'],
        ['Đặt hàng – thanh toán', 'Tạo đơn, COD, VietQR, theo dõi đơn', 'Giỏ hàng, Khuyến mãi, Thành viên, dịch vụ ngân hàng', 'Đã xong'],
        ['Khuyến mãi – thành viên', 'Mã giảm giá, chương trình tự động, điểm và hạng', 'Đặt hàng', 'Đã xong'],
        ['Quản trị', 'Quản lý sản phẩm, đơn, nội dung, nhân viên, cấu hình', 'Mọi mô-đun', 'Đã xong'],
        ['Cửa hàng', 'Bán tại quầy, tổng kết sàn, nhập hàng, kiểm kho, thống kê', 'Đặt hàng, Sản phẩm', 'Kho: chưa làm'],
    ], widths=[3, 5.6, 5, 2.4], font_size=11)

    r.h3('3.2.3. Công nghệ sử dụng')
    r.table('Công nghệ sử dụng và lý do lựa chọn', ['Thành phần', 'Công nghệ', 'Lý do chọn', 'Phương án đã cân nhắc'], [
        ['Ngôn ngữ máy chủ', 'PHP 8 thuần', 'Đúng nội dung học phần; hiểu rõ từng lớp xử lý; chạy trên mọi hosting giá rẻ',
         'Laravel: nhiều tính năng sẵn có nhưng che mất cơ chế bên dưới, khó giải thích khi bảo vệ'],
        ['CSDL', 'MySQL/MariaDB, InnoDB', 'Có giao dịch và khoá ngoại; có sẵn trong XAMPP và hosting', 'SQLite: không phù hợp nhiều người ghi đồng thời'],
        ['Truy cập CSDL', 'PDO, câu lệnh chuẩn bị sẵn', 'Chống chèn mã SQL; tắt chế độ giả lập để tham số được gửi tách khỏi câu lệnh', 'mysqli'],
        ['Giao diện', 'HTML, CSS, JavaScript, Swiper, Font Awesome', 'Kế thừa giao diện đã có', 'Bootstrap'],
        ['Đăng nhập ngoài', 'Google OAuth 2.0 / OpenID Connect [2], [5]', 'Khách không phải tạo mật khẩu mới', 'Facebook: phải xét duyệt ứng dụng'],
        ['Gửi thư', 'SMTP của Gmail qua kết nối mã hoá', 'Miễn phí, đủ cho quy mô cửa hàng; nhóm tự viết lớp gửi thư', 'Dịch vụ gửi thư trả phí'],
        ['Lưu ảnh', 'Cloudinary', 'Ảnh không nằm trong mã nguồn; tự nén và phân phối qua CDN', 'Lưu trên hosting'],
        ['Quản lý mã nguồn', 'Git, GitHub', 'Làm việc nhóm, theo dõi lịch sử thay đổi', ''],
    ], widths=[2.8, 3.6, 5.6, 4], font_size=11)

    r.h3('3.2.4. Quy trình phát triển')
    r.p('Nhóm làm việc theo hướng lặp, chia thành các vòng một tuần theo tinh thần Scrum: đầu tuần chọn chức năng, cuối tuần '
        'chạy thử và rà soát. Mã nguồn quản lý bằng Git; mỗi mô-đun hoàn thành là một lần ghi nhận (commit) có mô tả.')
    r.table('Kế hoạch các vòng phát triển (Sprint)', ['Sprint', 'Thời gian', 'Mục tiêu', 'Kết quả'], [
        ['1', '19/11 – 22/11', 'Khảo sát, thiết kế CSDL, khung MVC, trang chủ lấy dữ liệu từ CSDL', 'Hoàn thành'],
        ['2', '23/11 – 29/11', 'Tài khoản; sản phẩm, danh mục, tìm kiếm, chi tiết', 'Đang thực hiện'],
        ['3', '30/11 – 06/12', 'Giỏ hàng, khuyến mãi, đặt hàng, thanh toán', ''],
        ['4', '07/12 – 13/12', 'Quản trị, bán tại quầy, tổng kết sàn, kho, thống kê', ''],
        ['5', '14/12 – 20/12', 'Kiểm thử, bảo mật, triển khai, báo cáo', ''],
    ], widths=[1.6, 3, 8.6, 2.8])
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
    r.p('Các biện pháp bảo mật được áp dụng trong mô-đun, đối chiếu theo các nhóm rủi ro của OWASP [3]:')
    r.table('Biện pháp bảo mật trong mô-đun tài khoản', ['Rủi ro', 'Biện pháp'], [
        ['Lộ mật khẩu khi CSDL bị lộ', 'Mật khẩu băm bằng `password_hash` (bcrypt) [4]; mã đặt lại mật khẩu chỉ lưu bản băm HMAC-SHA256 '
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
        'thành viên, một mã giảm giá, rồi phí giao hàng theo khu vực. Việc đặt hàng chạy trong một giao dịch: đọc lại giỏ, tính lại '
        'giá, giữ lượt dùng mã, ghi đơn và chi tiết đơn, xoá giỏ.')
    r.figure(img('thanh-toan.png'), 'Trang thanh toán', width_cm=12)
    r.p('Với chuyển khoản, trang đơn hàng hiện mã QR của tiệm, số tiền và mã đơn cần ghi vào lời nhắn, kèm đồng hồ chờ. Khách '
        'chuyển xong bấm "Tôi đã chuyển khoản"; nhân viên kiểm tra tiền về rồi xác nhận, đơn chuyển sang "Đã xác nhận" và trang '
        'của khách tự cập nhật nhờ hỏi trạng thái vài giây một lần. Khách không báo trong thời gian chờ thì đơn tự huỷ và lượt '
        'dùng mã giảm giá được trả lại. Hệ thống cũng có sẵn chế độ mã VietQR sinh theo từng đơn và tự xác nhận khi dịch vụ '
        'ngân hàng báo tiền về; mỗi giao dịch chỉ được xử lý một lần nhờ khoá duy nhất.')
    r.figure(img('cho-thanh-toan.png'), 'Trang chờ thanh toán chuyển khoản', width_cm=12)
    r.code(snippet('app/Services/PaymentService.php', 'confirmManually'), 'Mã nguồn nhân viên xác nhận đã nhận tiền')

    # ---------------- quản trị
    r.h3('3.2.9. Phân hệ quản trị và vận hành cửa hàng')
    r.p('Phân hệ quản trị dành cho chủ cửa hàng và nhân viên, phân quyền theo vai trò và kiểm tra lại tài khoản ở mỗi yêu cầu. '
        'Gồm: quản lý sản phẩm, danh mục, lựa chọn, giá theo kênh và cập nhật giá hàng loạt; mã giảm giá và chương trình khuyến mãi; '
        'khách hàng và hạng thành viên; nhân viên; cấu hình; nhật ký thao tác; quản lý đơn hàng và xác nhận thanh toán; bán tại quầy; '
        'tổng kết doanh thu các sàn theo ngày; thống kê; in hoá đơn.')
    r.figure(img('admin-tong-quan.png'), 'Bảng điều khiển quản trị', width_cm=14)
    r.figure(img('admin-san-pham.png'), 'Quản lý sản phẩm', width_cm=14)
    r.figure(img('admin-don-hang.png'), 'Quản lý đơn hàng', width_cm=14)
    r.figure(img('admin-chi-tiet-don.png'), 'Chi tiết đơn hàng và các thao tác xử lý', width_cm=14)
    r.figure(img('admin-ban-hang.png'), 'Bán tại quầy', width_cm=14)
    r.figure(img('admin-tong-ket-san.png'), 'Tổng kết doanh thu các sàn theo ngày', width_cm=14)
    r.figure(img('admin-thong-ke.png'), 'Thống kê doanh thu', width_cm=14)
    r.figure(img('hoa-don-in.png'), 'Hoá đơn in theo mẫu của cửa hàng', width_cm=7)

    # ---------------- giao diện mới
    r.h3('3.2.10. Thiết kế lại giao diện và tối ưu phi chức năng')
    r.p('Giao diện phía khách được thiết kế lại: mỗi loại trang có bố cục riêng theo đúng việc của nó (trang chủ giới thiệu món và '
        'khu vực giao; danh sách để lướt nhanh; chi tiết để quyết định mua, có thanh mua cố định trên điện thoại; giỏ hàng gọn). '
        'Toàn bộ dùng chung một bộ biến thiết kế (màu, cỡ chữ, khoảng cách), một phông chữ tự lưu hỗ trợ tiếng Việt và một bộ '
        'biểu tượng SVG. Nội dung chỉ dùng dữ liệu thật của cửa hàng.')
    r.figure(img('truoc-trang-chu.png'), 'Trang chủ trước khi thiết kế lại', width_cm=9)
    r.figure(img('trang-chu.png'), 'Trang chủ sau khi thiết kế lại', width_cm=9)
    r.figure(img('trang-chu-mobile.png'), 'Trang chủ trên điện thoại', width_cm=4.5)
    r.table('Số liệu tải trang trước và sau khi tối ưu (điện thoại, không dùng bộ đệm, máy chủ thử nghiệm)',
            ['Trang', 'Số yêu cầu', 'Dung lượng', 'Thời gian tải', 'LCP'], [
        ['Trang chủ', '94 → 16', '11,6 MB → 2,7 MB', '2101 → 326 ms', '2196 → 372 ms'],
        ['Danh sách', '85 → 20', '4,45 MB → 3,78 MB', '1332 → 245 ms', '980 → 220 ms'],
        ['Chi tiết', '85 → 16', '2,64 MB → 2,25 MB', '2957 → 274 ms', '1016 → 288 ms'],
    ], widths=[3, 3, 4, 3.2, 2.8])
    r.bullets([
        '**Tốc độ:** gộp CSS còn 3 tệp, JavaScript còn 2–3 tệp tải sau, ảnh ngoài màn hình tải trễ, ảnh có kích thước sẵn nên trang không giật.',
        '**Dễ tiếp cận:** độ tương phản chữ đạt mức AA, dùng được bằng bàn phím, nút bấm trên điện thoại tối thiểu 44 điểm, tôn trọng chế độ giảm chuyển động.',
        '**Tìm kiếm và chia sẻ:** tiêu đề, mô tả, địa chỉ chuẩn và dữ liệu có cấu trúc cho từng loại trang.',
        '**Bền:** xem món, tìm kiếm, thêm giỏ, đăng nhập vẫn chạy khi trình duyệt tắt JavaScript.',
        '**Bảo mật phía máy chủ web:** tệp cấu hình Apache bật nén, lưu đệm, chính sách nguồn nội dung (CSP) và các tiêu đề bảo mật; phần này chưa chạy thử trên Apache.',
    ])

    r.todo('tin tức, liên hệ, đánh giá món, nhập hàng và kiểm kho')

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
    r.todo('kiểm thử các mô-đun còn lại; kiểm thử trên nhiều trình duyệt và thiết bị')

    r.h2('3.4. Đánh giá hệ thống')
    r.todo('so sánh với Sapo và website của các chuỗi đồ ăn nhanh; khả năng mở rộng; các tiêu chuẩn bảo mật đã áp dụng; '
           'khả năng đa ngôn ngữ và tích hợp (viết sau khi hoàn thành hệ thống)')


def conclusion_and_references():
    r.h1('KẾT LUẬN')
    r.todo('quá trình làm việc, kết quả đạt được, hạn chế và hướng phát triển (viết sau khi hoàn thành hệ thống)')

    r.h1('TÀI LIỆU THAM KHẢO')
    r.p('Tiếng Anh', bold=True, align='left')
    for ref in (
        '[1] Martin Fowler, Patterns of Enterprise Application Architecture, Addison-Wesley, 2002.',
        '[2] Dick Hardt, The OAuth 2.0 Authorization Framework (RFC 6749), Internet Engineering Task Force, 2012.',
        '[3] OWASP Foundation, OWASP Top 10:2021, https://owasp.org/Top10/, 2021.',
        '[4] The PHP Group, PHP Manual, https://www.php.net/manual/, truy cập tháng 11/2026.',
    ):
        r.p(ref, align='left')
    r.p('Tài liệu trực tuyến của nhà cung cấp dịch vụ', bold=True, align='left')
    r.p('[5] Google, Using OAuth 2.0 to Access Google APIs, https://developers.google.com/identity/protocols/oauth2, truy cập tháng 11/2026.', align='left')
    r.todo('giáo trình, bài giảng của học phần và các tài liệu tiếng Việt nhóm đã dùng')

    r.h1('PHỤ LỤC')
    r.p('Mã nguồn: kho GitHub riêng của nhóm (tiem-an-vat-ngon-nhat-the-gioi).', align='left')
    r.p('Hướng dẫn cài đặt và chạy hệ thống: tệp README.md trong kho mã nguồn.', align='left')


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
