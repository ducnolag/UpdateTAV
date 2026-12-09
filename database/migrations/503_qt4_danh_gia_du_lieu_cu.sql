-- Dữ liệu cũ: trước đây mỗi món của một đơn có một đánh giá riêng. Gộp các đánh giá cũ của cùng một đơn thành MỘT đánh giá theo đơn
-- (số sao = trung bình làm tròn, nhận xét = nhận xét của đánh giá đầu tiên), rồi nối các dòng cũ vào đó.
-- Đánh giá cũ không vào danh sách cần xử lý (handle_status 'none'); đơn cũ đã được cộng điểm lúc hoàn tất nên không thưởng lại.
INSERT IGNORE INTO order_reviews (order_id, user_id, rating, comment, status, is_rereview, first_submitted_at, submitted_at, handle_status)
SELECT r.order_id,
       MIN(r.user_id),
       LEAST(5, GREATEST(1, ROUND(AVG(r.rating)))),
       (SELECT r2.comment FROM reviews r2 WHERE r2.order_id = r.order_id AND r2.order_review_id IS NULL ORDER BY r2.id LIMIT 1),
       IF(MAX(r.is_visible) = 1, 'visible', 'hidden'),
       0,
       MIN(r.created_at),
       MIN(r.created_at),
       'none'
  FROM reviews r
 WHERE r.order_review_id IS NULL
 GROUP BY r.order_id;

UPDATE reviews r
  JOIN order_reviews o ON o.order_id = r.order_id
   SET r.order_review_id = o.id
 WHERE r.order_review_id IS NULL;
