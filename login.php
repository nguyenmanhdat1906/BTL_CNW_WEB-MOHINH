<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'includes/database.php';

$message = "";
$msg_type = ""; // 'success' hoặc 'error'

// XỬ LÝ ĐĂNG KÝ
if (isset($_POST['btn_register'])) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $message = "Phiên làm việc không hợp lệ. Vui lòng tải lại trang!";
        $msg_type = "error";
    } else {
        $username = trim($_POST['reg_username'] ?? '');
        $email = trim($_POST['reg_email'] ?? '');
        $password = (string)($_POST['reg_password'] ?? '');
        $confirm_password = (string)($_POST['reg_confirm_password'] ?? '');

        if ($username === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = "Tên tài khoản không được trống và Email phải đúng định dạng!";
            $msg_type = "error";
        } elseif (strlen($password) < 6) {
            $message = "Mật khẩu phải có tối thiểu 6 ký tự!";
            $msg_type = "error";
        } elseif ($password !== $confirm_password) {
            $message = "Mật khẩu nhập lại không khớp!";
            $msg_type = "error";
        } else {
            // Kiểm tra xem username hoặc email đã tồn tại chưa
            $check = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $check->bind_param("ss", $username, $email);
            $check->execute();
            $check->store_result();

            if ($check->num_rows > 0) {
                $message = "Tên tài khoản hoặc Email đã được sử dụng!";
                $msg_type = "error";
            } else {
                // Mã hóa mật khẩu an toàn và lưu vào DB
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
                $stmt->bind_param("sss", $username, $email, $hashed_password);

                if ($stmt->execute()) {
                    $message = "Đăng ký Pilot thành công! Hãy đăng nhập ngay.";
                    $msg_type = "success";
                } else {
                    $message = "Có lỗi xảy ra, vui lòng thử lại!";
                    $msg_type = "error";
                }
                $stmt->close();
            }
            $check->close();
        }
    }
}

// XỬ LÝ ĐĂNG NHẬP
if (isset($_POST['btn_login'])) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $message = "Phiên làm việc không hợp lệ. Vui lòng tải lại trang!";
        $msg_type = "error";
    } else {
        $login_input = trim($_POST['username'] ?? '');
        $password = (string)($_POST['password'] ?? '');

        // Lấy thêm cột role
        $stmt = $conn->prepare("SELECT id, username, password, role FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $login_input, $login_input);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($row = $result->fetch_assoc()) {
            if (password_verify($password, $row['password'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $row['id'];
                $_SESSION['username'] = $row['username'];
                $_SESSION['role'] = $row['role']; // Lưu quyền vào Session
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); // Làm mới CSRF token sau đăng nhập

                // Nếu là admin thì chuyển thẳng vào trang quản trị, khách thì về trang chủ
                if ($row['role'] === 'admin') {
                    header("Location: admin.php");
                } else {
                    header("Location: trangchu.php");
                }
                exit();
            } else {
                $message = "Sai mật khẩu! Vui lòng kiểm tra lại.";
                $msg_type = "error";
            }
        } else {
            $message = "Tài khoản không tồn tại!";
            $msg_type = "error";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập & Đăng ký - Gundam Store</title>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@500;700;900&family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/login.css?v=99">
</head>
<body>

    <div class="glass-container">
        <div class="tab-header">
            <button type="button" id="btn-tab-login" class="tab-btn active" onclick="switchTab('login')">ĐĂNG NHẬP</button>
            <button type="button" id="btn-tab-register" class="tab-btn" onclick="switchTab('register')">ĐĂNG KÝ</button>
        </div>

        <!-- Hiển thị thông báo từ PHP -->
        <?php if (!empty($message)): ?>
            <div class="alert-box alert-<?php echo $msg_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <!-- FORM ĐĂNG NHẬP -->
        <form id="login-form" class="auth-form active" action="login.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo e(getCsrfToken()); ?>">
            <h2>PILOT LOGIN</h2>
            <p class="subtitle">Chào mừng trở lại xưởng lắp ráp Gunpla</p>

            <div class="input-group">
                <input type="text" name="username" placeholder="Tên đăng nhập hoặc Email" required>
            </div>

            <div class="input-group password-wrapper">
                <input type="password" id="login-pass" name="password" placeholder="Mật khẩu" required>
                <span class="toggle-eye" onclick="togglePassword('login-pass', this)" title="Hiện/Ẩn mật khẩu">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                </span>
            </div>

            <button type="submit" name="btn_login" class="submit-btn">KHỞI ĐỘNG (LOGIN)</button>

            <div class="form-footer">
                <a href="#">Quên mật khẩu?</a>
                <a href="trangchu.php">← Về trang chủ</a>
            </div>
        </form>

        <!-- FORM ĐĂNG KÝ -->
        <form id="register-form" class="auth-form" action="login.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo e(getCsrfToken()); ?>">
            <h2>NEW PILOT</h2>
            <p class="subtitle">Tạo tài khoản để sưu tầm mô hình</p>

            <div class="input-group">
                <input type="text" name="reg_username" placeholder="Tên tài khoản" required>
            </div>

            <div class="input-group">
                <input type="email" name="reg_email" placeholder="Địa chỉ Email" required>
            </div>

            <div class="input-group password-wrapper">
                <input type="password" id="reg-pass" name="reg_password" placeholder="Mật khẩu" required>
                <span class="toggle-eye" onclick="togglePassword('reg-pass', this)" title="Hiện/Ẩn mật khẩu">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                </span>
            </div>

            <div class="input-group password-wrapper">
                <input type="password" id="reg-confirm-pass" name="reg_confirm_password" placeholder="Nhập lại mật khẩu" required>
                <span class="toggle-eye" onclick="togglePassword('reg-confirm-pass', this)" title="Hiện/Ẩn mật khẩu">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                </span>
            </div>

            <button type="submit" name="btn_register" class="submit-btn">ĐĂNG KÝ NGAY</button>

            <div class="form-footer">
                <a href="trangchu.php">← Về trang chủ</a>
            </div>
        </form>
    </div>

    <script>
        function switchTab(tab) {
            const loginForm = document.getElementById('login-form');
            const registerForm = document.getElementById('register-form');
            const btnLogin = document.getElementById('btn-tab-login');
            const btnRegister = document.getElementById('btn-tab-register');

            if (tab === 'login') {
                loginForm.classList.add('active');
                registerForm.classList.remove('active');
                btnLogin.classList.add('active');
                btnRegister.classList.remove('active');
            } else {
                registerForm.classList.add('active');
                loginForm.classList.remove('active');
                btnRegister.classList.add('active');
                btnLogin.classList.remove('active');
            }
        }
        function togglePassword(inputId, iconSpan) {
            const input = document.getElementById(inputId);
            const eyeOpen = `<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>`;
            const eyeSlash = `<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>`;

            if (input.type === "password") {
                input.type = "text";
                iconSpan.innerHTML = eyeSlash;
                iconSpan.style.color = "#00d2ff";
            } else {
                input.type = "password";
                iconSpan.innerHTML = eyeOpen;
                iconSpan.style.color = "#6c757d";
            }
        }
    </script>
</body>
</html>
