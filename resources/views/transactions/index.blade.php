@extends('layouts.app')

@section('title', 'Transaksi')

@section('content')
<meta name="csrf-token" content="{{ csrf_token() }}">
<h2 class="mb-4">Transaksi Penjualan</h2>

<div class="row">
    <div class="col-md-8">
        <div class="card mb-4">
            <div class="card-header">
                <h5>Scan Barcode / Pilih Produk</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <input type="text" id="barcode-input" class="form-control form-control-lg" placeholder="Scan barcode atau ketik barcode..." autofocus>
                </div>
                <div class="table-responsive" style="max-height: 400px;">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Produk</th>
                                <th>Harga</th>
                                <th>Qty</th>
                                <th>Subtotal</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="cart-items">
                            <!-- Cart items will be added here -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5>Total</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label">Subtotal</label>
                    <input type="text" id="subtotal" class="form-control" value="Rp 0" readonly>
                </div>
                <div class="mb-3">
                    <label class="form-label">Uang Bayar</label>
                    <input type="number" id="payment-amount" class="form-control" min="0" step="1000" value="0">
                </div>
                <div class="mb-3">
                    <label class="form-label">Kembalian</label>
                    <input type="text" id="change-amount" class="form-control" value="Rp 0" readonly>
                </div>
                <button type="button" id="process-transaction" class="btn btn-success w-100" disabled>
                    <i class="bi bi-check-circle"></i> Proses Transaksi
                </button>
                <button type="button" id="clear-cart" class="btn btn-outline-danger w-100 mt-2" onclick="confirmClearCart()">
                    <i class="bi bi-x-circle"></i> Hapus Semua
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Konfirmasi Password Leader/Kepala Kasir -->
<div class="modal fade" id="confirmPasswordModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title">
                    <i class="bi bi-shield-lock me-2"></i>
                    Konfirmasi Password Leader/Kepala Kasir
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="passwordConfirmForm">
                @csrf
                <div class="modal-body">
                    <div class="alert alert-warning d-flex align-items-center" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        <div>
                            <strong>Perhatian!</strong> Anda akan menghapus item dari transaksi. 
                            Tindakan ini memerlukan otorisasi dari Leader/Kepala Kasir.
                        </div>
                    </div>
                    
                    <input type="hidden" id="confirmProductId" name="product_id">
                    <input type="hidden" id="confirmProductName" name="product_name">
                    
                    <div class="mb-3">
                        <label for="leaderPassword" class="form-label">
                            <i class="bi bi-person-badge me-1"></i>
                            Password Leader/Kepala Kasir
                        </label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="bi bi-key"></i>
                            </span>
                            <input type="password" 
                                   class="form-control" 
                                   id="leaderPassword" 
                                   name="leader_password" 
                                   placeholder="Masukkan password Leader/Kepala Kasir"
                                   required
                                   autocomplete="current-password">
                            <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                        <div class="form-text">
                            Hanya user dengan role <strong>Leader/Kepala Kasir</strong> yang dapat mengotorisasi penghapusan item.
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Item yang akan dihapus:</label>
                        <div class="alert alert-light border">
                            <i class="bi bi-box-seam me-2"></i>
                            <strong id="confirmItemName"></strong>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Batal
                    </button>
                    <button type="submit" class="btn btn-warning" id="confirmDeleteBtn">
                        <i class="bi bi-shield-check"></i> Konfirmasi & Hapus
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Loading -->
<div class="modal fade" id="loadingModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-body text-center py-4">
                <div class="spinner-border text-warning mb-3" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <h6>Memvalidasi password...</h6>
                <small class="text-muted">Mohon tunggu sebentar</small>
            </div>
        </div>
    </div>
</div>

