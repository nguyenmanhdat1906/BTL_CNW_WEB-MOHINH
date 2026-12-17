<?php
require_once 'includes/menu_access.php';
requireMenuPage(['url' => 'donhang.php', 'permission_code' => 'order.view']);

if (!isset($_SESSION['username'])) {
    http_response_code(403);
    exit('Bạn cần đăng nhập để xem lịch sử đơn hàng.');
}

$username = $_SESSION['username'];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lịch sử đơn hàng - GUNPLA HUB</title>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@500;700;900&family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/trangchu.css?v=3">
    <link rel="stylesheet" href="css/donhang.css?v=2">
</head>
<body>
    <?php include 'components/header.html'; ?>

    <main class="order-history-container">
        <div class="glass-panel">
            <div class="orders-heading">
                <div>
                    <span class="eyebrow">TRUNG TÂM PILOT</span>
                    <h1>Lịch sử đơn hàng</h1>
                    <p>Tài khoản: <strong><?php echo htmlspecialchars($username); ?></strong></p>
                </div>
                <a href="trangchu.php#products" class="shop-more-btn">Tiếp tục mua sắm</a>
            </div>

            <?php
            $stmt = $conn->prepare("SELECT * FROM orders WHERE customer_name = ? ORDER BY id DESC");
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $orders = $stmt->get_result();

            if ($orders->num_rows > 0):
                $orderCount = $orders->num_rows;
                $grandTotal = 0;
                $orderRows = [];
                while ($row = $orders->fetch_assoc()) {
                    $orderRows[] = $row;
                    $grandTotal += (float)$row['total_price'];
                }
            ?>
                <div class="order-summary">
                    <div class="summary-item">
                        <span>Tổng đơn hàng</span>
                        <strong><?php echo $orderCount; ?></strong>
                    </div>
                    <div class="summary-item">
                        <span>Tổng chi tiêu</span>
                        <strong><?php echo number_format($grandTotal, 0, ',', '.'); ?>₫</strong>
                    </div>
                </div>

                <?php foreach ($orderRows as $o):
                    $oid = (int)$o['id'];
                    $itemStmt = $conn->prepare("SELECT product_name, quantity, price FROM order_items WHERE order_id = ?");
                    $itemStmt->bind_param("i", $oid);
                    $itemStmt->execute();
                    $items = $itemStmt->get_result();

                    $rawStatus = (string)$o['status'];
                    $statusKey = mb_strtolower(trim($rawStatus), 'UTF-8');
                    $statusClasses = [
                        'pending' => 'status-pending',
                        'chờ xử lý' => 'status-pending',
                        'cho xu ly' => 'status-pending',
                        'đang xử lý' => 'status-processing',
                        'dang xu ly' => 'status-processing',
                        'đã xác nhận' => 'status-processing',
                        'da xac nhan' => 'status-processing',
                        'đang giao' => 'status-processing',
                        'dang giao' => 'status-processing',
                        'đã giao' => 'status-completed',
                        'da giao' => 'status-completed',
                        'hoàn thành' => 'status-completed',
                        'hoan thanh' => 'status-completed',
                        'đã hủy' => 'status-cancelled',
                        'da huy' => 'status-cancelled'
                    ];
                    $cssClass = $statusClasses[$statusKey] ?? 'status-pending';
                ?>
                    <article class="order-card">
                        <header class="order-card-header">
                            <div>
                                <strong class="order-code">MÃ ĐƠN #<?php echo $oid; ?></strong>
                                <span class="order-date">Ngày đặt: <?php echo date('d/m/Y - H:i', strtotime($o['created_at'])); ?></span>
                            </div>
                            <span class="order-status <?php echo $cssClass; ?>"><?php echo htmlspecialchars($rawStatus); ?></span>
                        </header>

                        <div class="order-items">
                            <?php while ($it = $items->fetch_assoc()):
                                $lineTotal = (float)$it['price'] * (int)$it['quantity'];
                            ?>
                                <div class="order-item-row">
                                    <div class="item-name">
                                        <span class="item-dot"></span>
                                        <span><?php echo htmlspecialchars($it['product_name']); ?></span>
                                        <strong>x<?php echo (int)$it['quantity']; ?></strong>
                                    </div>
                                    <span class="item-price"><?php echo number_format($lineTotal, 0, ',', '.'); ?>₫</span>
                                </div>
                            <?php endwhile; ?>
                        </div>

                        <footer class="order-card-footer">
                            <div class="order-address">
                                <span class="address-icon">📍</span>
                                <div>
                                    <small>Địa chỉ giao hàng</small>
                                    <strong><?php echo htmlspecialchars($o['address']); ?></strong>
                                    <span>SĐT: <?php echo htmlspecialchars($o['phone']); ?></span>
                                </div>
                            </div>
                            <div class="order-total">
                                <small>Tổng thanh toán</small>
                                <strong><?php echo number_format($o['total_price'], 0, ',', '.'); ?>₫</strong>
                            </div>
                        </footer>
                    </article>
                <?php
                    $itemStmt->close();
                endforeach;
            else:
            ?>
                <div class="empty-order">
                    <div class="empty-order-icon">📦</div>
                    <h2>Chưa có đơn hàng</h2>
                    <p>Pilot chưa ghi nhận đơn hàng nào. Hãy ghé Kho mô hình để bắt đầu.</p>
                    <a href="trangchu.php#products" class="shop-more-btn">Khám phá mô hình</a>
                </div>
            <?php endif; $stmt->close(); ?>
        </div>
    </main>

    <?php include 'components/footer.html'; ?>

    <script src="js/donhang.js"></script>
</body>
</html>
