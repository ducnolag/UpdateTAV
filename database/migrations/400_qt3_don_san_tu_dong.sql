-- UC-3.3 Nhận đơn từ sàn tự động: các cột của đơn nhận qua API sàn (đơn sàn ghi tay ở UC-3.1 để mặc định).
--   via_api                 1: đơn do sàn gửi tới địa chỉ nhận đơn (webhook); 0: đơn web, đơn quầy, đơn sàn ghi tay
--   unmapped_count          số dòng món của sàn chưa ghép với món của tiệm (> 0: cờ cảnh báo để nhân viên ghép tay, TT-3.3 bước 14)
--   platform_ready_at       lúc nhân viên bấm "Sẵn sàng" (đã báo "đã sẵn sàng" cho sàn); không phải trạng thái đơn mới (D-82)
--   platform_late_cancel_at lúc sàn báo huỷ khi đơn ĐÃ hoàn tất: hệ thống không huỷ, chỉ ghi lại để chủ tiệm đối soát ở UC-3.2
ALTER TABLE orders
  ADD COLUMN via_api                 TINYINT(1) NOT NULL DEFAULT 0 AFTER external_code,
  ADD COLUMN unmapped_count          SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER via_api,
  ADD COLUMN platform_ready_at       DATETIME NULL AFTER delivered_at,
  ADD COLUMN platform_late_cancel_at DATETIME NULL AFTER platform_ready_at;
