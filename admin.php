<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

require_once 'includes/permission.php';
$csrfToken = getCsrfToken();
$adminPermissions = ['product.manage', 'category.manage', 'order.manage', 'user.manage', 'permission.manage'];
if (!hasAnyPermission($adminPermissions)) {
    http_response_code(403);
    exit('Tài khoản chưa được cấp quyền truy cập trang quản trị.');
}

// Lay thong bao tu URL (PRG Pattern)
$alert = "";
if (isset($_GET['msg'])) {
    $alert = (string)$_GET['msg'];
}
$edit_product = null;

// --- 1. CRUD SẢN PHẨM (THÊM, SỬA, XÓA) ---
if (isset($_GET['edit_id'])) {
    requirePermission('product.manage');
    $eid = (int)$_GET['edit_id'];
    $stmtEdit = $conn->prepare("SELECT * FROM products WHERE id = ?");
    $stmtEdit->bind_param("i", $eid);
    $stmtEdit->execute();
    $edit_product = $stmtEdit->get_result()->fetch_assoc();
    $stmtEdit->close();
}

// Xử lý Lưu (Thêm mới hoặc Cập nhật)
if (isset($_POST['btn_save_product'])) {
    requirePermission('product.manage');
    $csrfTokenInput = $_POST['csrf_token'] ?? null;
    if (!is_string($csrfTokenInput) || !verifyCsrfToken($csrfTokenInput)) {
        http_response_code(403);
        exit('Yêu cầu không hợp lệ. Vui lòng tải lại trang.');
    }

    // Kiểm tra dữ liệu sản phẩm và xác thực ảnh tải lên (đuôi file + MIME thật)
    $prod_id = (int)$_POST['prod_id'];
    $name = trim($_POST['name'] ?? '');
    $grade = trim($_POST['grade'] ?? '');
    $series = trim($_POST['series'] ?? '');
    $price = (int)($_POST['price'] ?? 0);
    $image_path = (string)($_POST['old_image'] ?? '');
    $upload_error = '';

    if ($name === '' || $series === '' || $price <= 0) {
        $alert = "Lỗi: Tên mô hình, dòng phim không được trống và giá bán phải lớn hơn 0!";
    } else {
        $target_dir = "images/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            $allowed_ext = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
            $allowed_mime = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($_FILES['image']['tmp_name']);

            if (!in_array($ext, $allowed_ext, true) || !in_array($mime, $allowed_mime, true)) {
                $upload_error = "Lỗi: Chỉ chấp nhận ảnh JPG, JPEG, PNG, WEBP hoặc GIF!";
            } else {
                $file_name = time() . "_" . bin2hex(random_bytes(4)) . "." . $ext;
                $target_file = $target_dir . $file_name;
                if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
                    $image_path = $target_file;
                } else {
                    $upload_error = "Lỗi: Không thể lưu tệp ảnh tải lên!";
                }
            }
        }
        // UPDATE (Sửa sản phẩm)
        if ($upload_error !== '') {
            $alert = $upload_error;
        } elseif ($prod_id > 0) {
            $stmt = $conn->prepare("UPDATE products SET name=?, grade=?, series=?, price=?, image=? WHERE id=?");
            $stmt->bind_param("sssisi", $name, $grade, $series, $price, $image_path, $prod_id);
            $stmt->execute();
            $stmt->close();
            header("Location: admin.php?msg=" . urlencode("Đã cập nhật mô hình '$name' thành công!"));
            exit();
        } else {
        // CREATE (Thêm mới sản phẩm)
            if (empty($image_path)) {
                $image_path = "images/wallpaperflare.com_wallpaper.jpg";
            }
            $stmt = $conn->prepare("INSERT INTO products (name, grade, series, price, image) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssis", $name, $grade, $series, $price, $image_path);
            $stmt->execute();
            $stmt->close();
            header("Location: admin.php?msg=" . urlencode("Đã thêm mô hình '$name' vào kho!"));
            exit();
        }
    }

}
 
