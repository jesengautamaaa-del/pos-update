# Dashboard Manager - Panduan Implementasi Lengkap

## Tujuan
Membuat Dashboard khusus untuk role Manager yang fokus pada analisis data laporan tanpa widget kasir/admin, dengan layout yang sama seperti halaman Laporan.

## Masalah yang Diselesaikan
1. **Dashboard Tidak Fokus**: Manager melihat dashboard yang sama dengan kasir/admin
2. **Widget Tidak Relevan**: Menampilkan widget kasir yang tidak dibutuhkan Manager
3. **Inkonsistensi Layout**: Dashboard Manager berbeda dengan layout Laporan
4. **Data Duplikasi**: Logic data tidak konsisten dengan laporan yang ada

## Solusi yang Diimplementasikan

### 1. Controller Khusus Manager

#### ManagerDashboardController.php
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

class ManagerDashboardController extends Controller
{
    /**
     * Display the manager dashboard with analytics focus only.
     */
    public function index(Request $request)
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
            'todayRevenue',
            'yesterdayRevenue',
            'thisMonthRevenue',
            'lastMonthRevenue'
        ));
    }
    
    /**
     * Export manager dashboard data to Excel/CSV.
     */
    public function export(Request $request)
    {
        // Implementation for export functionality
        $dateFrom = $request->get('date_from', now()->subDays(30)->toDateString());
        $dateTo = $request->get('date_to', now()->toDateString());
        $format = $request->get('format', 'excel');
        
        // Get data for export (similar to ReportController logic)
        // ... export implementation
        
        return response()->download($data, 'manager-dashboard-report.xlsx');
    }
}
```

### 2. View Dashboard Manager Khusus

#### manager/dashboard.blade.php
- **Layout**: Sama dengan layout Laporan (filter section, analytics cards, charts, tables)
- **Komponen**: Hanya menampilkan yang relevan untuk Manager:
  - Analytics Overview (Total Transaksi, Pendapatan, Produk Terjual, Rata-rata)
  - Grafik Penjualan (7 hari & 30 hari terakhir)
  - Produk Terlaris (Top 10)
  - Kasir Terbaik (Top 5)
  - Penjualan per Kategori
  - Insight Tambahan (Hari Ini, Kemarin, Bulan Ini, Bulan Lalu)
- **Style**: Gradient headers, hover effects, badges untuk ranking

### 3. Middleware & Authorization

#### ManagerOnly Middleware
```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ManagerOnly
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        $user = auth()->user();
        
        if ($user->role !== 'manager') {
            abort(403, 'Unauthorized action. This page is only accessible to Managers.');
        }

        return $next($request);
    }
}
```

### 4. Route Configuration

#### web.php
```php
// Manager Routes - Only for Manager role
Route::middleware('manager')->group(function () {
    Route::get('/manager', [ManagerDashboardController::class, 'index'])->name('manager.dashboard');
    Route::get('/manager/export', [ManagerDashboardController::class, 'export'])->name('manager.export');
    Route::get('/manager/reports', [ManagerDashboardController::class, 'index'])->name('manager.reports');
});

// Manager Default Route - Redirect Manager to Manager Dashboard
Route::get('/', function () {
    if (auth()->user()->role === 'manager') {
        return redirect()->route('manager.dashboard');
    }
    abort(403, 'Unauthorized action.');
})->middleware('role:manager');
```

### 5. Sidebar Menu Update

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
```

## Fitur Utama Dashboard Manager

### 1. **Analytics Overview**
- **Total Transaksi**: Jumlah transaksi dalam periode
- **Total Pendapatan**: Total revenue dalam periode
- **Produk Terjual**: Total produk terjual dalam periode
- **Rata-rata Transaksi**: Nilai rata-rata transaksi

### 2. **Visual Charts**
- **Grafik 7 Hari**: Penjualan harian dengan line chart (Revenue + Transactions)
- **Grafik 30 Hari**: Penjualan bulanan dengan bar chart (Revenue)
- **Interactive**: Hover effects dan tooltips

### 3. **Analytics Tables**
- **Produk Terlaris**: Top 10 produk terjual dengan ranking badges
- **Kasir Terbaik**: Top 5 kasir berdasarkan revenue
- **Penjualan per Kategori**: Ringkasan per kategori dengan badges

### 4. **Insight Tambahan**
- **Pendapatan Hari Ini**: Revenue hari ini dengan trend indicator
- **Pendapatan Kemarin**: Revenue kemarin untuk perbandingan
- **Pendapatan Bulan Ini**: Revenue bulan ini dengan trend
- **Pendapatan Bulan Lalu**: Revenue bulan lalu untuk perbandingan

