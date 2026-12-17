<?php
session_start();
require_once 'includes/database.php';

// Lấy toàn bộ sản phẩm từ database (sắp xếp mới nhất lên đầu)
$sql = "SELECT * FROM products ORDER BY id DESC";
$result = $conn->query($sql);

$products = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tất Cả Mô Hình - GUNPLA HUB</title>
    <link href="https://googleapis.com" rel="stylesheet">
    <link rel="stylesheet" href="css/trangchu.css">
    <link rel="stylesheet" href="css/sanpham.css?v=1">
</head>
<body>

    <!-- Nhúng Header -->
    <?php include 'components/header.html'; ?>

    <main class="catalog-container">
        <div class="section-header">
            <h2>TOÀN BỘ KHO MÔ HÌNH GUNDAM</h2>
        </div>

        <!-- Thanh lọc & Tìm kiếm -->
        <div class="catalog-toolbar">
            <div class="grade-tabs">
                <button type="button" class="grade-tab active" data-grade="all">TẤT CẢ</button>
                <button type="button" class="grade-tab" data-grade="hg">HG (1/144)</button>
                <button type="button" class="grade-tab" data-grade="rg">RG (1/144)</button>
                <button type="button" class="grade-tab" data-grade="mg">MG (1/100)</button>
                <button type="button" class="grade-tab" data-grade="pg">PG (1/60)</button>
            </div>

            <div class="search-sort-group">
                <input type="text" id="search-input" class="catalog-input" placeholder="🔍 Tìm tên Gundam hoặc Series...">
                <select id="sort-select" class="catalog-select">
                    <option value="newest">Sắp xếp: Mới nhất</option>
                    <option value="price-asc">Giá: Thấp → Cao</option>
                    <option value="price-desc">Giá: Cao → Thấp</option>
                    <option value="name-asc">Tên: A → Z</option>
                </select>
            </div>
        </div>

        <div class="catalog-count">
            Đang hiển thị <span id="visible-count"><?php echo count($products); ?></span> mô hình trong xưởng
        </div>

        <!-- Lưới hiển thị toàn bộ sản phẩm -->
        <div class="product-grid" id="all-products-grid">
            <?php if (count($products) > 0): ?>
                <?php foreach ($products as $row): 
                    $grade_lower = strtolower(trim($row['grade']));
                    $badge_class = ($grade_lower === 'pg') ? 'card-badge pg' : 'card-badge';
                ?>
                    <div class="product-card"
                         data-id="<?php echo (int)$row['id']; ?>"
                         data-grade="<?php echo htmlspecialchars($grade_lower); ?>"
                         data-name="<?php echo htmlspecialchars(mb_strtolower($row['name'], 'UTF-8')); ?>"
                         data-series="<?php echo htmlspecialchars(mb_strtolower($row['series'], 'UTF-8')); ?>"
                         data-price="<?php echo (int)$row['price']; ?>">

                        <span class="<?php echo $badge_class; ?>"><?php echo htmlspecialchars(strtoupper($row['grade'])); ?></span>

                        <a href="chitietsanpham.php?id=<?php echo (int)$row['id']; ?>" class="card-link">
                            <div class="img-box">
                                <img src="<?php echo htmlspecialchars($row['image']); ?>" alt="<?php echo htmlspecialchars($row['name']); ?>">
                            </div>
                        </a>

                        <div class="card-info">
                            <a href="chitietsanpham.php?id=<?php echo (int)$row['id']; ?>" class="card-link">
                                <h3><?php echo htmlspecialchars($row['name']); ?></h3>
                            </a>
                            <p class="series"><?php echo htmlspecialchars($row['series']); ?></p>

                            <div class="price-row">
                                <span class="price"><?php echo number_format($row['price'], 0, ',', '.'); ?>₫</span>
                                <button type="button" class="add-cart-btn"
                                    data-name="<?php echo htmlspecialchars($row['name']); ?>"
                                    data-price="<?php echo (int)$row['price']; ?>"
                                    data-image="<?php echo htmlspecialchars($row['image']); ?>"
                                    data-cart-add>
                                    + Thêm
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-result-box">
                    <h3>Chưa có mô hình nào trong kho.</h3>
                    <p>Vui lòng thêm sản phẩm trong trang Quản trị (Admin).</p>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Nhúng Footer & Ngăn kéo Giỏ hàng -->
    <?php include 'components/footer.html'; ?>

    <script src="js/sanpham.js"></script>
</body>
</html>

                