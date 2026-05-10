<script>
// Cart Popup Functionality
let cartPopupTimeout;

function loadCartPopup() {
    fetch('get-cart-popup.php')
        .then(response => response.json())
        .then(data => {
            const popup = document.querySelector('.cart-popup');
            if (!popup) return;
            
            if (data.items.length === 0) {
                popup.innerHTML = '<div class="cart-popup-empty">Your cart is empty</div>';
                return;
            }
            
            let itemsHTML = '';
            data.items.forEach(item => {
                itemsHTML += `
                    <div class="cart-popup-item" data-cart-id="${item.id}">
                        <div class="cart-popup-item-image">
                            <img src="${item.image}" alt="${item.name}">
                        </div>
                        <div class="cart-popup-item-details">
                            <div class="cart-popup-item-name">${item.name}</div>
                            <div class="cart-popup-item-size">${item.size}</div>
                            <div class="cart-popup-item-price">₹${item.price.toLocaleString('en-IN')}</div>
                            <div class="cart-popup-item-controls">
                                <button class="cart-popup-qty-btn" onclick="updateCartQty(${item.id}, ${item.quantity - 1})">−</button>
                                <span class="cart-popup-qty">${item.quantity}</span>
                                <button class="cart-popup-qty-btn" onclick="updateCartQty(${item.id}, ${item.quantity + 1})">+</button>
                                <a href="#" class="cart-popup-remove" onclick="removeFromCart(${item.id}); return false;">REMOVE</a>
                            </div>
                        </div>
                    </div>
                `;
            });
            
            popup.innerHTML = `
                <div class="cart-popup-items">
                    ${itemsHTML}
                </div>
                <div class="cart-popup-footer">
                    <div class="cart-popup-subtotal">
                        <span class="cart-popup-subtotal-label">SUBTOTAL</span>
                        <span class="cart-popup-subtotal-amount">₹${data.subtotal.toLocaleString('en-IN', {minimumFractionDigits: 2})}</span>
                    </div>
                    <a href="cart.php" class="cart-popup-checkout">Checkout</a>
                </div>
            `;
        })
        .catch(error => console.error('Error loading cart:', error));
}

function updateCartQty(cartId, newQty) {
    if (newQty < 1) {
        removeFromCart(cartId);
        return;
    }
    
    const formData = new FormData();
    formData.append('cart_id', cartId);
    formData.append('quantity', newQty);
    
    fetch('update-cart-qty.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            loadCartPopup();
            updateCartCount();
        }
    })
    .catch(error => console.error('Error updating cart:', error));
}

function removeFromCart(cartId) {
    const formData = new FormData();
    formData.append('cart_id', cartId);
    
    fetch('remove-from-cart.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            loadCartPopup();
            updateCartCount();
        }
    })
    .catch(error => console.error('Error removing item:', error));
}

function updateCartCount() {
    fetch('get-cart-count.php')
        .then(response => response.json())
        .then(data => {
            document.querySelectorAll('.cart-count').forEach(el => {
                el.textContent = data.count;
            });
        });
}

// Load cart popup on hover - Simple version
document.addEventListener('DOMContentLoaded', function() {
    const cartWrapper = document.querySelector('.cart-link-wrapper');
    if (!cartWrapper) return;
    
    cartWrapper.addEventListener('mouseenter', function() {
        loadCartPopup();
    });
});
</script>
