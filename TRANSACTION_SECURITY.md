# Fitur Keamanan Konfirmasi Password Leader/Kepala Kasir

## Tujuan
Menambahkan lapisan keamanan pada halaman transaksi untuk mencegah penghapusan item yang tidak sah dengan memerlukan konfirmasi password dari Leader/Kepala Kasir.

## Masalah yang Diselesaikan
1. **Keamanan**: Kasir dapat menghapus item tanpa otorisasi
2. **Audit Trail**: Tidak ada pencatatan siapa yang mengotorisasi penghapusan
3. **Kontrol Akses**: Tidak ada pembatasan role untuk tindakan kritis
4. **Accountability**: Tidak ada jejak untuk penghapusan item transaksi

## Solusi yang Diimplementasikan

### 1. Frontend Implementation

#### Modal Konfirmasi Password
```blade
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
```

#### JavaScript Functions
```javascript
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
```

#### Modified Cart Display
```javascript
// Update cart display dengan tombol konfirmasi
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
```

### 2. Backend Implementation

#### Controller Method
```php
/**
 * Validate leader password for item deletion authorization.
 */
public function validateLeaderPassword(Request $request)
{
    $request->validate([
        'leader_password' => 'required|string',
        'product_id' => 'required|integer',
        'product_name' => 'required|string'
    ]);

    $leaderPassword = $request->leader_password;
    $productId = $request->product_id;
    $productName = $request->product_name;

    // Log the authorization attempt
    \Log::info('Item deletion authorization attempt', [
        'user_id' => auth()->id(),
        'user_role' => auth()->user()->role,
        'product_id' => $productId,
        'product_name' => $productName,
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
        \Log::info('Item deletion authorized', [
            'authorized_by' => $authorizedBy->id,
            'authorized_by_name' => $authorizedBy->name,
            'authorized_for_user' => auth()->id(),
            'authorized_for_name' => auth()->user()->name,
            'product_id' => $productId,
            'product_name' => $productName,
            'ip_address' => $request->ip(),
            'timestamp' => now()
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Otorisasi berhasil. Item dapat dihapus.',
            'authorized_by' => $authorizedBy->name
        ]);
    } else {
        // Log failed authorization attempt
        \Log::warning('Item deletion authorization failed', [
            'attempted_by' => auth()->id(),
            'attempted_by_name' => auth()->user()->name,
            'attempted_by_role' => auth()->user()->role,
            'product_id' => $productId,
            'product_name' => $productName,
            'ip_address' => $request->ip(),
            'timestamp' => now()
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Password Leader/Kepala Kasir tidak valid!'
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
```

### 3. User Model Enhancement

#### Role Check Method
```php
/**
 * Leader Kasir: boleh membatalkan scan/transaksi kasir (dengan otorisasi).
 */
public function isLeaderCashier(): bool
{
    return $this->role === 'leader_cashier';
}
```

## Fitur Keamanan

### 1. **Password Validation**
- Hash-based password checking
- Multiple leader users support
- Secure password transmission

### 2. **Audit Trail**
- Complete logging of authorization attempts
- Success and failure logging
- IP address tracking
- User identification

### 3. **User Experience**
- Intuitive modal interface
- Real-time validation feedback
- Loading states
- Success/error notifications

### 4. **Security Measures**
- CSRF protection
- Input validation
- Rate limiting (recommended)
- Session security

## Cara Kerja

### 1. **User Flow**
1. Kasir klik tombol hapus item
2. Modal konfirmasi password muncul
3. Kasir masukkan password Leader/Kepala Kasir
4. Sistem validasi password ke database
5. Jika valid: item dihapus, log dibuat
6. Jika tidak valid: error message, retry allowed

### 2. **Technical Flow**
1. Frontend: `confirmRemoveItem()` → Show modal
2. Frontend: Form submit → AJAX request
3. Backend: `validateLeaderPassword()` → Validate
4. Backend: Hash check → Response
5. Frontend: Handle response → Update UI

### 3. **Security Flow**
1. Request dengan CSRF token
2. Password validation dengan Hash::check()
3. Role verification (leader_cashier only)
4. Comprehensive logging
5. Secure response handling

## Logging & Monitoring

