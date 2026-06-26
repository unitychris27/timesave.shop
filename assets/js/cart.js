/**
 * Time Shop Save - Cart Management
 * 
 * Client-side cart using localStorage with add, remove, update, and checkout.
 * 
 * @package TimeShopSave
 */

const CartManager = {
    key: 'timeshopsave_cart',
    
    getCart() {
        try {
            return JSON.parse(localStorage.getItem(this.key)) || {};
        } catch {
            return {};
        }
    },
    
    saveCart(cart) {
        localStorage.setItem(this.key, JSON.stringify(cart));
        this.updateCartCount();
    },
    
    addItem(productId, name, price, quantity = 1) {
        const cart = this.getCart();
        if (cart[productId]) {
            cart[productId].quantity += quantity;
        } else {
            cart[productId] = { productId, name, price, quantity };
        }
        this.saveCart(cart);
        this.showToast(`${name} added to cart!`, 'success');
    },
    
    removeItem(productId) {
        const cart = this.getCart();
        delete cart[productId];
        this.saveCart(cart);
        this.renderCart();
        this.showToast('Item removed from cart', 'info');
    },
    
    updateQuantity(productId, quantity) {
        const cart = this.getCart();
        if (quantity <= 0) {
            this.removeItem(productId);
            return;
        }
        if (cart[productId]) {
            cart[productId].quantity = quantity;
            this.saveCart(cart);
            this.renderCart();
        }
    },
    
    getItemCount() {
        const cart = this.getCart();
        return Object.values(cart).reduce((sum, item) => sum + item.quantity, 0);
    },
    
    getTotal() {
        const cart = this.getCart();
        return Object.values(cart).reduce((sum, item) => sum + (item.price * item.quantity), 0);
    },
    
    clearCart() {
        this.saveCart({});
        this.renderCart();
    },
    
    updateCartCount() {
        const count = this.getItemCount();
        document.querySelectorAll('.cart-count').forEach(el => {
            el.textContent = count;
            el.style.display = count > 0 ? 'inline' : 'none';
        });
    },
    
    renderCart() {
        const container = document.getElementById('cart-items');
        if (!container) return;
        
        const cart = this.getCart();
        const items = Object.values(cart);
        
        if (items.length === 0) {
            container.innerHTML = '<div class="text-center py-5"><i class="bi bi-cart display-1 text-muted"></i><p class="text-muted mt-3">Your cart is empty</p><a href="/customer/explore.php" class="btn btn-success rounded-pill">Browse Shops</a></div>';
            document.getElementById('cart-total').textContent = '0.00';
            document.getElementById('checkout-btn')?.classList.add('d-none');
            return;
        }
        
        let html = '<div class="table-responsive"><table class="table align-middle"><thead class="text-muted small"><tr><th>Product</th><th class="text-center">Qty</th><th class="text-end">Price</th><th class="text-end">Total</th><th></th></tr></thead><tbody>';
        let total = 0;
        
        items.forEach(item => {
            const itemTotal = item.price * item.quantity;
            total += itemTotal;
            html += `<tr>
                <td><span class="fw-medium">${item.name}</span></td>
                <td class="text-center">
                    <div class="input-group input-group-sm" style="width:120px;margin:0 auto;">
                        <button class="btn btn-outline-secondary" onclick="CartManager.updateQuantity(${item.productId}, ${item.quantity - 1})">-</button>
                        <input type="number" class="form-control text-center" value="${item.quantity}" min="1" 
                               onchange="CartManager.updateQuantity(${item.productId}, parseInt(this.value) || 1)">
                        <button class="btn btn-outline-secondary" onclick="CartManager.updateQuantity(${item.productId}, ${item.quantity + 1})">+</button>
                    </div>
                </td>
                <td class="text-end">${item.price.toFixed(2)}</td>
                <td class="text-end fw-medium">${itemTotal.toFixed(2)}</td>
                <td class="text-end">
                    <button class="btn btn-sm btn-outline-danger rounded-pill" onclick="CartManager.removeItem(${item.productId})">
                        <i class="bi bi-trash"></i>
                    </button>
                </td>
            </tr>`;
        });
        
        const tax = total * 0.16;
        const grandTotal = total + tax;
        
        html += `</tbody></table></div>
        <div class="border-top pt-3 mt-3">
            <div class="d-flex justify-content-between text-muted mb-1"><span>Subtotal</span><span>${total.toFixed(2)} KES</span></div>
            <div class="d-flex justify-content-between text-muted mb-1"><span>VAT (16%)</span><span>${tax.toFixed(2)} KES</span></div>
            <div class="d-flex justify-content-between fw-bold fs-5 mt-2"><span>Grand Total</span><span class="text-success">${grandTotal.toFixed(2)} KES</span></div>
        </div>`;
        
        container.innerHTML = html;
        document.getElementById('cart-total').textContent = grandTotal.toFixed(2);
        document.getElementById('checkout-btn')?.classList.remove('d-none');
    },
    
    showToast(message, type = 'success') {
        const toast = document.createElement('div');
        toast.className = `toast align-items-center text-bg-${type} border-0 position-fixed bottom-0 end-0 m-3`;
        toast.setAttribute('role', 'alert');
        toast.innerHTML = `<div class="d-flex"><div class="toast-body">${message}</div><button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button></div>`;
        document.body.appendChild(toast);
        const bsToast = new bootstrap.Toast(toast, { delay: 3000 });
        bsToast.show();
        toast.addEventListener('hidden.bs.toast', () => toast.remove());
    },
    
    syncToServer() {
        // Sync cart to PHP session via AJAX
        const cart = this.getCart();
        fetch('/api/cart.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ items: Object.values(cart) })
        }).catch(() => {});
    },
    
    init() {
        this.updateCartCount();
        
        // Add to cart buttons
        document.querySelectorAll('.add-to-cart').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                const productId = parseInt(btn.dataset.productId);
                const name = btn.dataset.name;
                const price = parseFloat(btn.dataset.price);
                this.addItem(productId, name, price);
            });
        });
        
        // Render cart page if on cart page
        this.renderCart();
    }
};

// Initialize on DOM ready
document.addEventListener('DOMContentLoaded', () => CartManager.init());
