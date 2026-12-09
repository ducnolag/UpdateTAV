"""Sinh sơ đồ lớp nghiệp vụ toàn hệ thống (một trang, UML rút gọn, tiếng Việt) theo D-94.

Dùng (ở thư mục gốc repo):
  python docs/md/cong-cu/so_do_lop.py
      -> docs/business/process/_chung/so-do-lop-nghiep-vu-he-thong.drawio

Mỗi lớp: tên tiếng Việt, tên bảng tblXxx (để đối chiếu sơ đồ tuần tự và ma trận CRUD),
thuộc tính chính, phương thức nghiệp vụ gom từ các sơ đồ tuần tự. Bội số lấy theo khoá ngoại
của schema bản thử; nét đứt là liên hệ theo luồng nghiệp vụ, chưa chốt bội số.
"""
import html
from pathlib import Path
from xml.etree import ElementTree

ROOT = Path(__file__).resolve().parents[3]
OUT = ROOT / "docs/business/process/_chung/so-do-lop-nghiep-vu-he-thong.drawio"

# mã bảng: (tên lớp, [thuộc tính], [phương thức]); bảng có dấu * chưa có trong schema bản thử.
LOP = {
    "tblPendingRegistrations": ("Đăng ký chờ kích hoạt*", [
        "họ tên: chuỗi", "email: chuỗi", "mật khẩu đã băm: chuỗi", "mã kích hoạt đã băm: chuỗi",
        "hạn kích hoạt: ngày giờ", "đã dùng: logic"], [
        "đếm thư đã gửi trong giờ()", "lưu yêu cầu chờ kích hoạt()", "tìm yêu cầu còn hạn()", "đánh dấu đã dùng()"]),
    "tblLoginAttempts": ("Lần đăng nhập sai", [
        "mã: số", "email: chuỗi", "địa chỉ IP: chuỗi", "thời điểm: ngày giờ"], [
        "đếm lần sai theo IP, email()", "ghi một lần sai()", "xoá lần sai cũ()"]),
    "tblUserIdentities": ("Liên kết Google", [
        "mã: số", "mã tài khoản: số", "nhà cung cấp: liệt kê", "mã người dùng Google: chuỗi"], [
        "tìm liên kết()", "tạo liên kết()"]),
    "tblPasswordResets": ("Mã đặt lại mật khẩu", [
        "mã: số", "mã tài khoản: số", "mã đã băm: chuỗi", "số lần nhập sai: số", "hạn dùng: ngày giờ"], [
        "đếm mã đã gửi trong giờ()", "tạo mã mới, huỷ mã cũ()", "kiểm tra mã()", "huỷ mã đã dùng()"]),
    "tblActivityLogs": ("Nhật ký thao tác", [
        "mã: số", "mã người làm: số", "hành động: chuỗi", "đối tượng: chuỗi", "thời điểm: ngày giờ"], [
        "ghi nhật ký()"]),
    "tblApiTokens": ("Khoá API*", [
        "khoá đã băm: chuỗi", "quyền: chuỗi", "hạn dùng: ngày giờ", "đã thu hồi: logic", "lần dùng gần nhất: ngày giờ"], [
        "tìm khoá theo mã băm()", "ghi lần dùng gần nhất()"]),
    "tblSettings": ("Cấu hình", [
        "khoá: chuỗi", "giá trị: văn bản"], [
        "lấy giá trị cấu hình()"]),
    "tblUsers": ("Tài khoản", [
        "mã: số", "họ tên: chuỗi", "email: chuỗi", "vai trò: liệt kê", "trạng thái: liệt kê", "điểm: số"], [
        "tìm theo email()", "tạo tài khoản khách()", "khoá, mở khoá đăng nhập()", "cộng, trừ điểm()",
        "cộng chi tiêu, xếp lại hạng()"]),
    "tblCartItems": ("Dòng giỏ hàng", [
        "mã: số", "mã tài khoản: số", "mã món: số", "lựa chọn: chuỗi", "số lượng: số"], [
        "thêm vào giỏ()", "gộp giỏ khi đăng nhập()", "lấy dòng đã chọn()", "xoá dòng đã đặt()"]),
    "tblUserCoupons": ("Ví mã của khách", [
        "mã: số", "mã tài khoản: số", "mã giảm giá: số", "đơn đã dùng: số"], [
        "thêm mã vào ví()", "trả mã về ví()", "đếm mã đã đổi, đã tặng()", "giữ, huỷ mã chờ đánh giá lại()"]),
    "tblPointTransactions": ("Sổ điểm", [
        "mã: số", "mã tài khoản: số", "mã đơn: số", "số điểm: số", "lý do: chuỗi"], [
        "ghi sổ điểm()"]),
    "tblContacts": ("Liên hệ", [
        "mã: số", "họ tên: chuỗi", "email: chuỗi", "nội dung: văn bản", "trạng thái: liệt kê"], [
        "lưu tin liên hệ mới()", "chuyển sang đã xử lý()"]),
    "tblCustomerEmails": ("Email chăm sóc khách*", [
        "người gửi: số", "người nhận: chuỗi", "tiêu đề: chuỗi", "nội dung: văn bản", "trạng thái: liệt kê"], [
        "đếm thư đã gửi trong giờ()", "lưu nháp()", "lưu thư vào lịch sử()"]),
    "tblCoupons": ("Mã giảm giá", [
        "mã: số", "mã code: chuỗi", "loại: liệt kê", "giá trị: số", "điểm để đổi: số", "hiệu lực: ngày giờ"], [
        "kiểm tra và giữ lượt()", "trả lượt()", "lấy mã đổi được()", "kiểm tra còn hiệu lực()"]),
    "tblOrders": ("Đơn hàng", [
        "mã: số", "mã đơn: chuỗi", "mã khách: số", "kênh bán: số", "tổng tiền: số", "trạng thái: liệt kê"], [
        "tạo đơn()", "xác nhận đơn()", "huỷ đơn kèm lý do()", "chuyển trạng thái đơn()", "hoàn tất đơn()"]),
    "tblOrderStatusHistory": ("Lịch sử trạng thái đơn", [
        "mã: số", "mã đơn: số", "trạng thái: chuỗi", "người đổi: số", "ghi chú: chuỗi"], [
        "ghi lịch sử trạng thái()"]),
    "tblPayments": ("Thanh toán", [
        "mã: số", "mã đơn: số", "phương thức: liệt kê", "số tiền: số", "trạng thái: liệt kê", "người xác nhận: số"], [
        "tạo yêu cầu thanh toán()", "ghi đã thanh toán()", "kiểm tra còn hiệu lực()"]),
    "tblBankTransactions": ("Giao dịch ngân hàng", [
        "mã: số", "mã giao dịch: chuỗi", "số tiền: số", "nội dung: chuỗi", "mã thanh toán: số"], [
        "lưu giao dịch chưa có()", "đánh dấu chưa khớp()"]),
    "tblMailQueue": ("Thư chờ gửi*", [
        "đơn hàng: số", "người nhận: chuỗi", "nội dung biên nhận: văn bản", "trạng thái gửi: liệt kê"], [
        "xếp thư vào hàng chờ()", "lấy thư chờ gửi()", "đánh dấu đã gửi, bỏ thư()"]),
    "tblProducts": ("Món", [
        "mã: số", "mã danh mục: số", "tên món: chuỗi", "giá: số", "trạng thái: liệt kê", "số suất còn: số"], [
        "kiểm tra còn bán, trừ suất()", "trả suất()", "tính lại điểm món()", "cập nhật giá, trạng thái()"]),
    "tblOrderItems": ("Dòng đơn hàng", [
        "mã: số", "mã đơn: số", "mã món: số", "tên món: chuỗi", "đơn giá: số", "số lượng: số"], [
        "lưu dòng món()", "lấy món của đơn()", "đếm suất đã mua trong đợt()"]),
    "tblReviews": ("Đánh giá", [
        "mã: số", "mã món: số", "mã khách: số", "mã đơn: số", "số sao: số", "đang hiện: logic"], [
        "lưu đánh giá()", "hiện, ẩn đánh giá()", "mở đánh giá lại()", "ghi lần liên hệ()"]),
    "tblFlashSaleItems": ("Món flash sale*", [
        "món: số", "giá flash sale: số", "tổng số suất: số", "số suất đã giữ: số", "thời gian áp dụng: ngày giờ"], [
        "giữ suất()", "trả suất()"]),
    "tblChannelProductMaps": ("Ghép món sàn*", [
        "kênh sàn: số", "mã món trên sàn: chuỗi", "món của tiệm: số"], [
        "đối chiếu món sàn()"]),
    "tblCodHandoverOrders": ("Đơn trong phiếu bàn giao*", [
        "phiếu bàn giao: số", "đơn COD: số", "số tiền: số"], [
        "loại đơn đã bàn giao()", "ghi đơn vào phiếu()"]),
    "tblCodHandovers": ("Phiếu bàn giao COD*", [
        "người giao: số", "người nhận: số", "thời điểm: ngày giờ", "chênh lệch: số"], [
        "ghi phiếu bàn giao()"]),
    "tblIngredients": ("Nguyên liệu", [
        "mã: số", "tên: chuỗi", "đơn vị: chuỗi", "tồn kho: số thực", "tồn tối thiểu: số thực", "giá vốn: số"], [
        "kiểm tra còn tồn tại()", "cộng, trừ tồn, tính giá vốn()"]),
    "tblStockMovements": ("Sổ kho", [
        "mã: số", "mã nguyên liệu: số", "loại: liệt kê", "số lượng: số thực", "chứng từ: liệt kê", "người làm: số"], [
        "kiểm tra đơn đã trừ kho()", "ghi xuất theo định mức()", "ghi nhập, điều chỉnh()"]),
    "tblPurchaseRequests": ("Yêu cầu nhập hàng*", [
        "người lập: số", "nguyên liệu: số", "số lượng cần nhập: số thực", "lý do: chuỗi", "trạng thái duyệt: liệt kê"], [
        "lấy yêu cầu đã duyệt()"]),
    "tblSuppliers": ("Nhà cung cấp", [
        "mã: số", "tên: chuỗi", "điện thoại: chuỗi", "địa chỉ: chuỗi"], [
        "lấy nhà cung cấp()"]),
    "tblStockReceipts": ("Phiếu nhập hàng*", [
        "yêu cầu nhập hàng: số", "người lập: số", "nhà cung cấp: số", "thời điểm nhập: ngày giờ", "trạng thái duyệt: liệt kê"], [
        "lưu phiếu nhập()"]),
    "tblStockReceiptItems": ("Dòng phiếu nhập*", [
        "phiếu nhập: số", "nguyên liệu: số", "số lượng: số thực", "đơn giá nhập: số"], [
        "lưu dòng nguyên liệu()"]),
    "tblChangeRequests": ("Yêu cầu thay đổi kho*", [
        "loại yêu cầu: liệt kê", "người lập: số", "dữ liệu trước, sau: văn bản", "trạng thái: liệt kê",
        "người duyệt: số", "lý do từ chối: chuỗi"], [
        "tạo yêu cầu chờ duyệt()", "lấy yêu cầu chờ duyệt()", "duyệt, từ chối()"]),
    "tblNotifications": ("Thông báo*", [
        "người nhận: số", "kết quả duyệt: liệt kê", "lý do từ chối: chuỗi"], [
        "báo kết quả duyệt()"]),
}

