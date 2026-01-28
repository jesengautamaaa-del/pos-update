<!DOCTYPE html>
<html>
<head>
    <title>Struk Transaksi 80mm dengan Logo</title>
    <style>
        @page {
            size: 80mm 100%;
            margin: 3mm;
        }
        
        @media print {
            body {
                font-family: 'Courier New', monospace;
                font-size: 10px;
                line-height: 1.3;
                margin: 0;
                padding: 3mm;
                width: 74mm;
            }
            
            .no-print {
                display: none !important;
            }
            
            /* Pastikan gambar tetap muncul saat print */
            .store-logo {
                display: block !important;
                visibility: visible !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            
            .logo-img {
                display: block !important;
                visibility: visible !important;
                max-width: 100% !important;
                height: auto !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
        }
        
        body {
            font-family: 'Courier New', monospace;
            font-size: 10px;
            line-height: 1.3;
            margin: 0;
            padding: 3mm;
            width: 74mm;
        }
        
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .bold { font-weight: bold; }
        .mb-1 { margin-bottom: 6px; }
        .mb-2 { margin-bottom: 10px; }
        .mt-1 { margin-top: 6px; }
        .mt-2 { margin-top: 10px; }
        
        .store-logo {
            text-align: center;
            margin-bottom: 6px;
        }
        
        .logo-img {
            max-width: 50mm;
            height: auto;
            max-height: 25mm;
            display: block;
            margin: 0 auto;
        }
        
        .header {
            text-align: center;
            border-bottom: 1px dashed #000;
            padding-bottom: 6px;
            margin-bottom: 6px;
        }
        
        .store-name {
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 4px;
        }
        
        .store-address {
            font-size: 9px;
            line-height: 1.2;
        }
        
        .transaction-info {
            margin-bottom: 6px;
        }
        
        .divider {
            border-top: 1px dashed #000;
            margin: 6px 0;
        }
        
        .product-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6px;
        }
        
        .product-table td {
            padding: 2px 0;
            vertical-align: top;
        }
        
        .product-name {
            width: 50%;
            font-size: 9px;
        }
        
        .product-qty {
            width: 15%;
            text-align: center;
            font-size: 9px;
        }
        
        .product-price {
            width: 17%;
            text-align: right;
            font-size: 9px;
        }
        
        .product-subtotal {
            width: 18%;
            text-align: right;
            font-size: 9px;
        }
        
        .total-section {
            margin-bottom: 6px;
        }
        
        .total-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 3px;
            font-size: 9px;
        }
        
        .total-row.bold {
            font-weight: bold;
            font-size: 11px;
        }
        
        .footer {
            text-align: center;
            border-top: 1px dashed #000;
            padding-top: 6px;
            margin-top: 6px;
        }
        
        .thank-you {
            font-size: 9px;
            margin-bottom: 3px;
        }
        
        .disclaimer {
            font-size: 8px;
            color: #666;
            margin-top: 3px;
        }
    </style>
