# Troubleshooting 403 Unauthorized Error

## Masalah
User mendapatkan error "403 Unauthorized action" saat mencoba mengakses halaman tertentu.

## Penyebab Umum dan Solusi

### 1. **Role User Tidak Sesuai**
**Masalah**: User role tidak cocok dengan yang diharapkan middleware.

**Debugging**:
```bash
# Akses debug route untuk melihat user role
http://127.0.0.1:8000/debug-role
```

**Solusi**:
- Pastikan user role di database benar
- Check dengan `php artisan tinker`:
```php
$user = App\Models\User::find($userId);
echo $user->role; // harus 'manager', 'admin', 'superadmin', dll
```

### 2. **Middleware Tidak Terdaftar**
**Masalah**: Middleware tidak terdaftar dengan benar.

**Check**:
```bash
# Check bootstrap/app.php
php artisan route:list --middleware=manager
php artisan route:list --middleware=role
```

**Solusi**:
```php
// bootstrap/app.php
->withMiddleware(function (Middleware $middleware): void {
    $middleware->alias([
        'role' => \App\Http\Middleware\CheckRole::class,
        'manager' => \App\Http\Middleware\ManagerOnly::class,
    ]);
})
```

### 3. **Route Konflik**
**Masalah**: Route yang sama dengan middleware berbeda.

**Check**:
```bash
# List semua routes
php artisan route:list
```

**Solusi**: Pastikan tidak ada duplikasi route dengan middleware berbeda.

### 4. **Cache Laravel**
**Masalah**: Cache lama masih menggunakan konfigurasi lama.

**Solusi**:
```bash
php artisan config:clear
php artisan cache:clear
php artisan route:clear
php artisan view:clear
```

### 5. **Session Expired**
**Masalah**: User session expired atau invalid.

**Solusi**:
- Logout dan login kembali
- Check session configuration

## Step-by-Step Debugging

### 1. **Check User Authentication**
```bash
# Test dengan debug route
curl -H "Accept: application/json" http://127.0.0.1:8000/debug-role \
     -H "Cookie: laravel_session=your_session_cookie"
```

### 2. **Check Middleware**
```bash
# Test middleware secara manual
php artisan tinker
$user = App\Models\User::where('role', 'manager')->first();
echo $user->isManager(); // harus true
```

### 3. **Check Routes**
```bash
# List routes untuk Manager
php artisan route:list | grep manager
```

### 4. **Check Logs**
```bash
# Check Laravel logs
tail -f storage/logs/laravel.log
```

## Specific Issues

### Manager Tidak Bisa Akses Dashboard Manager

**Symptoms**:
- 403 error saat akses `/manager`
- 403 error saat akses `/` (root)

**Debugging**:
1. Check user role:
```bash
http://127.0.0.1:8000/debug-role
```

2. Check middleware:
```php
// app/Http/Middleware/ManagerOnly.php
if ($user->role !== 'manager') {
    abort(403, 'Unauthorized action. This page is only accessible to Managers. Your role: ' . $user->role);
}
```

3. Check routes:
```bash
php artisan route:list | grep manager
```

**Expected Response**:
```json
{
    "user_id": 1,
    "user_name": "John Doe",
    "user_role": "manager",
    "is_manager": true,
    "is_admin": false,
    "is_superadmin": false,
    "is_cashier": false,
    "is_leader_cashier": false
}
```

### Admin Tidak Bisa Akses Dashboard

**Symptoms**:
- 403 error saat akses `/`
- Menu Dashboard tidak muncul

**Debugging**:
1. Check if user role is correct
2. Check if middleware is working
3. Check routes configuration

## Quick Fix

### 1. **Clear Cache**
```bash
php artisan optimize:clear
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear
```

### 2. **Check User Role**
```php
// Update user role jika salah
$user = App\Models\User::find($userId);
$user->role = 'manager'; // atau role yang benar
$user->save();
```

### 3. **Restart Server**
```bash
php artisan serve
```

## Testing Setelah Fix

### 1. **Test Access**
```bash
# Test dengan berbagai role:
- Manager: /manager dan /reports/dashboard
- Admin: /dashboard, /transactions, /products, dll
- Superadmin: semua fitur
- Kasir: /dashboard, /transactions
```

### 2. **Test Middleware**
```bash
# Test unauthorized access:
- Admin coba akses /manager → 403
- Manager coba akses /transactions → 403
- Kasir coba akses /products → 403
```

### 3. **Test Redirect**
```bash
# Test redirect Manager ke dashboard:
- Manager akses / → redirect ke /manager
```

## Common Mistakes

### 1. **Typo di Role**
```php
// SALAH
$user->role = 'Manager'; // case sensitive

// BENAR
$user->role = 'manager'; // lowercase
```

### 2. **Middleware Name Salah**
```php
// SALAH
Route::middleware('role:manager') // harus 'manager' middleware

// BENAR
Route::middleware('manager') // ManagerOnly middleware
```

### 3. **Route Order**
```php
// SALAH - route umum dulu
Route::get('/', [DashboardController::class, 'index']);
Route::middleware('role:manager')->get('/', function() { ... });

// BENAR - specific route dulu
Route::middleware('role:admin,superadmin,leader_cashier,cashier')->get('/', [DashboardController::class, 'index']);
Route::middleware('role:manager')->get('/', function() { ... });
```

## Prevention

### 1. **Unit Tests**
```php
// Test middleware
public function test_manager_middleware()
{
    $user = User::factory()->create(['role' => 'manager']);
    $response = $this->actingAs($user)->get('/manager');
    $response->assertStatus(200);
}
```

### 2. **Logging**
```php
// Log semua role checks
\Log::info('Role Check', [
    'user_role' => $user->role,
    'allowed_roles' => $roles,
    'route' => $request->route()->getName()
]);
```

### 3. **Validation**
```php
// Validate role di model
protected static function booted()
{
    static::created(function ($user) {
        if (!in_array($user->role, ['admin', 'superadmin', 'manager', 'cashier', 'leader_cashier'])) {
            throw new \Exception('Invalid role: ' . $user->role);
        }
    });
}
```

## Contact Support

Jika masalah masih berlanjut:
1. Screenshot error message
2. Check Laravel logs: `storage/logs/laravel.log`
3. Provide user ID dan role
4. Provide URL yang diakses
5. Provide browser dan device info

## Checklist Sebelum Report

- [ ] Clear cache sudah dilakukan
- [ ] User role sudah dicek dengan debug route
- [ ] Middleware sudah terdaftar di bootstrap/app.php
- [ ] Routes sudah dicek dengan `php artisan route:list`
- [ ] Laravel logs sudah dicek
- [ ] Browser cache sudah dibersihkan