<!-- Modal Konfirmasi Password Leader/Kepala Kasir untuk Hapus Semua -->
<div class="modal fade" id="confirmClearCartModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title">
                    <i class="bi bi-shield-exclamation me-2"></i>
                    Konfirmasi Hapus Semua Item
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="clearCartPasswordConfirmForm">
                @csrf
                <div class="modal-body">
                    <div class="alert alert-danger d-flex align-items-center" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        <div>
                            <strong>PERINGATAN!</strong> Anda akan menghapus <strong>SEMUA</strong> item dari keranjang transaksi. 
                            Tindakan ini tidak dapat dibatalkan dan memerlukan otorisasi dari Leader/Kepala Kasir.
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="clearCartLeaderPassword" class="form-label">
                            <i class="bi bi-person-badge me-1"></i>
                            Password Leader/Kepala Kasir
                        </label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="bi bi-key"></i>
                            </span>
                            <input type="password" 
                                   class="form-control" 
                                   id="clearCartLeaderPassword" 
                                   name="leader_password" 
                                   placeholder="Masukkan password Leader/Kepala Kasir"
                                   required
                                   autocomplete="current-password">
                            <button class="btn btn-outline-secondary" type="button" id="toggleClearCartPassword">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                        <div class="form-text">
                            Hanya user dengan role <strong>Leader/Kepala Kasir</strong> yang dapat mengotorisasi penghapusan semua item.
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Item yang akan dihapus:</label>
                        <div class="alert alert-light border">
                            <div class="d-flex justify-content-between align-items-center">
                                <span><strong>Total Item:</strong></span>
                                <span class="badge bg-danger" id="totalItemsCount">0</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-2">
                                <span><strong>Total Nilai:</strong></span>
                                <strong class="text-danger" id="totalItemsValue">Rp 0</strong>
                            </div>
                        </div>
                    </div>
                    
                    <div class="alert alert-warning d-flex align-items-center" role="alert">
                        <i class="bi bi-info-circle me-2"></i>
                        <div>
                            <small>Item yang dihapus: <span id="itemsList"></span></small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Batal
                    </button>
                    <button type="submit" class="btn btn-danger" id="confirmClearCartBtn">
                        <i class="bi bi-trash"></i> Hapus Semua Item
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
let cart = [];
let products = @json($products);

document.getElementById('barcode-input').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        e.preventDefault();
        const barcode = this.value.trim();
        if (barcode) {
            addProductByBarcode(barcode);
            this.value = '';
        }
    }
});

function addProductByBarcode(barcode) {
    const product = products.find(p => p.barcode === barcode);
    if (!product) {
        alert('Produk tidak ditemukan!');
        return;
    }
    if (product.stock <= 0) {
        alert('Stok produk habis!');
        return;
    }
    addToCart(product);
}

function addToCart(product) {
    const existingItem = cart.find(item => item.id === product.id);
    if (existingItem) {
        if (existingItem.quantity >= product.stock) {
            alert('Stok tidak mencukupi!');
            return;
        }
        existingItem.quantity++;
    } else {
        cart.push({
            id: product.id,
            name: product.name,
            price: parseFloat(product.selling_price),
            quantity: 1,
            stock: product.stock
        });
    }
    updateCartDisplay();
}

function removeFromCart(productId) {
    cart = cart.filter(item => item.id !== productId);
    updateCartDisplay();
}

// Fungsi konfirmasi penghapusan item dengan password
function confirmRemoveItem(productId, productName) {
    // Set data ke modal
    document.getElementById('confirmProductId').value = productId;
    document.getElementById('confirmProductName').value = productName;
    document.getElementById('confirmItemName').textContent = productName;
    
    // Reset form
    document.getElementById('leaderPassword').value = '';
    document.getElementById('passwordConfirmForm').classList.remove('was-validated');
    
    // Show modal
    const modal = new bootstrap.Modal(document.getElementById('confirmPasswordModal'));
    modal.show();
    
    // Focus ke password input
    setTimeout(() => {
        document.getElementById('leaderPassword').focus();
    }, 500);
}

// Toggle password visibility
document.getElementById('togglePassword').addEventListener('click', function() {
    const passwordInput = document.getElementById('leaderPassword');
    const icon = this.querySelector('i');
    
    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        icon.classList.remove('bi-eye');
        icon.classList.add('bi-eye-slash');
    } else {
        passwordInput.type = 'password';
        icon.classList.remove('bi-eye-slash');
        icon.classList.add('bi-eye');
    }
});

