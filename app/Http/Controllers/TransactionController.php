<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTransactionRequest;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TransactionController extends Controller
{
    /**
     * Display the transaction page (cashier).
     */
    public function index()
    {
        $products = Product::where('stock', '>', 0)
            ->with('category')
            ->orderBy('name')
            ->get();
        
        return view('transactions.index', compact('products'));
    }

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

    /**
     * Store a new transaction.
     */
    public function store(StoreTransactionRequest $request)
    {
        DB::beginTransaction();
        
        try {
            // Generate transaction code
            $transactionCode = 'TRX-' . date('Ymd') . '-' . str_pad(
                Transaction::whereDate('transaction_date', today())->count() + 1,
                4,
                '0',
                STR_PAD_LEFT
            );

            // Calculate total
            $totalPrice = 0;
            $items = [];

            foreach ($request->items as $item) {
                $product = Product::findOrFail($item['product_id']);
                
                // Check stock
                if (!$product->isInStock($item['quantity'])) {
                    throw new \Exception("Stok produk {$product->name} tidak mencukupi.");
                }

                $price = $product->selling_price;
                $subtotal = $price * $item['quantity'];
                $totalPrice += $subtotal;

                $items[] = [
                    'product' => $product,
                    'quantity' => $item['quantity'],
                    'price' => $price,
                    'subtotal' => $subtotal,
                ];
            }

            // Check payment
            if ($request->payment_amount < $totalPrice) {
                throw new \Exception("Jumlah pembayaran tidak mencukupi.");
            }

            $changeAmount = $request->payment_amount - $totalPrice;

            // Create transaction
            $transaction = Transaction::create([
                'user_id' => auth()->id(),
                'transaction_code' => $transactionCode,
                'total_price' => $totalPrice,
                'payment_amount' => $request->payment_amount,
                'change_amount' => $changeAmount,
                'transaction_date' => now(),
            ]);

            // Create transaction details and update stock
            foreach ($items as $item) {
                TransactionDetail::create([
                    'transaction_id' => $transaction->id,
                    'product_id' => $item['product']->id,
                    'quantity' => $item['quantity'],
                    'price' => $item['price'],
                    'subtotal' => $item['subtotal'],
                ]);

                // Decrease stock
                $item['product']->decrement('stock', $item['quantity']);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'transaction' => $transaction->load('transactionDetails.product'),
                'message' => 'Transaksi berhasil disimpan.',
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Show transaction receipt.
     */
    public function show(Transaction $transaction)
    {
        $transaction->load(['transactionDetails.product', 'user']);
        return view('transactions.receipt', compact('transaction'));
    }

    /**
     * Print transaction receipt.
     */
    public function print(Transaction $transaction)
    {
        $transaction->load(['transactionDetails.product', 'user']);
        return view('transactions.print', compact('transaction'));
    }

    /**
     * Print transaction receipt (80mm format).
     */
    public function print80mm(Transaction $transaction)
    {
        $transaction->load(['transactionDetails.product', 'user']);
        return view('transactions.print80mm', compact('transaction'));
    }

    /**
     * Get transaction history.
     */
    public function history(Request $request)
    {
        $query = Transaction::with('user');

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

        return view('transactions.history', compact('transactions', 'users'));
    }
}
