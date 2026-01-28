@extends('layouts.app')

@section('title', 'Dashboard Laporan')

@section('styles')
<style>
    .stat-card {
        border-left: 4px solid;
        transition: transform 0.2s;
    }
    .stat-card:hover {
        transform: translateY(-2px);
    }
    .stat-card.primary { border-left-color: #0d6efd; }
    .stat-card.success { border-left-color: #198754; }
    .stat-card.warning { border-left-color: #ffc107; }
    .stat-card.info { border-left-color: #0dcaf0; }
    
    .chart-container {
        position: relative;
        height: 300px;
        margin-bottom: 20px;
    }
    
    .filter-section {
        background: #f8f9fa;
        border-radius: 8px;
        padding: 20px;
        margin-bottom: 25px;
    }
    
    .table-responsive {
        border-radius: 8px;
        box-shadow: 0 0 10px rgba(0,0,0,0.1);
    }
</style>
@endsection

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-graph-up"></i> Dashboard Laporan</h2>
    </div>

    <!-- Filter Section -->
    <div class="filter-section">
        <div class="row mb-3">
            <div class="col-12">
                <div class="btn-group" role="group">
                    <a href="{{ route('reports.dashboard') }}" class="btn btn-primary">
                        <i class="bi bi-speedometer2"></i> Dashboard
                    </a>
                    <a href="{{ route('reports.daily') }}" class="btn btn-outline-primary">
                        <i class="bi bi-calendar-day"></i> Harian
                    </a>
                    <a href="{{ route('reports.weekly') }}" class="btn btn-outline-primary">
                        <i class="bi bi-calendar-week"></i> Mingguan
                    </a>
                    <a href="{{ route('reports.monthly') }}" class="btn btn-outline-primary">
                        <i class="bi bi-calendar-month"></i> Bulanan
                    </a>
                    <a href="{{ route('reports.best-selling') }}" class="btn btn-outline-primary">
                        <i class="bi bi-trophy"></i> Produk Terlaris
                    </a>
                    <a href="{{ route('reports.transaction-history') }}" class="btn btn-outline-primary">
                        <i class="bi bi-clock-history"></i> Riwayat
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Quick Date Presets -->
        <div class="row mb-3">
            <div class="col-12">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="text-muted">Quick Filter:</span>
                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="setQuickDate('today')">
                        <i class="bi bi-calendar-day"></i> Hari Ini
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="setQuickDate('week')">
                        <i class="bi bi-calendar-week"></i> 7 Hari
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="setQuickDate('month')">
                        <i class="bi bi-calendar-month"></i> 30 Hari
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="setQuickDate('quarter')">
                        <i class="bi bi-calendar3"></i> 3 Bulan
                    </button>
                </div>
            </div>
        </div>
        
        <form method="GET" action="{{ route('reports.dashboard') }}" class="row g-3" id="filterForm">
            <div class="col-md-3">
                <label for="date_from" class="form-label">Dari Tanggal</label>
                <input type="date" 
                       class="form-control" 
                       id="date_from" 
                       name="date_from" 
                       value="{{ $dateFrom }}"
                       max="{{ $dateTo }}">
                <div class="invalid-feedback" id="dateFromError">
                    Tanggal awal tidak boleh lebih besar dari tanggal akhir
                </div>
            </div>
            <div class="col-md-3">
                <label for="date_to" class="form-label">Sampai Tanggal</label>
                <input type="date" 
                       class="form-control" 
                       id="date_to" 
                       name="date_to" 
                       value="{{ $dateTo }}"
                       min="{{ $dateFrom }}">
                <div class="invalid-feedback" id="dateToError">
                    Tanggal akhir tidak boleh lebih kecil dari tanggal awal
                </div>
            </div>
            <div class="col-md-3">
                <label for="user_id" class="form-label">Kasir</label>
                <select class="form-select" id="user_id" name="user_id">
                    <option value="">Semua Kasir</option>
                    @foreach($users as $user)
                        <option value="{{ $user->id }}" {{ $userId == $user->id ? 'selected' : '' }}>
                            {{ $user->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">&nbsp;</label>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary" id="filterBtn">
                        <i class="bi bi-funnel"></i> Filter
                    </button>
                    <button type="button" class="btn btn-outline-secondary" id="resetBtn">
                        <i class="bi bi-arrow-clockwise"></i> Reset
                    </button>
                </div>
            </div>
        </form>
        
        <!-- Current Filter Info -->
        <div class="row mt-2">
            <div class="col-12">
                <div class="alert alert-info d-flex align-items-center" role="alert">
                    <i class="bi bi-info-circle me-2"></i>
                    <div>
                        <strong>Data Saat Ini:</strong> 
                        {{ \Carbon\Carbon::parse($dateFrom)->locale('id')->format('d F Y') }} 
                        s.d. {{ \Carbon\Carbon::parse($dateTo)->locale('id')->format('d F Y') }}
                        @if($userId)
                            | Kasir: {{ App\Models\User::find($userId)->name }}
                        @endif
                        <br>
                        <small class="text-muted">
                            <i class="bi bi-graph-up"></i> Grafik menampilkan 7 hari & 30 hari terakhir (independen dari filter)
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card stat-card primary h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-2">Total Transaksi</h6>
                            <h3 class="mb-0">{{ number_format($totalTransactions) }}</h3>
                        </div>
                        <div class="text-primary">
                            <i class="bi bi-cart-check fs-1"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card stat-card success h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-2">Total Pendapatan</h6>
                            <h3 class="mb-0">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</h3>
                        </div>
                        <div class="text-success">
                            <i class="bi bi-currency-dollar fs-1"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card stat-card warning h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-2">Produk Terjual</h6>
                            <h3 class="mb-0">{{ number_format($totalProductsSold) }}</h3>
                        </div>
                        <div class="text-warning">
                            <i class="bi bi-box-seam fs-1"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card stat-card info h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-2">Rata-rata Transaksi</h6>
                            <h3 class="mb-0">Rp {{ number_format($avgTransactionValue, 0, ',', '.') }}</h3>
                        </div>
                        <div class="text-info">
                            <i class="bi bi-graph-up-arrow fs-1"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Section -->
    <div class="row mb-4">
        <div class="col-12 mb-3">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-calendar-week"></i> Penjualan 7 Hari Terakhir</h5>
                </div>
                <div class="card-body">
                    <div class="chart-container" style="height: 350px;">
                        <canvas id="dailySalesChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-calendar-month"></i> Penjualan 1 Bulan Terakhir</h5>
                </div>
                <div class="card-body">
                    <div class="chart-container" style="height: 250px;">
                        <canvas id="monthlySalesChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Best Selling Products Table -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="bi bi-star"></i> 10 Produk Terlaris</h5>
                    <span class="badge bg-primary">{{ $bestSelling->count() }} Produk</span>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>No</th>
                                    <th>Nama Produk</th>
                                    <th class="text-end">Total Terjual</th>
                                    <th class="text-end">Total Pendapatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($bestSelling as $index => $product)
                                    <tr>
                                        <td>{{ $index + 1 }}</td>
                                        <td>{{ $product->name }}</td>
                                        <td class="text-end">{{ number_format($product->total_sold) }}</td>
                                        <td class="text-end">Rp {{ number_format($product->total_revenue, 0, ',', '.') }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted">Tidak ada data produk</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Date validation and form handling
    document.addEventListener('DOMContentLoaded', function() {
        const dateFromInput = document.getElementById('date_from');
        const dateToInput = document.getElementById('date_to');
        const filterForm = document.getElementById('filterForm');
        const resetBtn = document.getElementById('resetBtn');
        const filterBtn = document.getElementById('filterBtn');
        
        // Store filter values in localStorage for persistence
        const storeFilters = function() {
            const filters = {
                date_from: dateFromInput.value,
                date_to: dateToInput.value,
                user_id: document.getElementById('user_id').value
            };
            localStorage.setItem('reports_dashboard_filters', JSON.stringify(filters));
        };
        
        // Load filters from localStorage
        const loadFilters = function() {
            const stored = localStorage.getItem('reports_dashboard_filters');
            if (stored) {
                try {
                    const filters = JSON.parse(stored);
                    // Only load if URL doesn't have parameters (page refresh)
                    if (!window.location.search) {
                        if (filters.date_from) dateFromInput.value = filters.date_from;
                        if (filters.date_to) dateToInput.value = filters.date_to;
                        if (filters.user_id) document.getElementById('user_id').value = filters.user_id;
                    }
                } catch (e) {
                    console.error('Error loading filters:', e);
                }
            }
        };
        
        // Validate date range
        const validateDateRange = function() {
            const dateFrom = new Date(dateFromInput.value);
            const dateTo = new Date(dateToInput.value);
            let isValid = true;
            
            // Clear previous errors
            dateFromInput.classList.remove('is-invalid');
            dateToInput.classList.remove('is-invalid');
            
            if (dateFromInput.value && dateToInput.value) {
                if (dateFrom > dateTo) {
                    dateFromInput.classList.add('is-invalid');
                    dateToInput.classList.add('is-invalid');
                    isValid = false;
                    
                    // Show error message
                    showAlert('Tanggal awal tidak boleh lebih besar dari tanggal akhir', 'danger');
                }
            }
            
            // Update min/max attributes
            if (dateFromInput.value) {
                dateToInput.min = dateFromInput.value;
            }
            if (dateToInput.value) {
                dateFromInput.max = dateToInput.value;
            }
            
            return isValid;
        };
        
        // Show alert message
        const showAlert = function(message, type = 'info') {
            // Remove existing alerts
            const existingAlert = document.querySelector('.filter-alert');
            if (existingAlert) {
                existingAlert.remove();
            }
            
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type} alert-dismissible fade show filter-alert`;
            alertDiv.style.marginTop = '10px';
            alertDiv.innerHTML = `
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            
            filterForm.appendChild(alertDiv);
            
            // Auto dismiss after 5 seconds
            setTimeout(() => {
                if (alertDiv) {
                    alertDiv.remove();
                }
            }, 5000);
        };
        
        // Auto-swap dates if invalid (optional feature)
        const swapDatesIfInvalid = function() {
            const dateFrom = new Date(dateFromInput.value);
            const dateTo = new Date(dateToInput.value);
            
            if (dateFromInput.value && dateToInput.value && dateFrom > dateTo) {
                // Swap dates
                const temp = dateFromInput.value;
                dateFromInput.value = dateToInput.value;
                dateToInput.value = temp;
                
                showAlert('Tanggal telah ditukar agar sesuai logika', 'warning');
                validateDateRange();
            }
        };
        
        // Event listeners
        dateFromInput.addEventListener('change', function() {
            validateDateRange();
            storeFilters();
        });
        
        dateToInput.addEventListener('change', function() {
            validateDateRange();
            storeFilters();
        });
        
        document.getElementById('user_id').addEventListener('change', storeFilters);
        
        // Form submission
        filterForm.addEventListener('submit', function(e) {
            if (!validateDateRange()) {
                e.preventDefault();
                return false;
            }
            
            // Option: Auto-swap dates instead of blocking
            // swapDatesIfInvalid();
            
            storeFilters();
            return true;
        });
        
        // Reset button
        resetBtn.addEventListener('click', function() {
            // Set default values (30 days ago to today)
            const today = new Date();
            const thirtyDaysAgo = new Date(today);
            thirtyDaysAgo.setDate(today.getDate() - 30);
            
            dateFromInput.value = thirtyDaysAgo.toISOString().split('T')[0];
            dateToInput.value = today.toISOString().split('T')[0];
            document.getElementById('user_id').value = '';
            
            // Clear localStorage
            localStorage.removeItem('reports_dashboard_filters');
            
            // Clear validation errors
            dateFromInput.classList.remove('is-invalid');
            dateToInput.classList.remove('is-invalid');
            
            // Redirect to clean URL
            window.location.href = '{{ route("reports.dashboard") }}';
        });
        
        // Quick date preset function
        window.setQuickDate = function(preset) {
            const today = new Date();
            let dateFrom, dateTo;
            
            switch(preset) {
                case 'today':
                    dateFrom = today.toISOString().split('T')[0];
                    dateTo = dateFrom;
                    break;
                case 'week':
                    dateFrom = new Date(today.getTime() - 6 * 24 * 60 * 60 * 1000).toISOString().split('T')[0];
                    dateTo = today.toISOString().split('T')[0];
                    break;
                case 'month':
                    dateFrom = new Date(today.getTime() - 29 * 24 * 60 * 60 * 1000).toISOString().split('T')[0];
                    dateTo = today.toISOString().split('T')[0];
                    break;
                case 'quarter':
                    dateFrom = new Date(today.getTime() - 89 * 24 * 60 * 60 * 1000).toISOString().split('T')[0];
                    dateTo = today.toISOString().split('T')[0];
                    break;
                default:
                    return;
            }
            
            dateFromInput.value = dateFrom;
            dateToInput.value = dateTo;
            
            validateDateRange();
            storeFilters();
            
            // Auto submit form
            filterForm.submit();
        };
        
        // Load filters on page load
        loadFilters();
        
        // Initial validation
        validateDateRange();
        
        // Store current filters when leaving page
        window.addEventListener('beforeunload', storeFilters);
    });
</script>

// Original Chart.js code
<script>
    // Daily Sales Chart
    const dailySalesCtx = document.getElementById('dailySalesChart').getContext('2d');
    const dailySalesData = @json($dailySales);
    
    new Chart(dailySalesCtx, {
        type: 'line',
        data: {
            labels: dailySalesData.map(item => {
                const date = new Date(item.date);
                return date.toLocaleDateString('id-ID', { weekday: 'short', day: 'numeric', month: 'short' });
            }),
            datasets: [{
                label: 'Pendapatan (Rp)',
                data: dailySalesData.map(item => item.revenue),
                borderColor: '#0d6efd',
                backgroundColor: 'rgba(13, 110, 253, 0.1)',
                tension: 0.4,
                fill: true
            }, {
                label: 'Transaksi',
                data: dailySalesData.map(item => item.transactions),
                borderColor: '#198754',
                backgroundColor: 'rgba(25, 135, 84, 0.1)',
                tension: 0.4,
                fill: true,
                yAxisID: 'y1'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: 'index',
                intersect: false,
            },
            scales: {
                y: {
                    type: 'linear',
                    display: true,
                    position: 'left',
                    ticks: {
                        callback: function(value) {
                            return 'Rp ' + value.toLocaleString('id-ID');
                        }
                    }
                },
                y1: {
                    type: 'linear',
                    display: true,
                    position: 'right',
                    grid: {
                        drawOnChartArea: false,
                    }
                }
            }
        }
    });

    // Monthly Sales Chart
    const monthlySalesCtx = document.getElementById('monthlySalesChart').getContext('2d');
    const monthlySalesData = @json($monthlySales);
    
    new Chart(monthlySalesCtx, {
        type: 'bar',
        data: {
            labels: monthlySalesData.map(item => {
                const date = new Date(item.date);
                return date.toLocaleDateString('id-ID', { day: 'numeric', month: 'short' });
            }),
            datasets: [{
                label: 'Pendapatan (Rp)',
                data: monthlySalesData.map(item => item.revenue),
                backgroundColor: '#0d6efd',
                borderColor: '#0d6efd',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return 'Rp ' + value.toLocaleString('id-ID');
                        }
                    }
                }
            }
        }
    });
</script>
@endpush
