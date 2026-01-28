# Fitur Keamanan Konfirmasi Password untuk "Hapus Semua"

## Tujuan
Menambahkan lapisan keamanan pada tombol "Hapus Semua" di halaman transaksi untuk mencegah penghapusan seluruh keranjang yang tidak sah dengan memerlukan konfirmasi password dari Leader/Kepala Kasir.

## Masalah yang Diselesaikan
1. **Keamanan Massal**: Kasir dapat menghapus semua item sekaligus tanpa otorisasi
2. **Risiko Tinggi**: Penghapusan massal lebih berisiko daripada penghapusan item tunggal
3. **Audit Trail**: Tidak ada pencatatan khusus untuk penghapusan massal
4. **Konsistensi**: Tombol "Hapus Semua" tidak memiliki keamanan yang sama dengan hapus item

## Solusi yang Diimplementasikan

### 1. Frontend Implementation

#### Modal Konfirmasi Khusus "Hapus Semua"
```blade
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
```

#### Modified Tombol "Hapus Semua"
```blade
<button type="button" id="clear-cart" class="btn btn-outline-danger w-100 mt-2" onclick="confirmClearCart()">
    <i class="bi bi-x-circle"></i> Hapus Semua
</button>
```

#### JavaScript Functions untuk "Hapus Semua"
```javascript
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
```

### 2. Backend Implementation

#### Controller Method untuk Validasi Password "Hapus Semua"
```php
/**
 * Validate leader password for clear cart authorization.
 */
public function validateClearCartPassword(Request $request)
{
    $request->validate([
        'leader_password' => 'required|string',
        'total_items' => 'required|integer|min:1',
        'total_value' => 'required|numeric|min:0',
        'items_list' => 'required|string'
    ]);

    $leaderPassword = $request->leader_password;
    $totalItems = $request->total_items;
    $totalValue = $request->total_value;
    $itemsList = $request->items_list;

    // Log the authorization attempt
    \Log::info('Clear cart authorization attempt', [
        'user_id' => auth()->id(),
        'user_role' => auth()->user()->role,
        'total_items' => $totalItems,
        'total_value' => $totalValue,
        'items_list' => $itemsList,
        'ip_address' => $request->ip(),
        'timestamp' => now()
    ]);

    // Find users with leader_cashier role
    $leaderUsers = \App\Models\User::where('role', 'leader_cashier')->get();

    $validUserFound = false;
    $authorizedBy = null;

    foreach ($leaderUsers as $leader) {
        if (\Hash::check($leaderPassword, $leader->password)) {
            $validUserFound = true;
            $authorizedBy = $leader;
            break;
        }
    }

    if ($validUserFound) {
        // Log successful authorization
        \Log::info('Clear cart authorized', [
            'authorized_by' => $authorizedBy->id,
            'authorized_by_name' => $authorizedBy->name,
            'authorized_for_user' => auth()->id(),
            'authorized_for_name' => auth()->user()->name,
            'total_items' => $totalItems,
            'total_value' => $totalValue,
            'items_list' => $itemsList,
            'ip_address' => $request->ip(),
            'timestamp' => now()
        ]);

        return response()->json([
            'success' => true,
            'message' => "Otorisasi berhasil. Semua item (${totalItems} item) dapat dihapus.",
            'authorized_by' => $authorizedBy->name,
            'total_items' => $totalItems,
            'total_value' => $totalValue
        ]);
    } else {
        // Log failed authorization attempt
        \Log::warning('Clear cart authorization failed', [
            'attempted_by' => auth()->id(),
            'attempted_by_name' => auth()->user()->name,
            'attempted_by_role' => auth()->user()->role,
            'total_items' => $totalItems,
            'total_value' => $totalValue,
            'items_list' => $itemsList,
            'ip_address' => $request->ip(),
            'timestamp' => now()
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Password Leader/Kepala Kasir tidak valid untuk menghapus semua item!'
        ], 401);
    }
}
```

