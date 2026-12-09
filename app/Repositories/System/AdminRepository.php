<?php
namespace App\Repositories\System;

use App\Core\Database;

/** Phần dùng chung của các repository trang quản trị: giao dịch, mẫu LIKE, dấu hỏi cho IN (...). */
abstract class AdminRepository
{
    /**
     * Chạy nhiều câu lệnh trong một giao dịch: lỗi ở bất kỳ câu nào thì huỷ tất cả.
     * Trả về kết quả của $work để nơi gọi lấy được id vừa tạo.
     */
    public function transaction(callable $work)
    {
        $pdo = Database::pdo();
        if ($pdo->inTransaction()) {
            // Đã ở trong giao dịch của nơi gọi: chạy chung, để nơi gọi quyết định commit/rollback
            return $work();
        }
        $pdo->beginTransaction();
        try {
            $result = $work();
            $pdo->commit();
            return $result;
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    protected function lastInsertId(): int
    {
        return (int) Database::pdo()->lastInsertId();
    }

    protected function placeholders(array $values): string
    {
        return implode(',', array_fill(0, count($values), '?'));
    }

    /** Mẫu LIKE "chứa chuỗi này"; escape % và _ để người dùng không tự chèn được ký tự đại diện. */
    protected function likePattern(string $text): string
    {
        return '%' . addcslashes($text, '\\%_') . '%';
    }
}
