<?php
// API nhận dữ liệu giỏ hàng từ giao diện để lưu đơn hàng
// vào bảng orders và order_items, chặn nếu thiếu quyền order.create.
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/permission.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Phương thức không hợp lệ.']);
    exit();
}

if (!hasPermission('order.create')) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Bạn cần đăng nhập để đặt hàng.']);
    exit();
}

$csrfHeader = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
if (!is_string($csrfHeader) || !verifyCsrfToken($csrfHeader)) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Phiên làm việc không hợp lệ. Vui lòng tải lại trang.']);
    exit();
}


// Đọc dữ liệu JSON gửi từ JavaScript
$data = json_decode(file_get_contents('php://input'), true);

if (!is_array($data) || empty($data['items']) || !is_array($data['items'])) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Giỏ hàng trống hoặc dữ liệu không hợp lệ!']);
    exit();
}

$customer_name = trim((string)($data['customer_name'] ?? ''));
$phone = trim((string)($data['phone'] ?? ''));
$address = trim((string)($data['address'] ?? ''));
$items = $data['items'];

if ($customer_name === '' || $phone === '' || $address === '') {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Vui lòng điền đầy đủ Tên, Số điện thoại và Địa chỉ!']);
    exit();
}

// Danh mục dụng cụ cố định ở cột phải (nếu chưa thêm vào bảng products)
$fixed_tools = [
    'Kìm cắt mô hình GodHand' => 1250000,
    'Kìm cắt GodHand' => 1250000,
    'Bút kẻ lằn chìm Gundam Marker' => 65000,
];

$stmt_by_id = $conn->prepare('SELECT name, price FROM products WHERE id = ? LIMIT 1');
$stmt_by_name = $conn->prepare('SELECT name, price FROM products WHERE name = ? LIMIT 1');

$verified_items = [];
$total_price = 0;

foreach ($items as $item) {
    if (!is_array($item)) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Dữ liệu sản phẩm không hợp lệ.']);
        exit();
    }

    $qty = filter_var($item['qty'] ?? null, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 999],
    ]);
    if ($qty === false) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Số lượng sản phẩm phải từ 1 đến 999.']);
        exit();
    }

    $prod_id = filter_var($item['id'] ?? $item['product_id'] ?? null, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1],
    ]);
    $item_name = trim((string)($item['name'] ?? ''));

    $product = null;
    if ($prod_id !== false) {
        $stmt_by_id->bind_param('i', $prod_id);
        $stmt_by_id->execute();
        $product = $stmt_by_id->get_result()->fetch_assoc();
    } elseif ($item_name !== '') {
        $stmt_by_name->bind_param('s', $item_name);
        $stmt_by_name->execute();
        $product = $stmt_by_name->get_result()->fetch_assoc();
    }

    if ($product) {
        $unit_price = (int)$product['price'];
        $verified_name = (string)$product['name'];
    } elseif ($item_name !== '' && isset($fixed_tools[$item_name])) {
        $unit_price = $fixed_tools[$item_name];
        $verified_name = $item_name;
    } else {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Sản phẩm không tồn tại trong kho: ' . $item_name]);
        exit();
    }

    if ($unit_price <= 0) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Giá sản phẩm trong kho chưa hợp lệ.']);
        exit();
    }

    $total_price += $unit_price * $qty;
    $verified_items[] = [
        'name' => $verified_name,
        'qty' => $qty,
        'price' => $unit_price,
    ];
}

$stmt_by_id->close();
$stmt_by_name->close();

$conn->begin_transaction();
try {
    // 1. Lưu thông tin chung vào bảng orders với tổng tiền do máy chủ tính
    $user_id = (int)$_SESSION['user_id'];
    $stmt = $conn->prepare('INSERT INTO orders (user_id, customer_name, phone, address, total_price) VALUES (?, ?, ?, ?, ?)');
    $stmt->bind_param('isssi', $user_id, $customer_name, $phone, $address, $total_price);
    $stmt->execute();
    $order_id = (int)$stmt->insert_id;
    $stmt->close();

    // 2. Lưu từng sản phẩm vào bảng order_items với đơn giá gốc từ products
    $stmt_item = $conn->prepare('INSERT INTO order_items (order_id, product_name, quantity, price) VALUES (?, ?, ?, ?)');
    foreach ($verified_items as $v_item) {
        $stmt_item->bind_param('isii', $order_id, $v_item['name'], $v_item['qty'], $v_item['price']);
        $stmt_item->execute();
    }
    $stmt_item->close();

    $conn->commit();
    echo json_encode([
        'status' => 'success',
        'order_id' => $order_id,
        'total_price' => $total_price,
        'message' => "Đặt hàng thành công! Mã đơn hàng của Pilot là #$order_id (Tổng: " . number_format($total_price, 0, ',', '.') . '₫)',
    ]);
} catch (Throwable $e) {
    $conn->rollback();
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Lỗi lưu đơn hàng. Vui lòng thử lại.']);
}

$conn->close();
