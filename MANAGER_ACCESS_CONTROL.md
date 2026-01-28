# Sistem Otorisasi Berbasis Role untuk Manager

## Tujuan
Membuat sistem otorisasi berbasis role untuk user Manager agar hanya dapat mengakses:
1. Dashboard Manager khusus dengan ringkasan laporan
2. Halaman Laporan (Reports) dengan akses read-only
3. Tidak dapat mengakses fitur lain seperti Dashboard Kasir/Admin, Transaksi, Produk, User, atau Pengaturan

## Masalah yang Diselesaikan
1. **Akses Tidak Terbatas**: Manager bisa mengakses semua fitur
2. **Tidak Ada Dashboard Khusus**: Manager melihat dashboard yang sama dengan kasir/admin
3. **Kurang Fokus**: Manager tidak memiliki dashboard yang fokus ke laporan
4. **Keamanan**: Tidak ada pembatasan akses berdasarkan role

## Solusi yang Diimplementasikan

### 1. Controller Khusus Manager

#### ManagerController.php
```php
<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ManagerController extends Controller
{
    /**
     * Display the manager dashboard with report summaries.
     */
    public function dashboard(Request $request)
    {
        // Default values for date range (last 30 days)
        $defaultDateFrom = now()->subDays(30)->toDateString();
        $defaultDateTo = now()->toDateString();
        
        // Get input values with defaults
        $dateFrom = $request->get('date_from', $defaultDateFrom);
        $dateTo = $request->get('date_to', $defaultDateTo);
        
        // Validate date logic
        if ($dateFrom && $dateTo && strtotime($dateFrom) > strtotime($dateTo)) {
            // Swap dates if invalid
            $temp = $dateFrom;
            $dateFrom = $dateTo;
            $dateTo = $temp;
            
            // Redirect with corrected dates
            return redirect()->route('manager.dashboard', [
                'date_from' => $dateFrom,
                'date_to' => $dateTo
            ]);
        }
        
        // Get all users for filter (only for display, not for filtering data)
        $users = User::orderBy('name')->get();
        
        // Summary Statistics for selected period
        $query = Transaction::whereBetween('transaction_date', [$dateFrom, $dateTo]);
        
        $totalTransactions = $query->count();
        $totalRevenue = $query->sum('total_price');
        $totalProductsSold = TransactionDetail::whereHas('transaction', function($q) use ($dateFrom, $dateTo) {
            $q->whereBetween('transaction_date', [$dateFrom, $dateTo]);
        })->sum('quantity');
        
        $avgTransactionValue = $totalTransactions > 0 ? $totalRevenue / $totalTransactions : 0;
        
        // Daily Sales Chart Data (Last 7 Days) - Always show last 7 days regardless of filter
        $dailySales = Transaction::whereDate('transaction_date', '>=', now()->subDays(6))
            ->selectRaw('DATE(transaction_date) as date, COUNT(*) as transactions, SUM(total_price) as revenue')
            ->groupBy('date')
            ->orderBy('date')
            ->get();
        
        // Monthly Sales Chart Data (Last 30 Days) - Always show last 30 days regardless of filter
        $monthlySales = Transaction::whereDate('transaction_date', '>=', now()->subDays(29))
            ->selectRaw('DATE(transaction_date) as date, COUNT(*) as transactions, SUM(total_price) as revenue')
            ->groupBy('date')
            ->orderBy('date')
            ->get();
        
        // Best Selling Products (for selected period)
        $bestSelling = DB::table('transaction_details')
            ->join('products', 'transaction_details.product_id', '=', 'products.id')
            ->join('transactions', 'transaction_details.transaction_id', '=', 'transactions.id')
            ->whereBetween('transactions.transaction_date', [$dateFrom, $dateTo])
            ->select(
                'products.name',
                DB::raw('SUM(transaction_details.quantity) as total_sold'),
                DB::raw('SUM(transaction_details.subtotal) as total_revenue')
            )
            ->groupBy('products.id', 'products.name')
            ->orderBy('total_sold', 'desc')
            ->limit(10)
            ->get();
        
        // Top Performing Cashiers (for selected period)
        $topCashiers = DB::table('transactions')
            ->join('users', 'transactions.user_id', '=', 'users.id')
            ->whereBetween('transactions.transaction_date', [$dateFrom, $dateTo])
            ->select(
                'users.name',
                DB::raw('COUNT(*) as transaction_count'),
                DB::raw('SUM(transactions.total_price) as total_revenue'),
                DB::raw('AVG(transactions.total_price) as avg_transaction')
            )
            ->groupBy('users.id', 'users.name')
            ->orderBy('total_revenue', 'desc')
            ->limit(5)
            ->get();
        
        // Sales by Category (for selected period)
        $salesByCategory = DB::table('transaction_details')
            ->join('products', 'transaction_details.product_id', '=', 'products.id')
            ->join('categories', 'products.category_id', '=', 'categories.id')
            ->join('transactions', 'transaction_details.transaction_id', '=', 'transactions.id')
            ->whereBetween('transactions.transaction_date', [$dateFrom, $dateTo])
            ->select(
                'categories.name',
                DB::raw('SUM(transaction_details.quantity) as total_sold'),
                DB::raw('SUM(transaction_details.subtotal) as total_revenue')
            )
            ->groupBy('categories.id', 'categories.name')
            ->orderBy('total_revenue', 'desc')
            ->get();
        
        // Additional Insights
        $todayRevenue = Transaction::whereDate('transaction_date', today())->sum('total_price');
        $yesterdayRevenue = Transaction::whereDate('transaction_date', now()->subDay())->sum('total_price');
        $thisMonthRevenue = Transaction::whereMonth('transaction_date', now()->month)
            ->whereYear('transaction_date', now()->year)
            ->sum('total_price');
        $lastMonthRevenue = Transaction::whereMonth('transaction_date', now()->subMonth()->month)
            ->whereYear('transaction_date', now()->subMonth()->year)
            ->sum('total_price');
        
        return view('manager.dashboard', compact(
            'totalTransactions',
            'totalRevenue', 
            'totalProductsSold',
            'avgTransactionValue',
            'dailySales',
            'monthlySales',
            'bestSelling',
            'topCashiers',
            'salesByCategory',
            'dateFrom',
            'dateTo',
            'users',
            'todayRevenue',
            'yesterdayRevenue',
            'thisMonthRevenue',
            'lastMonthRevenue'
        ));
    }
    
    /**
     * Display reports page (redirect to dashboard for now)
     */
    public function reports(Request $request)
    {
        return redirect()->route('manager.dashboard');
    }
}
```

