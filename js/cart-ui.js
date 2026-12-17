function toggleCart() {
    document.getElementById('cart-drawer').classList.toggle('open');
    document.getElementById('cart-overlay').classList.toggle('show');
}

document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) return;
    const target = event.target.closest(
        '[data-cart-toggle], [data-cart-add], [data-cart-add-detail], [data-cart-quantity], [data-cart-remove], [data-cart-checkout]'
    );
    if (!target) return;

    if (target.matches('[data-cart-toggle]')) {
        event.preventDefault();
        toggleCart();
    } else if (target.matches('[data-cart-add]') && typeof window.addFromBtn === 'function') {
        window.addFromBtn(target);
    } else if (target.matches('[data-cart-add-detail]') && typeof window.addDetailToCart === 'function') {
        window.addDetailToCart(target);
    } else if (target.matches('[data-cart-quantity]') && typeof window.changeQty === 'function') {
        window.changeQty(Number(target.dataset.cartQuantity), Number(target.dataset.delta));
    } else if (target.matches('[data-cart-remove]') && typeof window.removeItem === 'function') {
        window.removeItem(Number(target.dataset.cartRemove));
    } else if (target.matches('[data-cart-checkout]') && typeof window.checkout === 'function') {
        window.checkout();
    }
});