#### Route Definition
```php
// Transaction Routes (accessible by all authenticated users)
Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
Route::post('/transactions', [TransactionController::class, 'store'])->name('transactions.store');
Route::post('/transactions/validate-leader-password', [TransactionController::class, 'validateLeaderPassword'])->name('transactions.validate-leader-password');
Route::post('/transactions/validate-clear-cart-password', [TransactionController::class, 'validateClearCartPassword'])->name('transactions.validate-clear-cart-password');
Route::get('/transactions/history', [TransactionController::class, 'history'])->name('transactions.history');
```

## Fitur Keamanan Tambahan

### 1. **Enhanced Warning System**
- Modal dengan background merah untuk peringatan tinggi
- Alert messages yang jelas dan informatif
- Total items dan value display
- Item list preview

### 2. **Comprehensive Logging**
```json
// Success Log untuk Clear Cart
{
    "level": "info",
    "message": "Clear cart authorized",
    "context": {
        "authorized_by": "Ahmad Supriyanto",
        "authorized_for": "Budi Santoso",
        "total_items": 5,
        "total_value": 150000,
        "items_list": "Indomie Goreng (2x), Aqua (1x), Kopi (2x)",
        "ip_address": "192.168.1.100",
        "timestamp": "2024-01-15 14:30:25"
    }
}

// Failed Attempt Log untuk Clear Cart
{
    "level": "warning",
    "message": "Clear cart authorization failed",
    "context": {
        "attempted_by": "Budi Santoso",
        "attempted_by_role": "cashier",
        "total_items": 5,
        "total_value": 150000,
        "items_list": "Indomie Goreng (2x), Aqua (1x), Kopi (2x)",
        "ip_address": "192.168.1.100",
        "timestamp": "2024-01-15 14:30:25"
    }
}
```

### 3. **User Experience Enhancements**
- Empty cart validation
- Real-time total calculation
- Item list preview dengan truncate
- Focus management
- Retry functionality

## Perbandingan dengan Hapus Item Tunggal

### 1. **Security Level**
- **Item Tunggal**: Warning (yellow modal)
- **Hapus Semua**: Danger (red modal)

### 2. **Information Display**
- **Item Tunggal**: Single product info
- **Hapus Semua**: Total items, total value, item list

### 3. **Logging Detail**
- **Item Tunggal**: product_id, product_name
- **Hapus Semua**: total_items, total_value, items_list

### 4. **Risk Assessment**
- **Item Tunggal**: Low risk, single item
- **Hapus Semua**: High risk, mass deletion

## Cara Kerja

### 1. **User Flow untuk Hapus Semua**
1. Kasir klik tombol "Hapus Semua"
2. System check jika keranjang kosong
3. Modal konfirmasi password muncul dengan data lengkap
4. Kasir masukkan password Leader/Kepala Kasir
5. Sistem validasi password ke database
6. Jika valid: semua item dihapus, log dibuat
7. Jika tidak valid: error message, retry allowed

### 2. **Technical Flow**
1. `confirmClearCart()` → Calculate totals → Show modal
2. Form submit → AJAX request dengan data lengkap
3. `validateClearCartPassword()` → Validate → Response
4. Frontend: Handle response → Clear cart or show error

### 3. **Security Flow**
1. Request dengan CSRF token
2. Password validation dengan Hash::check()
3. Role verification (leader_cashier only)
4. Comprehensive logging dengan detail lengkap
5. Secure response handling

## Testing

### 1. **Functional Testing**
- [ ] Modal muncul saat klik "Hapus Semua"
- [ ] Empty cart validation berfungsi
- [ ] Total calculation benar
- [ ] Password validation berfungsi
- [ ] All items terhapus jika password valid
- [ ] Error message jika password invalid

### 2. **Security Testing**
- [ ] CSRF protection aktif
- [ ] Input validation berfungsi
- [ ] Hash checking secure
- [ ] Role verification benar
- [ ] Comprehensive logging

### 3. **User Experience Testing**
- [ ] Modal responsive dan clear
- [ ] Focus management benar
- [ ] Error handling graceful
- [ ] Success notifications informatif
- [ ] Retry functionality works

