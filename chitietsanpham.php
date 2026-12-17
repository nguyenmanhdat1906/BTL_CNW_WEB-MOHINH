<?php
session_start();
require_once 'includes/database.php';

// Lấy ID sản phẩm từ URL (?id=...)
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$product = $result->fetch_assoc();
$stmt->close();

// Nếu không tìm thấy sản phẩm, quay về trang chủ
if (!$product) {
    header("Location: trangchu.php");
    exit();
}

// Thông số kỹ thuật tự động theo Grade
$specs = [
    'HG' => ['scale' => '1/144 (~13cm)', 'runners' => '8 - 12 vỉ nhựa', 'difficulty' => 'Dễ (Phù hợp người mới)'],
    'RG' => ['scale' => '1/144 (~13cm)', 'runners' => '12 - 16 vỉ nhựa', 'difficulty' => 'Trung bình - Khó (Khung xương chi tiết)'],
    'MG' => ['scale' => '1/100 (~18cm)', 'runners' => '18 - 25 vỉ nhựa', 'difficulty' => 'Trung bình - Khó (Có buồng lái Pilot)'],
    'PG' => ['scale' => '1/60 (~30cm)', 'runners' => '35 - 50 vỉ nhựa', 'difficulty' => 'Siêu cấp (Tích hợp đèn LED & khớp cơ khí)']
];
$grade = strtoupper($product['grade']);
$current_spec = isset($specs[$grade]) ? $specs[$grade] : $specs['MG'];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product['name']); ?> - GUNPLA HUB</title>
    <link href="https://googleapis.com" rel="stylesheet">
    <link rel="stylesheet" href="css/trangchu.css">
    <link rel="stylesheet" href="css/chitietsanpham.css?v=9">
</head>
<body>

    <!-- Nhúng Header dùng chung -->
    <?php include 'components/header.html'; ?>

    <main class="detail-container">
        <div class="breadcrumb">
            <a href="trangchu.php">← Quay lại Kho mô hình</a> / <span><?php echo htmlspecialchars($product['grade']); ?></span> / <span><?php echo htmlspecialchars($product['name']); ?></span>
        </div>

        <!-- Khung chi tiết sản phẩm kính mờ (Ảnh tự nở rộng liền mạch khi rê chuột) -->
        <div class="detail-glass-box">
            <div class="detail-img-box" data-modal-open>
                <img src="<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
            </div>

            <div class="detail-info">
                <span class="badge"><?php echo htmlspecialchars($product['grade']); ?> SERIES</span>
                <h1><?php echo htmlspecialchars($product['name']); ?></h1>
                <p class="detail-series">Xuất xứ Anime: <strong><?php echo htmlspecialchars($product['series']); ?></strong></p>

                <div class="detail-price"><?php echo number_format($product['price'], 0, ',', '.'); ?>₫</div>

                <table class="spec-table">
                    <tr>
                        <td>Thương hiệu</td>
                        <td><strong>Bandai Spirits (Nhật Bản)</strong></td>
                    </tr>
                    <tr>
                        <td>Tỷ lệ & Chiều cao</td>
                        <td><?php echo $current_spec['scale']; ?></td>
                    </tr>
                    <tr>
                        <td>Số lượng vỉ nhựa</td>
                        <td><?php echo $current_spec['runners']; ?></td>
                    </tr>
                    <tr>
                        <td>Độ khó lắp ráp</td>
                        <td><?php echo $current_spec['difficulty']; ?></td>
                    </tr>
                    <tr>
                        <td>Tình trạng kho</td>
                        <td class="stock-status">✓ Sẵn hàng tại Xưởng</td>
                    </tr>
                </table>

                <div class="action-row">
                    <div class="qty-selector">
                        <button type="button" data-detail-qty="-1">-</button>
                        <input type="text" id="detail-qty" value="1" readonly>
                        <button type="button" data-detail-qty="1">+</button>
                    </div>

                    <button type="button" class="btn-buy-big"
                        data-name="<?php echo htmlspecialchars($product['name']); ?>"
                        data-price="<?php echo (int)$product['price']; ?>"
                        data-image="<?php echo htmlspecialchars($product['image']); ?>"
                        data-cart-add-detail>
                        🛒 THÊM VÀO KHO ĐỒ PILOT
                    </button>
                </div>
            </div>
        </div>
    </main>

    <!-- LỚP 3: Khung phóng to đồng đều giữa màn hình khi BẤM CHUỘT -->
    <div id="layer3-backdrop" class="layer3-backdrop" data-modal-close></div>
    <div id="layer3-modal" class="layer3-modal">
        <button type="button" class="layer3-close" data-modal-close>✕</button>
        <img src="<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
        <div class="layer3-title"><?php echo htmlspecialchars($product['name']); ?></div>
    </div>

    <!-- Nhúng Footer & Ngăn kéo Giỏ hàng dùng chung -->
    <?php include 'components/footer.html'; ?>

    <script src="js/chitietsanpham.js"></script>
</body>
</html>
