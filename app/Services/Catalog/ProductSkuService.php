<?php
namespace App\Services\Catalog;

use App\Core\ValidationException;
use App\Repositories\Catalog\AdminProductRepository;

/**
 * Mã món (SKU, cột products.sku): mã riêng, duy nhất của từng món, dùng ở danh sách / form sản phẩm, tìm kiếm ở quản trị,
 * cột "Mã món" của file CSV bảng giá (UC-5.7), file xuất CSV sản phẩm và API v1.
 *
 * Mã tự sinh = tiền tố của danh mục + số thứ tự 3 chữ số (MC001, MC002...). Tiền tố lấy từ chữ cái đầu mỗi từ trong tên
 * danh mục, bỏ dấu, viết hoa (Mì Cay -> MC, Nước Uống -> NU, Ăn Kèm -> AK); tên một từ thì lấy 2 chữ cái đầu; không lấy
 * được chữ nào thì dùng SP. Số thứ tự là số lớn nhất đang có của tiền tố đó cộng 1 (không dùng lại số của món đã xoá ở giữa).
 * Chủ tiệm sửa mã được; mã đã đặt không tự đổi khi món chuyển danh mục hay danh mục đổi tên.
 */
class ProductSkuService
{
    public const MAX_LENGTH = 20;

    private const FALLBACK_PREFIX = 'SP';
    private const PATTERN         = '/^[A-Z0-9][A-Z0-9-]{1,19}$/';

    private AdminProductRepository $repo;

    public function __construct(?AdminProductRepository $repo = null)
    {
        $this->repo = $repo ?? new AdminProductRepository();
    }

    /**
     * Mã món chủ tiệm gõ ở form: viết hoa, bỏ khoảng trắng hai đầu; để trống trả về null (hệ thống tự sinh hoặc giữ mã cũ).
     *
     * @throws ValidationException sai dạng hoặc đã có món khác dùng
     */
    public function fromForm($value, ?int $exceptProductId): ?string
    {
        $sku = self::normalize($value);
        if ($sku === '') {
            return null;
        }
        if (!preg_match(self::PATTERN, $sku)) {
            throw new ValidationException(
                'Mã món gồm 2 đến ' . self::MAX_LENGTH . ' ký tự: chữ không dấu, số hoặc dấu gạch ngang, bắt đầu bằng chữ hoặc số. Ví dụ: MC001.'
            );
        }
        if ($this->repo->skuExists($sku, $exceptProductId)) {
            throw new ValidationException('Mã món "' . $sku . '" đã được dùng cho món khác. Vui lòng nhập mã khác hoặc để trống để hệ thống tự sinh.');
        }
        return $sku;
    }

    /** Dạng so sánh của mã món: bỏ khoảng trắng hai đầu, viết hoa (mã không phân biệt hoa thường). */
    public static function normalize($value): string
    {
        return is_string($value) && mb_check_encoding($value, 'UTF-8') ? mb_strtoupper(trim($value)) : '';
    }

    /** Tiền tố mã món của một danh mục, suy ra từ tên danh mục. */
    public static function prefixOf(string $categoryName): string
    {
        $words = array_values(array_filter(explode('-', slugify($categoryName)), static fn (string $w): bool => $w !== ''));
        $prefix = '';
        if (count($words) === 1) {
            $prefix = substr($words[0], 0, 2);
        } else {
            foreach (array_slice($words, 0, 4) as $word) {
                $prefix .= $word[0];
            }
        }
        $prefix = (string) preg_replace('/[^A-Z]/', '', strtoupper($prefix));
        return strlen($prefix) >= 2 ? $prefix : self::FALLBACK_PREFIX;
    }

    /**
     * Mã kế tiếp cho một món thuộc danh mục này. Gọi BÊN TRONG giao dịch lưu món: khoá dòng danh mục để hai lần thêm món
     * cùng danh mục cùng lúc không nhận trùng một mã (chỉ mục duy nhất uq_products_sku vẫn là chốt chặn cuối).
     */
    public function nextFor(int $categoryId): string
    {
        $name   = $this->repo->lockCategoryName($categoryId);
        $prefix = self::prefixOf((string) $name);
        return self::format($prefix, $this->repo->maxSkuNumber($prefix) + 1);
    }

    /**
     * Điền mã cho mọi món chưa có mã (dữ liệu nạp ngoài form, ví dụ nhập thẳng vào CSDL), theo thứ tự id trong từng tiền tố.
     *
     * @return int số món vừa được điền mã
     */
    public function fillMissing(): int
    {
        return $this->repo->transaction(function (): int {
            $next  = [];
            $count = 0;
            foreach ($this->repo->productsWithoutSku() as $row) {
                $prefix = self::prefixOf((string) $row['category_name']);
                $next[$prefix] ??= $this->repo->maxSkuNumber($prefix) + 1;
                $this->repo->setSku((int) $row['id'], self::format($prefix, $next[$prefix]++));
                $count++;
            }
            return $count;
        });
    }

    private static function format(string $prefix, int $number): string
    {
        return $prefix . str_pad((string) $number, 3, '0', STR_PAD_LEFT);
    }
}
