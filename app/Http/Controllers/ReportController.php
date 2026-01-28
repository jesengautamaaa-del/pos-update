<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    /**
     * Display dashboard with summary and charts.
     */
    public function dashboard(Request $request)
    {
        // Smart default values - prioritize session, then URL, then smart defaults
        $sessionFilters = session('reports_dashboard_filters', []);
        
        // Determine date range with smart defaults
        if ($request->hasAny(['date_from', 'date_to'])) {
            // URL parameters take priority
            $dateFrom = $request->get('date_from');
            $dateTo = $request->get('date_to');
        } elseif (!empty($sessionFilters)) {
            // Use session values if available
            $dateFrom = $sessionFilters['date_from'] ?? null;
            $dateTo = $sessionFilters['date_to'] ?? null;
        } else {
            // Smart defaults: last 30 days for comprehensive view
            $dateFrom = now()->subDays(30)->toDateString();
            $dateTo = now()->toDateString();
        }
        
        $userId = $request->get('user_id', $sessionFilters['user_id'] ?? null);
        
        // Validate date logic
        if ($dateFrom && $dateTo) {
            // If date_from > date_to, swap them
            if (strtotime($dateFrom) > strtotime($dateTo)) {
                $temp = $dateFrom;
                $dateFrom = $dateTo;
                $dateTo = $temp;
                
                // Redirect with corrected dates to maintain clean URL
                return redirect()->route('reports.dashboard', [
                    'date_from' => $dateFrom,
                    'date_to' => $dateTo,
                    'user_id' => $userId
                ]);
            }
        }
        
        // Store filter values in session for persistence
        session([
            'reports_dashboard_filters' => [
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'user_id' => $userId
            ]
        ]);

        // Summary Statistics for selected period
        $query = Transaction::whereBetween('transaction_date', [$dateFrom, $dateTo]);
        
        if ($userId) {
            $query->where('user_id', $userId);
        }

        $totalTransactions = $query->count();
        $totalRevenue = $query->sum('total_price');
        $totalProductsSold = TransactionDetail::whereHas('transaction', function($q) use ($dateFrom, $dateTo, $userId) {
            $q->whereBetween('transaction_date', [$dateFrom, $dateTo]);
            if ($userId) {
                $q->where('user_id', $userId);
            }
        })->sum('quantity');
        
        $avgTransactionValue = $totalTransactions > 0 ? $totalRevenue / $totalTransactions : 0;

        // Daily Sales Chart Data (Last 7 Days) - Always show last 7 days regardless of filter
        $dailySales = Transaction::whereDate('transaction_date', '>=', now()->subDays(6))
            ->when($userId, function($q) use ($userId) {
                return $q->where('user_id', $userId);
            })
            ->selectRaw('DATE(transaction_date) as date, COUNT(*) as transactions, SUM(total_price) as revenue')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        // Monthly Sales Chart Data (Last 30 Days) - Always show last 30 days regardless of filter
        $monthlySales = Transaction::whereDate('transaction_date', '>=', now()->subDays(29))
            ->when($userId, function($q) use ($userId) {
                return $q->where('user_id', $userId);
            })
            ->selectRaw('DATE(transaction_date) as date, COUNT(*) as transactions, SUM(total_price) as revenue')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        // Best Selling Products (for selected period)
        $bestSelling = DB::table('transaction_details')
            ->join('products', 'transaction_details.product_id', '=', 'products.id')
            ->join('transactions', 'transaction_details.transaction_id', '=', 'transactions.id')
            ->whereBetween('transactions.transaction_date', [$dateFrom, $dateTo])
            ->when($userId, function($q) use ($userId) {
                return $q->where('transactions.user_id', $userId);
            })
            ->select(
                'products.name',
                DB::raw('SUM(transaction_details.quantity) as total_sold'),
                DB::raw('SUM(transaction_details.subtotal) as total_revenue')
            )
            ->groupBy('products.id', 'products.name')
            ->orderBy('total_sold', 'desc')
            ->limit(10)
            ->get();

        // Additional insights for better dashboard
        $todayRevenue = Transaction::whereDate('transaction_date', today())
            ->when($userId, function($q) use ($userId) {
                return $q->where('user_id', $userId);
            })
            ->sum('total_price');
            
        $yesterdayRevenue = Transaction::whereDate('transaction_date', now()->subDay())
            ->when($userId, function($q) use ($userId) {
                return $q->where('user_id', $userId);
            })
            ->sum('total_price');
            
        $thisMonthRevenue = Transaction::whereMonth('transaction_date', now()->month)
            ->whereYear('transaction_date', now()->year)
            ->when($userId, function($q) use ($userId) {
                return $q->where('user_id', $userId);
            })
            ->sum('total_price');

        $users = \App\Models\User::orderBy('name')->get();

        return view('reports.dashboard', compact(
            'totalTransactions',
            'totalRevenue', 
            'totalProductsSold',
            'avgTransactionValue',
            'dailySales',
            'monthlySales',
            'bestSelling',
            'dateFrom',
            'dateTo',
            'userId',
            'users',
            'todayRevenue',
            'yesterdayRevenue',
            'thisMonthRevenue'
        ));
    }

    /**
     * Display daily report.
     */
    public function daily(Request $request)
    {
        $date = $request->date ?? today()->toDateString();
        
        $transactions = Transaction::whereDate('transaction_date', $date)
            ->with('user')
            ->orderBy('transaction_date')
            ->get();

        $totalRevenue = $transactions->sum('total_price');
        $totalTransactions = $transactions->count();

        return view('reports.daily', compact('transactions', 'totalRevenue', 'totalTransactions', 'date'));
    }

    /**
     * Display weekly report.
     */
    public function weekly(Request $request)
    {
        $weekStart = $request->week_start ?? now()->startOfWeek()->toDateString();
        $weekEnd = $request->week_end ?? now()->endOfWeek()->toDateString();

        $transactions = Transaction::whereBetween('transaction_date', [$weekStart, $weekEnd])
            ->with('user')
            ->orderBy('transaction_date')
            ->get();

        $totalRevenue = $transactions->sum('total_price');
        $totalTransactions = $transactions->count();

        // Group by day
        $dailyData = $transactions->groupBy(function($item) {
            return $item->transaction_date->format('Y-m-d');
        })->map(function($dayTransactions) {
            return [
                'date' => $dayTransactions->first()->transaction_date->format('d/m/Y'),
                'count' => $dayTransactions->count(),
                'revenue' => $dayTransactions->sum('total_price'),
            ];
        });

        return view('reports.weekly', compact('transactions', 'totalRevenue', 'totalTransactions', 'dailyData', 'weekStart', 'weekEnd'));
    }

    /**
     * Display monthly report.
     */
    public function monthly(Request $request)
    {
        $month = $request->month ?? now()->format('Y-m');
        $monthStart = $month . '-01';
        $monthEnd = now()->parse($monthStart)->endOfMonth()->toDateString();

        $transactions = Transaction::whereBetween('transaction_date', [$monthStart, $monthEnd])
            ->with('user')
            ->orderBy('transaction_date')
            ->get();

        $totalRevenue = $transactions->sum('total_price');
        $totalTransactions = $transactions->count();

        // Group by day
        $dailyData = $transactions->groupBy(function($item) {
            return $item->transaction_date->format('Y-m-d');
        })->map(function($dayTransactions) {
            return [
                'date' => $dayTransactions->first()->transaction_date->format('d/m/Y'),
                'count' => $dayTransactions->count(),
                'revenue' => $dayTransactions->sum('total_price'),
            ];
        });

        return view('reports.monthly', compact('transactions', 'totalRevenue', 'totalTransactions', 'dailyData', 'month'));
    }

    /**
     * Display best selling products report.
     */
    public function bestSelling(Request $request)
    {
        $dateFrom = $request->date_from ?? now()->subDays(30)->toDateString();
        $dateTo = $request->date_to ?? now()->toDateString();

        $bestSelling = DB::table('transaction_details')
            ->join('products', 'transaction_details.product_id', '=', 'products.id')
            ->join('transactions', 'transaction_details.transaction_id', '=', 'transactions.id')
            ->whereBetween('transactions.transaction_date', [$dateFrom, $dateTo])
            ->select(
                'products.id',
                'products.name',
                'products.barcode',
                DB::raw('SUM(transaction_details.quantity) as total_sold'),
                DB::raw('SUM(transaction_details.subtotal) as total_revenue')
            )
            ->groupBy('products.id', 'products.name', 'products.barcode')
            ->orderBy('total_sold', 'desc')
            ->paginate(20);

        return view('reports.best-selling', compact('bestSelling', 'dateFrom', 'dateTo'));
    }

    /**
     * Display transaction history report.
     */
    public function transactionHistory(Request $request)
    {
        $query = Transaction::with('user', 'transactionDetails.product');

        if ($request->has('date_from')) {
            $query->whereDate('transaction_date', '>=', $request->date_from);
        }

        if ($request->has('date_to')) {
            $query->whereDate('transaction_date', '<=', $request->date_to);
        }

        if ($request->has('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        $transactions = $query->orderBy('transaction_date', 'desc')->paginate(20);
        $users = \App\Models\User::orderBy('name')->get();

        return view('reports.transaction-history', compact('transactions', 'users'));
    }
}
