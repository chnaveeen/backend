// Cart Management Operations for Bookstore

document.addEventListener('DOMContentLoaded', () => {
    // 1. Add to Cart Handler (Catalog / Index Page)
    const addToCartButtons = document.querySelectorAll('.add-to-cart-btn');
    addToCartButtons.forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            const bookId = btn.dataset.bookId;
            const quantity = 1;

            const originalText = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = `
                <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                Adding...
            `;

            fetch('api_cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ action: 'add', book_id: bookId, quantity: quantity })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    // Update Cart badge count
                    const badge = document.getElementById('cartBadge');
                    if (badge) {
                        badge.innerText = data.cart_count;
                        badge.classList.remove('d-none');
                    }
                    
                    // Visual feedback
                    btn.classList.replace('btn-primary-custom', 'btn-success');
                    btn.innerHTML = `
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" class="me-1"><path d="M20 6 9 17l-5-5"/></svg>
                        Added!
                    `;

                    setTimeout(() => {
                        btn.classList.replace('btn-success', 'btn-primary-custom');
                        btn.innerHTML = originalText;
                        btn.disabled = false;
                    }, 1200);
                } else {
                    alert(data.message || 'Failed to add item to cart.');
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                }
            })
            .catch(err => {
                console.error('Error adding to cart:', err);
                alert('An error occurred. Please try again.');
                btn.innerHTML = originalText;
                btn.disabled = false;
            });
        });
    });

    // 2. Quantity Change Handler (Cart Page)
    const qtyInputs = document.querySelectorAll('.cart-qty-input');
    qtyInputs.forEach(input => {
        input.addEventListener('change', () => {
            const bookId = input.dataset.bookId;
            const qty = parseInt(input.value);
            const maxStock = parseInt(input.getAttribute('max') || '99');

            if (qty < 1 || isNaN(qty)) {
                input.value = 1;
                return;
            }

            if (qty > maxStock) {
                alert(`Sorry, only ${maxStock} items available in stock.`);
                input.value = maxStock;
                return;
            }

            updateCartQuantity(bookId, input.value);
        });
    });

    // 3. Remove Item Handler (Cart Page)
    const removeButtons = document.querySelectorAll('.remove-cart-item-btn');
    removeButtons.forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            const bookId = btn.dataset.bookId;
            removeCartItem(bookId);
        });
    });
});

// Update item quantity in the cart
function updateCartQuantity(bookId, qty) {
    fetch('api_cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ action: 'update', book_id: bookId, quantity: qty })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            // Reload page to recompute totals
            window.location.reload();
        } else {
            alert(data.message || 'Failed to update cart.');
        }
    })
    .catch(err => console.error('Error updating quantity:', err));
}

// Remove item from the cart
function removeCartItem(bookId) {
    fetch('api_cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ action: 'remove', book_id: bookId })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            // Reload page to recompute totals
            window.location.reload();
        } else {
            alert(data.message || 'Failed to remove item.');
        }
    })
    .catch(err => console.error('Error removing item:', err));
}
