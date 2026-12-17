<?php
require_once __DIR__ . '/../includes/permission.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../donhang.php');
    exit();
}

if (!isset($_SESSION['user_id']) || !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    header('Location: ../donhang.php?msg=invalid');
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$order_id = filter_var($_POST['order_id'] ?? null, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);

if ($order_id === false) {
    header('Location: ../donhang.php?msg=invalid');
    exit();
}

$stmt = $conn->prepare(
    "UPDATE orders
     SET status = 'Đã hủy', cancelled_at = NOW()
     WHERE id = ?
       AND user_id = ?
       AND LOWER(TRIM(status)) IN ('chờ xác nhận', 'cho xac nhan', 'chờ xử lý', 'cho xu ly', 'pending')"
);
$stmt->bind_param('ii', $order_id, $user_id);
$stmt->execute();
$updated = $stmt->affected_rows;
$stmt->close();

header('Location: ../donhang.php?msg=' . ($updated > 0 ? 'cancelled' : 'cannot_cancel'));
exit();
