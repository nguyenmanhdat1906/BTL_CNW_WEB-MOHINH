let cart = JSON.parse(localStorage.getItem('gunpla_cart')) || [];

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
                    window.location.reload();
                } else {
                    alert(result.message || 'Không thể tạo đơn hàng!');
                }
            } catch (error) {
                alert('Không thể kết nối máy chủ. Vui lòng thử lại!');
            }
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
                    <img src="${item.image}" alt="${item.name}">
                    <div class="item-details">
                        <h4>${item.name}</h4>
                        <span class="item-price">${item.price.toLocaleString('vi-VN')}₫</span>
                        <div class="qty-controls">
                            <button data-cart-quantity="${index}" data-delta="-1">-</button><span>${item.qty}</span>
                            <button data-cart-quantity="${index}" data-delta="1">+</button>
                        </div>
                    </div>
                    <button class="remove-btn" data-cart-remove="${index}">🗑</button>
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