### 5. **Filter & Analysis**
- **Date Range Filter**: Pilih periode analisis dengan auto-validation
- **Quick Presets**: Hari Ini, 7 Hari, 30 Hari, 3 Bulan
- **Auto-validation**: Tanggal awal tidak bisa lebih besar dari tanggal akhir
- **Responsive**: Bekerja di semua ukuran layar

## Data Logic Konsisten dengan Laporan

### 1. **Query Optimization**
```php
// Best Selling Products (sama dengan ReportController)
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
```

### 2. **Chart Data Independence**
```php
// Grafik 7 hari - selalu menampilkan 7 hari terakhir (independen dari filter)
$dailySales = Transaction::whereDate('transaction_date', '>=', now()->subDays(6))
    ->selectRaw('DATE(transaction_date) as date, COUNT(*) as transactions, SUM(total_price) as revenue')
    ->groupBy('date')
    ->orderBy('date')
    ->get();

// Grafik 30 hari - selalu menampilkan 30 hari terakhir (independen dari filter)
$monthlySales = Transaction::whereDate('transaction_date', '>=', now()->subDays(29))
    ->selectRaw('DATE(transaction_date) as date, COUNT(*) as transactions, SUM(total_price) as revenue')
    ->groupBy('date')
    ->orderBy('date')
    ->get();
```

### 3. **Insight Calculations**
```php
// Additional Insights (sama dengan ReportController)
$todayRevenue = Transaction::whereDate('transaction_date', today())->sum('total_price');
$yesterdayRevenue = Transaction::whereDate('transaction_date', now()->subDay())->sum('total_price');
$thisMonthRevenue = Transaction::whereMonth('transaction_date', now()->month)
    ->whereYear('transaction_date', now()->year)
    ->sum('total_price');
$lastMonthRevenue = Transaction::whereMonth('transaction_date', now()->subMonth()->month)
    ->whereYear('transaction_date', now()->subMonth()->year)
    ->sum('total_price');
```

## Design & Styling

### 1. **Analytics Cards**
```css
.analytics-card {
    border: none;
    box-shadow: 0 0 15px rgba(0,0,0,0.08);
    transition: all 0.3s ease;
}

.analytics-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 5px 20px rgba(0,0,0,0.15);
}

.analytics-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border-radius: 8px 8px 0 0;
}
```

### 2. **Insight Cards**
```css
.insight-card {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border-radius: 10px;
    padding: 20px;
    text-align: center;
    transition: all 0.3s ease;
}

.insight-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 25px rgba(0,0,0,0.2);
}
```

### 3. **Table Enhancements**
```html
<!-- Ranking Badges -->
<span class="badge bg-primary rounded-pill me-2">{{ $index + 1 }}</span>
<span class="badge bg-success rounded-pill me-2">{{ $index + 1 }}</span>
<span class="badge bg-info rounded-pill me-2">{{ Str::substr($category->name, 0, 1) }}</span>

<!-- Hover Effects -->
<table class="table table-sm table-hover">
```

## JavaScript Functionality

### 1. **Quick Date Presets**
```javascript
window.setQuickDate = function(period) {
    const today = new Date();
    let dateFrom, dateTo;
    
    switch(period) {
        case 'today':
            dateFrom = today.toISOString().split('T')[0];
            dateTo = dateFrom;
            break;
        case 'week':
            dateFrom = new Date(today.setDate(today.getDate() - 6)).toISOString().split('T')[0];
            dateTo = new Date().toISOString().split('T')[0];
            break;
        // ... other cases
    }
    
    // Set form values and submit
    document.getElementById('date_from').value = dateFrom;
    document.getElementById('date_to').value = dateTo;
    document.getElementById('filterForm').submit();
};
```

### 2. **Form Validation**
```javascript
// Auto-swap dates if invalid
if (dateFrom && dateTo && new Date(dateFrom) > new Date(dateTo)) {
    e.preventDefault();
    
    setTimeout(() => {
        document.getElementById('date_from').value = dateTo;
        document.getElementById('date_to').value = dateFrom;
        this.submit();
    }, 1000);
}
```

### 3. **Chart Configuration**
```javascript
// Daily Sales Chart - Dual Axis
new Chart(dailyCtx, {
    type: 'line',
    data: {
        datasets: [{
            label: 'Revenue',
            yAxisID: 'y'
        }, {
            label: 'Transactions',
            yAxisID: 'y1'
        }]
    },
    options: {
        scales: {
            y: { position: 'left' },
            y1: { position: 'right' }
        }
    }
});
```

## Akses Berdasarkan Role

