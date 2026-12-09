<?php
namespace App\Services\System;

/**
 * Menu bên trái của khu vực nội bộ, dựng từ dữ liệu: các mục ở config/admin-menu.php,
 * huy hiệu số đếm ở config/admin-badges.php. Thêm màn hình chỉ cần thêm một dòng vào file cấu hình.
 */
class AdminMenu
{
    /**
     * Các mục vai trò $role được thấy, gom theo nhóm (nhóm theo thứ tự xuất hiện lần đầu trong file cấu hình;
     * nhóm không còn mục nào thì bỏ). Huy hiệu chỉ được tính cho mục người này thấy.
     *
     * @param array $context dữ liệu cho hàm huy hiệu, ví dụ ['orderPulse' => [...]]
     * @return array<string, array<int, array{key: string, label: string, icon: string, href: string, badge: ?array}>>
     *         tên nhóm => các mục; badge: null hoặc ['count', 'title', 'urgent', 'id', 'always'] (xem config/admin-badges.php)
     */
    public static function forRole(string $role, array $context = []): array
    {
        $items  = require BASE_PATH . '/config/admin-menu.php';
        $badges = null;
        $groups = [];

        foreach ($items as $item) {
            if (!in_array($role, $item['roles'] ?? [], true)) {
                continue;
            }
            $badge = null;
            if (isset($item['badge'])) {
                $badges   = $badges ?? require BASE_PATH . '/config/admin-badges.php';
                $provider = $badges[$item['badge']] ?? null;
                if ($provider !== null) {
                    $badge = $provider($context + ['role' => $role]) + ['count' => 0, 'title' => '', 'urgent' => false, 'id' => null, 'always' => false];
                    if ($badge['count'] <= 0 && !$badge['always']) {
                        $badge = null;
                    }
                }
            }
            $groups[(string) ($item['group'] ?? '')][] = [
                'key'   => (string) ($item['key'] ?? $item['href']),
                'label' => (string) $item['label'],
                'icon'  => (string) ($item['icon'] ?? 'fa-circle'),
                'href'  => (string) $item['href'],
                'badge' => $badge,
            ];
        }
        return $groups;
    }

    /** Trong menu $groups (kết quả của forRole()) có mục khoá $key không, ví dụ để quyết định có chạy phần báo đơn mới. */
    public static function has(array $groups, string $key): bool
    {
        foreach ($groups as $items) {
            foreach ($items as $item) {
                if ($item['key'] === $key) {
                    return true;
                }
            }
        }
        return false;
    }
}
