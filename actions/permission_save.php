<?php
// Xử lý lưu dữ liệu từ form phân quyền vào CSDL 
// bằng Transaction (đảm bảo toàn vẹn dữ liệu), 
// có kiểm tra bảo mật CSRF Token và khóa quyền quản trị tối cao của Admin.
require_once __DIR__ . '/../includes/permission.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Chỉ chấp nhận yêu cầu POST.');
}

$csrfToken = $_POST['csrf_token'] ?? null;
if (!is_string($csrfToken) || !verifyCsrfToken($csrfToken)) {
    http_response_code(403);
    exit('Yêu cầu không hợp lệ. Vui lòng tải lại trang.');
}

$requestedPermissions = $_POST['permissions'] ?? [];
if (!is_array($requestedPermissions)) {
    http_response_code(400);
    exit('Danh sách quyền không hợp lệ.');
}
$requestedPermissions = array_values(array_filter($requestedPermissions, 'is_string'));
$validPermissions = $pdo->query("SELECT code FROM permissions")->fetchAll(PDO::FETCH_COLUMN);
$grantedPermissions = array_values(array_intersect($validPermissions, $requestedPermissions));

$userIdInput = $_POST['user_id'] ?? null;
$roleInput = $_POST['role'] ?? null;
if ($userIdInput !== null) {
    if ($roleInput !== null) {
        http_response_code(400);
        exit('Chỉ được cập nhật quyền cho một tài khoản hoặc một vai trò.');
    }

    $userId = filter_var($userIdInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($userId === false) {
        http_response_code(400);
        exit('Mã tài khoản không hợp lệ.');
    }

    $userStmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
    $userStmt->execute([$userId]);
    $userRole = $userStmt->fetchColumn();
    if (!is_string($userRole)) {
        http_response_code(404);
        exit('Không tìm thấy tài khoản.');
    }
    try {
        $pdo->beginTransaction();
        $deleteStmt = $pdo->prepare("DELETE FROM user_permissions WHERE user_id = ?");
        $deleteStmt->execute([$userId]);

        $insertStmt = $pdo->prepare(
            "INSERT INTO user_permissions (user_id, permission_code, is_granted) VALUES (?, ?, ?)"
        );
        foreach ($validPermissions as $permissionCode) {
            $isAdminPermission = $userRole === 'admin' && $permissionCode === 'permission.manage';
            $isGranted = ($isAdminPermission || in_array($permissionCode, $grantedPermissions, true)) ? 1 : 0;
            $insertStmt->execute([$userId, $permissionCode, $isGranted]);
        }

        $pdo->commit();
    } catch (PDOException $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log($error->getMessage());
        http_response_code(500);
        exit('Không thể lưu quyền cho tài khoản. Vui lòng thử lại.');
    }

    header('Location: ../permission_manage.php?user_id=' . $userId);
    exit();
}

$selectedRole = $roleInput;
if (!is_string($selectedRole) || $selectedRole === '' || $selectedRole === 'admin') {
    http_response_code(400);
    exit('Vai trò không hợp lệ.');
}

$roleStmt = $pdo->prepare("SELECT code FROM roles WHERE code = ? AND code <> 'admin'");
$roleStmt->execute([$selectedRole]);
if (!$roleStmt->fetchColumn()) {
    http_response_code(400);
    exit('Vai trò không hợp lệ.');
}

try {
    $pdo->beginTransaction();
    $deleteStmt = $pdo->prepare("DELETE FROM role_permissions WHERE role_code = ?");
    $deleteStmt->execute([$selectedRole]);

    $insertStmt = $pdo->prepare(
        "INSERT INTO role_permissions (role_code, permission_code) VALUES (?, ?)"
    );
    foreach ($grantedPermissions as $permissionCode) {
        $insertStmt->execute([$selectedRole, $permissionCode]);
    }

    $pdo->commit();
} catch (PDOException $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log($error->getMessage());
    http_response_code(500);
    exit('Không thể lưu phân quyền. Vui lòng thử lại.');
}

header('Location: ../permission_manage.php?role=' . urlencode($selectedRole));
exit();
