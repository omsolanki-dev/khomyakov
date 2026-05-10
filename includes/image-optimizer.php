<?php
/**
 * Image Optimization Functions
 * Provides image compression, WebP conversion, and responsive image generation
 */

/**
 * Compress an image
 * @param string $source Source image path
 * @param string $destination Destination path
 * @param int $quality Quality (0-100)
 * @return bool Success status
 */
function compress_image($source, $destination, $quality = 80) {
    $info = getimagesize($source);
    
    if ($info === false) {
        return false;
    }
    
    $mime = $info['mime'];
    
    switch ($mime) {
        case 'image/jpeg':
            $image = imagecreatefromjpeg($source);
            $result = imagejpeg($image, $destination, $quality);
            break;
            
        case 'image/png':
            $image = imagecreatefrompng($source);
            // PNG quality is 0-9, convert from 0-100
            $png_quality = 9 - round(($quality / 100) * 9);
            $result = imagepng($image, $destination, $png_quality);
            break;
            
        case 'image/gif':
            $image = imagecreatefromgif($source);
            $result = imagegif($image, $destination);
            break;
            
        default:
            return false;
    }
    
    if (isset($image)) {
        imagedestroy($image);
    }
    
    return $result;
}

/**
 * Convert image to WebP format
 * @param string $source Source image path
 * @param string $destination Destination WebP path
 * @param int $quality Quality (0-100)
 * @return bool Success status
 */
function convert_to_webp($source, $destination, $quality = 80) {
    // Check if WebP is supported
    if (!function_exists('imagewebp')) {
        return false;
    }
    
    $info = getimagesize($source);
    
    if ($info === false) {
        return false;
    }
    
    $mime = $info['mime'];
    
    switch ($mime) {
        case 'image/jpeg':
            $image = imagecreatefromjpeg($source);
            break;
            
        case 'image/png':
            $image = imagecreatefrompng($source);
            // Preserve transparency
            imagepalettetotruecolor($image);
            imagealphablending($image, true);
            imagesavealpha($image, true);
            break;
            
        case 'image/gif':
            $image = imagecreatefromgif($source);
            break;
            
        default:
            return false;
    }
    
    $result = imagewebp($image, $destination, $quality);
    imagedestroy($image);
    
    return $result;
}

/**
 * Generate responsive image sizes
 * @param string $source Source image path
 * @param array $sizes Array of sizes ['small' => 400, 'medium' => 800, 'large' => 1200]
 * @param string $output_dir Output directory
 * @return array Generated file paths
 */
function generate_responsive_images($source, $sizes, $output_dir) {
    $generated = [];
    $info = getimagesize($source);
    
    if ($info === false) {
        return $generated;
    }
    
    $mime = $info['mime'];
    $original_width = $info[0];
    $original_height = $info[1];
    
    // Load source image
    switch ($mime) {
        case 'image/jpeg':
            $source_image = imagecreatefromjpeg($source);
            break;
        case 'image/png':
            $source_image = imagecreatefrompng($source);
            break;
        case 'image/gif':
            $source_image = imagecreatefromgif($source);
            break;
        default:
            return $generated;
    }
    
    $filename = pathinfo($source, PATHINFO_FILENAME);
    $extension = pathinfo($source, PATHINFO_EXTENSION);
    
    foreach ($sizes as $name => $width) {
        // Skip if requested size is larger than original
        if ($width > $original_width) {
            continue;
        }
        
        // Calculate new height maintaining aspect ratio
        $height = ($original_height / $original_width) * $width;
        
        // Create new image
        $new_image = imagecreatetruecolor($width, $height);
        
        // Preserve transparency for PNG
        if ($mime === 'image/png') {
            imagealphablending($new_image, false);
            imagesavealpha($new_image, true);
        }
        
        // Resize
        imagecopyresampled($new_image, $source_image, 0, 0, 0, 0, $width, $height, $original_width, $original_height);
        
        // Save
        $output_path = $output_dir . '/' . $filename . '_' . $name . '.' . $extension;
        
        switch ($mime) {
            case 'image/jpeg':
                imagejpeg($new_image, $output_path, 85);
                break;
            case 'image/png':
                imagepng($new_image, $output_path, 8);
                break;
            case 'image/gif':
                imagegif($new_image, $output_path);
                break;
        }
        
        imagedestroy($new_image);
        $generated[$name] = $output_path;
    }
    
    imagedestroy($source_image);
    return $generated;
}

/**
 * Get optimized image tag with lazy loading
 * @param string $src Image source
 * @param string $alt Alt text
 * @param bool $lazy Enable lazy loading
 * @param array $sizes Responsive sizes
 * @return string HTML img tag
 */
function get_optimized_image_tag($src, $alt = '', $lazy = true, $sizes = []) {
    $lazy_attr = $lazy ? ' loading="lazy"' : '';
    $alt_attr = ' alt="' . htmlspecialchars($alt, ENT_QUOTES, 'UTF-8') . '"';
    
    if (!empty($sizes)) {
        $srcset = [];
        foreach ($sizes as $size => $path) {
            $width = is_numeric($size) ? $size : '';
            $srcset[] = $path . ($width ? " {$width}w" : '');
        }
        $srcset_attr = ' srcset="' . implode(', ', $srcset) . '"';
    } else {
        $srcset_attr = '';
    }
    
    return '<img src="' . htmlspecialchars($src, ENT_QUOTES, 'UTF-8') . '"' . $alt_attr . $lazy_attr . $srcset_attr . '>';
}

/**
 * Get picture element with WebP support
 * @param string $src Original image source
 * @param string $webp_src WebP version source
 * @param string $alt Alt text
 * @param bool $lazy Enable lazy loading
 * @return string HTML picture element
 */
function get_picture_with_webp($src, $webp_src, $alt = '', $lazy = true) {
    $lazy_attr = $lazy ? ' loading="lazy"' : '';
    $alt_attr = ' alt="' . htmlspecialchars($alt, ENT_QUOTES, 'UTF-8') . '"';
    
    $html = '<picture>';
    $html .= '<source srcset="' . htmlspecialchars($webp_src, ENT_QUOTES, 'UTF-8') . '" type="image/webp">';
    $html .= '<img src="' . htmlspecialchars($src, ENT_QUOTES, 'UTF-8') . '"' . $alt_attr . $lazy_attr . '>';
    $html .= '</picture>';
    
    return $html;
}
