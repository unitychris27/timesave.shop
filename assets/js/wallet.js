/**
 * Time Shop Save - Wallet JavaScript
 * 
 * Wallet management: balance display, transactions, add funds, payment.
 * 
 * @package TimeShopSave
 */

// Wallet state
let walletState = {
    balance: 0,
    currency: 'KES',
    transactions: [],
    loading: false
};

// Load wallet data
function loadWallet(userId) {
    walletState.loading = true;
    updateWalletUI();
    
    apiFetch('/api/wallet.php?user_id=' + userId)
        .then(function(data) {
            if (data.success) {
                walletState.balance = data.balance || 0;
                walletState.currency = data.currency || 'KES';
                walletState.transactions = data.transactions || [];
                walletState.loading = false;
                updateWalletUI();
            }
        })
        .catch(function(err) {
            walletState.loading = false;
            updateWalletUI();
            showToast('Failed to load wallet: ' + err.message, 'danger');
        });
}

// Update wallet UI
function updateWalletUI() {
    // Balance display
    document.querySelectorAll('.wallet-balance').forEach(function(el) {
        if (walletState.loading) {
            el.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
        } else {
            el.textContent = formatCurrency(walletState.balance, walletState.currency);
        }
    });
    
    // Transaction list
    const txnList = document.getElementById('transaction-list');
    if (txnList) {
        if (walletState.transactions.length === 0) {
            txnList.innerHTML = '<div class="text-center text-muted py-4">No transactions yet</div>';
        } else {
            txnList.innerHTML = walletState.transactions.map(function(txn) {
                const isCredit = txn.type === 'credit' || txn.type === 'deposit';
                const sign = isCredit ? '+' : '-';
                const cls = isCredit ? 'text-success' : 'text-danger';
                return '<div class="d-flex justify-content-between align-items-center p-3 border-bottom">' +
                    '<div>' +
                        '<p class="mb-0 fw-medium">' + escapeHtml(txn.description || txn.type) + '</p>' +
                        '<small class="text-muted">' + formatDate(txn.created_at) + '</small>' +
                    '</div>' +
                    '<span class="fw-bold ' + cls + '">' + sign + ' ' + formatCurrency(txn.amount, walletState.currency) + '</span>' +
                '</div>';
            }).join('');
        }
    }
}

// Add funds
function addFunds(userId, amount, paymentMethod) {
    if (!amount || amount <= 0) {
        showToast('Please enter a valid amount', 'warning');
        return Promise.reject('Invalid amount');
    }
    
    return apiFetch('/api/wallet.php', {
        method: 'POST',
        body: {
            user_id: userId,
            action: 'deposit',
            amount: amount,
            payment_method: paymentMethod || 'wallet'
        }
    }).then(function(data) {
        if (data.success) {
            showToast('Funds added successfully!', 'success');
            loadWallet(userId);
            return data;
        } else {
            showToast(data.message || 'Failed to add funds', 'danger');
            throw new Error(data.message);
        }
    });
}

// Check balance before order
function checkWalletBalance(orderTotal, userId) {
    return apiFetch('/api/wallet.php?user_id=' + userId)
        .then(function(data) {
            if (data.success) {
                const balance = data.balance || 0;
                if (balance >= orderTotal) {
                    return { sufficient: true, balance: balance };
                } else {
                    return { 
                        sufficient: false, 
                        balance: balance,
                        shortfall: orderTotal - balance
                    };
                }
            }
            return { sufficient: false, balance: 0 };
        });
}

// Process wallet payment
function processWalletPayment(userId, orderId, amount) {
    return apiFetch('/api/wallet.php', {
        method: 'POST',
        body: {
            user_id: userId,
            action: 'pay',
            order_id: orderId,
            amount: amount
        }
    }).then(function(data) {
        if (data.success) {
            showToast('Payment successful!', 'success');
            loadWallet(userId);
            return data;
        } else {
            showToast(data.message || 'Payment failed', 'danger');
            throw new Error(data.message);
        }
    });
}

// Helper: escape HTML
function escapeHtml(text) {
    var div = document.createElement('div');
    div.appendChild(document.createTextNode(text || ''));
    return div.innerHTML;
}

// Initialize wallet on page load
document.addEventListener('DOMContentLoaded', function() {
    const walletEl = document.getElementById('wallet-data');
    if (walletEl) {
        const userId = parseInt(walletEl.dataset.userId);
        if (userId) {
            loadWallet(userId);
            
            // Refresh every 30s
            setInterval(function() { loadWallet(userId); }, 30000);
        }
    }
    
    // Add funds form handler
    const addFundsForm = document.getElementById('add-funds-form');
    if (addFundsForm) {
        addFundsForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const userId = parseInt(this.dataset.userId);
            const amount = parseFloat(this.querySelector('[name="amount"]').value);
            const method = this.querySelector('[name="payment_method"]')?.value || 'wallet';
            
            if (userId && amount) {
                addFunds(userId, amount, method);
            }
        });
    }
});
