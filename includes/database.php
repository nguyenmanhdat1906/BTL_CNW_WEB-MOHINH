<?php
// Khởi tạo CSDL web_mohinh, tự động tạo các bảng dữ liệu (products, orders, users, categories) 
// cùng 4 bảng phân quyền RBAC (roles, permissions, role_permissions, user_permissions), 
// nạp sẵn tài khoản admin và cung cấp hàm chống XSS/CSRF.

$conn = new mysqli("localhost", "root", "");
if ($conn->connect_error) {
    die("Kết nối MySQL thất bại: " . $conn->connect_error);
}

$conn->query("CREATE DATABASE IF NOT EXISTS web_mohinh CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$conn->select_db("web_mohinh");
$conn->set_charset("utf8mb4");

// 1. Tạo bảng sản phẩm (products)
$conn->query("CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    grade VARCHAR(20) NOT NULL,
    series VARCHAR(150) NOT NULL,
    price INT NOT NULL,
    image VARCHAR(255) NOT NULL
)");

// 2. Tạo bảng đơn hàng (orders)
$conn->query("CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    address TEXT NOT NULL,
    total_price INT NOT NULL,
    status VARCHAR(50) DEFAULT 'Chờ xác nhận',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    cancelled_at DATETIME DEFAULT NULL
)");

// Ghi nhận thời điểm hủy để chỉ cho phép xóa sau đủ 48 giờ.
$check_cancelled_at = $conn->query("SHOW COLUMNS FROM orders LIKE 'cancelled_at'");
if (!$check_cancelled_at) {
    die("Không thể kiểm tra cấu trúc thời gian hủy đơn hàng: " . $conn->error);
}
if ($check_cancelled_at->num_rows == 0) {
    if (!$conn->query("ALTER TABLE orders ADD cancelled_at DATETIME DEFAULT NULL")) {
        die("Không thể thêm cột thời gian hủy đơn hàng: " . $conn->error);
    }
    if (!$conn->query("UPDATE orders SET cancelled_at = CURRENT_TIMESTAMP WHERE status = 'Đã hủy'")) {
        die("Không thể khởi tạo thời gian hủy cho các đơn cũ: " . $conn->error);
    }
}

$check_order_user = $conn->query("SHOW COLUMNS FROM orders LIKE 'user_id'");
if ($check_order_user && $check_order_user->num_rows == 0) {
    $conn->query("ALTER TABLE orders ADD user_id INT NULL AFTER id");
}

// 3. Tạo bảng chi tiết từng món trong đơn hàng (order_items)
$conn->query("CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_name VARCHAR(150) NOT NULL,
    quantity INT NOT NULL,
    price INT NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
)");

// Dọn tự động các đơn đã hủy đủ 48 giờ khi ứng dụng nhận request.
$expired_orders = $conn->query("
    DELETE FROM orders
    WHERE status = 'Đã hủy'
      AND cancelled_at IS NOT NULL
      AND cancelled_at <= DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 2 DAY)
");
if (!$expired_orders) {
    die("Không thể tự động xóa các đơn hàng đã hủy quá hạn: " . $conn->error);
}

// Chèn sẵn dữ liệu mẫu nếu bảng products đang trống
$check_prod = $conn->query("SELECT COUNT(*) as total FROM products")->fetch_assoc();
if ($check_prod['total'] == 0) {
    $conn->query("INSERT INTO products (name, grade, series, price, image) VALUES 
        ('MGEX Strike Freedom Gundam', 'MG', 'Mobile Suit Gundam SEED Destiny', 3450000, 'images/wallpaperflare.com_wallpaper.jpg'),
        ('RG RX-93ff Nu Gundam', 'RG', 'Char\'s Counterattack', 1150000, 'images/wallpaperflare.com_wallpaper.jpg'),
        ('PG RX-0 Unicorn Gundam', 'PG', 'Mobile Suit Gundam Unicorn', 4800000, 'images/wallpaperflare.com_wallpaper.jpg'),
        ('HG Gundam Aerial Rebuild', 'HG', 'The Witch from Mercury', 480000, 'images/wallpaperflare.com_wallpaper.jpg'),
        ('MG ASW-G-08 Gundam Barbatos', 'MG', 'Iron-Blooded Orphans', 1250000, 'images/wallpaperflare.com_wallpaper.jpg'),
        ('RG MSN-04 Sazabi', 'RG', 'Char\'s Counterattack', 1100000, 'images/wallpaperflare.com_wallpaper.jpg')
    ");
}
// 4. Tạo bảng users và thêm cột phân quyền (role)
$conn->query("CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(20) DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Bảng vai trò và quyền RBAC
$rolePermissionsTableExists = $conn->query("
    SELECT COUNT(*) AS table_count
    FROM information_schema.tables
    WHERE table_schema = DATABASE() AND table_name = 'role_permissions'
");
if (!$rolePermissionsTableExists) {
    die("Không thể kiểm tra cấu trúc bảng phân quyền: " . $conn->error);
}
$initializeRolePermissions = (int)$rolePermissionsTableExists->fetch_assoc()['table_count'] === 0;

$rbacSchema = [
    "CREATE TABLE IF NOT EXISTS roles (
        code VARCHAR(30) PRIMARY KEY,
        name VARCHAR(100) NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "CREATE TABLE IF NOT EXISTS permissions (
        code VARCHAR(60) PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        description VARCHAR(255) NOT NULL DEFAULT ''
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "CREATE TABLE IF NOT EXISTS role_permissions (
        role_code VARCHAR(30) NOT NULL,
        permission_code VARCHAR(60) NOT NULL,
        PRIMARY KEY (role_code, permission_code),
        CONSTRAINT fk_role_permissions_role FOREIGN KEY (role_code)
            REFERENCES roles(code) ON DELETE CASCADE,
        CONSTRAINT fk_role_permissions_permission FOREIGN KEY (permission_code)
            REFERENCES permissions(code) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "CREATE TABLE IF NOT EXISTS user_permissions (
        user_id INT NOT NULL,
        permission_code VARCHAR(60) NOT NULL,
        is_granted TINYINT(1) NOT NULL DEFAULT 0,
        PRIMARY KEY (user_id, permission_code),
        CONSTRAINT fk_user_permissions_user FOREIGN KEY (user_id)
            REFERENCES users(id) ON DELETE CASCADE,
        CONSTRAINT fk_user_permissions_permission FOREIGN KEY (permission_code)
            REFERENCES permissions(code) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
];
foreach ($rbacSchema as $schemaQuery) {
    if (!$conn->query($schemaQuery)) {
        die("Không thể tạo cấu trúc phân quyền: " . $conn->error);
    }
}

$roleSeed = $conn->query("
    INSERT INTO roles (code, name) VALUES
        ('admin', 'Quản trị viên'),
        ('staff', 'Nhân viên'),
        ('user', 'Khách hàng')
    ON DUPLICATE KEY UPDATE name = VALUES(name)
");
if (!$roleSeed) {
    die("Không thể khởi tạo vai trò: " . $conn->error);
}

$permissionSeed = $conn->query("
    INSERT INTO permissions (code, name, description) VALUES
        ('order.view', 'Xem đơn hàng của tôi', 'Xem lịch sử đơn hàng cá nhân'),
        ('order.create', 'Tạo đơn hàng', 'Đặt hàng từ cửa hàng'),
        ('product.manage', 'Quản lý sản phẩm', 'Thêm, sửa và xóa sản phẩm'),
        ('category.manage', 'Quản lý danh mục', 'Thêm và xóa danh mục sản phẩm'),
        ('order.manage', 'Quản lý đơn hàng', 'Xem và cập nhật trạng thái đơn hàng'),
        ('user.manage', 'Quản lý tài khoản', 'Tạo, sửa, xóa tài khoản và vai trò'),
        ('permission.manage', 'Phân quyền', 'Cấp quyền cho các vai trò')
    ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description)
");
if (!$permissionSeed) {
    die("Không thể khởi tạo danh sách quyền: " . $conn->error);
}

if ($initializeRolePermissions) {
    $defaultRolePermissions = $conn->query("
        INSERT IGNORE INTO role_permissions (role_code, permission_code) VALUES
            ('staff', 'product.manage'),
            ('staff', 'category.manage'),
            ('staff', 'order.manage'),
            ('staff', 'order.view'),
            ('staff', 'order.create'),
            ('user', 'order.view'),
            ('user', 'order.create')
    ");
    if (!$defaultRolePermissions) {
        die("Không thể khởi tạo quyền mặc định: " . $conn->error);
    }
}

// Tự động thêm cột role nếu bảng users đã tạo từ trước đó
$check_col = $conn->query("SHOW COLUMNS FROM users LIKE 'role'");
if ($check_col && $check_col->num_rows == 0) {
    $conn->query("ALTER TABLE users ADD role VARCHAR(20) DEFAULT 'user'");
}

// Tự động tạo tài khoản admin mặc định nếu chưa có (User: admin | Pass: admin123)
$check_admin = $conn->query("SELECT id FROM users WHERE username = 'admin'");
if ($check_admin && $check_admin->num_rows == 0) {
    $admin_pass = password_hash("admin123", PASSWORD_DEFAULT);
    $conn->query("INSERT INTO users (username, email, password, role) VALUES ('admin', 'admin@gunplahub.vn', '$admin_pass', 'admin')");
}
// 5. Tạo bảng danh mục/menu phân cấp (categories)
$conn->query("CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(20) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL
)");

// Chèn sẵn danh mục mẫu nếu bảng đang trống
$check_cat = $conn->query("SELECT COUNT(*) as total FROM categories")->fetch_assoc();
if ($check_cat['total'] == 0) {
    $conn->query("INSERT INTO categories (code, name) VALUES 
        ('HG', 'High Grade (HG 1/144)'),
        ('RG', 'Real Grade (RG 1/144)'),
        ('MG', 'Master Grade (MG 1/100)'),
        ('PG', 'Perfect Grade (PG 1/60)')
    ");
}
// --- BỔ SUNG TỪ TX04 & TX05 (KHÔNG ẢNH HƯỞNG CODE CŨ CỦA NHÓM) ---

// 1. Bổ sung cột parent_id cho bảng categories để làm danh mục đa cấp (TX04)
$check_parent = $conn->query("SHOW COLUMNS FROM categories LIKE 'parent_id'");
if ($check_parent && $check_parent->num_rows == 0) {
    $conn->query("ALTER TABLE categories ADD parent_id INT NOT NULL DEFAULT 0");
}

// 2. Khởi tạo thêm kết nối $pdo (chuẩn TX04/TX05) dùng chung CSDL web_mohinh
try {
    $pdo = new PDO("mysql:host=localhost;dbname=web_mohinh;charset=utf8mb4", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch (PDOException $e) {
    die("Lỗi kết nối PDO: " . $e->getMessage());
}

// 3. Các hàm bảo mật chống XSS & CSRF từ TX05
if (!function_exists('e')) {
    function e(string $val): string {
        return htmlspecialchars($val, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('getCsrfToken')) {
    function getCsrfToken(): string {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}
if (!function_exists('verifyCsrfToken')) {
    function verifyCsrfToken(?string $token): bool {
        if (session_status() === PHP_SESSION_NONE) session_start();
        return isset($_SESSION['csrf_token']) && is_string($token) && hash_equals($_SESSION['csrf_token'], $token);
    }
}

?>