// DELETE (Xóa sản phẩm)
if (isset($_GET['delete_id'])) {
    requirePermission('product.manage');
    $del_id = (int)$_GET['delete_id'];
    $stmtDelProd = $conn->prepare("DELETE FROM products WHERE id = ?");
    $stmtDelProd->bind_param("i", $del_id);
    $stmtDelProd->execute();
    $stmtDelProd->close();
    header("Location: admin.php?msg=" . urlencode("Đã xóa mô hình khỏi kho!"));
    exit();
}

// --- 2. QUẢN LÝ DANH MỤC / MENU ---
if (isset($_POST['btn_add_cat'])) {
    requirePermission('category.manage');
    $csrfTokenInput = $_POST['csrf_token'] ?? null;
    if (!is_string($csrfTokenInput) || !verifyCsrfToken($csrfTokenInput)) {
        http_response_code(403);
        exit('Yêu cầu không hợp lệ. Vui lòng tải lại trang.');
    }

        $code = strtoupper(trim($_POST['cat_code']));
    $cname = trim($_POST['cat_name']);
    try {
        $stmt = $conn->prepare("INSERT INTO categories (code, name) VALUES (?, ?)");
        $stmt->bind_param("ss", $code, $cname);
        $stmt->execute();
        $stmt->close();
        header("Location: admin.php?msg=" . urlencode("Đã thêm danh mục '$cname' lên Menu!"));
        exit();
    } catch (mysqli_sql_exception $e) {
        $alert = "Lỗi: Mã danh mục '$code' đã tồn tại!";
    }
}

if (isset($_GET['del_cat'])) {
    requirePermission('category.manage');
    $cid = (int)$_GET['del_cat'];
    $stmtDelCat = $conn->prepare("DELETE FROM categories WHERE id = ?");
    $stmtDelCat->bind_param("i", $cid);
    $stmtDelCat->execute();
    $stmtDelCat->close();
    header("Location: admin.php?msg=" . urlencode("Đã xóa danh mục!"));
    exit();
}

// --- 3. QUẢN LÝ NGƯỜI DÙNG & PHÂN QUYỀN  ---
$edit_user = null;
if (isset($_GET['edit_user_id'])) {
    requirePermission('user.manage');
    $euid = (int)$_GET['edit_user_id'];
    $stmtU = $conn->prepare("SELECT id, username, email, role FROM users WHERE id = ?");
    $stmtU->bind_param("i", $euid);
    $stmtU->execute();
    $edit_user = $stmtU->get_result()->fetch_assoc();
    $stmtU->close();
    if ($edit_user
        && ($_SESSION['role'] ?? '') !== 'admin'
        && $edit_user['role'] !== 'user'
        && (int)$edit_user['id'] !== (int)($_SESSION['user_id'] ?? 0)) {
        http_response_code(403);
        exit('Chỉ Admin được sửa tài khoản nhân viên hoặc quản trị viên.');
    }
}