</head>
<body>
    <!-- Logo dengan Base64 fallback -->
    <div class="store-logo">
        @if(!empty($webSettings['store_logo']))
            <!-- Coba dengan path absolut -->
            <img src="{{ url('/storage/' . $webSettings['store_logo']) }}" 
                 alt="{{ $webSettings['store_name'] }}" 
                 class="logo-img"
                 onerror="this.onerror=null; this.src='{{ asset('storage/' . $webSettings['store_logo']) }}';" />
        @else
            <!-- Logo default dengan Base64 -->
            <img src="data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTUwIiBoZWlnaHQ9Ijc1IiB2aWV3Qm94PSIwIDAgMTUwIDc1IiB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciPjxyZWN0IHdpZHRoPSIxNTAiIGhlaWdodD0iNzUiIGZpbGw9IiNmZmYiLz48dGV4dCB4PSI3NSIgeT0iMzciIGZvbnQtZmFtaWx5PSJBcmlhbCIgZm9udC1zaXplPSIxOCIgZmlsbD0iIzMzMyIgdGV4dC1hbmNob3I9Im1pZGRsZSIgZHk9Ii4zZW0iPjwv dGV4dD48L3N2Zz4=" 
                 alt="Logo" 
                 class="logo-img" />
        @endif
    </div>
    
    <div class="header">
        <div class="store-name">{{ $webSettings['store_name'] }}</div>
        <div class="store-address">
            @if(!empty($webSettings['store_address']))
                {{ $webSettings['store_address'] }}<br>
            @endif
            @if(!empty($webSettings['store_phone']))
                Telp: {{ $webSettings['store_phone'] }}
            @endif
        </div>
    </div>
    
    <div class="transaction-info">
        <div><strong>Kode:</strong> {{ $transaction->transaction_code }}</div>
        <div><strong>Tanggal:</strong> {{ $transaction->transaction_date->format('d/m/Y H:i') }}</div>
        <div><strong>Kasir:</strong> {{ $transaction->user->name }}</div>
    </div>
    
    <div class="divider"></div>
    
    <table class="product-table">
        <thead>
            <tr>
                <td class="product-name"><strong>Produk</strong></td>
                <td class="product-qty"><strong>Qty</strong></td>
                <td class="product-price"><strong>Harga</strong></td>
                <td class="product-subtotal"><strong>Subtotal</strong></td>
            </tr>
        </thead>
        <tbody>
            @foreach($transaction->transactionDetails as $detail)
                <tr>
                    <td class="product-name">{{ $detail->product->name }}</td>
                    <td class="product-qty">{{ $detail->quantity }}</td>
                    <td class="product-price">{{ number_format($detail->price, 0, ',', '.') }}</td>
                    <td class="product-subtotal">{{ number_format($detail->subtotal, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    
    <div class="divider"></div>
    
    <div class="total-section">
        <div class="total-row">
            <span>Subtotal:</span>
            <span>{{ number_format($transaction->total_price, 0, ',', '.') }}</span>
        </div>
        <div class="total-row bold">
            <span>TOTAL:</span>
            <span>{{ number_format($transaction->total_price, 0, ',', '.') }}</span>
        </div>
        <div class="total-row">
            <span>Tunai:</span>
            <span>{{ number_format($transaction->payment_amount, 0, ',', '.') }}</span>
        </div>
        <div class="total-row bold">
            <span>Kembali:</span>
            <span>{{ number_format($transaction->change_amount, 0, ',', '.') }}</span>
        </div>
    </div>
    
    <div class="footer">
        <div class="thank-you">{{ $webSettings['receipt_footer'] }}</div>
        <div class="disclaimer">*Barang yang sudah dibeli tidak dapat dikembalikan</div>
    </div>
    
    <script>
        // Fallback untuk memastikan gambar tercetak
        window.onload = function() {
            // Tunggu gambar dimuat
            setTimeout(function() {
                window.print();
            }, 1000);
        };
        
        // Debug: cek apakah gambar dimuat
        document.addEventListener('DOMContentLoaded', function() {
            const images = document.querySelectorAll('.logo-img');
            images.forEach(function(img) {
                img.onload = function() {
                    console.log('Logo loaded successfully');
                };
                img.onerror = function() {
                    console.log('Logo failed to load');
                    // Set placeholder
                    this.src = 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTUwIiBoZWlnaHQ9Ijc1IiB2aWV3Qm94PSIwIDAgMTUwIDc1IiB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciPjxyZWN0IHdpZHRoPSIxNTAiIGhlaWdodD0iNzUiIGZpbGw9IiNmZmYiLz48dGV4dCB4PSI3NSIgeT0iMzciIGZvbnQtZmFtaWx5PSJBcmlhbCIgZm9udC1zaXplPSIxNCIgZmlsbD0iIzMzMyIgdGV4dC1hbmNob3I9Im1pZGRsZSIgZHk9Ii4zZW0iPjwv dGV4dD48L3N2Zz4=';
                };
            });
        });
    </script>
</body>
</html>
