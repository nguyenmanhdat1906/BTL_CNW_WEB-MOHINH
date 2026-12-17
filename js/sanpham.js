let currentGrade = 'all';

        function setGradeFilter(grade, btnElement) {
            currentGrade = grade;
            document.querySelectorAll('.grade-tab').forEach(btn => btn.classList.remove('active'));
            btnElement.classList.add('active');
            applyFilters();
        }

        document.querySelectorAll('.grade-tab').forEach((button) => {
            button.addEventListener('click', () => setGradeFilter(button.dataset.grade, button));
        });
        document.getElementById('search-input').addEventListener('input', applyFilters);
        document.getElementById('sort-select').addEventListener('change', applyFilters);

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
                                <button data-cart-quantity="${index}" data-delta="-1">-</button>
                                <span>${item.qty}</span>
                                <button data-cart-quantity="${index}" data-delta="1">+</button>
                            </div>
                        </div>
                        <button class="remove-btn" data-cart-remove="${index}">🗑</button>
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
