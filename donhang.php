<?php
require_once 'includes/permission.php';

if (!isset($_SESSION['user_id'], $_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

requirePermission('order.view');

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
    <link rel="stylesheet" href="css/donhang.css?v=3">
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
            $orderAlerts = [
                'cancelled' => 'Đã hủy đơn hàng thành công.',
                'cannot_cancel' => 'Đơn hàng này không thể hủy (đã xử lý hoặc không thuộc tài khoản của bạn).',
                'invalid' => 'Yêu cầu hủy đơn không hợp lệ. Vui lòng tải lại trang.'
            ];
            $msgKey = $_GET['msg'] ?? '';
            if (is_string($msgKey) && isset($orderAlerts[$msgKey])):
            ?>
                <div class="alert-banner" style="margin-bottom: 16px;">
                    <?php echo htmlspecialchars($orderAlerts[$msgKey], ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <?php
            $user_id = (int)$_SESSION['user_id'];
            $stmt = $conn->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $orders = $stmt->get_result();

            if ($orders->num_rows > 0):
                $orderCount = $orders->num_rows;
                $grandTotal = 0;
                $orderRows = [];
                while ($row = $orders->fetch_assoc()) {
                    $orderRows[] = $row;
                    if (mb_strtolower(trim((string)$row['status']), 'UTF-8') !== 'đã hủy') {
                        $grandTotal += (float)$row['total_price'];
                    }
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
                        'đang giao hàng' => 'status-processing',
                        'dang giao' => 'status-processing',
                        'đã giao hàng' => 'status-completed',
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
                            <?php
                                $canCancel = in_array($statusKey, ['pending', 'chờ xử lý', 'cho xu ly', 'chờ xác nhận', 'cho xac nhan'], true);
                                if ($canCancel):
                                ?>
                                    <form method="POST" action="actions/huy_donhang.php" onsubmit="return confirm('Pilot chắc chắn muốn hủy đơn #<?php echo $oid; ?>?');" style="margin-top: 10px;">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(getCsrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
                                        <input type="hidden" name="order_id" value="<?php echo $oid; ?>">
                                        <button type="submit" class="cancel-order-btn">Hủy đơn</button>
                                    </form>
                            <?php endif; ?>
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

    <script>
        let cart = JSON.parse(localStorage.getItem('gunpla_cart')) || [];

        function toggleCart() {
            document.getElementById('cart-drawer').classList.toggle('open');
            document.getElementById('cart-overlay').classList.toggle('show');
        }

        function changeQty(index, delta) {
            cart[index].qty += delta;
            if (cart[index].qty <= 0) cart.splice(index, 1);
            saveAndRenderCart();
        }

        function removeItem(index) {
            cart.splice(index, 1);
            saveAndRenderCart();
        }

        async function checkout() {
            if (cart.length === 0) {
                alert('Giỏ hàng của bạn đang trống!');
                return;
            }

            const cusName = document.getElementById('cus-name').value.trim();
            const cusPhone = document.getElementById('cus-phone').value.trim();
            const cusAddress = document.getElementById('cus-address').value.trim();

            if (!cusName || !cusPhone || !cusAddress) {
                alert('Vui lòng điền đầy đủ tên, số điện thoại và địa chỉ giao hàng!');
                return;
            }

            try {
                const response = await fetch('actions/luu_donhang.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': '<?php echo htmlspecialchars(getCsrfToken(), ENT_QUOTES, "UTF-8"); ?>'
                    },
                    body: JSON.stringify({
                        customer_name: cusName,
                        phone: cusPhone,
                        address: cusAddress,
                        items: cart.map(item => ({
                            id: item.id || null,
                            name: item.name,
                            qty: item.qty
                        }))
                    })
                });

                const result = await response.json();
                if (result.status === 'success') {
                    alert(result.message);
                    cart = [];
                    saveAndRenderCart();
                    toggleCart();
                    window.location.reload();
                } else {
                    alert(result.message || 'Không thể tạo đơn hàng!');
                }
            } catch (error) {
                alert('Không thể kết nối máy chủ. Vui lòng thử lại!');
            }
        }

        function escapeHtml(str) {
            return String(str).replace(/[&<>"']/g, ch => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
            })[ch]);
        }

        function saveAndRenderCart() {
            localStorage.setItem('gunpla_cart', JSON.stringify(cart));
            const count = document.getElementById('cart-count');
            const items = document.getElementById('cart-items');
            const total = document.getElementById('cart-total-price');
            if (count) count.innerText = cart.reduce((sum, item) => sum + item.qty, 0);
            if (!items || !total) return;

            if (cart.length === 0) {
                items.innerHTML = '<p class="empty-cart">Chưa có mô hình nào trong kho của bạn.</p>';
                total.innerText = '0₫';
                return;
            }

            let html = '';
            let sum = 0;
            cart.forEach((item, index) => {
                sum += item.price * item.qty;
                html += `<div class="cart-item">
                    <img src="${escapeHtml(item.image)}" alt="${escapeHtml(item.name)}">
                    <div class="item-details">
                        <h4>${escapeHtml(item.name)}</h4>
                        <span class="item-price">${Number(item.price).toLocaleString('vi-VN')}₫</span>
                        <div class="qty-controls">
                            <button onclick="changeQty(${index}, -1)">-</button>
                            <span>${Number(item.qty)}</span>
                            <button onclick="changeQty(${index}, 1)">+</button>
                        </div>
                    </div>
                    <button class="remove-btn" onclick="removeItem(${index})" title="Xóa khỏi giỏ">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="3 6 5 6 21 6"></polyline>
                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                        </svg>
                    </button>
                </div>`;
            });
            items.innerHTML = html;
            total.innerText = sum.toLocaleString('vi-VN') + '₫';
        }


        document.addEventListener('DOMContentLoaded', () => {
            saveAndRenderCart();
            document.querySelectorAll('.nav-links a').forEach(link => {
                if (link.getAttribute('href') === 'donhang.php') link.classList.add('active');
            });
        });
    </script>
</body>
</html>