# Cột trình bày (trái sang phải), mỗi cột từ trên xuống.
COT = [
    ["tblPendingRegistrations", "tblLoginAttempts", "tblUserIdentities", "tblPasswordResets",
     "tblActivityLogs", "tblApiTokens", "tblSettings", "tblContacts", "tblCustomerEmails"],
    ["tblUsers", "tblCartItems", "tblUserCoupons", "tblPointTransactions", "tblReviews", "tblProducts",
     "tblFlashSaleItems", "tblChannelProductMaps"],
    ["tblCoupons", "tblOrders", "tblOrderItems", "tblOrderStatusHistory", "tblPayments", "tblBankTransactions",
     "tblMailQueue"],
    ["tblIngredients", "tblStockMovements", "tblPurchaseRequests", "tblSuppliers", "tblStockReceipts",
     "tblStockReceiptItems", "tblChangeRequests", "tblNotifications", "tblCodHandoverOrders", "tblCodHandovers"],
]

# (lớp một, lớp nhiều, bội số đầu một, bội số đầu nhiều); None = nét đứt, chưa chốt bội số.
QUAN_HE = [
    ("tblUsers", "tblUserIdentities", "1", "0..*"),
    ("tblUsers", "tblPasswordResets", "1", "0..*"),
    ("tblUsers", "tblCartItems", "1", "0..*"),
    ("tblProducts", "tblCartItems", "1", "0..*"),
    ("tblUsers", "tblOrders", "0..1", "0..*"),
    ("tblCoupons", "tblOrders", "0..1", "0..*"),
    ("tblOrders", "tblOrderItems", "1", "0..*"),
    ("tblProducts", "tblOrderItems", "0..1", "0..*"),
    ("tblOrders", "tblOrderStatusHistory", "1", "0..*"),
    ("tblUsers", "tblOrderStatusHistory", "0..1", "0..*"),
    ("tblOrders", "tblPayments", "1", "0..*"),
    ("tblUsers", "tblPayments", "0..1", "0..*"),
    ("tblPayments", "tblBankTransactions", "0..1", "0..*"),
    ("tblUsers", "tblUserCoupons", "1", "0..*"),
    ("tblCoupons", "tblUserCoupons", "1", "0..*"),
    ("tblOrders", "tblUserCoupons", "0..1", "0..*"),
    ("tblUsers", "tblPointTransactions", "1", "0..*"),
    ("tblOrders", "tblPointTransactions", "0..1", "0..*"),
    ("tblProducts", "tblReviews", "1", "0..*"),
    ("tblUsers", "tblReviews", "1", "0..*"),
    ("tblOrders", "tblReviews", "1", "0..*"),
    ("tblIngredients", "tblStockMovements", "1", "0..*"),
    ("tblUsers", "tblStockMovements", "0..1", "0..*"),
    ("tblUsers", "tblActivityLogs", "0..1", "0..*"),
    ("tblOrders", "tblMailQueue", None, None),
    ("tblOrders", "tblCodHandoverOrders", None, None),
    ("tblCodHandovers", "tblCodHandoverOrders", None, None),
    ("tblProducts", "tblChannelProductMaps", None, None),
    ("tblProducts", "tblFlashSaleItems", None, None),
    ("tblSuppliers", "tblStockReceipts", None, None),
    ("tblPurchaseRequests", "tblStockReceipts", None, None),
    ("tblStockReceipts", "tblStockReceiptItems", None, None),
    ("tblIngredients", "tblStockReceiptItems", None, None),
    ("tblIngredients", "tblPurchaseRequests", None, None),
    ("tblStockReceipts", "tblChangeRequests", None, None),
    ("tblChangeRequests", "tblNotifications", None, None),
]

