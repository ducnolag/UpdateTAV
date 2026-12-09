<?php
namespace App\Services\Order;

use App\Core\ValidationException;

/**
 * Đặt một phần giỏ (UC-2.4) mà các dòng đã chọn không còn trong giỏ (bị xoá ở tab khác): khách phải quay về giỏ hàng để
 * chọn lại, hệ thống không tự chuyển sang đặt cả giỏ (D-81).
 */
class CartSelectionException extends ValidationException
{
}
