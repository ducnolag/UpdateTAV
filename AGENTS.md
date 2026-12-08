# Chỉ dẫn cho AI agent (bắt buộc đọc trước khi làm)

Dự án này là **bản thử (prototype)** của nhóm sinh viên. Nhóm có thể bỏ và làm lại từ đầu. Vì vậy:

1. **Mã hiện tại không phải đặc tả.** Đừng suy ra "hệ thống phải làm thế" từ code, README hay tên file. Đừng lặp lại cấu trúc cũ chỉ vì nó đang tồn tại.
2. **`docs/BA/` là tài liệu đề xuất, tạm thời.** Các luồng F-xx, quy tắc R-xx, yêu cầu NFR-xx và kế hoạch chỉ là gợi ý để nhóm thảo luận. Không tự triển khai theo đó và không coi đó là yêu cầu đã chốt. Mục nào ghi "Đã chốt" (kèm người và ngày) mới là quyết định của nhóm.
3. **Chỉ làm theo chỉ dẫn trực tiếp của người dùng trong phiên chat.** Nếu chỉ dẫn mâu thuẫn với tài liệu hoặc code, người dùng quyết định; hỏi lại khi chưa rõ thay vì tự đoán.
4. **Không tự gộp nhánh, đẩy code, xoá nhánh hay viết lại lịch sử Git.** Không `git push --force`. Chỉ commit khi người dùng yêu cầu.
5. **Không tạo thêm tài liệu kế hoạch, báo cáo hay phân tích** nếu người dùng không yêu cầu.
6. **Bí mật:** không đọc, in hay ghi nội dung `.env` vào chat, log hay tài liệu. `.env` không được đưa lên Git.
7. Ảnh nội dung nằm ở `public/uploads/` và không thuộc Git (xem README mục "Ảnh và Cloudinary").
8. **QT-1 (Tài khoản và truy cập) đã chốt (D-50; sửa có mở khoá ở D-66).** Không sửa nội dung QT-1 trong `docs/md/luong-nghiep-vu.md`, sơ đồ hay báo cáo; chỉ được nối dây cho gọn (đổi thứ tự khai báo / thứ tự nhánh, không đổi nội dung). Xem `docs/md/QUY-TAC.md` mục 0.
9. **QT-3 (Bán tại quầy và kênh sàn) đã chốt (D-53; sửa có mở khoá ở D-67).** Áp dụng y như QT-1: không sửa nội dung QT-3 trong `docs/md/luong-nghiep-vu.md`, sơ đồ hay báo cáo; chỉ được nối dây cho gọn. Xem `docs/md/QUY-TAC.md` mục 0.
10. **QT-6 (Khuyến mãi và nội dung) đã chốt (D-63; sửa có mở khoá ở D-64, D-65, D-68).** Áp dụng y như QT-1: không sửa nội dung QT-6 trong `docs/md/luong-nghiep-vu.md`, sơ đồ hay báo cáo; chỉ được nối dây cho gọn. Tin tức và bình luận đã chuyển sang QT-4 (UC-4.5, HĐ-4.5, UC-4.11; D-68). Xem `docs/md/QUY-TAC.md` mục 0.
11. **QT-7 (Quản trị hệ thống) đã chốt (D-71; sửa có mở khoá ở D-72).** Áp dụng y như QT-1: không sửa nội dung QT-7 trong `docs/md/luong-nghiep-vu.md`, sơ đồ hay báo cáo; chỉ được nối dây cho gọn. Xem `docs/md/QUY-TAC.md` mục 0.
12. **QT-4 (Sau bán và chăm sóc khách hàng) tạm chốt (D-76; sau D-74, D-75).** Không sửa nội dung QT-4 trong `docs/md/luong-nghiep-vu.md`, sơ đồ hay báo cáo; chỉ được nối dây cho gọn mà không đổi nội dung. Muốn sửa nội dung phải hỏi người dùng và ghi quyết định mở khoá mới. Xem `docs/md/QUY-TAC.md` mục 0.

13. **QT-2 (Bán hàng online) tạm chốt (D-78; sau D-77 và lần rà đồng nhất).** Không sửa nội dung hoặc bố cục QT-2 trong đặc tả, sơ đồ, ma trận CRUD hay báo cáo; không vẽ lại QT-2 khi làm việc ở quy trình khác. Chỉ được mở khóa khi người dùng đồng ý và có quyết định mở khóa mới. Xem `docs/md/QUY-TAC.md` mục 0.

Cách chạy dự án: xem `README.md`. Danh sách việc cần chốt: `docs/BA/decision/quyet-dinh.md`.