### 2. Middleware untuk Pembatasan Akses

#### ManagerOnly.php
```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ManagerOnly
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Check if user is authenticated
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        $user = auth()->user();
        
        // Allow only Manager role to proceed
        if ($user->role !== 'manager') {
            abort(403, 'Unauthorized action. This page is only accessible to Managers.');
        }

        return $next($request);
    }
}
```

### 3. View Dashboard Manager Khusus

#### manager/dashboard.blade.php
- **Statistics Cards**: Total transaksi, pendapatan, produk terjual, rata-rata
- **Charts**: Grafik penjualan 7 hari dan 30 hari terakhir
- **Tables**: Produk terlaris, kasir terbaik, penjualan per kategori
- **Insights**: Pendapatan hari ini, kemarin, bulan ini, bulan lalu
- **Filter**: Filter tanggal untuk analisis periode tertentu
- **Responsive Design**: Layout yang responsif untuk berbagai ukuran layar

### 4. Update Sidebar Menu

#### layouts/app.blade.php
```blade
<!-- Manager Dashboard - hanya untuk Manager -->
@if(auth()->user()->isManager())
<li class="nav-item mb-2">
    <a class="nav-link {{ request()->routeIs('manager.*') ? 'active' : '' }}" href="{{ route('manager.dashboard') }}">
        <i class="bi bi-graph-up"></i> Dashboard Manager
    </a>
</li>
@endif

<!-- Reports untuk Manager, Admin, Superadmin -->
@if(auth()->user()->isManager() || auth()->user()->isAdmin() || auth()->user()->isSuperadmin())
<li class="nav-item mb-2">
    <a class="nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}" href="{{ route('reports.dashboard') }}">
        <i class="bi bi-graph-up"></i> Laporan
    </a>
</li>
@endif

<!-- Transaksi - hanya untuk Admin, Superadmin, Leader Kasir, Kasir -->
@if(auth()->user()->isAdmin() || auth()->user()->isSuperadmin() || auth()->user()->isLeaderCashier() || auth()->user()->isCashier())
<li class="nav-item mb-2">
    <a class="nav-link {{ request()->routeIs('transactions.*') ? 'active' : '' }}" href="{{ route('transactions.index') }}">
        <i class="bi bi-cart"></i> Transaksi
    </a>
</li>
@endif
```

### 5. Route Configuration

