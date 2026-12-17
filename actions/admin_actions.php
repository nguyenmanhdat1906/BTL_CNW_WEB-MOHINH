<?php
if (!defined('ADMIN_PAGE_CONTEXT')) {
    http_response_code(404);
    exit;
}
$edit_product = null;

// --- 1. CRUD SẢN PHẨM (THÊM, SỬA, XÓA) ---
if (isset($_GET['edit_id'])) {
    requireMenuAction($adminMenuPage, 'product.manage');
    $eid = (int)$_GET['edit_id'];
    $stmtEdit = $conn->prepare("SELECT * FROM products WHERE id = ?");
    $stmtEdit->bind_param("i", $eid);
    $stmtEdit->execute();
    $edit_product = $stmtEdit->get_result()->fetch_assoc();
    $stmtEdit->close();
}

// Xử lý Lưu (Thêm mới hoặc Cập nhật)
if (isset($_POST['btn_save_product'])) {
    requireMenuAction($adminMenuPage, 'product.manage');
    $csrfTokenInput = $_POST['csrf_token'] ?? null;
    if (!is_string($csrfTokenInput) || !verifyCsrfToken($csrfTokenInput)) {
        http_response_code(403);
        exit('Yêu cầu không hợp lệ. Vui lòng tải lại trang.');
    }

    $prod_id = (int)$_POST['prod_id'];
    $name = trim($_POST['name']);
    $grade = $_POST['grade'];
    $series = trim($_POST['series']);
    $price = (int)$_POST['price'];
    $image_path = $_POST['old_image'];

    $target_dir = "images/";
    if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);

    if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $file_name = time() . "_" . basename($_FILES['image']['name']);
        $target_file = $target_dir . $file_name;
        if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
            $image_path = $target_file;
        }
    }

    if ($prod_id > 0) {
        // UPDATE (Sửa sản phẩm)
        $stmt = $conn->prepare("UPDATE products SET name=?, grade=?, series=?, price=?, image=? WHERE id=?");
        $stmt->bind_param("sssisi", $name, $grade, $series, $price, $image_path, $prod_id);
        $stmt->execute();
        $stmt->close();
        header("Location: admin.php?msg=" . urlencode("Đã cập nhật mô hình '$name' thành công!"));
        exit();
    } else {
        // CREATE (Thêm mới sản phẩm)
        if (empty($image_path)) $image_path = "images/wallpaperflare.com_wallpaper.jpg";
        $stmt = $conn->prepare("INSERT INTO products (name, grade, series, price, image) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssis", $name, $grade, $series, $price, $image_path);
        $stmt->execute();
        $stmt->close();
        header("Location: admin.php?msg=" . urlencode("Đã thêm mô hình '$name' vào kho!"));
        exit();
    }
}

// DELETE (Xóa sản phẩm)
if (isset($_GET['delete_id'])) {
    requireMenuAction($adminMenuPage, 'product.manage');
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
    requireMenuAction($adminMenuPage, 'category.manage');
    $csrfTokenInput = $_POST['csrf_token'] ?? null;
    if (!is_string($csrfTokenInput) || !verifyCsrfToken($csrfTokenInput)) {
        http_response_code(403);
        exit('Yêu cầu không hợp lệ. Vui lòng tải lại trang.');
    }

    $code = strtoupper(trim($_POST['cat_code']));
    $cname = trim($_POST['cat_name']);
    $stmt = $conn->prepare("INSERT INTO categories (code, name) VALUES (?, ?)");
    $stmt->bind_param("ss", $code, $cname);
    if ($stmt->execute()) {
        $stmt->close();
        header("Location: admin.php?msg=" . urlencode("Đã thêm danh mục '$cname' lên Menu!"));
        exit();
    }
    $stmt->close();
}

if (isset($_GET['del_cat'])) {
    requireMenuAction($adminMenuPage, 'category.manage');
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
    requireMenuAction($adminMenuPage, 'user.manage');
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
    requireMenuAction($adminMenuPage, 'user.manage');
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
    requireMenuAction($adminMenuPage, 'user.manage');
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
    requireMenuAction($adminMenuPage, 'user.manage');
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
    requireMenuAction($adminMenuPage, 'order.manage');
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