## Best Practices

### 1. **Security**
```php
// Enhanced validation untuk mass deletion
$request->validate([
    'leader_password' => 'required|string|min:6',
    'total_items' => 'required|integer|min:1|max:100', // Batasi maksimal item
    'total_value' => 'required|numeric|min:0|max:10000000', // Batasi maksimal nilai
    'items_list' => 'required|string|max:1000' // Batasi panjang list
]);
```

### 2. **Logging**
```php
// Structured logging untuk mass deletion
\Log::info('Mass deletion event', [
    'event_type' => 'clear_cart_authorization',
    'risk_level' => 'high',
    'affected_items' => $totalItems,
    'financial_impact' => $totalValue,
    'user_context' => [
        'requester' => auth()->user()->name,
        'authorizer' => $authorizedBy->name,
        'ip_address' => $request->ip()
    ]
]);
```

### 3. **Frontend Security**
```javascript
// Sanitize dan validate data sebelum kirim
const sanitizeItemsList = (items) => {
    return items.substring(0, 500); // Batasi panjang
};

const validateTotals = (items) => {
    const totalItems = items.reduce((sum, item) => sum + item.quantity, 0);
    const totalValue = items.reduce((sum, item) => sum + (item.price * item.quantity), 0);
    
    if (totalItems > 100) {
        showNotification('Terlalu banyak item untuk dihapus sekaligus!', 'warning');
        return false;
    }
    
    return { totalItems, totalValue };
};
```

## Extensions

### 1. **Two-Factor Authentication untuk Mass Deletion**
```php
public function validateClearCartWithOTP(Request $request)
{
    // Step 1: Validate password
    // Step 2: Send OTP to leader
    // Step 3: Verify OTP
    // Step 4: Authorize deletion
}
```

### 2. **Time-Based Restrictions**
```php
// Hanya izinkan mass deletion pada jam tertentu
if (!in_array(now()->hour, [9, 10, 11, 14, 15, 16])) {
    return response()->json([
        'success' => false,
        'message' => 'Penghapusan massal hanya diizinkan pada jam kerja!'
    ], 403);
}
```

### 3. **Manager Approval for High Value**
```php
// Jika total value > threshold, perlu persetujuan manager
if ($totalValue > 1000000) {
    // Require manager approval
}
```

### 4. **Audit Dashboard**
```php
// Dashboard untuk monitoring mass deletion
public function auditDashboard()
{
    $massDeletions = \App\Models\AuditLog::where('event_type', 'clear_cart')
        ->with(['user', 'authorizedBy'])
        ->orderBy('created_at', 'desc')
        ->paginate(20);
    
    return view('audit.mass-deletions', compact('massDeletions'));
}
```

## Troubleshooting

### 1. **Modal Not Showing**
- Check cart is not empty
- Verify JavaScript no errors
- Check element IDs match

### 2. **Incorrect Totals**
- Verify cart data structure
- Check calculation logic
- Validate data types

### 3. **Password Validation Fails**
- Check user role is 'leader_cashier'
- Verify password is hashed correctly
- Check database connection

### 4. **AJAX Request Fails**
- Verify CSRF token is present
- Check route is defined correctly
- Verify network connectivity

## Performance Considerations

### 1. **Frontend Optimization**
```javascript
// Debounce calculation untuk large carts
const debouncedCalculateTotals = _.debounce(() => {
    // Calculate totals
}, 100);
```

### 2. **Backend Optimization**
```php
// Cache leader users untuk performance
$leaderUsers = Cache::remember('leader_users', 3600, function () {
    return \App\Models\User::where('role', 'leader_cashier')->get();
});
```

### 3. **Database Optimization**
```php
// Use indexes untuk user role queries
Schema::table('users', function (Blueprint $table) {
    $table->index('role');
});
```

Solusi ini menyediakan sistem keamanan yang kuat untuk penghapusan massal item transaksi dengan audit trail lengkap, user experience yang optimal, dan konsistensi dengan fitur hapus item tunggal.