#### web.php
```php
// Manager Routes - Only for Manager role
Route::middleware('role:manager')->group(function () {
    Route::get('/manager', [ManagerController::class, 'dashboard'])->name('manager.dashboard');
    Route::get('/manager/reports', [ManagerController::class, 'reports'])->name('manager.reports');
});

// Dashboard Routes - Admin, Superadmin, Leader Kasir, Kasir (NOT Manager)
Route::middleware('role:admin,superadmin,leader_cashier,cashier')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
});

// Transaction Routes - Admin, Superadmin, Leader Kasir, Kasir (NOT Manager)
Route::middleware('role:admin,superadmin,leader_cashier,cashier')->group(function () {
    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
    // ... other transaction routes
});

// Report Routes - Manager, Admin, Superadmin
Route::middleware('role:manager,admin,superadmin')->group(function () {
    Route::get('/reports/dashboard', [ReportController::class, 'dashboard'])->name('reports.dashboard');
    // ... other report routes
});
```

### 6. Middleware Registration

#### bootstrap/app.php
```php
->withMiddleware(function (Middleware $middleware): void {
    $middleware->alias([
        'role' => \App\Http\Middleware\CheckRole::class,
        'manager' => \App\Http\Middleware\ManagerOnly::class,
    ]);
})
```

## Fitur Utama Dashboard Manager

### 1. **Statistics Cards**
- **Total Transaksi**: Jumlah transaksi dalam periode
- **Total Pendapatan**: Total revenue dalam periode
- **Produk Terjual**: Total produk terjual dalam periode
- **Rata-rata Transaksi**: Nilai rata-rata transaksi

### 2. **Visual Charts**
- **Grafik 7 Hari**: Penjualan harian dengan line chart
- **Grafik 30 Hari**: Penjualan bulanan dengan bar chart
- **Interaktif**: Hover effects dan tooltips

### 3. **Detailed Tables**
- **Produk Terlaris**: Top 10 produk terjual
- **Kasir Terbaik**: Top 5 kasir berdasarkan revenue
- **Penjualan per Kategori**: Ringkasan per kategori

### 4. **Additional Insights**
- **Pendapatan Hari Ini**: Revenue hari ini
- **Pendapatan Kemarin**: Revenue kemarin
- **Pendapatan Bulan Ini**: Revenue bulan ini
- **Pendapatan Bulan Lalu**: Revenue bulan lalu

### 5. **Filter & Analysis**
- **Date Range Filter**: Pilih periode analisis
- **Auto-validation**: Tanggal awal tidak bisa lebih besar dari tanggal akhir
- **Responsive**: Bekerja di semua ukuran layar

## Akses Berdasarkan Role

### 1. **Manager**
✅ **Dashboard Manager**: `/manager`  
✅ **Laporan**: `/reports/dashboard` (read-only)  
❌ **Dashboard Kasir**: `/` (403 Forbidden)  
❌ **Transaksi**: `/transactions` (403 Forbidden)  
❌ **Produk**: `/products` (403 Forbidden)  
❌ **Kategori**: `/categories` (403 Forbidden)  
❌ **User**: `/users` (403 Forbidden)  
❌ **Settings**: `/settings/web` (403 Forbidden)  
❌ **Backup**: `/reports/backup` (403 Forbidden)  
❌ **Recycle Bin**: `/recycle-bin/*` (403 Forbidden)

### 2. **Admin**
✅ **Dashboard Kasir**: `/`  
✅ **Transaksi**: `/transactions`  
✅ **Laporan**: `/reports/dashboard`  
✅ **Produk**: `/products`  
✅ **Kategori**: `/categories`  
✅ **User**: `/users`  
✅ **Settings**: `/settings/web`  
❌ **Dashboard Manager**: `/manager` (403 Forbidden)  
❌ **Backup**: `/reports/backup` (403 Forbidden)  
❌ **Recycle Bin**: `/recycle-bin/*` (403 Forbidden)

### 3. **Superadmin**
✅ **Semua fitur Admin**  
✅ **Backup**: `/reports/backup`  
✅ **Recycle Bin**: `/recycle-bin/*`  
❌ **Dashboard Manager**: `/manager` (403 Forbidden)

### 4. **Leader Kasir & Kasir**
✅ **Dashboard Kasir**: `/`  
✅ **Transaksi**: `/transactions`  
✅ **Riwayat**: `/transactions/history`  
❌ **Dashboard Manager**: `/manager` (403 Forbidden)  
❌ **Laporan**: `/reports/dashboard` (403 Forbidden)  
❌ **Produk**: `/products` (403 Forbidden)  
❌ **Kategori**: `/categories` (403 Forbidden)  
❌ **User**: `/users` (403 Forbidden)  
❌ **Settings**: `/settings/web` (403 Forbidden)

## Implementasi Langkah demi Langkah

