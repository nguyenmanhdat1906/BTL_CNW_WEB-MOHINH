<?php
session_start();
require_once 'includes/database.php';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GUNPLA HUB - Xưởng Mô Hình Gundam Chính Hãng</title>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@500;700;900&family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/trangchu.css?v=6">
</head>
<body>

    <!-- 1. Nhúng Header -->
    <?php include 'components/header.html'; ?>

        <!-- BANNER SLIDER CHẠY TỰ ĐỘNG -->
    <section class="hero-section">
        <div class="hero-slider" id="hero-slider">
            <?php
            // Lấy tối đa 4 mô hình mới nhất từ database làm slide banner
            $banner_res = $conn->query("SELECT * FROM products ORDER BY id DESC LIMIT 4");
            $slide_index = 0;
            if ($banner_res && $banner_res->num_rows > 0):
                while ($b = $banner_res->fetch_assoc()):
                    $active_class = ($slide_index === 0) ? 'active' : '';
            ?>
                <div class="hero-slide <?php echo $active_class; ?>" style="background-image: url('<?php echo htmlspecialchars($b['image']); ?>');">
                    <div class="slide-overlay"></div>
                    
                    <!-- Khung nội dung chia 2 góc dưới cùng -->
                    <div class="slide-bottom-bar">
                        <!-- Góc dưới bên trái: Thông tin giới thiệu sản phẩm -->
                        <div class="slide-info-left">
                            <span class="badge" style="margin-bottom: 10px;"><?php echo htmlspecialchars($b['grade']); ?> SERIES • NỔI BẬT</span>
                            <h2><?php echo htmlspecialchars($b['name']); ?></h2>
                            <p>Dòng phim: <strong><?php echo htmlspecialchars($b['series']); ?></strong> — Giá niêm yết: <span style="color: #00d2ff; font-weight: 700;"><?php echo number_format($b['price'], 0, ',', '.'); ?>₫</span></p>
                        </div>

                        <!-- Góc dưới bên phải: Nút Tìm hiểu dẫn sang trang chi tiết -->
                        <div class="slide-action-right">
                            <a href="chitietsanpham.php?id=<?php echo $b['id']; ?>" class="btn-explore">
                                TÌM HIỂU NGAY →
                            </a>
                        </div>
                    </div>
                </div>
            <?php
                    $slide_index++;
                endwhile;
            endif;
            ?>

            <!-- Nút điều hướng Trái / Phải & Chấm tròn chỉ mục -->
            <button class="slider-arrow prev" data-slide-step="-1">❮</button>
            <button class="slider-arrow next" data-slide-step="1">❯</button>
            <div class="slider-dots" id="slider-dots"></div>
        </div>
    </section>


    <!-- Bố cục 3 cột: Left - Content - Right -->
    <div class="layout-wrapper">
        <?php include 'components/left.html'; ?>
        <?php include 'components/content.html'; ?>
        <?php include 'components/right.html'; ?>
    </div>

    <!-- 5. Nhúng Footer & Giỏ hàng -->
    <?php include 'components/footer.html'; ?>

    <script src="js/trangchu.js"></script>
</body>
</html>