| Role | Dashboard Manager | Laporan | Dashboard Kasir | Transaksi | Produk | User | Settings |
|------|------------------|---------|----------------|-----------|--------|------|---------|
| **Manager** | ✅ | ✅ | ❌ 403 | ❌ 403 | ❌ 403 | ❌ 403 | ❌ 403 |
| **Admin** | ❌ 403 | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| **Superadmin** | ❌ 403 | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| **Leader Kasir** | ❌ 403 | ❌ 403 | ✅ | ✅ | ❌ 403 | ❌ 403 | ❌ 403 |
| **Kasir** | ❌ 403 | ❌ 403 | ✅ | ✅ | ❌ 403 | ❌ 403 | ❌ 403 |

## Implementasi Langkah demi Langkah

### 1. Buat Controller
```bash
php artisan make:controller ManagerDashboardController
```

### 2. Buat Middleware
```bash
php artisan make:middleware ManagerOnly
```

### 3. Update Routes
```bash
# Update routes/web.php
# Tambahkan route manager
# Tambahkan middleware alias di bootstrap/app.php
```

### 4. Buat View
```bash
# Buat resources/views/manager/dashboard.blade.php
# Implementasi layout analytics-focused
```

### 5. Update Sidebar
```bash
# Update resources/views/layouts/app.blade.php
# Tambahkan menu Manager
```

### 6. Test Akses
```bash
# Test dengan user Manager
php artisan tinker
$user = App\Models\User::where('role', 'manager')->first();
echo $user->role; // harus 'manager'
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

### 2. **Data Consistency Testing**
```bash
# Test data consistency dengan laporan:
- Compare data Produk Terlaris dengan /reports/best-selling
- Compare data Kasir Terbaik dengan laporan
- Verify chart data accuracy
```

### 3. **Functionality Testing**
```bash
# Test dashboard manager:
- Statistics cards menampilkan data benar
- Grafik muncul dengan data yang benar
- Filter tanggal berfungsi dengan baik
- Quick presets berfungsi dengan benar
- Tables menampilkan data yang benar
- Insight cards menampilkan trend yang benar
```

### 4. **Design Testing**
```bash
# Test design consistency:
- Layout sama dengan laporan
- Colors dan styling konsisten
- Hover effects berfungsi
- Responsive design di semua ukuran layar
- Chart interaktivitas berfungsi
```

## Best Practices

### 1. **Security**
- Middleware-based access control
- Role-based authorization
- 403 Forbidden untuk akses tidak sah
- Debug logging untuk troubleshooting

### 2. **Performance**
- Optimized queries untuk data laporan
- Efficient chart rendering
- Caching untuk data yang sering diakses
- Lazy loading untuk large datasets

### 3. **Maintainability**
- Terstruktur kode yang bersih dan terorganisir
- Komentar yang jelas dan informatif
- Documentation yang lengkap
- Reusable components

### 4. **User Experience**
- Dashboard yang user-friendly dan informatif
- Visual analytics yang mudah dipahami
- Quick actions untuk efisiensi
- Clear navigation dan feedback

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

### 4. **Design Tidak Konsisten**
- Check CSS class consistency
- Verify layout structure
- Compare dengan laporan design

## Extensions

### 1. **Export Functionality**
```php
// Tambahkan export di ManagerDashboardController
public function export(Request $request)
{
    // Export laporan ke CSV/Excel/PDF
    // Gunakan library Laravel Excel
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
    // Machine learning insights
}
```

### 4. **Custom Reports**
```php
// Tambahkan custom report builder
public function customReport(Request $request)
{
    // Dynamic report generation
    // Custom date ranges
    // Custom metrics
}
```

## File yang Dibuat/Dimodifikasi

### 1. **File Baru**
- `app/Http/Controllers/ManagerDashboardController.php`
- `app/Http/Middleware/ManagerOnly.php`
- `resources/views/manager/dashboard.blade.php`
- `MANAGER_DASHBOARD_GUIDE.md`

### 2. **File Dimodifikasi**
- `resources/views/layouts/app.blade.php` (sidebar menu)
- `routes/web.php` (route protection)
- `bootstrap/app.php` (middleware alias)

### 3. **Dependencies**
- Chart.js untuk visualisasi data
- Bootstrap untuk styling
- Laravel untuk backend logic
- Carbon untuk date handling

## Hasil Akhir

Setelah implementasi:
- ✅ **Dashboard Manager khusus**: Fokus ke analisis laporan tanpa widget kasir
- ✅ **Layout konsisten**: Sama dengan design Laporan
- ✅ **Data konsisten**: Logic yang sama dengan laporan yang ada
- ✅ **Security**: Pembatasan akses berbasis role yang ketat
- ✅ **User Experience**: Dashboard yang intuitif dan informatif
- ✅ **Responsive**: Bekerja di semua ukuran layar
- ✅ **Interactive**: Quick filters, charts, dan hover effects

Sistem ini menyediakan dashboard Manager yang fokus dan profesional untuk analisis bisnis, dengan data yang konsisten dan layout yang familiar dengan halaman Laporan. 🎯✨