// Handle form submission untuk konfirmasi password
document.getElementById('passwordConfirmForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const productId = document.getElementById('confirmProductId').value;
    const productName = document.getElementById('confirmProductName').value;
    const password = document.getElementById('leaderPassword').value;
    
    if (!password) {
        alert('Password harus diisi!');
        return;
    }
    
    // Show loading modal
    const confirmModal = bootstrap.Modal.getInstance(document.getElementById('confirmPasswordModal'));
    confirmModal.hide();
    
    const loadingModal = new bootstrap.Modal(document.getElementById('loadingModal'));
    loadingModal.show();
    
    // Kirim request ke server untuk validasi password
    fetch('{{ route("transactions.validate-leader-password") }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        },
        body: JSON.stringify({
            leader_password: password,
            product_id: productId,
            product_name: productName
        })
    })
    .then(response => response.json())
    .then(data => {
        loadingModal.hide();
        
        if (data.success) {
            // Password valid, hapus item dari cart
            removeFromCart(parseInt(productId));
            
            // Show success message
            showNotification('Item berhasil dihapus dengan otorisasi Leader/Kepala Kasir', 'success');
        } else {
            // Password invalid, show error
            showNotification(data.message || 'Password Leader/Kepala Kasir tidak valid!', 'danger');
            
            // Show modal lagi untuk retry
            setTimeout(() => {
                const modal = new bootstrap.Modal(document.getElementById('confirmPasswordModal'));
                modal.show();
                document.getElementById('leaderPassword').focus();
            }, 500);
        }
    })
    .catch(error => {
        loadingModal.hide();
        console.error('Error:', error);
        showNotification('Terjadi kesalahan saat memvalidasi password', 'danger');
    });
});

// Fungsi untuk menampilkan notifikasi
function showNotification(message, type = 'info') {
    // Buat elemen alert
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
    alertDiv.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
    alertDiv.innerHTML = `
        <div class="d-flex align-items-center">
            <i class="bi ${type === 'success' ? 'bi-check-circle' : type === 'danger' ? 'bi-exclamation-triangle' : 'bi-info-circle'} me-2"></i>
            <div>${message}</div>
            <button type="button" class="btn-close ms-2" data-bs-dismiss="alert"></button>
        </div>
    `;
    
    document.body.appendChild(alertDiv);
    
    // Auto remove setelah 5 detik
    setTimeout(() => {
        if (alertDiv.parentNode) {
            alertDiv.remove();
        }
    }, 5000);
}

// Fungsi konfirmasi hapus semua item dengan password
function confirmClearCart() {
    // Check if cart is empty
    if (cart.length === 0) {
        showNotification('Keranjang sudah kosong!', 'info');
        return;
    }
    
    // Calculate totals
    const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);
    const totalValue = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
    const itemsList = cart.map(item => `${item.name} (${item.quantity}x)`).join(', ');
    
    // Set data ke modal
    document.getElementById('totalItemsCount').textContent = totalItems;
    document.getElementById('totalItemsValue').textContent = 'Rp ' + totalValue.toLocaleString('id-ID');
    document.getElementById('itemsList').textContent = itemsList.length > 100 ? itemsList.substring(0, 100) + '...' : itemsList;
    
    // Reset form
    document.getElementById('clearCartLeaderPassword').value = '';
    document.getElementById('clearCartPasswordConfirmForm').classList.remove('was-validated');
    
    // Show modal
    const modal = new bootstrap.Modal(document.getElementById('confirmClearCartModal'));
    modal.show();
    
    // Focus ke password input
    setTimeout(() => {
        document.getElementById('clearCartLeaderPassword').focus();
    }, 500);
}

// Toggle password visibility untuk hapus semua
document.getElementById('toggleClearCartPassword').addEventListener('click', function() {
    const passwordInput = document.getElementById('clearCartLeaderPassword');
    const icon = this.querySelector('i');
    
    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        icon.classList.remove('bi-eye');
        icon.classList.add('bi-eye-slash');
    } else {
        passwordInput.type = 'password';
        icon.classList.remove('bi-eye-slash');
        icon.classList.add('bi-eye');
    }
});

// Handle form submission untuk konfirmasi password hapus semua
document.getElementById('clearCartPasswordConfirmForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const password = document.getElementById('clearCartLeaderPassword').value;
    
    if (!password) {
        alert('Password harus diisi!');
        return;
    }
    
    // Calculate totals for logging
    const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);
    const totalValue = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
    const itemsList = cart.map(item => `${item.name} (${item.quantity}x)`).join(', ');
    
    // Show loading modal
    const confirmModal = bootstrap.Modal.getInstance(document.getElementById('confirmClearCartModal'));
    confirmModal.hide();
    
    const loadingModal = new bootstrap.Modal(document.getElementById('loadingModal'));
    loadingModal.show();
    
    // Kirim request ke server untuk validasi password
    fetch('{{ route("transactions.validate-clear-cart-password") }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        },
        body: JSON.stringify({
            leader_password: password,
            total_items: totalItems,
            total_value: totalValue,
            items_list: itemsList
        })
    })
    .then(response => response.json())
    .then(data => {
        loadingModal.hide();
        
        if (data.success) {
            // Password valid, hapus semua item dari cart
            cart = [];
            updateCartDisplay();
            
            // Show success message
            showNotification(`Semua item (${totalItems} item) berhasil dihapus dengan otorisasi Leader/Kepala Kasir`, 'success');
        } else {
            // Password invalid, show error
            showNotification(data.message || 'Password Leader/Kepala Kasir tidak valid!', 'danger');
            
            // Show modal lagi untuk retry
            setTimeout(() => {
                const modal = new bootstrap.Modal(document.getElementById('confirmClearCartModal'));
                modal.show();
                document.getElementById('clearCartLeaderPassword').focus();
            }, 500);
        }
    })
    .catch(error => {
        loadingModal.hide();
        console.error('Error:', error);
        showNotification('Terjadi kesalahan saat memvalidasi password', 'danger');
    });
});

