<?php
// Bộ kiểm tra quyền trung tâm,
// tự động lấy vai trò mới nhất từ CSDL của người dùng đang đăng nhập và cung cấp 
// các hàm chặn truy cập trái phép.

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/database.php';

$currentRole = 'guest';
$currentPermissions = [];
$currentUserHasPermissionOverrides = false;

if (isset($_SESSION['user_id'])) {
    $roleStmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
    $roleStmt->execute([(int)$_SESSION['user_id']]);
    $storedRole = $roleStmt->fetchColumn();

    if (is_string($storedRole)) {
        $currentRole = $storedRole;
        $_SESSION['role'] = $currentRole;
    } else {
        unset($_SESSION['user_id'], $_SESSION['username'], $_SESSION['role']);
    }
}

if (isset($_SESSION['user_id'])) {
    $userPermissionStmt = $pdo->prepare(
        "SELECT permission_code, is_granted FROM user_permissions WHERE user_id = ?"
    );
    $userPermissionStmt->execute([(int)$_SESSION['user_id']]);
    $userPermissionOverrides = $userPermissionStmt->fetchAll(PDO::FETCH_KEY_PAIR);
    $currentUserHasPermissionOverrides = !empty($userPermissionOverrides);
} else {
    $userPermissionOverrides = [];
}

if ($currentUserHasPermissionOverrides) {
    foreach ($userPermissionOverrides as $permissionCode => $isGranted) {
        if ((int)$isGranted === 1) {
            $currentPermissions[] = $permissionCode;
        }
    }
} elseif ($currentRole !== 'admin') {
    $permissionStmt = $pdo->prepare(
        "SELECT permission_code FROM role_permissions WHERE role_code = ?"
    );
    $permissionStmt->execute([$currentRole]);
    $currentPermissions = $permissionStmt->fetchAll(PDO::FETCH_COLUMN);
}

if (!function_exists('hasPermission')) {
    function hasPermission(string $permissionCode): bool
    {
        global $currentRole, $currentPermissions, $currentUserHasPermissionOverrides;
        if ($currentRole === 'admin') {
            return $permissionCode === 'permission.manage'
                || !$currentUserHasPermissionOverrides
                || in_array($permissionCode, $currentPermissions, true);
        }

        return in_array($permissionCode, $currentPermissions, true);
    }
}

if (!function_exists('hasAnyPermission')) {
    function hasAnyPermission(array $permissionCodes): bool
    {
        foreach ($permissionCodes as $permissionCode) {
            if (hasPermission($permissionCode)) {
                return true;
            }
        }
        return false;
    }
}

if (!function_exists('requirePermission')) {
    function requirePermission(string $permissionCode): void
    {
        if (!hasPermission($permissionCode)) {
            http_response_code(403);
            exit('Bạn không có quyền thực hiện chức năng này.');
        }
    }
}

if (!function_exists('requireAdmin')) {
    function requireAdmin(): void
    {
        global $currentRole;
        if ($currentRole !== 'admin') {
            http_response_code(403);
            exit('Chỉ Admin được phép quản lý phân quyền.');
        }
    }
}
