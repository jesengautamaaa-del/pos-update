# Panduan Setup Logo untuk Printer Thermal POS

## Masalah Umum
Gambar/logo tidak muncul saat mencetak struk ke printer thermal 58mm atau 80mm, padahal tampil normal di browser.

## Solusi yang Telah Diimplementasikan

### 1. File yang Dimodifikasi
- `resources/views/transactions/print.blade.php` - Struk 58mm dengan logo
- `resources/views/transactions/print80mm.blade.php` - Struk 80mm dengan logo
- `app/Helpers/ImageHelper.php` - Helper untuk optimasi gambar

### 2. File Baru yang Dibuat
- `resources/views/transactions/print-with-logo.blade.php` - Versi dengan fallback
- `resources/views/transactions/print80mm-with-logo.blade.php` - Versi 80mm dengan fallback
- `resources/views/transactions/print-optimized.blade.php` - Versi dengan Base64 optimization

## Cara Menggunakan

### Opsi 1: Update File Existing (Recommended)
Update controller untuk menggunakan view yang sudah dimodifikasi:

```php
// Di TransactionController
public function print(Transaction $transaction)
{
    $webSettings = WebSetting::getOrDefault();
    return view('transactions.print', compact('transaction', 'webSettings'));
}

public function print80mm(Transaction $transaction)
{
    $webSettings = WebSetting::getOrDefault();
    return view('transactions.print80mm', compact('transaction', 'webSettings'));
}
```

### Opsi 2: Gunakan View Optimized
Gunakan view dengan Base64 optimization:

```php
public function print(Transaction $transaction)
{
    $webSettings = WebSetting::getOrDefault();
    return view('transactions.print-optimized', compact('transaction', 'webSettings'));
}
```

## Teknik yang Digunakan

### 1. CSS Print Optimization
```css
@media print {
    .store-logo {
        display: block !important;
        visibility: visible !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    
    img {
        display: block !important;
        visibility: visible !important;
        max-width: 100% !important;
        height: auto !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
}
```

### 2. Multiple Image Source Fallback
```html
<img src="{{ url('/storage/' . $webSettings['store_logo']) }}" 
     alt="{{ $webSettings['store_name'] }}" 
     onerror="this.onerror=null; this.src='{{ asset('storage/' . $webSettings['store_logo']) }}';" />
```

### 3. Base64 Encoding (Most Reliable)
```php
use App\Helpers\ImageHelper;
$logoBase64 = ImageHelper::imageToBase64($webSettings['store_logo'] ?? null);
```

```html
<img src="{{ $logoBase64 }}" alt="{{ $webSettings['store_name'] }}" />
```

## Persyaratan Sistem

### 1. PHP Extensions
Pastikan extension berikut aktif:
- `gd` untuk image processing
- `fileinfo` untuk MIME type detection

### 2. Storage Setup
Jalankan command berikut:
```bash
php artisan storage:link
```

### 3. Folder Permissions
Pastikan folder berikut writable:
- `storage/app/public`
- `public/storage`

## Optimasi Gambar

### Ukuran yang Direkomendasikan
- **58mm Printer**: Max 40mm width, 20mm height
- **80mm Printer**: Max 50mm width, 25mm height

### Format yang Disarankan
1. **PNG** - Best untuk logo dengan transparansi
2. **JPEG** - Untuk foto produk
3. **SVG** - Untuk logo vektor (scalable)

### Konversi ke Grayscale
ImageHelper otomatis mengkonversi gambar ke grayscale untuk hasil cetakan lebih baik di printer thermal.

## Troubleshooting

### Masalah: Logo masih tidak muncul
1. **Cek path gambar**: Pastikan file ada di `storage/app/public/`
2. **C permissions**: Pastikan folder readable oleh web server
3. **Coba Base64**: Gunakan view `print-optimized.blade.php`
4. **Test manual**: Buka URL gambar langsung di browser

### Masalah: Gambar terpotong
1. **Resize gambar**: Gunakan ukuran yang disarankan
2. **Cek CSS**: Pastikan `max-width` dan `max-height` sesuai
3. **Test print**: Gunakan print preview browser

### Masalah: Kualitas cetakan buruk
1. **Gunakan PNG**: Format ini lebih baik untuk line art
2. **Kontras tinggi**: Pastikan logo memiliki kontras baik
3. **Resolusi**: Gunakan resolusi 150-300 DPI

## Testing

### Test Print Preview
1. Buka halaman struk di browser
2. Tekan `Ctrl+P` (Windows) atau `Cmd+P` (Mac)
3. Cek "Print Preview" untuk memastikan logo muncul

### Test Actual Printer
1. Print ke printer thermal actual
2. Periksa hasil cetakan
3. Jika masih bermasalah, coba versi Base64

## Contoh Kode Lengkap

### Controller Update
```php
use App\Models\WebSetting;
use App\Models\Transaction;

class TransactionController extends Controller
{
    public function print(Transaction $transaction)
    {
        $webSettings = WebSetting::getOrDefault();
        
        // Pilih view sesuai kebutuhan
        return view('transactions.print-optimized', compact('transaction', 'webSettings'));
        
        // Atau gunakan view standard:
        // return view('transactions.print', compact('transaction', 'webSettings'));
    }
    
    public function print80mm(Transaction $transaction)
    {
        $webSettings = WebSetting::getOrDefault();
        return view('transactions.print80mm', compact('transaction', 'webSettings'));
    }
}
```

### Route Update
```php
// Di routes/web.php
Route::get('/transactions/{transaction}/print', [TransactionController::class, 'print'])->name('transactions.print');
Route::get('/transactions/{transaction}/print80mm', [TransactionController::class, 'print80mm'])->name('transactions.print80mm');
```

## Tips Tambahan

1. **Always Test**: Selalu test print preview sebelum production
2. **Backup**: Backup file original sebelum modifikasi
3. **Monitor**: Log error untuk troubleshooting
4. **Fallback**: Sediakan selalu fallback untuk gambar
5. **Performance**: Base64 meningkatkan ukuran file, gunakan dengan bijak

## Support

Jika mengalami masalah:
1. Cek browser console untuk error
2. Test dengan gambar sederhana terlebih dahulu
3. Pastikan printer thermal compatible dengan browser
4. Coba driver printer terbaru
