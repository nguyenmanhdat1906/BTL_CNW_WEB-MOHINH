let cart = JSON.parse(localStorage.getItem('gunpla_cart')) || [];

        function updateDetailQty(delta) {
            const qtyInput = document.getElementById('detail-qty');
            let current = parseInt(qtyInput.value) + delta;
            if (current < 1) current = 1;
            qtyInput.value = current;
        }

        function addDetailToCart(btn) {
            const name = btn.getAttribute('data-name');
            const price = Number(btn.getAttribute('data-price'));
            const image = btn.getAttribute('data-image');
            const qty = parseInt(document.getElementById('detail-qty').value);

            const existingItem = cart.find(item => item.name === name);
            if (existingItem) {
                existingItem.qty += qty;
            } else {
                cart.push({ name: name, price: price, image: image, qty: qty });
            }

            saveAndRenderCart();
            showToast(`Đã thêm ${qty}x "${name}" vào giỏ!`);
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
                alert('Không thể kết nối tới máy chủ!');
            }
        }

        saveAndRenderCart();

        // --- MỞ / ĐÓNG LỚP 3 KHI BẤM CHUỘT VÀO ẢNH ---
        const layer3Backdrop = document.getElementById('layer3-backdrop');
        const layer3Modal = document.getElementById('layer3-modal');

        function openLayer3() {
            layer3Backdrop.classList.add('active');
            layer3Modal.classList.add('active');
        }

        function closeLayer3() {
            layer3Backdrop.classList.remove('active');
            layer3Modal.classList.remove('active');
        }

        document.querySelector('[data-modal-open]').addEventListener('click', openLayer3);
        document.querySelectorAll('[data-modal-close]').forEach((element) => {
            element.addEventListener('click', closeLayer3);
        });
        document.querySelectorAll('[data-detail-qty]').forEach((button) => {
            button.addEventListener('click', () => updateDetailQty(Number(button.dataset.detailQty)));
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closeLayer3();
        });