CHU = "fontFamily=Times New Roman;fontColor=#000000;"
CO, DONG = 11, 13        # cỡ chữ, chiều cao một dòng
DAU = 28                   # chiều cao ô tên lớp
KHE_Y = 16                 # khe dọc giữa hai lớp
NHAN = 18                  # chỗ ghi bội số ở mép khe
LAN = 5                    # khoảng cách hai đường chạy song song


def do_rong():
    """Bề rộng mỗi cột theo dòng chữ dài nhất (đo bằng phông Times New Roman)."""
    import pymupdf
    thuong = pymupdf.Font(fontfile="C:/Windows/Fonts/times.ttf")
    dam = pymupdf.Font(fontfile="C:/Windows/Fonts/timesbd.ttf")
    out = []
    for cot in COT:
        w = 0
        for t in cot:
            ten, tt, pt = LOP[t]
            w = max([w, dam.text_length(ten, fontsize=CO + 1)] + [thuong.text_length("+" + a, fontsize=CO) for a in tt + pt])
        out.append(int(w + 16))
    return out


def chia_lan(doan):
    """Xếp các đoạn dọc [y1, y2] vào ít làn nhất, hai đoạn cùng làn không chồng nhau."""
    lan = []
    gan = {}
    for k, y1, y2 in sorted(doan, key=lambda d: d[1]):
        for i, cuoi in enumerate(lan):
            if y1 > cuoi + 10:
                lan[i] = y2; gan[k] = i
                break
        else:
            lan.append(y2); gan[k] = len(lan) - 1
    return gan, len(lan)