// 3.1. Thêm mới hoặc Cập nhật tài khoản người dùng
if (isset($_POST['btn_save_user'])) {
    requirePermission('user.manage');
    $csrfTokenInput = $_POST['csrf_token'] ?? null;
    if (!is_string($csrfTokenInput) || !verifyCsrfToken($csrfTokenInput)) {
        http_response_code(403);
        exit('Yêu cầu không hợp lệ. Vui lòng tải lại trang.');
    }

    $uid = (int)($_POST['user_id'] ?? 0);
    $uname = trim($_POST['username'] ?? '');
    $uemail = trim($_POST['email'] ?? '');
    $urole = $_POST['role'] ?? 'user';
    $upass = $_POST['password'] ?? '';
    $uconfirm = $_POST['confirm_password'] ?? '';

    if ($uname === '' || !filter_var($uemail, FILTER_VALIDATE_EMAIL)) {
        $alert = "Lỗi: Tên đăng nhập không được trống và Email phải đúng định dạng!";
    } elseif (!in_array($urole, ['user', 'staff', 'admin'], true)) {
        $alert = "Lỗi: Vai trò không hợp lệ!";
    } elseif (($_SESSION['role'] ?? '') !== 'admin'
        && $urole !== 'user'
        && !($uid > 0 && $uid === (int)($_SESSION['user_id'] ?? 0) && $urole === ($_SESSION['role'] ?? ''))) {
        $alert = "Lỗi: Chỉ Admin được thay đổi vai trò nhân viên hoặc quản trị viên!";
    } else {
        if ($uid > 0) {
            $stmtTarget = $conn->prepare("SELECT role FROM users WHERE id = ?");
            $stmtTarget->bind_param("i", $uid);
            $stmtTarget->execute();
            $targetUser = $stmtTarget->get_result()->fetch_assoc();
            $targetRole = $targetUser['role'] ?? null;
            $stmtTarget->close();

            if ($targetRole === null) {
                $alert = "Lỗi: Không tìm thấy tài khoản cần cập nhật!";
            } elseif (($_SESSION['role'] ?? '') !== 'admin'
                && $targetRole !== 'user'
                && $uid !== (int)($_SESSION['user_id'] ?? 0)) {
                $alert = "Lỗi: Chỉ Admin được sửa tài khoản nhân viên hoặc quản trị viên!";
            } else {
                $urole = $targetRole;

                // Kiểm tra trùng username/email với tài khoản KHÁC
                $stmtDup = $conn->prepare("SELECT id FROM users WHERE (username = ? OR email = ?) AND id <> ?");
                $stmtDup->bind_param("ssi", $uname, $uemail, $uid);
                $stmtDup->execute();
                if ($stmtDup->get_result()->fetch_assoc()) {
                    $alert = "Lỗi: Tên đăng nhập hoặc Email đã thuộc về tài khoản khác!";
                    $stmtDup->close();
                } else {
                    $stmtDup->close();
                    if ($upass !== '' || $uconfirm !== '') {
                        if (strlen($upass) < 6) {
                            $alert = "Lỗi: Mật khẩu mới phải có tối thiểu 6 ký tự!";
                        } elseif ($upass !== $uconfirm) {
                            $alert = "Lỗi: Mật khẩu nhập lại không khớp!";
                        } else {
                            $hash = password_hash($upass, PASSWORD_DEFAULT);
                            $stmtUpd = $conn->prepare("UPDATE users SET username=?, email=?, role=?, password=? WHERE id=?");
                            $stmtUpd->bind_param("ssssi", $uname, $uemail, $urole, $hash, $uid);
                            $stmtUpd->execute();
                            $stmtUpd->close();
                            header("Location: admin.php?msg=" . urlencode("Đã cập nhật thông tin và mật khẩu mới cho '$uname'!"));
                            exit();
                        }
                    } else {
                        // Để trống mật khẩu thì giữ nguyên mật khẩu hiện tại.
                        $stmtUpd = $conn->prepare("UPDATE users SET username=?, email=?, role=? WHERE id=?");
                        $stmtUpd->bind_param("sssi", $uname, $uemail, $urole, $uid);
                        $stmtUpd->execute();
                        $stmtUpd->close();
                        header("Location: admin.php?msg=" . urlencode("Đã cập nhật thông tin tài khoản '$uname'!"));
                        exit();
                    }
                }
            }
        } else {
            // ĐĂNG KÝ TÀI KHOẢN MỚI (INSERT)
            if (strlen($upass) < 6) {
                $alert = "Lỗi: Mật khẩu phải có ít nhất 6 ký tự!";
            } elseif ($upass !== $uconfirm) {
                $alert = "Lỗi: Hai mật khẩu không giống nhau!";
            } else {
                $stmtDup = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
                $stmtDup->bind_param("ss", $uname, $uemail);
                $stmtDup->execute();
                if ($stmtDup->get_result()->fetch_assoc()) {
                    $alert = "Lỗi: Tên đăng nhập hoặc Email đã tồn tại!";
                    $stmtDup->close();
                } else {
                    $stmtDup->close();
                    $hash = password_hash($upass, PASSWORD_DEFAULT);
                    $stmtIns = $conn->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
                    $stmtIns->bind_param("ssss", $uname, $uemail, $hash, $urole);
                    $stmtIns->execute();
                    $stmtIns->close();
                    header("Location: admin.php?msg=" . urlencode("Đã đăng ký tài khoản mới '$uname' thành công!"));
                    exit();
                }
            }
        }
    }
}

