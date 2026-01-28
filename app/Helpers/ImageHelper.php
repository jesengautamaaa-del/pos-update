<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\File;

class ImageHelper
{
    /**
     * Convert image to Base64 for thermal printer compatibility
     */
    public static function imageToBase64($path, $defaultSvg = null)
    {
        try {
            // Coba path dari storage
            $fullPath = storage_path('app/public/' . $path);
            
            if (!File::exists($fullPath)) {
                // Coba path dari public
                $fullPath = public_path($path);
            }
            
            if (File::exists($fullPath)) {
                $imageData = File::get($fullPath);
                $mimeType = File::mimeType($fullPath);
                
                // Optimasi untuk thermal printer
                if (str_starts_with($mimeType, 'image/')) {
                    // Resize untuk thermal printer jika perlu
                    $optimizedData = self::optimizeForThermalPrinter($imageData, $mimeType);
                    return 'data:' . $mimeType . ';base64,' . base64_encode($optimizedData);
                }
            }
        } catch (\Exception $e) {
            \Log::error('Error converting image to base64: ' . $e->getMessage());
        }
        
        // Return default SVG if provided
        return $defaultSvg ?: self::getDefaultLogoBase64();
    }
    
    /**
     * Optimize image for thermal printer
     */
    private static function optimizeForThermalPrinter($imageData, $mimeType)
    {
        // Untuk thermal printer, gunakan ukuran yang lebih kecil
        // dan konversi ke grayscale jika memungkinkan
        if (extension_loaded('gd') && str_starts_with($mimeType, 'image/')) {
            try {
                $image = imagecreatefromstring($imageData);
                if ($image) {
                    // Get original dimensions
                    $width = imagesx($image);
                    $height = imagesy($image);
                    
                    // Calculate new dimensions (max 300px width for thermal)
                    $maxWidth = 300;
                    if ($width > $maxWidth) {
                        $ratio = $maxWidth / $width;
                        $newWidth = $maxWidth;
                        $newHeight = intval($height * $ratio);
                        
                        $newImage = imagecreatetruecolor($newWidth, $newHeight);
                        imagecopyresampled($newImage, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
                        
                        // Convert to grayscale for better thermal printing
                        imagefilter($newImage, IMG_FILTER_GRAYSCALE);
                        
                        // Save to temporary variable
                        ob_start();
                        imagepng($newImage, null, 9); // Maximum compression
                        $optimizedData = ob_get_contents();
                        ob_end_clean();
                        
                        imagedestroy($image);
                        imagedestroy($newImage);
                        
                        return $optimizedData;
                    }
                    
                    imagedestroy($image);
                }
            } catch (\Exception $e) {
                \Log::error('Error optimizing image: ' . $e->getMessage());
            }
        }
        
        return $imageData;
    }
    
    /**
     * Get default logo in Base64
     */
    private static function getDefaultLogoBase64()
    {
        // Default logo SVG
        $svg = '<svg width="120" height="60" viewBox="0 0 120 60" xmlns="http://www.w3.org/2000/svg">
                <rect width="120" height="60" fill="#ffffff"/>
                <text x="60" y="30" font-family="Arial" font-size="12" fill="#333" text-anchor="middle" dy=".3em">LOGO</text>
                </svg>';
        
        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }
    
    /**
     * Get image URL with fallback
     */
    public static function getImageUrl($path, $default = null)
    {
        if (empty($path)) {
            return $default ?: self::getDefaultLogoBase64();
        }
        
        // Try multiple URL formats
        $urls = [
            url('/storage/' . $path),
            asset('storage/' . $path),
            url($path),
            asset($path)
        ];
        
        foreach ($urls as $url) {
            if (self::urlExists($url)) {
                return $url;
            }
        }
        
        return $default ?: self::getDefaultLogoBase64();
    }
    
    /**
     * Check if URL exists
     */
    private static function urlExists($url)
    {
        try {
            $headers = get_headers($url);
            return $headers && strpos($headers[0], '200') !== false;
        } catch (\Exception $e) {
            return false;
        }
    }
}