def main():
    assert sorted(LOP) == sorted(t for c in COT for t in c), "COT phải chứa đúng mọi lớp"
    cot_cua = {t: i for i, c in enumerate(COT) for t in c}
    hang_cua = {t: j for c in COT for j, t in enumerate(c)}
    rong = do_rong()
    n = len(COT)

    # Kích thước và toạ độ dọc của từng lớp.
    cao, top = {}, {}
    for cot in COT:
        y = 0
        for t in cot:
            _, tt, pt = LOP[t]
            cao[t] = DAU + len(tt) * DONG + 8 + len(pt) * DONG + 8
            top[t] = y
            y += cao[t] + KHE_Y

    # Phân loại quan hệ: thẳng (cùng cột, liền nhau), khe (qua một khe), hành lang (đi vòng phía trên).
    # Khe g nằm bên phải cột g (khe n-1 là lề phải, khe -1 là lề trái).
    tuyen, cong = [], {}
    for k, (a, b, ma, mb) in enumerate(QUAN_HE):
        ca, cb = cot_cua[a], cot_cua[b]
        if ca == cb and abs(hang_cua[a] - hang_cua[b]) == 1:
            tuyen.append((k, "thang", None, None))
            continue
        if ca == cb:
            g = ca if ca < n - 1 else ca
            pa = pb = "phai"
            tuyen.append((k, "khe", g, None))
        elif abs(ca - cb) == 1:
            g = min(ca, cb)
            pa = "phai" if ca < cb else "trai"
            pb = "trai" if ca < cb else "phai"
            tuyen.append((k, "khe", g, None))
        else:
            pa = "phai" if ca < cb else "trai"
            pb = "trai" if ca < cb else "phai"
            ga = ca if ca < cb else ca - 1
            gb = cb - 1 if ca < cb else cb
            tuyen.append((k, "hanh-lang", ga, gb))
        cong.setdefault((a, pa), []).append(k)
        cong.setdefault((b, pb), []).append(k)

    # Toạ độ cổng trên mỗi cạnh lớp: dàn đều, xếp theo vị trí đầu kia để ít cắt nhau.
    def dau_kia(k, t):
        a, b, *_ = QUAN_HE[k]
        o = b if t == a else a
        kieu = next(x for x in tuyen if x[0] == k)[1]
        return -1e6 if kieu == "hanh-lang" else top[o] + cao[o] / 2
    cy = {}
    for (t, canh), ds in cong.items():
        ds.sort(key=lambda k: dau_kia(k, t))
        y0, y1 = top[t] + 10, top[t] + cao[t] - 10
        buoc = min(16, (y1 - y0) / max(1, len(ds)))
        for i, k in enumerate(ds):
            cy[(k, t)] = y0 + buoc * (i + 0.5) if len(ds) > 1 else top[t] + DAU / 2

    # Làn trong từng khe.
    doan = {}
    for k, kieu, ga, gb in tuyen:
        a, b, *_ = QUAN_HE[k]
        if kieu == "khe":
            y1, y2 = sorted((cy[(k, a)], cy[(k, b)]))
            doan.setdefault(ga, []).append(((k, 0), y1, y2))
        elif kieu == "hanh-lang":
            doan.setdefault(ga, []).append(((k, 0), -100, cy[(k, a)]))
            doan.setdefault(gb, []).append(((k, 1), -100, cy[(k, b)]))
    lan, so_lan = {}, {}
    for g, ds in doan.items():
        gan, m = chia_lan(ds)
        lan.update({(g, kk): v for kk, v in gan.items()})
        so_lan[g] = m

    # Toạ độ ngang: cột và khe.
    x_cot, x_khe, x = [], {}, 0
    for g in range(-1, n):
        if g >= 0:
            x_cot.append(x); x += rong[g]
        m = so_lan.get(g, 0)
        x_khe[g] = x
        x += (2 * NHAN + m * LAN) if m else (40 if 0 <= g < n - 1 else 0)
    tong_rong = x

    def x_lan(g, kk):
        return x_khe[g] + NHAN + lan[(g, kk)] * LAN + LAN / 2

    xml = ElementTree.Element("mxfile", host="app.diagrams.net", type="device")
    dia = ElementTree.SubElement(xml, "diagram", id="lop", name="Sơ đồ lớp toàn hệ thống")
    model = ElementTree.SubElement(dia, "mxGraphModel", grid="0", page="0")
    root = ElementTree.SubElement(model, "root")
    ElementTree.SubElement(root, "mxCell", id="0")
    ElementTree.SubElement(root, "mxCell", id="1", parent="0")

    def cell(key, value, style, x, y, w, h):
        c = ElementTree.SubElement(root, "mxCell", id=key, value=value, style=style, vertex="1", parent="1")
        ElementTree.SubElement(c, "mxGeometry", x=str(round(x, 1)), y=str(round(y, 1)), width=str(round(w, 1)),
                               height=str(round(h, 1)), **{"as": "geometry"})

    nhan_style = f"text;html=1;{CHU}fontSize={CO - 1};align=center;verticalAlign=middle;spacing=0;"
    o = ("whiteSpace=wrap;html=1;rounded=0;strokeColor=#000000;strokeWidth=1;fillColor=#ffffff;"
         f"{CHU}fontSize={CO};align=left;verticalAlign=middle;spacing=0;spacingLeft=5;")
    # Vẽ đường trước để khung lớp nằm đè lên.
    hanh_lang = 0
    for k, kieu, ga, gb in tuyen:
        a, b, ma, mb = QUAN_HE[k]
        ca, cb = cot_cua[a], cot_cua[b]
        if kieu == "thang":
            tren, duoi = (a, b) if top[a] < top[b] else (b, a)
            xc = x_cot[ca] + rong[ca] / 2
            pts = [(xc, top[tren] + cao[tren]), (xc, top[duoi])]
            nhan = {tren: (xc - 12, top[tren] + cao[tren] + 7), duoi: (xc + 14, top[duoi] - 7)}
        else:
            def canh_x(t, phai):
                c = cot_cua[t]
                return x_cot[c] + rong[c] if phai else x_cot[c]
            if kieu == "khe":
                phai_a = (ca < cb) or ca == cb
                phai_b = (cb < ca) or ca == cb
                xl = x_lan(ga, (k, 0))
                pa = (canh_x(a, phai_a), cy[(k, a)]); pb = (canh_x(b, phai_b), cy[(k, b)])
                pts = [pa, (xl, pa[1]), (xl, pb[1]), pb]
            else:
                phai_a, phai_b = ca < cb, cb < ca
                yh = -14 - hanh_lang * LAN; hanh_lang += 1
                xa, xb = x_lan(ga, (k, 0)), x_lan(gb, (k, 1))
                pa = (canh_x(a, phai_a), cy[(k, a)]); pb = (canh_x(b, phai_b), cy[(k, b)])
                pts = [pa, (xa, pa[1]), (xa, yh), (xb, yh), (xb, pb[1]), pb]
            nhan = {a: (pa[0] + (NHAN / 2 if phai_a else -NHAN / 2), pa[1] - 6),
                    b: (pb[0] + (NHAN / 2 if phai_b else -NHAN / 2), pb[1] - 6)}
        net = "dashed=1;" if ma is None else ""
        e = ElementTree.SubElement(root, "mxCell", id=f"qh{k}", value="", edge="1", parent="1",
                                   style="edgeStyle=none;rounded=0;html=1;endArrow=none;startArrow=none;"
                                         f"strokeColor=#000000;strokeWidth=0.8;jumpStyle=none;{net}")
        geo = ElementTree.SubElement(e, "mxGeometry", relative="1", **{"as": "geometry"})
        ElementTree.SubElement(geo, "mxPoint", x=str(round(pts[0][0], 1)), y=str(round(pts[0][1], 1)), **{"as": "sourcePoint"})
        ElementTree.SubElement(geo, "mxPoint", x=str(round(pts[-1][0], 1)), y=str(round(pts[-1][1], 1)), **{"as": "targetPoint"})
        arr = ElementTree.SubElement(geo, "Array", **{"as": "points"})
        for px, py in pts[1:-1]:
            ElementTree.SubElement(arr, "mxPoint", x=str(round(px, 1)), y=str(round(py, 1)))
        for t, txt in ((a, ma), (b, mb)):
            if txt:
                lx, ly = nhan[t]
                cell(f"qh{k}-{t}", txt, nhan_style, lx - 12, ly - 5, 24, 10)

    for i, cot in enumerate(COT):
        for t in cot:
            ten, tt, pt = LOP[t]
            x, y, w = x_cot[i], top[t], rong[i]
            h1, h2 = len(tt) * DONG + 8, len(pt) * DONG + 8
            cell(f"{t}-ten", f"<b>{html.escape(ten)}</b><br><i style=\"font-size:9px\">{t}</i>",
                 f"whiteSpace=wrap;html=1;rounded=0;strokeColor=#000000;strokeWidth=1;fillColor=#ffffff;{CHU}"
                 f"fontSize={CO + 1};align=center;verticalAlign=middle;spacing=0;", x, y, w, DAU)
            dong = f'<div style="line-height:{DONG}px">' + "{}</div>"
            cell(f"{t}-tt", dong.format("<br>".join("+" + html.escape(a) for a in tt)), o, x, y + DAU, w, h1)
            cell(f"{t}-pt", dong.format("<br>".join("+" + html.escape(a) for a in pt)), o, x, y + DAU + h1, w, h2)

    day = max(top[t] + cao[t] for t in LOP) + 12
    cell("chu-giai", "Nét liền: liên kết theo khoá ngoại, ghi bội số ở hai đầu. Nét đứt: liên hệ theo luồng nghiệp vụ, "
         "chưa chốt bội số. Dấu *: chưa có bảng tương ứng trong lược đồ dữ liệu bản thử. Dòng chữ nghiêng dưới tên lớp là "
         "tên bảng dùng trong sơ đồ tuần tự và ma trận CRUD.",
         f"text;whiteSpace=wrap;html=1;{CHU}fontSize={CO};align=left;verticalAlign=top;", 0, day, tong_rong, 30)
    ElementTree.indent(xml, space="  ")
    ElementTree.ElementTree(xml).write(OUT, encoding="utf-8", xml_declaration=True)
    H = day + 30 + 14 + hanh_lang * LAN
    co_in = CO * min(467 / tong_rong, 680 / H)
    print(f"{len(LOP)} lớp, {len(QUAN_HE)} quan hệ, khổ {tong_rong:.0f}x{H:.0f}, chữ in A4 dọc ~{co_in:.1f}pt -> {OUT}")


if __name__ == "__main__":
    main()
