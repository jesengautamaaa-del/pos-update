<!DOCTYPE html>
<html>
<head>
    <title>Struk Transaksi dengan Logo</title>
    <style>
        @page {
            size: 58mm 100%;
            margin: 2mm;
        }
        
        @media print {
            body {
                font-family: 'Courier New', monospace;
                font-size: 9px;
                line-height: 1.2;
                margin: 0;
                padding: 2mm;
                width: 54mm;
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
            
            /* Force image rendering */
            .logo-img::before {
                content: "";
                display: block;
                width: 40mm;
                height: 20mm;
                background: #f0f0f0;
                text-align: center;
                line-height: 20mm;
                font-size: 8px;
                color: #666;
            }
        }
        
        body {
            font-family: 'Courier New', monospace;
            font-size: 9px;
            line-height: 1.2;
            margin: 0;
            padding: 2mm;
            width: 54mm;
        }
        
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .bold { font-weight: bold; }
        .mb-1 { margin-bottom: 4px; }
        .mb-2 { margin-bottom: 8px; }
        .mt-1 { margin-top: 4px; }
        .mt-2 { margin-top: 8px; }
        
        .store-logo {
            text-align: center;
            margin-bottom: 4px;
        }
        
        .logo-img {
            max-width: 40mm;
            height: auto;
            max-height: 20mm;
            display: block;
            margin: 0 auto;
        }
        
        .header {
            text-align: center;
            border-bottom: 1px dashed #000;
            padding-bottom: 4px;
            margin-bottom: 4px;
        }
        
        .store-name {
            font-size: 11px;
            font-weight: bold;
            margin-bottom: 2px;
        }
        
        .store-address {
            font-size: 8px;
            line-height: 1.1;
        }
        
        .transaction-info {
            margin-bottom: 4px;
        }
        
        .divider {
            border-top: 1px dashed #000;
            margin: 4px 0;
        }
        
        .total-section {
            margin-bottom: 4px;
        }
        
        .total-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 2px;
            font-size: 8px;
        }
        
        .total-row.bold {
            font-weight: bold;
            font-size: 9px;
        }
        
        .footer {
            text-align: center;
            border-top: 1px dashed #000;
            padding-top: 4px;
            margin-top: 4px;
        }
        
        .thank-you {
            font-size: 8px;
            margin-bottom: 2px;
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
            <img src="data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTIwIiBoZWlnaHQ9IjYwIiB2aWV3Qm94PSIwIDAgMTIwIDYwIiB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciPjxyZWN0IHdpZHRoPSIxMjAiIGhlaWdodD0iNjAiIGZpbGw9IiNmZmYiLz48dGV4dCB4PSI2MCIgeT0iMzAiIGZvbnQtZmFtaWx5PSJBcmlhbCIgZm9udC1zaXplPSIxNCIgZmlsbD0iIzMzMyIgdGV4dC1hbmNob3I9Im1pZGRsZSIgZHk9Ii4zZW0iPjwv dGV4dD48L3N2Zz4=" 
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
    
    <div class="products">
        @foreach($transaction->transactionDetails as $detail)
            <div class="product-row">
                <div style="display: flex; justify-content: space-between; margin-bottom: 2px;">
                    <div style="width: 60%; font-size: 8px;">{{ $detail->product->name }}</div>
                    <div style="width: 15%; text-align: center; font-size: 8px;">{{ $detail->quantity }}</div>
                    <div style="width: 25%; text-align: right; font-size: 8px;">{{ number_format($detail->subtotal, 0, ',', '.') }}</div>
                </div>
                @if($detail->quantity > 1)
                <div style="text-align: right; font-size: 7px; color: #666;">
                    {{ number_format($detail->price, 0, ',', '.') }} x {{ $detail->quantity }}
                </div>
                @endif
            </div>
        @endforeach
    </div>
    
    <div class="divider"></div>
    
    <div class="total-section">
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
                    this.src = 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTIwIiBoZWlnaHQ9IjYwIiB2aWV3Qm94PSIwIDAgMTIwIDYwIiB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciPjxyZWN0IHdpZHRoPSIxMjAiIGhlaWdodD0iNjAiIGZpbGw9IiNmZmYiLz48dGV4dCB4PSI2MCIgeT0iMzAiIGZvbnQtZmFtaWx5PSJBcmlhbCIgZm9udC1zaXplPSIxMCIgZmlsbD0iIzMzMyIgdGV4dC1hbmNob3I9Im1pZGRsZSIgZHk9Ii4zZW0iPjwv dGV4dD48L3N2Zz4=';
                };
            });
        });
    </script>
</body>
</html>
