-- UC-4.1 bước 8: mỗi dòng reviews (đánh giá hiện ở MỘT món) là bản chiếu của một đánh giá theo đơn (order_reviews).
-- Dòng cũ chưa có order_review_id được nối ở migration 503. Xoá đánh giá theo đơn thì các bản chiếu bị xoá theo.
ALTER TABLE reviews
  ADD COLUMN order_review_id INT UNSIGNED NULL AFTER order_id,
  ADD INDEX idx_reviews_order_review (order_review_id),
  ADD CONSTRAINT fk_reviews_order_review FOREIGN KEY (order_review_id) REFERENCES order_reviews(id) ON DELETE CASCADE;