// 3.2. Đổi nhanh quyền trực tiếp trên bảng 
if (isset($_POST['btn_change_role'])) {
    requirePermission('user.manage');
    $csrfTokenInput = $_POST['csrf_token'] ?? null;
    if (!is_string($csrfTokenInput) || !verifyCsrfToken($csrfTokenInput)) {
        http_response_code(403);
        exit('Yêu cầu không hợp lệ. Vui lòng tải lại trang.');
    }

    $userIdInput = $_POST['user_id'] ?? null;
    $uid = filter_var($userIdInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $new_role = $_POST['role'] ?? null;
    if ($uid === false || !is_string($new_role) || !in_array($new_role, ['user', 'staff', 'admin'], true)) {
        $alert = "Lỗi: Tài khoản hoặc vai trò không hợp lệ!";
    } elseif (($_SESSION['role'] ?? '') !== 'admin') {
        $alert = "Lỗi: Chỉ Admin được thay đổi vai trò tài khoản!";
    } elseif (isset($_SESSION['user_id']) && $uid === (int)$_SESSION['user_id']) {
        $alert = "Không thể tự thay đổi quyền của chính mình!";
    } else {
        $stmtTarget = $conn->prepare("SELECT role FROM users WHERE id = ?");
        $stmtTarget->bind_param("i", $uid);
        $stmtTarget->execute();
        $targetUser = $stmtTarget->get_result()->fetch_assoc();
        $targetRole = $targetUser['role'] ?? null;
        $stmtTarget->close();

        if ($targetRole === null) {
            $alert = "Lỗi: Không tìm thấy tài khoản!";
        } elseif ($targetRole === $new_role) {
            header("Location: admin.php?msg=" . urlencode("Vai trò của tài khoản #$uid không thay đổi."));
            exit();
        } else {
            $transactionStarted = false;
            $roleChangeError = null;
            try {
                if (!$conn->begin_transaction()) {
                    $roleChangeError = $conn->error;
                } else {
                    $transactionStarted = true;
                    $stmt = $conn->prepare("UPDATE users SET role = ? WHERE id = ?");
                    $stmt->bind_param("si", $new_role, $uid);
                    if (!$stmt->execute()) {
                        $roleChangeError = $stmt->error;
                    }
                    $stmt->close();

                    if ($roleChangeError === null) {
                        $deleteOverridesStmt = $conn->prepare("DELETE FROM user_permissions WHERE user_id = ?");
                        $deleteOverridesStmt->bind_param("i", $uid);
                        if (!$deleteOverridesStmt->execute()) {
                            $roleChangeError = $deleteOverridesStmt->error;
                        }
                        $deleteOverridesStmt->close();
                    }

                    if ($roleChangeError === null && !$conn->commit()) {
                        $roleChangeError = $conn->error;
                    }
                }

                if ($roleChangeError === null) {
                    $transactionStarted = false;
                    header("Location: admin.php?msg=" . urlencode("Đã đổi vai trò cho người dùng #$uid. Quyền tùy chỉnh riêng đã được đặt lại theo vai trò mới."));
                    exit();
                }
            } catch (mysqli_sql_exception $error) {
                $roleChangeError = $error->getMessage();
            }

            if ($roleChangeError !== null) {
                if ($transactionStarted) {
                    $conn->rollback();
                }
                error_log($roleChangeError);
                $alert = "Lỗi: Không thể cập nhật vai trò tài khoản. Vui lòng thử lại.";
            }
        }
    }
}

if (isset($_GET['del_user'])) {
    requirePermission('user.manage');
    $uid = (int)$_GET['del_user'];
    $stmtTarget = $conn->prepare("SELECT role FROM users WHERE id = ?");
    $stmtTarget->bind_param("i", $uid);
    $stmtTarget->execute();
    $targetUser = $stmtTarget->get_result()->fetch_assoc();
    $targetRole = $targetUser['role'] ?? null;
    $stmtTarget->close();

    if ($uid > 0
        && (!isset($_SESSION['user_id']) || $uid !== (int)$_SESSION['user_id'])
        && (($_SESSION['role'] ?? '') === 'admin' || $targetRole === 'user')) {
        $stmtDel = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmtDel->bind_param("i", $uid);
        $stmtDel->execute();
        $stmtDel->close();
    }
    header("Location: admin.php?msg=" . urlencode("Đã xóa tài khoản người dùng!"));
    exit();
}


// --- 4. CẬP NHẬT TRẠNG THÁI ĐƠN HÀNG ---
if (isset($_POST['btn_update_status'])) {
    requirePermission('order.manage');
    $csrfTokenInput = $_POST['csrf_token'] ?? null;
    if (!is_string($csrfTokenInput) || !verifyCsrfToken($csrfTokenInput)) {
        http_response_code(403);
        exit('Yêu cầu không hợp lệ. Vui lòng tải lại trang.');
    }

    $order_id = (int)($_POST['order_id'] ?? 0);
    $statusInput = $_POST['status'] ?? '';
    $status = is_string($statusInput) ? trim($statusInput) : '';
    $allowedStatuses = ['Chờ xác nhận', 'Đang xử lý', 'Đang giao hàng', 'Đã giao hàng', 'Đã hủy'];

    if ($order_id <= 0 || !in_array($status, $allowedStatuses, true)) {
        $alert = "Lỗi: Mã đơn hàng hoặc trạng thái không hợp lệ!";
    } else {
        $stmt = $conn->prepare("
            UPDATE orders
            SET cancelled_at = CASE
                    WHEN ? = 'Đã hủy' THEN
                        CASE WHEN status = 'Đã hủy' THEN cancelled_at ELSE CURRENT_TIMESTAMP END
                    ELSE NULL
                END,
                status = ?
            WHERE id = ?
        ");
        $stmt->bind_param("ssi", $status, $status, $order_id);
        $stmt->execute();
        $stmt->close();
        header("Location: admin.php?msg=" . urlencode("Đã cập nhật trạng thái đơn hàng #$order_id!"));
        exit();
    }
}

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
        <?php if (hasPermission('product.manage')): ?>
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
                                <a href="admin.php?delete_id=<?php echo $p['id']; ?>" class="btn-del" onclick="return confirm('Xóa mô hình này khỏi kho?')">Xóa</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <!-- KHU VỰC QUẢN LÝ TÀI KHOẢN NGƯỜI DÙNG  -->
        <?php if (hasPermission('user.manage')): ?>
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
                                  onsubmit="return confirm('Đổi vai trò sẽ xóa quyền tùy chỉnh riêng của tài khoản. Tiếp tục?');">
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
                                       onclick="return confirm('Xóa tài khoản này?');">Xóa</a>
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
        <?php if (hasAnyPermission(['category.manage', 'order.manage'])): ?>
        <div class="admin-two-cols">
            <!-- Quản lý Menu / Danh mục -->
            <?php if (hasPermission('category.manage')): ?>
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
                                       onclick="return confirm('Xóa danh mục này?')">Xóa</a>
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

            <?php if (hasPermission('order.manage')): ?>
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

    <script>
        function toggleCart() {
            document.getElementById('cart-drawer').classList.toggle('open');
            document.getElementById('cart-overlay').classList.toggle('show');
        }

        const adminCart = JSON.parse(localStorage.getItem('gunpla_cart')) || [];
        const cartCountEl = document.getElementById('cart-count');
        if (cartCountEl) {
            cartCountEl.innerText = adminCart.reduce((sum, item) => sum + (Number(item.qty) || 0), 0);
        }
    </script>

</body>
</html>
