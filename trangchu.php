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
            <button class="slider-arrow prev" onclick="moveSlide(-1)">❮</button>
            <button class="slider-arrow next" onclick="moveSlide(1)">❯</button>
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

    <!-- Script Lọc sản phẩm & Giỏ hàng -->
    <script>
                function filterByBtn(btn) {
            const grade = btn.getAttribute('data-grade');
            filterProduct(grade, btn);
        }

        // Lọc theo Grade
        function filterProduct(grade, btnElement) {
            document.querySelectorAll('.filter-btn').forEach(btn => btn.classList.remove('active'));
            btnElement.classList.add('active');

            const cards = document.querySelectorAll('.product-card');
            cards.forEach(card => {
                if (grade === 'all' || card.getAttribute('data-grade') === grade) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        }

        let cart = JSON.parse(localStorage.getItem('gunpla_cart')) || [];

        // Mở / Đóng giỏ hàng
        function toggleCart() {
            document.getElementById('cart-drawer').classList.toggle('open');
            document.getElementById('cart-overlay').classList.toggle('show');
        }

        // Hàm nhận dữ liệu từ nút bấm có thuộc tính data-*
        function addFromBtn(btn) {
            const name = btn.getAttribute('data-name');
            const price = Number(btn.getAttribute('data-price'));
            const image = btn.getAttribute('data-image');
            addToCart(name, price, image);
        }

        // Thêm sản phẩm vào giỏ
        function addToCart(name, price, image) {
            const existingItem = cart.find(item => item.name === name);
            if (existingItem) {
                existingItem.qty += 1;
            } else {
                cart.push({ name: name, price: price, image: image, qty: 1 });
            }
            saveAndRenderCart();
            showToast(`Đã thêm "${name}" vào giỏ!`);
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

        function changeQty(index, delta) {
            cart[index].qty += delta;
            if (cart[index].qty <= 0) cart.splice(index, 1);
            saveAndRenderCart();
        }

        function removeItem(index) {
            cart.splice(index, 1);
            saveAndRenderCart();
        }

        function saveAndRenderCart() {
            localStorage.setItem('gunpla_cart', JSON.stringify(cart));
            const cartCountEl = document.getElementById('cart-count');
            const cartItemsEl = document.getElementById('cart-items');
            const cartTotalEl = document.getElementById('cart-total-price');

            if (cartCountEl) {
                cartCountEl.innerText = cart.reduce((sum, item) => sum + item.qty, 0);
            }

            if (!cartItemsEl || !cartTotalEl) return;

            if (cart.length === 0) {
                cartItemsEl.innerHTML = '<p class="empty-cart">Chưa có mô hình nào trong kho của bạn.</p>';
                cartTotalEl.innerText = '0₫';
                return;
            }

            let html = '';
            let totalPrice = 0;
            cart.forEach((item, index) => {
                totalPrice += item.price * item.qty;
                html += `
                    <div class="cart-item">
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
                    </div>
                `;
            });

            cartItemsEl.innerHTML = html;
            cartTotalEl.innerText = totalPrice.toLocaleString('vi-VN') + '₫';
        }

    let toastTimeout;
    function showToast(message) {
        const toast = document.getElementById('toast-msg');
        if (!toast) return;
        
        toast.innerText = message + ' ✕';
        toast.classList.add('show');
        
        // Bấm vào thông báo là ẩn ngay lập tức
        toast.onclick = function() {
            toast.classList.remove('show');
    };

    // Xóa bộ đếm cũ nếu người dùng bấm thêm sản phẩm liên tục
    clearTimeout(toastTimeout);
    toastTimeout = setTimeout(() => {
        toast.classList.remove('show');
    }, 2500);
}


        // Gửi đơn hàng về database
        async function checkout() {
            if (cart.length === 0) {
                alert('Giỏ hàng của bạn đang trống!');
                return;
            }

            const cusName = document.getElementById('cus-name').value.trim();
            const cusPhone = document.getElementById('cus-phone').value.trim();
            const cusAddress = document.getElementById('cus-address').value.trim();

            if (!cusName || !cusPhone || !cusAddress) {
                alert('Vui lòng điền đầy đủ Tên, Số điện thoại và Địa chỉ giao hàng!');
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
                } else {
                    alert(result.message);
                }
            } catch (error) {
                alert('Không thể kết nối tới máy chủ để lưu đơn hàng!');
            }
        }

        saveAndRenderCart();

    // --- ĐIỀU KHIỂN BANNER SLIDER TỰ ĐỘNG ---
    let currentSlide = 0;
    const slides = document.querySelectorAll('.hero-slide');
    const dotsContainer = document.getElementById('slider-dots');
    let slideTimer;

    function initSlider() {
        if (slides.length === 0) return;

        // Tạo chấm tròn tương ứng với số slide
        slides.forEach((_, idx) => {
            const dot = document.createElement('span');
            dot.classList.add('dot');
            if (idx === 0) dot.classList.add('active');
            dot.onclick = () => goToSlide(idx);
            dotsContainer.appendChild(dot);
        });

        startAutoSlide();
    }

    function goToSlide(index) {
        const dots = document.querySelectorAll('.dot');
        slides[currentSlide].classList.remove('active');
        if (dots[currentSlide]) dots[currentSlide].classList.remove('active');

        currentSlide = (index + slides.length) % slides.length;

        slides[currentSlide].classList.add('active');
        if (dots[currentSlide]) dots[currentSlide].classList.add('active');
    }

    function moveSlide(step) {
        goToSlide(currentSlide + step);
        resetAutoSlide();
    }

    function startAutoSlide() {
        slideTimer = setInterval(() => {
            goToSlide(currentSlide + 1);
        }, 4000); // Tự động đổi ảnh sau 4 giây
    }

    function resetAutoSlide() {
        clearInterval(slideTimer);
        startAutoSlide();
    }

    initSlider();

    </script>
</body>
</html>