### 1. Buat Controller dan Middleware
```bash
# Buat Manager Controller
php artisan make:controller ManagerController

# Buat Manager Middleware
php artisan make:middleware ManagerOnly
```

### 2. Update Konfigurasi
```bash
# Update bootstrap/app.php
# Tambahkan middleware alias

# Update routes/web.php
# Tambahkan route manager

# Update layouts/app.blade.php
# Tambahkan menu manager
```

### 3. Buat View Dashboard Manager
- Buat file `resources/views/manager/dashboard.blade.php`
- Implementasi layout dengan statistics, charts, dan tables
- Tambahkan Chart.js untuk visualisasi data

### 4. Test Akses
```bash
# Test dengan user Manager
php artisan tinker
$user = App\Models\User::find($managerId);
echo $user->role; // harus 'manager'

# Test akses ke dashboard manager
# Login sebagai user Manager dan coba akses /manager
```

## Testing & Verifikasi

### 1. **Access Control Testing**
```bash
# Test dengan berbagai role:
- Manager: Hanya bisa akses /manager dan /reports
- Admin: Tidak bisa akses /manager
- Kasir: Tidak bisa akses /manager
- Superadmin: Tidak bisa akses /manager
```

### 2. **Functionality Testing**
```bash
# Test dashboard manager:
- Statistik cards menampilkan data benar
- Grafik muncul dengan data yang benar
- Filter tanggal berfungsi dengan baik
- Tables menampilkan data yang benar
```

### 3. **Security Testing**
```bash
# Test unauthorized access:
- Admin coba akses /manager → 403 Forbidden
- Kasir coba akses /manager → 403 Forbidden
- Guest coba akses /manager → redirect ke login
```

## Best Practices

### 1. **Security**
- Middleware untuk pembatasan akses
- Role-based authorization
- 403 Forbidden untuk akses tidak sah

### 2. **User Experience**
- Dashboard yang user-friendly dan informatif
- Visual charts untuk analisis mudah
- Responsive design untuk berbagai layar
- Clear navigation menu

### 3. **Performance**
- Optimized queries untuk data laporan
- Efficient chart rendering
- Caching untuk data yang sering diakses

### 4. **Maintainability**
- Terstruktur kode yang bersih dan terorganisir
- Komentar yang jelas dan informatif
- Documentation yang lengkap

## Troubleshooting

### 1. **403 Forbidden Error**
- Pastikan user role benar 'manager'
- Check middleware registration
- Verify route protection

### 2. **Data Tidak Muncul**
- Pastikan ada transaksi dalam database
- Check query logic
- Verify date range filter

### 3. **Grafik Tidak Muncul**
- Pastikan Chart.js terload dengan benar
- Check data format untuk charts
- Verify JavaScript tidak ada error

### 4. **Menu Tidak Muncul**
- Pastikan user role check di view
- Verify conditional statements
- Check route names

## Extensions

### 1. **Export Functionality**
```php
// Tambahkan export di ManagerController
public function export(Request $request)
{
    // Export laporan ke CSV/Excel/PDF
}
```

### 2. **Real-time Updates**
```javascript
// Tambahkan WebSocket atau polling untuk real-time data
setInterval(() => {
    // Refresh dashboard data
}, 30000); // 30 detik
```

### 3. **Advanced Analytics**
```php
// Tambahkan analisis lebih mendalam
public function getAnalytics(Request $request)
{
    // Trend analysis, forecasting, dll
}
```

## File yang Dibuat/Diubah

### 1. **File Baru**
- `app/Http/Controllers/ManagerController.php`
- `app/Http/Middleware/ManagerOnly.php`
- `resources/views/manager/dashboard.blade.php`
- `MANAGER_ACCESS_CONTROL.md`

### 2. **File Dimodifikasi**
- `resources/views/layouts/app.blade.php` (sidebar menu)
- `routes/web.php` (route protection)
- `bootstrap/app.php` (middleware alias)

### 3. **Dependencies**
- Chart.js untuk visualisasi data
- Bootstrap untuk styling
- Laravel untuk backend logic

## Hasil Akhir

Setelah implementasi:
- ✅ **Manager hanya bisa akses**: Dashboard Manager dan Laporan
- ✅ **Dashboard Manager khusus**: Fokus ke analisis laporan
- ✅ **Read-only access**: Tidak bisa edit atau hapus data
- ✅ **Security**: Pembatasan akses berbasis role
- **User Experience**: Dashboard yang intuitif dan informatif
- **Responsive**: Bekerja di semua ukuran layar

Sistem ini menyediakan kontrol akses yang ketat untuk Manager sambil tetap memberikan insight laporan yang komprehensif melalui dashboard khusus yang user-friendly. 🎯✨
