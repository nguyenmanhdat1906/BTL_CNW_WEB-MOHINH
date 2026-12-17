<?php
require_once __DIR__ . '/permission.php';

if (!function_exists('canOpenPage')) {
    function canOpenPage(array $menu): bool
    {
        $url = $menu['url'] ?? '';
        $permissionCode = $menu['permission_code'] ?? '';

        if (is_string($url) && trim($url) !== '') {
            if ($permissionCode === 'public') {
                return true;
            }
            if ($permissionCode === 'permission.manage') {
                global $currentRole;
                if ($currentRole === 'admin') {
                    return true;
                }
            } elseif ($permissionCode === 'admin.access') {
                return hasAnyPermission([
                    'product.manage',
                    'category.manage',
                    'order.manage',
                    'user.manage',
                    'permission.manage'
                ]);
            } elseif (is_string($permissionCode) && $permissionCode !== '' && hasPermission($permissionCode)) {
                return true;
            }
        }

        $children = $menu['children'] ?? [];
        if (is_array($children)) {
            foreach ($children as $child) {
                if (is_array($child) && canOpenPage($child)) {
                    return true;
                }
            }
        }

        return false;
    }
}

if (!function_exists('canMenuAction')) {
    function canMenuAction(array $menu, string $permissionCode): bool
    {
        return canOpenPage($menu) && hasPermission($permissionCode);
    }
}

if (!function_exists('requireMenuPage')) {
    function requireMenuPage(array $menu): void
    {
        if (!canOpenPage($menu)) {
            http_response_code(403);
            exit('Bạn không có quyền truy cập trang này.');
        }
    }
}

if (!function_exists('requireMenuAction')) {
    function requireMenuAction(array $menu, string $permissionCode): void
    {
        if (!canMenuAction($menu, $permissionCode)) {
            http_response_code(403);
            exit('Bạn không có quyền thực hiện chức năng này.');
        }
    }
}
