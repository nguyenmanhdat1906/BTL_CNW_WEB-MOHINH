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
                <button type="button" class="grade-tab active" data-grade="all" onclick="setGradeFilter('all', this)">TẤT CẢ</button>
                <button type="button" class="grade-tab" data-grade="hg" onclick="setGradeFilter('hg', this)">HG (1/144)</button>
                <button type="button" class="grade-tab" data-grade="rg" onclick="setGradeFilter('rg', this)">RG (1/144)</button>
                <button type="button" class="grade-tab" data-grade="mg" onclick="setGradeFilter('mg', this)">MG (1/100)</button>
                <button type="button" class="grade-tab" data-grade="pg" onclick="setGradeFilter('pg', this)">PG (1/60)</button>
            </div>

            <div class="search-sort-group">
                <input type="text" id="search-input" class="catalog-input" placeholder="🔍 Tìm tên Gundam hoặc Series..." oninput="applyFilters()">
                <select id="sort-select" class="catalog-select" onchange="applyFilters()">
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
                                    onclick="addFromBtn(this)">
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

    <script>
        let currentGrade = 'all';

        function setGradeFilter(grade, btnElement) {
            currentGrade = grade;
            document.querySelectorAll('.grade-tab').forEach(btn => btn.classList.remove('active'));
            btnElement.classList.add('active');
            applyFilters();
        }

        function applyFilters() {
            const keyword = document.getElementById('search-input').value.trim().toLowerCase();
            const sortType = document.getElementById('sort-select').value;
            const grid = document.getElementById('all-products-grid');
            const cards = Array.from(grid.querySelectorAll('.product-card'));

            cards.sort((a, b) => {
                const priceA = Number(a.getAttribute('data-price'));
                const priceB = Number(b.getAttribute('data-price'));
                const idA = Number(a.getAttribute('data-id'));
                const idB = Number(b.getAttribute('data-id'));
                const nameA = a.getAttribute('data-name');
                const nameB = b.getAttribute('data-name');

                if (sortType === 'price-asc') return priceA - priceB;
                if (sortType === 'price-desc') return priceB - priceA;
                if (sortType === 'name-asc') return nameA.localeCompare(nameB, 'vi');
                return idB - idA;
            });

            let visibleCount = 0;
            cards.forEach(card => {
                grid.appendChild(card);
                const cardGrade = card.getAttribute('data-grade');
                const cardName = card.getAttribute('data-name');
                const cardSeries = card.getAttribute('data-series');

                const matchGrade = (currentGrade === 'all' || cardGrade === currentGrade);
                const matchKeyword = (!keyword || cardName.includes(keyword) || cardSeries.includes(keyword));

                if (matchGrade && matchKeyword) {
                    card.style.display = 'block';
                    visibleCount++;
                } else {
                    card.style.display = 'none';
                }
            });

            document.getElementById('visible-count').innerText = visibleCount;
        }

        // --- XỬ LÝ GIỎ HÀNG ĐỒNG BỘ ---
        let cart = JSON.parse(localStorage.getItem('gunpla_cart')) || [];

        function toggleCart() {
            document.getElementById('cart-drawer').classList.toggle('open');
            document.getElementById('cart-overlay').classList.toggle('show');
        }

        function addFromBtn(btn) {
            const name = btn.getAttribute('data-name');
            const price = Number(btn.getAttribute('data-price'));
            const image = btn.getAttribute('data-image');
            addToCart(name, price, image);
        }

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
                        <img src="${item.image}" alt="${item.name}">
                        <div class="item-details">
                            <h4>${item.name}</h4>
                            <span class="item-price">${item.price.toLocaleString('vi-VN')}₫</span>
                            <div class="qty-controls">
                                <button onclick="changeQty(${index}, -1)">-</button>
                                <span>${item.qty}</span>
                                <button onclick="changeQty(${index}, 1)">+</button>
                            </div>
                        </div>
                        <button class="remove-btn" onclick="removeItem(${index})">🗑</button>
                    </div>
                `;
            });
            cartItemsEl.innerHTML = html;
            cartTotalEl.innerText = totalPrice.toLocaleString('vi-VN') + '₫';
        }

        function showToast(message) {
            const toast = document.getElementById('toast-msg');
            if (!toast) return;
            toast.innerText = message;
            toast.classList.add('show');
            setTimeout(() => toast.classList.remove('show'), 2500);
        }

        async function checkout() {
            if (cart.length === 0) return alert('Giỏ hàng của bạn đang trống!');
            const cusName = document.getElementById('cus-name').value.trim();
            const cusPhone = document.getElementById('cus-phone').value.trim();
            const cusAddress = document.getElementById('cus-address').value.trim();

            if (!cusName || !cusPhone || !cusAddress) {
                alert('Vui lòng điền đầy đủ Tên, Số điện thoại và Địa chỉ giao hàng!');
                return;
            }

            const totalPrice = cart.reduce((sum, item) => sum + item.price * item.qty, 0);

            try {
                const response = await fetch('actions/luu_donhang.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        customer_name: cusName,
                        phone: cusPhone,
                        address: cusAddress,
                        total_price: totalPrice,
                        items: cart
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
    </script>
</body>
</html>

                