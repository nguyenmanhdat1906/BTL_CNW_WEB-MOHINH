<?php
// Giao diện quản trị dành riêng cho Admin để chọn 
// và tích cấp/thu hồi từng quyền cho cả một vai trò (staff, user) hoặc 
// cấu hình bộ quyền riêng cho từng tài khoản cụ thể.
require_once 'includes/permission.php';
requireAdmin();

$accountUser = null;
$isAccountMode = isset($_GET['user_id']);
$isAdminAccount = false;
$hasCustomPermissions = false;
$selectedRole = '';

$permissions = $pdo->query("SELECT code, name, description FROM permissions ORDER BY code")->fetchAll();
$accounts = $pdo->query("SELECT id, username, email, role FROM users ORDER BY username")->fetchAll();
$grantedPermissions = [];

if ($isAccountMode) {
    $userId = filter_var($_GET['user_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($userId === false) {
        http_response_code(400);
        exit('Mã tài khoản không hợp lệ.');
    }

    $userStmt = $pdo->prepare("SELECT id, username, email, role FROM users WHERE id = ?");
    $userStmt->execute([$userId]);
    $accountUser = $userStmt->fetch();
    if (!$accountUser) {
        http_response_code(404);
        exit('Không tìm thấy tài khoản.');
    }

    $selectedRole = $accountUser['role'];
    $isAdminAccount = $selectedRole === 'admin';
    $userPermissionsStmt = $pdo->prepare(
        "SELECT permission_code, is_granted FROM user_permissions WHERE user_id = ?"
    );
    $userPermissionsStmt->execute([$userId]);
    $userPermissionOverrides = $userPermissionsStmt->fetchAll(PDO::FETCH_KEY_PAIR);
    $hasCustomPermissions = !empty($userPermissionOverrides);

    if ($hasCustomPermissions) {
        foreach ($userPermissionOverrides as $permissionCode => $isGranted) {
            if ((int)$isGranted === 1) {
                $grantedPermissions[] = $permissionCode;
            }
        }
    } elseif ($isAdminAccount) {
        $grantedPermissions = array_column($permissions, 'code');
    } else {
        $grantStmt = $pdo->prepare(
            "SELECT permission_code FROM role_permissions WHERE role_code = ?"
        );
        $grantStmt->execute([$selectedRole]);
        $grantedPermissions = $grantStmt->fetchAll(PDO::FETCH_COLUMN);
    }

    if ($isAdminAccount && !in_array('permission.manage', $grantedPermissions, true)) {
        $grantedPermissions[] = 'permission.manage';
    }
} else {
    $roles = $pdo->query("SELECT code, name FROM roles WHERE code <> 'admin' ORDER BY code")->fetchAll();
    if (!$roles) {
        http_response_code(500);
        exit('Chưa có vai trò nào để phân quyền.');
    }

    $selectedRole = $_GET['role'] ?? 'staff';
    if (!is_string($selectedRole)) {
        $selectedRole = '';
    }
    $roleCodes = array_column($roles, 'code');
    if (!in_array($selectedRole, $roleCodes, true)) {
        $selectedRole = $roleCodes[0];
    }

    $grantStmt = $pdo->prepare(
        "SELECT permission_code FROM role_permissions WHERE role_code = ?"
    );
    $grantStmt->execute([$selectedRole]);
    $grantedPermissions = $grantStmt->fetchAll(PDO::FETCH_COLUMN);
}

$csrfToken = getCsrfToken();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý phân quyền - GUNPLA HUB</title>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@500;700;900&family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/trangchu.css?v=3">
    <link rel="stylesheet" href="css/admin.css?v=6">
</head>
<body>
    <?php include 'components/header.html'; ?>

    <main class="admin-container permission-container">
        <div class="admin-heading">
            <div>
                <span class="admin-eyebrow">GUNPLA HUB · ACCESS CONTROL</span>
                <h1><?php echo $accountUser ? 'Phân quyền tài khoản' : 'Quản lý phân quyền'; ?></h1>
                <p>Chọn quyền theo vai trò hoặc cấu hình riêng cho từng tài khoản.</p>
            </div>
            <a href="admin.php" class="admin-home-link">← Quay lại quản trị</a>
        </div>

        <section class="glass-panel permission-panel">
            <div class="permission-target-pickers">
                <?php if (!$accountUser): ?>
                    <form method="get" action="permission_manage.php" class="role-picker">
                        <label for="role-select">Vai trò cần cấu hình</label>
                        <select id="role-select" name="role" class="form-control" onchange="this.form.submit()">
                            <?php foreach ($roles as $role): ?>
                                <option value="<?php echo htmlspecialchars($role['code']); ?>"
                                    <?php echo $selectedRole === $role['code'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($role['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                <?php endif; ?>

                <form method="get" action="permission_manage.php" class="account-picker">
                    <label for="account-select">Chọn tài khoản cụ thể</label>
                    <select id="account-select" name="user_id" class="form-control"
                            onchange="if (this.value) this.form.submit()">
                        <option value="" disabled <?php echo $accountUser ? '' : 'selected'; ?>>
                            -- Chọn tài khoản --
                        </option>
                        <?php foreach ($accounts as $account): ?>
                            <option value="<?php echo (int)$account['id']; ?>"
                                <?php echo $accountUser && (int)$accountUser['id'] === (int)$account['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars(
                                    $account['username'] . ' — ' . $account['email'] . ' (' . $account['role'] . ')',
                                    ENT_QUOTES,
                                    'UTF-8'
                                ); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>

            <?php if ($accountUser): ?>
                <div class="user-permission-summary">
                    <strong><?php echo htmlspecialchars($accountUser['username']); ?></strong>
                    <span><?php echo htmlspecialchars($accountUser['email']); ?></span>
                    <span class="user-role-chip">Vai trò: <?php echo htmlspecialchars($accountUser['role']); ?></span>
                </div>
            <?php endif; ?>

            <?php if ($isAdminAccount): ?>
                <div class="admin-permission-notice">
                    Tài khoản vẫn giữ vai trò Admin. Có thể bỏ chọn các quyền chức năng; quyền quản lý phân quyền luôn được giữ.
                </div>
            <?php else: ?>
                <?php if ($accountUser): ?>
                    <p class="permission-mode-note">
                        <?php if ($hasCustomPermissions): ?>
                            Đang dùng bộ quyền riêng cho tài khoản này; quyền vai trò không được cộng thêm.
                        <?php else: ?>
                            Tài khoản hiện kế thừa quyền từ vai trò. Lưu lựa chọn sẽ tạo bộ quyền riêng thay cho quyền vai trò.
                        <?php endif; ?>
                    </p>
                <?php else: ?>
                    <p class="permission-mode-note">Các quyền này áp dụng cho mọi tài khoản thuộc vai trò đã chọn.</p>
                <?php endif; ?>
            <?php endif; ?>

            <form action="actions/permission_save.php" method="POST">
                <?php if ($accountUser): ?>
                    <input type="hidden" name="user_id" value="<?php echo (int)$accountUser['id']; ?>">
                <?php else: ?>
                    <input type="hidden" name="role" value="<?php echo htmlspecialchars($selectedRole); ?>">
                <?php endif; ?>
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">

                <div class="permission-list">
                    <?php foreach ($permissions as $permission): ?>
                        <?php $isRequiredAdminPermission = $isAdminAccount && $permission['code'] === 'permission.manage'; ?>
                        <label class="permission-card">
                            <input type="checkbox" name="permissions[]"
                                   value="<?php echo htmlspecialchars($permission['code']); ?>"
                                <?php echo in_array($permission['code'], $grantedPermissions, true) ? 'checked' : ''; ?>
                                <?php echo $isRequiredAdminPermission ? 'disabled' : ''; ?>>
                            <span>
                                <strong><?php echo htmlspecialchars($permission['name']); ?></strong>
                                <small><?php echo htmlspecialchars($permission['description']); ?>
                                    <?php if ($isRequiredAdminPermission): ?> · Luôn giữ cho Admin<?php endif; ?>
                                </small>
                                <code><?php echo htmlspecialchars($permission['code']); ?></code>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>

                <button type="submit" class="checkout-btn permission-save-btn">LƯU QUYỀN</button>
            </form>
        </section>
    </main>

    <?php include 'components/footer.html'; ?>

    <script>
        function toggleCart() {
            document.getElementById('cart-drawer').classList.toggle('open');
            document.getElementById('cart-overlay').classList.toggle('show');
        }
    </script>
</body>
</html>