function updateQuantity(productId, change) {
    const item = cart.find(item => item.id === productId);
    if (item) {
        const newQuantity = item.quantity + change;
        if (newQuantity <= 0) {
            removeFromCart(productId);
        } else if (newQuantity > item.stock) {
            alert('Stok tidak mencukupi!');
        } else {
            item.quantity = newQuantity;
            updateCartDisplay();
        }
    }
}

function updateCartDisplay() {
    const cartItems = document.getElementById('cart-items');
    cartItems.innerHTML = '';
    
    if (cart.length === 0) {
        cartItems.innerHTML = '<tr><td colspan="5" class="text-center">Keranjang kosong</td></tr>';
        document.getElementById('process-transaction').disabled = true;
    } else {
        cart.forEach(item => {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td>${item.name}</td>
                <td>Rp ${item.price.toLocaleString('id-ID')}</td>
                <td>
                    <div class="input-group input-group-sm">
                        <button class="btn btn-outline-secondary" onclick="updateQuantity(${item.id}, -1)">-</button>
                        <input type="number" class="form-control text-center" value="${item.quantity}" min="1" max="${item.stock}" onchange="setQuantity(${item.id}, this.value)">
                        <button class="btn btn-outline-secondary" onclick="updateQuantity(${item.id}, 1)">+</button>
                    </div>
                </td>
                <td>Rp ${(item.price * item.quantity).toLocaleString('id-ID')}</td>
                <td><button class="btn btn-sm btn-danger" onclick="confirmRemoveItem(${item.id}, '${item.name.replace(/'/g, "\\'")}')"><i class="bi bi-trash"></i></button></td>
            `;
            cartItems.appendChild(row);
        });
        document.getElementById('process-transaction').disabled = false;
    }
    
    updateTotals();
}

function setQuantity(productId, quantity) {
    const item = cart.find(item => item.id === productId);
    if (item) {
        const qty = parseInt(quantity);
        if (qty <= 0) {
            removeFromCart(productId);
        } else if (qty > item.stock) {
            alert('Stok tidak mencukupi!');
            updateCartDisplay();
        } else {
            item.quantity = qty;
            updateCartDisplay();
        }
    }
}

function updateTotals() {
    const subtotal = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
    document.getElementById('subtotal').value = 'Rp ' + subtotal.toLocaleString('id-ID');
    
    const paymentAmount = parseFloat(document.getElementById('payment-amount').value) || 0;
    const change = paymentAmount - subtotal;
    document.getElementById('change-amount').value = 'Rp ' + (change >= 0 ? change.toLocaleString('id-ID') : '0');
}

document.getElementById('payment-amount').addEventListener('input', updateTotals);

document.getElementById('process-transaction').addEventListener('click', function() {
    if (cart.length === 0) {
        alert('Keranjang kosong!');
        return;
    }
    
    const paymentAmount = parseFloat(document.getElementById('payment-amount').value) || 0;
    const subtotal = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
    
    if (paymentAmount < subtotal) {
        alert('Jumlah pembayaran tidak mencukupi!');
        return;
    }
    
    const items = cart.map(item => ({
        product_id: item.id,
        quantity: item.quantity
    }));
    
    fetch('{{ route("transactions.store") }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        },
        body: JSON.stringify({
            items: items,
            payment_amount: paymentAmount
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            window.location.href = '{{ route("transactions.show", ":id") }}'.replace(':id', data.transaction.id);
        } else {
            alert(data.message || 'Terjadi kesalahan!');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Terjadi kesalahan!');
    });
});

document.getElementById('clear-cart').addEventListener('click', function() {
    if (confirm('Hapus semua item dari keranjang?')) {
        cart = [];
        updateCartDisplay();
        document.getElementById('payment-amount').value = '0';
        updateTotals();
    }
});

updateCartDisplay();
</script>
@endpush
@endsection
