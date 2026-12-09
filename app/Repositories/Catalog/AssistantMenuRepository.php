<?php
namespace App\Repositories\Catalog;

use App\Core\Database;
use App\Models\Product;

/**
 * Tìm món cho trợ lý gợi ý món (UC-2.10). Khác trang thực đơn: trợ lý CHỈ gợi ý món đang bán
 * (không ẩn, không "Tạm hết", danh mục đang bật) và lọc được theo khoảng giá ("dưới 40k").
 */
class AssistantMenuRepository
{
    /** Món đang bán: trạng thái 'available' và danh mục đang bật. */
    private const ON_SALE = "p.status = 'available' AND c.is_active = 1";

    /**
     * Món đang bán khớp mọi từ khoá (trong tên món, mô tả hoặc tên danh mục) và khoảng giá; món có tên chứa
     * nguyên cụm từ đứng trước, rồi tới món bán chạy.
     *
     * @param string[] $terms
     * @param array{min: ?int, minInclusive: bool, max: ?int, maxInclusive: bool}|null $price
     * @return Product[]
     */
    public function search(array $terms, ?array $price, int $limit): array
    {
        [$where, $params] = $this->filter($terms, $price);
        $orderBy = 'p.sold_count DESC, p.id';
        if ($terms) {
            // Xếp trước: tên món có nguyên cụm từ đứng thành từ riêng ("trà" khớp "Trà đào" trước "Bánh tráng"),
            // rồi món thuộc danh mục có tên khớp ("uống" -> danh mục Đồ Uống), rồi tên món chứa cụm từ
            $phrase   = implode(' ', $terms);
            $orderBy  = "(CONCAT(' ', p.name, ' ') LIKE ?) DESC, (c.name LIKE ?) DESC, (p.name LIKE ?) DESC, " . $orderBy;
            $params[] = '% ' . addcslashes($phrase, '\\%_') . ' %';
            $params[] = $this->likePattern($phrase);
            $params[] = $this->likePattern($phrase);
        }
        $params[] = $limit;

        $rows = Database::run(
            "SELECT p.*
               FROM products p JOIN categories c ON c.id = p.category_id
              WHERE $where
              ORDER BY $orderBy
              LIMIT ?",
            $params
        )->fetchAll();
        return array_map([Product::class, 'fromRow'], $rows);
    }

    /** Tổng số món đang bán khớp từ khoá và khoảng giá. */
    public function count(array $terms, ?array $price): int
    {
        [$where, $params] = $this->filter($terms, $price);
        return (int) Database::run(
            "SELECT COUNT(*) FROM products p JOIN categories c ON c.id = p.category_id WHERE $where",
            $params
        )->fetchColumn();
    }

    /**
     * Món đang bán có TÊN chứa ít nhất $minMatches từ trong $terms (và đúng khoảng giá); món khớp nhiều từ đứng trước.
     * Dùng khi không món nào chứa đủ mọi từ của câu hỏi.
     *
     * @param string[] $terms
     * @param array{min: ?int, minInclusive: bool, max: ?int, maxInclusive: bool}|null $price
     * @return Product[]
     */
    public function searchByName(array $terms, ?array $price, int $limit, int $minMatches): array
    {
        if (!$terms) {
            return [];
        }
        [$where, $whereParams] = $this->filter([], $price);
        $score  = implode(' + ', array_fill(0, count($terms), '(p.name LIKE ?)'));
        $params = array_map([$this, 'likePattern'], $terms);

        $rows = Database::run(
            "SELECT p.*, ($score) AS match_score
               FROM products p JOIN categories c ON c.id = p.category_id
              WHERE $where
             HAVING match_score >= ?
              ORDER BY match_score DESC, p.sold_count DESC, p.id
              LIMIT ?",
            array_merge($params, $whereParams, [$minMatches, $limit])
        )->fetchAll();
        return array_map([Product::class, 'fromRow'], $rows);
    }

    /** @return Product[] Các món bán chạy nhất đang bán. */
    public function bestSellers(int $limit): array
    {
        $rows = Database::run(
            'SELECT p.*
               FROM products p JOIN categories c ON c.id = p.category_id
              WHERE ' . self::ON_SALE . '
              ORDER BY p.sold_count DESC, p.id
              LIMIT ?',
            [$limit]
        )->fetchAll();
        return array_map([Product::class, 'fromRow'], $rows);
    }

    /** @return array{0: string, 1: array} [chuỗi điều kiện WHERE, tham số] */
    private function filter(array $terms, ?array $price): array
    {
        $where  = [self::ON_SALE];
        $params = [];
        foreach ($terms as $term) {
            $like    = $this->likePattern($term);
            $where[] = '(p.name LIKE ? OR p.description LIKE ? OR c.name LIKE ?)';
            array_push($params, $like, $like, $like);
        }
        if ($price !== null && $price['min'] !== null) {
            $where[]  = $price['minInclusive'] ? 'p.price >= ?' : 'p.price > ?';
            $params[] = $price['min'];
        }
        if ($price !== null && $price['max'] !== null) {
            $where[]  = $price['maxInclusive'] ? 'p.price <= ?' : 'p.price < ?';
            $params[] = $price['max'];
        }
        return [implode(' AND ', $where), $params];
    }

    /** Mẫu LIKE "chứa chuỗi này"; escape % và _ để người dùng không tự chèn được ký tự đại diện. */
    private function likePattern(string $text): string
    {
        return '%' . addcslashes($text, '\\%_') . '%';
    }
}
