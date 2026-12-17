<?php
require_once 'includes/menu_access.php';
$adminMenuPage = ['url' => 'admin.php', 'permission_code' => 'admin.access'];
requireMenuPage($adminMenuPage);
$csrfToken = getCsrfToken();

// Lay thong bao tu URL (PRG Pattern)
$alert = "";
if (isset($_GET['msg'])) {
    $alert = (string)$_GET['msg'];
}
define('ADMIN_PAGE_CONTEXT', true);
require_once __DIR__ . '/actions/admin_actions.php';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Xưởng Quản Trị (Admin) - GUNPLA HUB</title>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@500;700;900&family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/trangchu.css?v=3">
    <link rel="stylesheet" href="css/admin.css?v=6">
</head>
<body>

    <?php include 'components/header.html'; ?>

    <main class="admin-container">
        <div class="admin-heading">
            <div>
                <span class="admin-eyebrow">GUNPLA HUB · CONTROL CENTER</span>
                <h1>Xưởng quản trị</h1>
                <p>Quản lý sản phẩm, tài khoản, danh mục và đơn hàng.</p>
            </div>
            <div class="admin-heading-actions">
                <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                    <a href="permission_manage.php" class="admin-home-link">Quản lý phân quyền</a>
                <?php endif; ?>
                <a href="trangchu.php" class="admin-home-link">← Về cửa hàng</a>
            </div>
        </div>

        <?php if ($alert): ?>
            <div class="alert-banner">✓ <?php echo htmlspecialchars($alert); ?></div>
        <?php endif; ?>

        <!-- KHU VỰC 1: CRUD SẢN PHẨM -->
        <?php if (canMenuAction($adminMenuPage, 'product.manage')): ?>
        <div class="admin-grid">
            <div class="glass-panel">
                <h3><?php echo $edit_product ? '✏️ SỬA MÔ HÌNH #' . $edit_product['id'] : '+ THÊM MÔ HÌNH MỚI'; ?></h3>
               <form action="admin.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="prod_id" value="<?php echo $edit_product ? $edit_product['id'] : 0; ?>">
            <input type="hidden" name="old_image" value="<?php echo $edit_product ? htmlspecialchars($edit_product['image']) : ''; ?>">

                    <input type="text" name="name" class="form-control" placeholder="Tên mô hình" value="<?php echo $edit_product ? htmlspecialchars($edit_product['name']) : ''; ?>" required>
                    
                    <select name="grade" class="form-control" required>
                        <?php
                        $cats = $conn->query("SELECT * FROM categories ORDER BY id ASC");
                        while ($c = $cats->fetch_assoc()):
                            $selected = ($edit_product && $edit_product['grade'] == $c['code']) ? 'selected' : '';
                        ?>
                            <option value="<?php echo htmlspecialchars($c['code']); ?>" <?php echo $selected; ?>>
                                <?php echo htmlspecialchars($c['name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>

                    <input type="text" name="series" class="form-control" placeholder="Dòng phim (Series)" value="<?php echo $edit_product ? htmlspecialchars($edit_product['series']) : ''; ?>" required>
                    <input type="number" name="price" class="form-control" placeholder="Giá bán (VNĐ)" value="<?php echo $edit_product ? $edit_product['price'] : ''; ?>" required>
                    
                    <label class="file-label">Chọn ảnh mô hình <?php echo $edit_product ? '(Bỏ trống nếu giữ ảnh cũ)' : ''; ?>:</label>
                    <input type="file" name="image" class="form-control" accept="image/*">

                    <button type="submit" name="btn_save_product" class="checkout-btn">
                        <?php echo $edit_product ? 'CẬP NHẬT MÔ HÌNH' : 'LƯU VÀO KHO HÀNG'; ?>
                    </button>

                    <?php if ($edit_product): ?>
                        <a href="admin.php" class="btn-cancel">✕ Hủy sửa, quay lại thêm mới</a>
                    <?php endif; ?>
                </form>
            </div>

            <div class="glass-panel table-responsive">
                <h3>DANH SÁCH MÔ HÌNH TRONG KHO</h3>
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Ảnh</th>
                            <th>Tên mô hình</th>
                            <th>Grade</th>
                            <th>Giá bán</th>
                            <th>Hành động</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $prods = $conn->query("SELECT * FROM products ORDER BY id DESC");
                        while ($p = $prods->fetch_assoc()):
                        ?>
                        <tr>
                            <td><img src="<?php echo htmlspecialchars($p['image']); ?>" class="thumb-img" alt="Gundam"></td>
                            <td>
                                <strong><?php echo htmlspecialchars($p['name']); ?></strong><br>
                                <span class="series-sub"><?php echo htmlspecialchars($p['series']); ?></span>
                            </td>
                            <td><span class="badge" style="margin:0;"><?php echo htmlspecialchars($p['grade']); ?></span></td>
                            <td class="price-text"><?php echo number_format($p['price'], 0, ',', '.'); ?>₫</td>
                            <td>
                                <a href="admin.php?edit_id=<?php echo $p['id']; ?>" class="btn-edit">Sửa</a>
                                <a href="admin.php?delete_id=<?php echo $p['id']; ?>" class="btn-del" data-confirm="Xóa mô hình này khỏi kho?">Xóa</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <!-- KHU VỰC QUẢN LÝ TÀI KHOẢN NGƯỜI DÙNG  -->
        <?php if (canMenuAction($adminMenuPage, 'user.manage')): ?>
<div class="admin-grid" style="margin-top: 25px;">
    <div class="glass-panel">
        <h3><?php echo $edit_user ? '✏️ CẬP NHẬT TÀI KHOẢN #' . $edit_user['id'] : '+ ĐĂNG KÝ TÀI KHOẢN MỚI'; ?></h3>
        <form action="admin.php" method="POST">
            <input type="hidden" name="user_id" value="<?php echo $edit_user ? (int)$edit_user['id'] : 0; ?>">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">

            <input type="text" name="username" class="form-control" placeholder="Tên đăng nhập (Username)"
                   value="<?php echo $edit_user ? htmlspecialchars($edit_user['username']) : ''; ?>" required>

            <input type="email" name="email" class="form-control" placeholder="Địa chỉ Email"
                   value="<?php echo $edit_user ? htmlspecialchars($edit_user['email']) : ''; ?>" required>

            <?php if ($edit_user): ?>
                <input type="text" class="form-control"
                       value="Vai trò hiện tại: <?php echo htmlspecialchars($edit_user['role']); ?>"
                       disabled>
                <input type="hidden" name="role" value="<?php echo htmlspecialchars($edit_user['role']); ?>">
            <?php else: ?>
                <select name="role" class="form-control">
                    <option value="user">Khách hàng (User)</option>
                    <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                        <option value="staff">Nhân viên (Staff)</option>
                        <option value="admin">Quản trị viên (Admin)</option>
                    <?php endif; ?>
                </select>
            <?php endif; ?>

            <input type="password" name="password" class="form-control"
                   placeholder="<?php echo $edit_user ? 'Mật khẩu mới (để trống nếu không đổi)' : 'Mật khẩu (tối thiểu 6 ký tự)'; ?>"
                   <?php echo $edit_user ? '' : 'required'; ?>>

            <input type="password" name="confirm_password" class="form-control"
                   placeholder="Nhập lại mật khẩu"
                   <?php echo $edit_user ? '' : 'required'; ?>>

            <button type="submit" name="btn_save_user" class="checkout-btn">
                <?php echo $edit_user ? 'LƯU THÔNG TIN' : 'ĐĂNG KÝ TÀI KHOẢN'; ?>
            </button>

            <?php if ($edit_user): ?>
                <a href="admin.php" class="btn-cancel">✕ Hủy sửa, quay lại đăng ký mới</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="glass-panel table-responsive">
        <h3>DANH SÁCH TÀI KHOẢN NGƯỜI DÙNG</h3>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tên đăng nhập</th>
                    <th>Email</th>
                    <th>Vai trò</th>
                    <th>Hành động</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $users_rs = $conn->query("SELECT id, username, email, role FROM users ORDER BY id ASC");
                while ($u = $users_rs->fetch_assoc()):
                ?>
                <tr>
                    <td>#<?php echo (int)$u['id']; ?></td>
                    <td><strong><?php echo htmlspecialchars($u['username']); ?></strong></td>
                    <td><?php echo htmlspecialchars($u['email']); ?></td>
                    <td>
                        <?php if (($_SESSION['role'] ?? '') === 'admin'
                            && (int)$u['id'] !== (int)($_SESSION['user_id'] ?? 0)): ?>
                            <form action="admin.php" method="POST" class="inline-role-form"
                                  data-confirm-submit="Đổi vai trò sẽ xóa quyền tùy chỉnh riêng của tài khoản. Tiếp tục?">
                                <input type="hidden" name="user_id" value="<?php echo (int)$u['id']; ?>">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                                <select name="role" class="form-control" aria-label="Vai trò của <?php echo htmlspecialchars($u['username']); ?>">
                                    <option value="user" <?php echo $u['role'] === 'user' ? 'selected' : ''; ?>>User</option>
                                    <option value="staff" <?php echo $u['role'] === 'staff' ? 'selected' : ''; ?>>Staff</option>
                                    <option value="admin" <?php echo $u['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                </select>
                                <button type="submit" name="btn_change_role" value="1" class="btn-role-save">Lưu</button>
                            </form>
                        <?php else: ?>
                            <?php echo htmlspecialchars($u['role']); ?>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if (($_SESSION['role'] ?? '') === 'admin'
                            || $u['role'] === 'user'
                            || (int)$u['id'] === (int)($_SESSION['user_id'] ?? 0)): ?>
                            <div class="user-actions">
                                <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                                    <a href="permission_manage.php?user_id=<?php echo (int)$u['id']; ?>"
                                       class="btn-permission-edit">Sửa</a>
                                <?php endif; ?>
                                <a href="admin.php?edit_user_id=<?php echo (int)$u['id']; ?>"
                                   class="btn-user-profile"><?php echo ($_SESSION['role'] ?? '') === 'admin' ? 'Hồ sơ' : 'Sửa'; ?></a>
                            <?php if ((!isset($_SESSION['user_id']) || (int)$u['id'] !== (int)$_SESSION['user_id'])
                                && (($_SESSION['role'] ?? '') === 'admin' || $u['role'] === 'user')): ?>
                                    <a href="admin.php?del_user=<?php echo (int)$u['id']; ?>"
                                       class="btn-user-delete"
                                       data-confirm="Xóa tài khoản này?">Xóa</a>
                            <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <span class="delete-order-muted">Bảo vệ</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
        <?php endif; ?>

        <!-- KHU VỰC 2: QUẢN LÝ DANH MỤC VÀ ĐƠN HÀNG -->
        <?php if (canOpenPage($adminMenuPage) && hasAnyPermission(['category.manage', 'order.manage'])): ?>
        <div class="admin-two-cols">
            <!-- Quản lý Menu / Danh mục -->
            <?php if (canMenuAction($adminMenuPage, 'category.manage')): ?>
            <div class="glass-panel table-responsive">
                <h3>QUẢN LÝ MENU / PHÂN CẤP</h3>
                <form action="admin.php" method="POST" style="display: flex; gap: 8px; margin-bottom: 16px;">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="text" name="cat_code" class="form-control" style="margin:0; width: 35%;" placeholder="Mã (VD: SD)" required>
                    <input type="text" name="cat_name" class="form-control" style="margin:0;" placeholder="Tên hiển thị (VD: Super Deformed)" required>
                    <button type="submit" name="btn_add_cat" class="mini-add-btn" style="width: auto; padding: 0 14px;">Thêm</button>
                </form>


                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Mã Menu</th>
                            <th>Tên danh mục</th>
                            <th>Hành động</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $categories = $conn->query("SELECT id, code, name FROM categories ORDER BY id ASC");
                        if ($categories && $categories->num_rows > 0):
                            while ($category = $categories->fetch_assoc()):
                        ?>
                            <tr>
                                <td><span class="category-code"><?php echo htmlspecialchars($category['code']); ?></span></td>
                                <td><?php echo htmlspecialchars($category['name']); ?></td>
                                <td>
                                    <a href="admin.php?del_cat=<?php echo (int)$category['id']; ?>"
                                       class="btn-del"
                                       data-confirm="Xóa danh mục này?">Xóa</a>
                                </td>
                            </tr>
                        <?php
                            endwhile;
                        else:
                        ?>
                            <tr><td colspan="3" class="empty-table">Chưa có danh mục nào.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>

            <?php if (canMenuAction($adminMenuPage, 'order.manage')): ?>
            <div class="glass-panel table-responsive">
                <h3>QUẢN LÝ ĐƠN HÀNG</h3>
                <p class="order-delete-note">Đơn đã hủy sẽ tự động xóa sau 48 giờ.</p>
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Mã đơn</th>
                            <th>Khách hàng</th>
                            <th>Sản phẩm</th>
                            <th>Tổng tiền</th>
                            <th>Cập nhật trạng thái</th>
                            <th>Lịch tự xóa</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $orders = $conn->query("
                            SELECT o.id, o.customer_name, o.total_price, o.status, o.created_at,
                                   o.cancelled_at, COUNT(oi.id) AS item_count,
                                   DATE_ADD(o.cancelled_at, INTERVAL 2 DAY) AS auto_delete_at
                            FROM orders o
                            LEFT JOIN order_items oi ON oi.order_id = o.id
                            GROUP BY o.id, o.customer_name, o.total_price, o.status, o.created_at, o.cancelled_at
                            ORDER BY o.id DESC
                        ");
                        $orderStatuses = ['Chờ xác nhận', 'Đang xử lý', 'Đang giao hàng', 'Đã giao hàng', 'Đã hủy'];
                        if ($orders && $orders->num_rows > 0):
                            while ($order = $orders->fetch_assoc()):
                                $currentStatus = (string)$order['status'];
                                $availableStatuses = $orderStatuses;
                                if ($currentStatus !== '' && !in_array($currentStatus, $availableStatuses, true)) {
                                    array_unshift($availableStatuses, $currentStatus);
                                }
                        ?>
                            <tr>
                                <td>
                                    <strong class="order-id">#<?php echo (int)$order['id']; ?></strong>
                                    <span class="table-sub"><?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></span>
                                </td>
                                <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                                <td><?php echo (int)$order['item_count']; ?> món</td>
                                <td class="price-text"><?php echo number_format($order['total_price'], 0, ',', '.'); ?>₫</td>
                                <td>
                                    <form action="admin.php" method="POST" class="status-form">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                                        <input type="hidden" name="order_id" value="<?php echo (int)$order['id']; ?>">
                                        <select name="status" class="form-control status-select" aria-label="Trạng thái đơn hàng">
                                            <?php foreach ($availableStatuses as $availableStatus): ?>
                                                <option value="<?php echo htmlspecialchars($availableStatus); ?>" <?php echo $currentStatus === $availableStatus ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($availableStatus); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" name="btn_update_status" class="btn-save-status">Lưu</button>
                                    </form>
                                </td>
                                <td>
                                    <?php if ($order['status'] === 'Đã hủy' && $order['auto_delete_at']): ?>
                                        <span class="auto-delete-time">
                                            Tự xóa: <?php echo date('d/m/Y H:i', strtotime($order['auto_delete_at'])); ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="auto-delete-muted">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php
                            endwhile;
                        else:
                        ?>
                            <tr><td colspan="6" class="empty-table">Chưa có đơn hàng nào.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </main>

    <?php include 'components/footer.html'; ?>

    <script src="js/admin.js"></script>
</body>
</html>