### 1. **Success Log**
```json
{
    "level": "info",
    "message": "Item deletion authorized",
    "context": {
        "authorized_by": 5,
        "authorized_by_name": "Ahmad Supriyanto",
        "authorized_for_user": 3,
        "authorized_for_name": "Budi Santoso",
        "product_id": 123,
        "product_name": "Indomie Goreng",
        "ip_address": "192.168.1.100",
        "timestamp": "2024-01-15 14:30:25"
    }
}
```

### 2. **Failed Attempt Log**
```json
{
    "level": "warning",
    "message": "Item deletion authorization failed",
    "context": {
        "attempted_by": 3,
        "attempted_by_name": "Budi Santoso",
        "attempted_by_role": "cashier",
        "product_id": 123,
        "product_name": "Indomie Goreng",
        "ip_address": "192.168.1.100",
        "timestamp": "2024-01-15 14:30:25"
    }
}
```

## Testing

### 1. **Functional Testing**
- [ ] Modal muncul saat klik hapus
- [ ] Password validation berfungsi
- [ ] Item terhapus jika password valid
- [ ] Error message jika password invalid
- [ ] Loading state muncul

### 2. **Security Testing**
- [ ] CSRF protection aktif
- [ ] Input validation berfungsi
- [ ] Hash checking secure
- [ ] Rate limiting (jika ditambahkan)
- [ ] Session security

### 3. **User Experience Testing**
- [ ] Modal responsive
- [ ] Focus management benar
- [ ] Error handling graceful
- [ ] Success notifications muncul
- [ ] Retry functionality works

## Best Practices

### 1. **Security**
```php
// Always validate input
$request->validate([
    'leader_password' => 'required|string|min:6',
    'product_id' => 'required|integer|exists:products,id',
    'product_name' => 'required|string|max:255'
]);

// Use secure password checking
if (\Hash::check($password, $user->password)) {
    // Valid
}
```

### 2. **Logging**
```php
// Comprehensive logging
\Log::info('Security event', [
    'event_type' => 'item_deletion_authorization',
    'user_id' => auth()->id(),
    'ip_address' => $request->ip(),
    'user_agent' => $request->userAgent(),
    'timestamp' => now()
]);
```

### 3. **Frontend Security**
```javascript
// Always include CSRF token
headers: {
    'Content-Type': 'application/json',
    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
}

// Sanitize user input
const productName = productName.replace(/'/g, "\\'");
```

## Extensions

### 1. **Rate Limiting**
```php
// Add to RouteServiceProvider
RateLimiter::for('leader-password', function (Request $request) {
    return Limit::perMinute(5)->by($request->ip());
});
```

### 2. **Two-Factor Authentication**
```php
// Add OTP verification
public function validateLeaderPasswordWithOTP(Request $request)
{
    // Validate password
    // Send OTP
    // Verify OTP
    // Authorize deletion
}
```

### 3. **Biometric Authentication**
```javascript
// WebAuthn API integration
if (window.PublicKeyCredential) {
    // Use biometric authentication
}
```

### 4. **Advanced Logging**
```php
// Store in dedicated table
AuthorizationLog::create([
    'action' => 'item_deletion',
    'authorized_by' => $leader->id,
    'authorized_for' => auth()->id(),
    'product_id' => $productId,
    'ip_address' => $request->ip(),
    'user_agent' => $request->userAgent(),
    'success' => $validUserFound
]);
```

## Troubleshooting

### 1. **Modal Not Showing**
- Check Bootstrap 5 is loaded
- Verify JavaScript no errors
- Check element IDs match

### 2. **Password Validation Fails**
- Check user role is 'leader_cashier'
- Verify password is hashed correctly
- Check database connection

### 3. **AJAX Request Fails**
- Verify CSRF token is present
- Check route is defined
- Verify network connectivity

### 4. **Logging Not Working**
- Check log permissions
- Verify log level configuration
- Check storage/logs directory

## Performance Considerations

### 1. **Database Optimization**
```php
// Cache leader users
$leaderUsers = Cache::remember('leader_users', 3600, function () {
    return \App\Models\User::where('role', 'leader_cashier')->get();
});
```

### 2. **Frontend Optimization**
```javascript
// Debounce form submission
const debouncedSubmit = _.debounce(submitForm, 300);
```

### 3. **Security vs Performance Balance**
- Implement caching for non-sensitive data
- Use database indexes for user queries
- Optimize logging for high-traffic scenarios

Solusi ini menyediakan sistem keamanan yang komprehensif untuk penghapusan item transaksi dengan audit trail lengkap dan user experience yang optimal.
