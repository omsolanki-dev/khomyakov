<?php
ini_set('session.gc_maxlifetime', 3600);
$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_set_cookie_params(3600, '/', '', $secure, true);
session_start();
include '../config.php';
$unread_contacts_query = "SELECT COUNT(*) as count FROM contact_messages WHERE status = 'unread'";
$unread_contacts_count = $conn->query($unread_contacts_query)->fetch_assoc()['count'];


if (!isset($_SESSION['user_id']) || !$_SESSION['is_admin']) {
    header("Location: ../login.php");
    exit();
}

$message = '';
$error = '';

// Handle delete
if (isset($_GET['delete'])) {
    $product_id = intval($_GET['delete']);
    $update_sliders_query = "UPDATE sliders SET product_id = NULL WHERE product_id = ?";
    $update_sliders_stmt = $conn->prepare($update_sliders_query);
    $update_sliders_stmt->bind_param("i", $product_id);
    $update_sliders_stmt->execute();

    $delete_query = "DELETE FROM products WHERE id = ?";
    $delete_stmt = $conn->prepare($delete_query);
    $delete_stmt->bind_param("i", $product_id);
    if ($delete_stmt->execute()) {
        $message = 'Product deleted successfully';
    } else {
        $error = 'Failed to delete product';
    }
}

$uploads_dir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR;
if (!is_dir($uploads_dir)) {
    @mkdir($uploads_dir, 0755, true);
}

// Check if directory is writable
if (!is_writable($uploads_dir)) {
    $error = "Warning: The 'uploads' folder is not writable. Please check folder permissions.";
}

// Handle delete image (supporting AJAX and legacy redirection)
if (isset($_GET['delete_image'])) {
    $image_id = intval($_GET['delete_image']);
    $product_id = intval($_GET['product_id'] ?? 0);
    $is_ajax = isset($_GET['ajax']) && $_GET['ajax'] === '1';
    
    $img_query = "SELECT image_path FROM product_images WHERE id = ?";
    $img_stmt = $conn->prepare($img_query);
    $img_stmt->bind_param("i", $image_id);
    $img_stmt->execute();
    $img_result = $img_stmt->get_result();
    
    $success = false;
    if ($img_result->num_rows > 0) {
        $img_data = $img_result->fetch_assoc();
        $file_path = $img_data['image_path'];
        
        // Convert relative path to absolute for deletion if needed
        if (strpos($file_path, 'uploads/') === 0) {
            $abs_file_path = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $file_path);
            if (file_exists($abs_file_path)) {
                @unlink($abs_file_path);
            }
        } elseif (file_exists($file_path)) {
            @unlink($file_path);
        }
        
        $del_query = "DELETE FROM product_images WHERE id = ?";
        $del_stmt = $conn->prepare($del_query);
        $del_stmt->bind_param("i", $image_id);
        if ($del_stmt->execute()) {
            $success = true;
            $message = 'Image deleted successfully';
        }
    }
    
    if ($is_ajax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => $success, 'message' => $success ? 'Deleted' : 'Failed']);
        exit();
    }
    
    header("Location: products.php?edit=$product_id");
    exit();
}

// Handle bulk reorder AJAX (including automatic primary setting)
if (isset($_POST['save_order']) && isset($_POST['image_ids'])) {
    $image_ids = $_POST['image_ids'];
    $product_id = intval($_POST['product_id'] ?? 0);
    
    $success = false;
    if (is_array($image_ids)) {
        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare("UPDATE product_images SET display_order = ?, is_primary = ? WHERE id = ? AND product_id = ?");
            foreach ($image_ids as $order => $id) {
                $id = intval($id);
                $is_primary = ($order === 0) ? 1 : 0;
                $stmt->bind_param("iiii", $order, $is_primary, $id, $product_id);
                $stmt->execute();
            }
            $conn->commit();
            $success = true;
        } catch (Exception $e) {
            $conn->rollback();
        }
    }
    
    header('Content-Type: application/json');
    echo json_encode(['success' => $success]);
    exit();
}

// Helper function for image compression
function compressImage($source, $destination, $quality = 80) {
    // Check if GD extension is loaded
    if (!function_exists('imagecreatefromjpeg') || !function_exists('imagejpeg')) {
        return move_uploaded_file($source, $destination);
    }

    $info = @getimagesize($source);
    if (!$info) return false;

    if ($info['mime'] == 'image/jpeg') $image = @imagecreatefromjpeg($source);
    elseif ($info['mime'] == 'image/png') $image = @imagecreatefrompng($source);
    elseif ($info['mime'] == 'image/webp') $image = @imagecreatefromwebp($source);
    elseif ($info['mime'] == 'image/gif') $image = @imagecreatefromgif($source);
    else return false;

    if (!$image) return false;

    // Resize if too large (Max 1600px width)
    $width = imagesx($image);
    $height = imagesy($image);
    $max_width = 1600;
    if ($width > $max_width) {
        $new_width = $max_width;
        $new_height = floor($height * ($max_width / $width));
        $tmp = imagecreatetruecolor($new_width, $new_height);
        
        if ($info['mime'] == 'image/png' || $info['mime'] == 'image/webp') {
            imagealphablending($tmp, false);
            imagesavealpha($tmp, true);
        }
        
        imagecopyresampled($tmp, $image, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
        imagedestroy($image);
        $image = $tmp;
    }

    // Save as JPEG for best compression/performance ratio
    $result = imagejpeg($image, $destination, $quality);
    imagedestroy($image);
    return $result;
}

// Handle size chart save (Tabular)
if (isset($_POST['save_size_chart']) && isset($_POST['product_id'])) {
    $product_id = intval($_POST['product_id']);
    $size_chart_data = isset($_POST['size_chart_data']) ? $_POST['size_chart_data'] : '';
    
    // Validate JSON
    json_decode($size_chart_data);
    if (json_last_error() === JSON_ERROR_NONE || empty($size_chart_data)) {
        $update_query = "UPDATE products SET size_chart = ? WHERE id = ?";
        $update_stmt = $conn->prepare($update_query);
        $update_stmt->bind_param("si", $size_chart_data, $product_id);
        
        if ($update_stmt->execute()) {
            $message = 'Size chart updated successfully!';
        } else {
            $error = 'Failed to update size chart in database';
        }
    } else {
        $error = 'Invalid size chart data format';
    }
    
    header("Location: products.php?edit=$product_id");
    exit();
}

// Handle size chart clear
if (isset($_GET['clear_size_chart'])) {
    $product_id = intval($_GET['clear_size_chart']);
    
    $update_query = "UPDATE products SET size_chart = NULL WHERE id = ?";
    $update_stmt = $conn->prepare($update_query);
    $update_stmt->bind_param("i", $product_id);
    
    if ($update_stmt->execute()) {
        $message = 'Size chart cleared successfully';
    }
    
    header("Location: products.php?edit=$product_id");
    exit();
}

// Handle add/edit
if ($_SERVER['REQUEST_METHOD'] == 'POST' && !isset($_POST['manage_sizes']) && !isset($_POST['upload_images']) && !isset($_POST['save_size_chart'])) {
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $description = isset($_POST['description']) ? trim($_POST['description']) : '';
    $price = isset($_POST['price']) ? floatval($_POST['price']) : 0;
    $stock = isset($_POST['stock']) ? intval($_POST['stock']) : 0;
    $category = isset($_POST['category']) ? trim($_POST['category']) : '';
    $sku = isset($_POST['sku']) ? trim($_POST['sku']) : '';
    $size_scheme = isset($_POST['size_scheme']) ? $_POST['size_scheme'] : 'alpha';
    $material = isset($_POST['material']) ? trim($_POST['material']) : '';
    $fit = isset($_POST['fit']) ? trim($_POST['fit']) : '';
    $color = isset($_POST['color']) ? trim($_POST['color']) : '';
    $drawer_details = isset($_POST['drawer_details']) ? trim($_POST['drawer_details']) : '';
    $hsn_code = isset($_POST['hsn_code']) ? trim($_POST['hsn_code']) : '';
    $gst_rate = isset($_POST['gst_rate']) ? intval($_POST['gst_rate']) : 5;
    $weight_grams = isset($_POST['weight_grams']) ? intval($_POST['weight_grams']) : 500;

    if (empty($name) || empty($description) || $price <= 0 || $stock < 0 || empty($category)) {
        $error = 'All fields are required and price must be positive';
    } elseif (empty($error)) {
        if (isset($_POST['product_id']) && !empty($_POST['product_id'])) {
            $product_id = intval($_POST['product_id']);
            $update_query = "UPDATE products SET name = ?, description = ?, price = ?, stock = ?, category = ?, sku = ?, size_scheme = ?, material = ?, fit = ?, color = ?, drawer_details = ?, hsn_code = ?, gst_rate = ?, weight_grams = ? WHERE id = ?";
            $update_stmt = $conn->prepare($update_query);
            $update_stmt->bind_param("ssdissssssssiii", $name, $description, $price, $stock, $category, $sku, $size_scheme, $material, $fit, $color, $drawer_details, $hsn_code, $gst_rate, $weight_grams, $product_id);
            if ($update_stmt->execute()) {
                $message = 'Product updated successfully';
            } else {
                $error = 'Failed to update product';
            }
        } else {
            $insert_query = "INSERT INTO products (name, description, price, stock, category, sku, size_scheme, material, fit, color, drawer_details, hsn_code, gst_rate, weight_grams, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
            $insert_stmt = $conn->prepare($insert_query);
            $insert_stmt->bind_param("ssdissssssssii", $name, $description, $price, $stock, $category, $sku, $size_scheme, $material, $fit, $color, $drawer_details, $hsn_code, $gst_rate, $weight_grams);
            if ($insert_stmt->execute()) {
                $product_id = $conn->insert_id;
                $message = 'Product added successfully. Now upload images!';
                header("Location: products.php?edit=$product_id");
                exit();
            } else {
                $error = 'Failed to add product';
            }
        }
    }
}

// Handle multiple image upload
if (isset($_POST['upload_images']) && isset($_POST['product_id'])) {
    $product_id = intval($_POST['product_id']);
    
    if (isset($_FILES['product_images']) && is_array($_FILES['product_images']['name'])) {
        $upload_count = 0;
        $allowed_ext = array('jpg', 'jpeg', 'png', 'gif', 'webp');
        $allowed_mime = array('image/jpeg', 'image/png', 'image/gif', 'image/webp');
        $max_size = 10 * 1024 * 1024; // Increased max size as we compress now
        
        foreach ($_FILES['product_images']['name'] as $key => $filename) {
            if ($_FILES['product_images']['error'][$key] == 0) {
                $file_tmp = $_FILES['product_images']['tmp_name'][$key];
                $file_size = isset($_FILES['product_images']['size'][$key]) ? (int)$_FILES['product_images']['size'][$key] : 0;
                $file_ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

                if ($file_size <= 0 || $file_size > $max_size) {
                    $error = "File too large: $filename";
                    continue;
                }
                if (!in_array($file_ext, $allowed_ext, true)) {
                    $error = "Invalid file extension: $file_ext";
                    continue;
                }
                if (!is_uploaded_file($file_tmp)) continue;

                $image_info = @getimagesize($file_tmp);
                if ($image_info === false || !isset($image_info['mime']) || !in_array($image_info['mime'], $allowed_mime, true)) {
                    $error = "Invalid image type for $filename";
                    continue;
                }

                // Keep original extension if GD is missing, otherwise use .jpg for compressed version
                $final_ext = function_exists('imagejpeg') ? 'jpg' : $file_ext;
                $new_filename = 'product_' . $product_id . '_' . time() . '_' . rand(1000, 9999) . '.' . $final_ext;
                $upload_path = $uploads_dir . $new_filename;
                
                // Store relative path in DB (without the prefix that might change based on execution context)
                $db_path = 'uploads/' . $new_filename;
                
                if (compressImage($file_tmp, $upload_path)) {
                    $order_query = "SELECT MAX(display_order) as max_order FROM product_images WHERE product_id = ?";
                    $order_stmt = $conn->prepare($order_query);
                    $order_stmt->bind_param("i", $product_id);
                    $order_stmt->execute();
                    $order_result = $order_stmt->get_result();
                    $order_data = $order_result->fetch_assoc();
                    $display_order = ($order_data['max_order'] ?? -1) + 1;
                    
                    $is_primary = ($display_order == 0) ? 1 : 0;
                    
                    $insert_img_query = "INSERT INTO product_images (product_id, image_path, display_order, is_primary) VALUES (?, ?, ?, ?)";
                    $insert_img_stmt = $conn->prepare($insert_img_query);
                    $insert_img_stmt->bind_param("isii", $product_id, $db_path, $display_order, $is_primary);
                    
                    if ($insert_img_stmt->execute()) {
                        $upload_count++;
                    } else {
                        $error = "Database error: " . $conn->error;
                    }
                } else {
                    $error = "Failed to store file in $uploads_dir. Check permissions.";
                }
            }
        }
        
        if ($upload_count > 0) {
            $message = "$upload_count image(s) uploaded successfully!";
            if (!function_exists('imagejpeg')) {
                $message .= " (Note: GD extension missing, images were uploaded without compression)";
            }
        } elseif (empty($error)) {
            $error = 'No images were uploaded. Please check file formats.';
        }
    }
}

$edit_product = null;
if (isset($_GET['edit'])) {
    $product_id = intval($_GET['edit']);
    $edit_query = "SELECT * FROM products WHERE id = ?";
    $edit_stmt = $conn->prepare($edit_query);
    $edit_stmt->bind_param("i", $product_id);
    $edit_stmt->execute();
    $edit_result = $edit_stmt->get_result();
    if ($edit_result->num_rows > 0) {
        $edit_product = $edit_result->fetch_assoc();
    }
}

// Handle size management
if (isset($_POST['manage_sizes'])) {
    $product_id = intval($_POST['product_id']);
    
    $delete_sizes_query = "DELETE FROM size_mapping WHERE product_id = ?";
    $delete_sizes_stmt = $conn->prepare($delete_sizes_query);
    $delete_sizes_stmt->bind_param("i", $product_id);
    $delete_sizes_stmt->execute();
    
    if (isset($_POST['sizes']) && is_array($_POST['sizes'])) {
        $insert_size_query = "INSERT INTO size_mapping (product_id, size, stock) VALUES (?, ?, ?)";
        $insert_size_stmt = $conn->prepare($insert_size_query);
        
        foreach ($_POST['sizes'] as $size => $stock) {
            $stock = intval($stock);
            if ($stock > 0) {
                $insert_size_stmt->bind_param("isi", $product_id, $size, $stock);
                $insert_size_stmt->execute();
            }
        }
        $message = 'Sizes updated successfully';
    }
}

$products_query = "SELECT * FROM products ORDER BY created_at DESC";
$products_result = $conn->query($products_query);

$product_sizes = [];
$product_images = [];
if ($edit_product) {
    $sizes_query = "SELECT size, stock FROM size_mapping WHERE product_id = ? ORDER BY size";
    $sizes_stmt = $conn->prepare($sizes_query);
    $sizes_stmt->bind_param("i", $edit_product['id']);
    $sizes_stmt->execute();
    $sizes_result = $sizes_stmt->get_result();
    while ($size_row = $sizes_result->fetch_assoc()) {
        $product_sizes[$size_row['size']] = $size_row['stock'];
    }
    
    $images_query = "SELECT * FROM product_images WHERE product_id = ? ORDER BY display_order ASC";
    $images_stmt = $conn->prepare($images_query);
    $images_stmt->bind_param("i", $edit_product['id']);
    $images_stmt->execute();
    $images_result = $images_stmt->get_result();
    while ($img_row = $images_result->fetch_assoc()) {
        $product_images[] = $img_row;
    }
}

$pending_returns_query = "SELECT COUNT(*) as count FROM order_returns WHERE status = 'pending'";
$pending_returns_result = $conn->query($pending_returns_query);


$pending_returns = $pending_returns_result->fetch_assoc()['count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products - <?php echo BRAND_NAME; ?> Admin</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; scrollbar-width: thin; scrollbar-color: #002e7a transparent; }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #002e7a; border-radius: 0; }
        ::-webkit-scrollbar-thumb:hover { background: #001c4a; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f5f5f5; }
        .admin-container { display: flex; min-height: 100vh; }
        .sidebar { width: 250px; background: #1a1a1a; color: white; padding: 30px 0; position: fixed; height: 100vh; overflow-y: auto; }
        .sidebar-brand { padding: 0 25px 25px; border-bottom: 1px solid rgba(255,255,255,0.1); margin-bottom: 25px; }
        .sidebar-brand h1 { font-size: 20px; font-weight: 500; }
        .sidebar-nav { padding: 0 15px; }
        .sidebar-nav a { display: block; padding: 12px 15px; color: rgba(255,255,255,0.7); text-decoration: none; border-radius: 5px; margin-bottom: 5px; transition: all 0.2s; }
        .sidebar-nav a:hover, .sidebar-nav a.active { background: rgba(255,255,255,0.1); color: white; }
        .sidebar-divider { margin: 20px 0; padding-top: 20px; border-top: 1px solid rgba(255,255,255,0.1); }
        .main-content { margin-left: 250px; flex: 1; padding: 40px; }
        .page-header { margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center; }
        .page-header h2 { font-size: 32px; font-weight: 400; }
        .alert { padding: 15px 20px; border-radius: 5px; margin-bottom: 25px; }
        .alert-success { background: #e8f5e9; color: #2e7d32; border: 1px solid #c8e6c9; }
        .alert-error { background: #ffebee; color: #c62828; border: 1px solid #ffcdd2; }
        .form-card { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); margin-bottom: 30px; }
        .form-card h3 { font-size: 20px; font-weight: 500; margin-bottom: 25px; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; font-size: 14px; font-weight: 500; margin-bottom: 8px; }
        .form-group input, .form-group textarea, .form-group select { width: 100%; padding: 12px 15px; border: 1px solid #e0e0e0; border-radius: 5px; font-size: 14px; font-family: inherit; }
        .form-group input:focus, .form-group textarea:focus { outline: none; border-color: #1a1a1a; }
        .form-group textarea { resize: vertical; min-height: 100px; }
        .btn { padding: 12px 24px; background: #1a1a1a; color: white; text-decoration: none; border-radius: 5px; font-size: 14px; border: none; cursor: pointer; transition: opacity 0.2s; display: inline-block; }
        .btn:hover { opacity: 0.9; }
        .btn-secondary { background: #f5f5f5; color: #1a1a1a; }
        .btn-danger { background: #f44336; }
        .btn-small { padding: 8px 16px; font-size: 13px; }
        .image-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 20px; margin-top: 15px; }
        .image-item { position: relative; border-radius: 8px; overflow: hidden; border: 2px solid #e0e0e0; background: #fff; transition: all 0.3s; cursor: grab; aspect-ratio: 3/4; }
        .image-item:active { cursor: grabbing; }
        .image-item:hover { border-color: #002e7a; transform: translateY(-3px); box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
        .image-item img { width: 100%; height: 100%; object-fit: cover; display: block; pointer-events: none; }
        .image-item.primary { border-color: #002e7a; border-width: 3px; }
        .image-item.dragging { opacity: 0.5; border: 2px dashed #002e7a; transform: scale(0.95); z-index: 10; }
        .image-item.drag-over { border-color: #002e7a; transform: scale(1.02); }
        .image-badge { position: absolute; top: 8px; left: 8px; background: #002e7a; color: white; padding: 4px 10px; border-radius: 20px; font-size: 10px; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; z-index: 2; }
        .image-controls { position: absolute; bottom: 0; left: 0; right: 0; padding: 10px; background: rgba(0,0,0,0.7); display: flex; justify-content: space-between; gap: 5px; opacity: 0; transition: opacity 0.2s; z-index: 3; }
        .image-item:hover .image-controls { opacity: 1; }
        .control-btn { padding: 5px; background: #fff; color: #1a1a1a; text-decoration: none; border-radius: 4px; font-size: 11px; font-weight: 600; flex: 1; text-align: center; border: none; cursor: pointer; }
        .control-btn:hover { background: #f0f0f0; }
        .control-btn.btn-delete:hover { background: #d32f2f; }

        /* ── Toast Notifications ── */
        .rd-toast-container {
            position: fixed;
            top: 40px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 100000;
            display: flex;
            flex-direction: column;
            gap: 10px;
            pointer-events: none;
        }

        .rd-toast {
            background: #fff;
            color: #0d1b4b;
            padding: 14px 28px;
            border: 1px solid #e8e8e8;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            font-family: inherit;
            font-size: 13px;
            letter-spacing: 1px;
            text-transform: uppercase;
            min-width: 300px;
            text-align: center;
            opacity: 0;
            transform: translateY(-20px);
            transition: all 0.5s cubic-bezier(0.19, 1, 0.22, 1);
            pointer-events: auto;
        }

        .rd-toast.show {
            opacity: 1;
            transform: translateY(0);
        }

        .rd-toast-error {
            border-left: 3px solid #d93025;
        }

        .rd-toast-success {
            border-left: 3px solid #1e8e3e;
        }
        .control-btn.btn-primary-set { background: #002e7a; color: white; }
        
        .preview-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(100px, 1fr)); gap: 10px; margin-top: 20px; padding: 15px; background: #f9f9f9; border-radius: 8px; border: 1px dashed #ccc; display: none; }
        .preview-item { position: relative; aspect-ratio: 1; border-radius: 4px; overflow: hidden; border: 1px solid #ddd; }
        .preview-item img { width: 100%; height: 100%; object-fit: cover; }
        .preview-tag { position: absolute; bottom: 0; left: 0; right: 0; background: rgba(0,0,0,0.6); color: white; font-size: 8px; padding: 2px; text-align: center; }
        .upload-zone { border: 2px dashed #ccc; padding: 40px; border-radius: 8px; text-align: center; cursor: pointer; transition: all 0.3s; background: #fafafa; }
        .upload-zone:hover { border-color: #1a1a1a; background: #f5f5f5; }
        .upload-icon { font-size: 48px; margin-bottom: 15px; }
        .table-card { background: white; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); overflow: hidden; margin-top: 30px; }
        .table-header { padding: 25px 30px; border-bottom: 1px solid #e0e0e0; display: flex; justify-content: space-between; align-items: center; }
        .table-header h3 { font-size: 20px; font-weight: 500; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #fafafa; padding: 15px 30px; text-align: left; font-size: 12px; text-transform: uppercase; color: #666; font-weight: 500; letter-spacing: 0.5px; }
        td { padding: 18px 30px; border-top: 1px solid #f0f0f0; font-size: 14px; }
        tr:hover { background: #fafafa; }
        .product-img { width: 50px; height: 50px; object-fit: cover; border-radius: 4px; border: 1px solid #eee; }
        .image-item-fading { opacity: 0.3; pointer-events: none; transition: opacity 0.3s; }
        .size-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
        .size-input { display: flex; align-items: center; gap: 15px; background: #fafafa; padding: 15px; border-radius: 6px; border: 1px solid #eee; }
        .size-input label { min-width: 50px; font-weight: 600; font-size: 16px; }
        .size-input input { font-size: 16px; padding: 10px; }
        .current-size-badge { background: #f0f0f0; padding: 12px 20px; border-radius: 6px; font-size: 15px; border: 1px solid #ddd; }
    </style>
</head>
<body>
    <div class="admin-container">
        <aside class="sidebar">
            <div class="sidebar-brand">
                <h1><?php echo BRAND_NAME; ?> Admin</h1>
            </div>
            <nav class="sidebar-nav">
                <a href="dashboard.php">Dashboard</a>
                <a href="analytics.php">Analytics</a>
                <a href="products.php" class="active">Products</a>
                <a href="inventory.php">Inventory</a>
                <a href="orders.php">Orders</a>
                <a href="returns.php">Returns <?php if($pending_returns > 0) echo "($pending_returns)"; ?></a>
                <a href="reviews.php">Reviews</a>
                <a href="newsletter.php">Newsletter</a>
                <a href="contacts.php">Messages <?php if($unread_contacts_count > 0) echo "($unread_contacts_count)"; ?></a>
                
                <a href="users.php">Users</a>
                <a href="categories.php">Categories</a>
                <a href="lookbook.php">Lookbook</a>
                <a href="hero.php">Hero Image</a>
                <a href="settings.php">Site Settings</a>
                <div class="sidebar-divider"></div>
                <a href="../index.php">View Store</a>
                <a href="../logout.php">Logout</a>
            </nav>
        </aside>

        <main class="main-content">
            <div class="page-header">
                <h2><?php echo $edit_product ? 'Edit Product' : 'Products Management'; ?></h2>
                <?php if ($edit_product): ?>
                    <a href="products.php" class="btn btn-secondary">← Back to Products</a>
                <?php else: ?>
                    <a href="products.php?edit=new" class="btn">+ Add New Product</a>
                <?php endif; ?>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <?php if (isset($_GET['edit'])): ?>
                <!-- Product Form -->
                <div class="form-card">
                    <h3><?php echo $edit_product ? 'Edit Product Details' : 'Add New Product'; ?></h3>
                    <form method="POST">
                        <?php if ($edit_product): ?>
                            <input type="hidden" name="product_id" value="<?php echo $edit_product['id']; ?>">
                        <?php endif; ?>

                        <div class="form-group">
                            <label for="name">Product Name *</label>
                            <input type="text" id="name" name="name" value="<?php echo $edit_product ? htmlspecialchars($edit_product['name']) : ''; ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="description">Description *</label>
                            <textarea id="description" name="description" required><?php echo $edit_product ? htmlspecialchars($edit_product['description']) : ''; ?></textarea>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="price">Price (₹) *</label>
                                <input type="number" id="price" name="price" step="0.01" value="<?php echo $edit_product ? $edit_product['price'] : ''; ?>" required>
                            </div>

                            <div class="form-group">
                                <label for="stock">Stock *</label>
                                <input type="number" id="stock" name="stock" value="<?php echo $edit_product ? $edit_product['stock'] : ''; ?>" required>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="category">Category *</label>
                                <input type="text" id="category" name="category" value="<?php echo $edit_product ? htmlspecialchars($edit_product['category']) : ''; ?>" required>
                            </div>

                            <div class="form-group">
                                <label for="sku">SKU *</label>
                                <input type="text" id="sku" name="sku" value="<?php echo $edit_product ? htmlspecialchars($edit_product['sku']) : ''; ?>" required>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="hsn_code">HSN Code *</label>
                                <input type="text" id="hsn_code" name="hsn_code" value="<?php echo $edit_product ? htmlspecialchars($edit_product['hsn_code'] ?? '') : ''; ?>" required placeholder="e.g. 6109">
                            </div>

                            <div class="form-group">
                                <label for="gst_rate">GST Rate (%) *</label>
                                <select id="gst_rate" name="gst_rate" required>
                                    <option value="5" <?php echo ($edit_product && ($edit_product['gst_rate'] ?? 5) == 5) ? 'selected' : ''; ?>>5%</option>
                                    <option value="12" <?php echo ($edit_product && ($edit_product['gst_rate'] ?? 5) == 12) ? 'selected' : ''; ?>>12%</option>
                                    <option value="18" <?php echo ($edit_product && ($edit_product['gst_rate'] ?? 5) == 18) ? 'selected' : ''; ?>>18%</option>
                                    <option value="28" <?php echo ($edit_product && ($edit_product['gst_rate'] ?? 5) == 28) ? 'selected' : ''; ?>>28%</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="weight_grams">Product Weight (in grams) *</label>
                            <input type="number" id="weight_grams" name="weight_grams" value="<?php echo $edit_product ? ($edit_product['weight_grams'] ?? 500) : '500'; ?>" required>
                            <p style="font-size: 11px; color: #777; margin-top: 4px;">Important for Logistics: Total order weight is used to calculate shipping rates via Shiprocket. (e.g., 500 = 0.5kg)</p>
                        </div>

                        <div style="margin: 30px 0 20px; padding-top: 20px; border-top: 1px solid #e0e0e0;">
                            <h4 style="font-size: 16px; font-weight: 600; color: #333; margin-bottom: 5px;">Product Drawer Content</h4>
                            <p style="font-size: 13px; color: #666; margin-bottom: 20px;">The following fields will be displayed in the "Details" side drawer on the product page.</p>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="material">Material</label>
                                    <input type="text" id="material" name="material" value="<?php echo htmlspecialchars($edit_product['material'] ?? ''); ?>" placeholder="e.g. 100% Cotton">
                                </div>

                                <div class="form-group">
                                    <label for="fit">Fit</label>
                                    <input type="text" id="fit" name="fit" value="<?php echo htmlspecialchars($edit_product['fit'] ?? ''); ?>" placeholder="e.g. Oversized Fit">
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="color">Color</label>
                                <input type="text" id="color" name="color" value="<?php echo htmlspecialchars($edit_product['color'] ?? ''); ?>" placeholder="e.g. Midnight Blue">
                            </div>

                            <div class="form-group">
                                <label for="drawer_details">Details for drawer (Optional)</label>
                                <textarea id="drawer_details" name="drawer_details" placeholder="Write additional details for the right drawer..."><?php echo htmlspecialchars($edit_product['drawer_details'] ?? ''); ?></textarea>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="size_scheme">Size Scheme *</label>
                            <select id="size_scheme" name="size_scheme" required onchange="<?php echo $edit_product ? 'this.form.submit()' : ''; ?>">
                                <option value="alpha" <?php echo ($edit_product && ($edit_product['size_scheme'] ?? 'alpha') == 'alpha') ? 'selected' : ''; ?>>Alpha (XS, S, M, L, XL, XXL)</option>
                                <option value="numeric" <?php echo ($edit_product && ($edit_product['size_scheme'] ?? 'alpha') == 'numeric') ? 'selected' : ''; ?>>Numeric (30, 32, 34, 36, 38, 40)</option>
                            </select>
                            <small style="color: #666; margin-top: 5px; display: block;">Select the sizing standard for this product. <?php echo !$edit_product ? 'You can configure specific stock after adding the product.' : ''; ?></small>
                        </div>

                        <button type="submit" class="btn"><?php echo $edit_product ? 'Update Product' : 'Add Product'; ?></button>
                    </form>
                </div>

                <?php if ($edit_product): ?>
                    <!-- Image Gallery -->
                    <div class="form-card">
                        <h3>Product Images</h3>
                        
                        <?php if (!empty($product_images)): ?>
                            <div style="margin-bottom: 15px; display: flex; justify-content: space-between; align-items: center;">
                                <div style="font-size: 13px; color: #666;">Drag images to reorder them</div>
                                <div id="save-indicator" style="font-size: 13px; color: #002e7a; font-weight: 600; display: none;">Saving order...</div>
                            </div>
                            <div class="image-grid" id="sortable-grid">
                                <?php foreach ($product_images as $index => $img): 
                                    $display_path = (strpos($img['image_path'], 'uploads/') === 0) ? '../' . $img['image_path'] : $img['image_path'];
                                ?>
                                    <div class="image-item <?php echo $img['is_primary'] ? 'primary' : ''; ?>" 
                                         id="image-container-<?php echo $img['id']; ?>" 
                                         draggable="true" 
                                         data-id="<?php echo $img['id']; ?>">
                                        <img src="<?php echo htmlspecialchars($display_path); ?>" alt="Product Image" draggable="false">
                                        <?php if ($img['is_primary']): ?>
                                            <span class="image-badge">★ Primary</span>
                                        <?php endif; ?>
                                        
                                        <div class="image-controls">
                                            <button type="button" class="control-btn btn-delete" onclick="deleteImageAjax(<?php echo $img['id']; ?>)">✕ Remove</button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST" enctype="multipart/form-data" style="margin-top: 25px;">
                            <input type="hidden" name="product_id" value="<?php echo $edit_product['id']; ?>">
                            <input type="hidden" name="upload_images" value="1">
                            
                            <div class="upload-zone" onclick="document.getElementById('product_images').click();">
                                <input type="file" id="product_images" name="product_images[]" accept="image/*" multiple style="display: none;" onchange="handleImagePreview(this)">
                                <div class="upload-icon">📸</div>
                                <div style="font-size: 16px; margin-bottom: 8px;">Click to upload images</div>
                                <div style="font-size: 13px; color: #999;">JPG, PNG, GIF, WebP (Max 10MB each)</div>
                            </div>
                            
                            <div id="preview-grid" class="preview-grid"></div>
                            
                            <button type="submit" class="btn" style="margin-top: 15px; width: 100%;">Upload Selected Images</button>
                        </form>
                    </div>

                    <!-- Size Management -->
                    <div class="form-card" id="sizes-stock">
                        <h3>Size & Stock Management</h3>
                        <form method="POST">
                            <input type="hidden" name="product_id" value="<?php echo $edit_product['id']; ?>">
                            <input type="hidden" name="manage_sizes" value="1">
                            
                            <div class="size-grid">
                                <?php 
                                $current_scheme = ($edit_product['size_scheme'] ?? 'alpha');
                                $available_sizes = ($current_scheme == 'numeric') 
                                    ? ['30', '32', '34', '36', '38', '40'] 
                                    : ['XS', 'S', 'M', 'L', 'XL', 'XXL'];
                                
                                foreach ($available_sizes as $size): 
                                ?>
                                    <div class="size-input">
                                        <label><?php echo $size; ?>:</label>
                                        <input type="number" name="sizes[<?php echo $size; ?>]" 
                                               value="<?php echo isset($product_sizes[$size]) ? $product_sizes[$size] : ''; ?>" 
                                               placeholder="Stock" min="0" style="flex: 1;">
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <button type="submit" class="btn" style="margin-top: 20px;">Update Sizes</button>
                        </form>

                        <?php if (count($product_sizes) > 0): ?>
                            <div style="margin-top: 25px; padding-top: 25px; border-top: 1px solid #e0e0e0;">
                                <h4 style="margin-bottom: 15px; font-size: 18px;">Current Stock Status:</h4>
                                <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                                    <?php foreach ($product_sizes as $size => $stock): ?>
                                        <div class="current-size-badge">
                                            <strong><?php echo htmlspecialchars($size); ?>:</strong> <?php echo $stock; ?> in stock
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Size Chart Management -->
                    <div class="form-card" id="size-chart-section">
                        <h3>Tabular Size Chart</h3>
                        <div style="margin-bottom: 20px; font-size: 14px; color: #666;">
                            Create a dynamic size chart. Add rows for measurements (e.g., Length, Chest) and columns for sizes.
                        </div>
                        
                        <div class="size-chart-builder-controls" style="margin-bottom: 15px; display: flex; gap: 10px;">
                            <button type="button" class="btn btn-secondary btn-small" id="add-sc-col">Add Size Column</button>
                            <button type="button" class="btn btn-secondary btn-small" id="add-sc-row">Add Measurement Row</button>
                            <?php if (!empty($edit_product['size_chart'])): ?>
                            <a href="products.php?clear_size_chart=<?php echo $edit_product['id']; ?>" class="btn btn-danger btn-small" onclick="return confirm('Clear the entire size chart?');" style="margin-left: auto;">Clear Chart</a>
                            <?php endif; ?>
                        </div>
                        
                        <div style="overflow-x: auto; margin-bottom: 20px;">
                            <table id="size-chart-builder" class="size-chart-table" style="width: 100%; border-collapse: collapse; min-width: 500px;">
                                <thead>
                                    <tr>
                                        <!-- Columns will be injected here -->
                                    </tr>
                                </thead>
                                <tbody>
                                    <!-- Rows will be injected here -->
                                </tbody>
                            </table>
                        </div>

                        <form method="POST" id="size-chart-form">
                            <input type="hidden" name="product_id" value="<?php echo $edit_product['id']; ?>">
                            <input type="hidden" name="save_size_chart" value="1">
                            <input type="hidden" name="size_chart_data" id="size_chart_data">
                            
                            <button type="button" class="btn" id="save-size-chart-btn" style="width: 100%;">Save Size Chart</button>
                        </form>
                        
                        <?php 
                        // Load existing JSON data safely
                        $existing_chart_json = 'null';
                        if (!empty($edit_product['size_chart'])) {
                            // Quick check if it's valid JSON
                            json_decode($edit_product['size_chart']);
                            if (json_last_error() === JSON_ERROR_NONE) {
                                $existing_chart_json = $edit_product['size_chart'];
                            }
                        }
                        ?>
                        <script>
                        document.addEventListener('DOMContentLoaded', function() {
                            const scTable = document.getElementById('size-chart-builder');
                            const theadTr = scTable.querySelector('thead tr');
                            const tbody = scTable.querySelector('tbody');
                            const existingData = <?php echo $existing_chart_json; ?>;
                            
                            let columns = ['S', 'M', 'L'];
                            let rows = [
                                { label: 'Length', values: ['', '', ''] },
                                { label: 'Chest', values: ['', '', ''] }
                            ];
                            
                            if (existingData && existingData.columns && existingData.rows) {
                                columns = existingData.columns;
                                rows = existingData.rows;
                            }
                            
                            function renderTable() {
                                // Header
                                let thHtml = '<th style="border: 1px solid #ddd; padding: 10px; background: #fafafa; border-radius: 6px 0 0 0;">Measurement</th>';
                                columns.forEach((col, cIdx) => {
                                    thHtml += `<th style="border: 1px solid #ddd; padding: 10px; background: #fafafa; position: relative; min-width: 100px;">
                                        <input type="text" value="${col}" onchange="updateCol(${cIdx}, this.value)" style="width: 75%; padding: 5px; border: 1px solid #ccc; border-radius: 4px;" placeholder="Size">
                                        <button type="button" onclick="removeCol(${cIdx})" style="position: absolute; right: 5px; top: 12px; background: #ffebee; border: none; color: #c62828; width: 20px; height: 20px; border-radius: 50%; cursor: pointer; display: flex; align-items: center; justify-content: center; font-size: 14px;">&times;</button>
                                    </th>`;
                                });
                                theadTr.innerHTML = thHtml;
                                
                                // Body
                                let tbHtml = '';
                                rows.forEach((row, rIdx) => {
                                    tbHtml += `<tr>
                                        <td style="border: 1px solid #ddd; padding: 10px; position: relative;">
                                            <input type="text" value="${row.label}" onchange="updateRowLabel(${rIdx}, this.value)" style="width: 85%; padding: 5px; border: 1px solid #ccc; border-radius: 4px;" placeholder="E.g. Waist">
                                            <button type="button" onclick="removeRow(${rIdx})" style="position: absolute; right: 8px; top: 12px; background: #ffebee; border: none; color: #c62828; width: 20px; height: 20px; border-radius: 50%; cursor: pointer; display: flex; align-items: center; justify-content: center; font-size: 14px;">&times;</button>
                                        </td>`;
                                    columns.forEach((col, cIdx) => {
                                        let cellVal = row.values[cIdx] !== undefined ? row.values[cIdx] : '';
                                        tbHtml += `<td style="border: 1px solid #ddd; padding: 10px;">
                                            <input type="text" value="${cellVal}" onchange="updateCell(${rIdx}, ${cIdx}, this.value)" style="width: 100%; padding: 5px; border: 1px solid #ccc; border-radius: 4px;">
                                        </td>`;
                                    });
                                    tbHtml += '</tr>';
                                });
                                tbody.innerHTML = tbHtml;
                            }
                            
                            window.updateCol = function(idx, val) { columns[idx] = val; };
                            window.updateRowLabel = function(idx, val) { rows[idx].label = val; };
                            window.updateCell = function(rIdx, cIdx, val) { 
                                if (!rows[rIdx].values) rows[rIdx].values = [];
                                rows[rIdx].values[cIdx] = val; 
                            };
                            
                            window.removeCol = function(idx) {
                                columns.splice(idx, 1);
                                rows.forEach(row => row.values.splice(idx, 1));
                                renderTable();
                            };
                            
                            window.removeRow = function(idx) {
                                rows.splice(idx, 1);
                                renderTable();
                            };
                            
                            document.getElementById('add-sc-col').addEventListener('click', function() {
                                columns.push('New');
                                rows.forEach(row => row.values.push(''));
                                renderTable();
                            });
                            
                            document.getElementById('add-sc-row').addEventListener('click', function() {
                                rows.push({ label: 'New', values: new Array(columns.length).fill('') });
                                renderTable();
                            });
                            
                            document.getElementById('save-size-chart-btn').addEventListener('click', function() {
                                const data = { columns: columns, rows: rows };
                                document.getElementById('size_chart_data').value = JSON.stringify(data);
                                document.getElementById('size-chart-form').submit();
                            });
                            
                            renderTable();
                        });
                        </script>
                    </div>
                <?php endif; ?>

            <?php else: ?>
                <!-- Products List -->
                <div class="table-card">
                    <div class="table-header">
                        <h3>All Products</h3>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Image</th>
                                <th>Name</th>
                                <th>Category</th>
                                <th>Price</th>
                                <th>Stock</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($products_result->num_rows > 0): ?>
                                <?php while ($product = $products_result->fetch_assoc()): ?>
                                    <?php
                                    $img_query = "SELECT image_path FROM product_images WHERE product_id = ? AND is_primary = 1 LIMIT 1";
                                    $img_stmt = $conn->prepare($img_query);
                                    $img_stmt->bind_param("i", $product['id']);
                                    $img_stmt->execute();
                                    $img_result = $img_stmt->get_result();
                                    $product_img = $img_result->num_rows > 0 ? $img_result->fetch_assoc()['image_path'] : '';
                                    if ($product_img && strpos($product_img, 'uploads/') === 0) {
                                        $product_img = '../' . $product_img;
                                    }
                                    ?>
                                    <tr>
                                        <td>
                                            <?php if ($product_img): ?>
                                                <img src="<?php echo htmlspecialchars($product_img); ?>" alt="Product" class="product-img">
                                            <?php else: ?>
                                                <div class="product-img" style="background: #f5f5f5; display: flex; align-items: center; justify-content: center; color: #999;">No Image</div>
                                            <?php endif; ?>
                                        </td>
                                        <td style="font-weight: 500;"><?php echo htmlspecialchars($product['name']); ?></td>
                                        <td><?php echo htmlspecialchars($product['category']); ?></td>
                                        <td style="font-weight: 500;">₹<?php echo number_format($product['price'], 0); ?></td>
                                        <td><?php echo $product['stock']; ?></td>
                                        <td>
                                            <div style="display: flex; gap: 8px;">
                                                <a href="products.php?edit=<?php echo $product['id']; ?>" class="btn btn-secondary btn-small">Edit</a>
                                                <a href="products.php?delete=<?php echo $product['id']; ?>" class="btn btn-danger btn-small" onclick="return confirm('Delete this product?');">Delete</a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" style="text-align: center; padding: 40px; color: #999;">No products yet. Add your first product!</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </main>
    </div>
    <script>
    // Drag and Drop Logic
    const grid = document.getElementById('sortable-grid');
    let draggedItem = null;

    if (grid) {
        grid.addEventListener('dragstart', (e) => {
            draggedItem = e.target.closest('.image-item');
            draggedItem.classList.add('dragging');
            e.dataTransfer.effectAllowed = 'move';
        });

        grid.addEventListener('dragend', (e) => {
            draggedItem.classList.remove('dragging');
            const items = grid.querySelectorAll('.image-item');
            items.forEach(item => item.classList.remove('drag-over'));
            
            const imageIds = Array.from(items).map(item => item.dataset.id);
            saveNewOrder(imageIds);
        });

        grid.addEventListener('dragover', (e) => {
            e.preventDefault();
            const target = e.target.closest('.image-item');
            if (target && target !== draggedItem) {
                target.classList.add('drag-over');
                const rect = target.getBoundingClientRect();
                const next = (e.clientX - rect.left) > (rect.width / 2);
                grid.insertBefore(draggedItem, next ? target.nextSibling : target);
            }
        });

        grid.addEventListener('dragleave', (e) => {
            const target = e.target.closest('.image-item');
            if (target) target.classList.remove('drag-over');
        });
    }

    function saveNewOrder(imageIds) {
        // Update Primary Badge visually
        const items = grid.querySelectorAll('.image-item');
        items.forEach((item, index) => {
            let badge = item.querySelector('.image-badge');
            if (index === 0) {
                item.classList.add('primary');
                if (!badge) {
                    badge = document.createElement('span');
                    badge.className = 'image-badge';
                    badge.innerText = '★ Primary';
                    item.prepend(badge);
                }
            } else {
                item.classList.remove('primary');
                if (badge) badge.remove();
            }
        });

        const indicator = document.getElementById('save-indicator');
        if (indicator) {
            indicator.style.display = 'block';
            indicator.innerText = 'Saving order...';
        }

        const formData = new FormData();
        formData.append('save_order', '1');
        formData.append('product_id', '<?php echo $edit_product['id'] ?? 0; ?>');
        imageIds.forEach(id => formData.append('image_ids[]', id));

        fetch('products.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (indicator) {
                indicator.innerText = 'Order saved!';
                setTimeout(() => {
                    indicator.style.display = 'none';
                    indicator.innerText = 'Saving order...';
                }, 2000);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            if (indicator) indicator.style.display = 'none';
        });
    }
    
    function handleImagePreview(input) {
        const grid = document.getElementById('preview-grid');
        grid.innerHTML = '';
        grid.style.display = input.files.length > 0 ? 'grid' : 'none';
        
        if (input.files) {
            Array.from(input.files).forEach(file => {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const div = document.createElement('div');
                    div.className = 'preview-item';
                    div.innerHTML = `
                        <img src="${e.target.result}" alt="Preview">
                        <div class="preview-tag">${(file.size / 1024 / 1024).toFixed(1)}MB</div>
                    `;
                    grid.appendChild(div);
                }
                reader.readAsDataURL(file);
            });
        }
    }
    
    function deleteImageAjax(imageId) {
        if (!confirm('Are you sure you want to delete this image?')) return;
        
        const container = document.getElementById('image-container-' + imageId);
        if (container) container.classList.add('image-item-fading');
        
        fetch(`products.php?delete_image=${imageId}&ajax=1`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    if (container) {
                        container.style.transform = 'scale(0.8)';
                        container.style.opacity = '0';
                        setTimeout(() => container.remove(), 300);
                    }
                    showToast('Image deleted successfully', 'success');
                } else {
                    showToast('Error: ' + data.message);
                    if (container) container.classList.remove('image-item-fading');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('An error occurred while deleting the image.');
                if (container) container.classList.remove('image-item-fading');
            });
    }

    // Elegant Toast System
    window.showToast = function(message, type = 'error') {
        let container = document.querySelector('.rd-toast-container');
        if (!container) {
            container = document.createElement('div');
            container.className = 'rd-toast-container';
            document.body.appendChild(container);
        }
        
        const toast = document.createElement('div');
        toast.className = `rd-toast rd-toast-${type}`;
        toast.textContent = message;
        
        container.appendChild(toast);
        
        // Trigger reflow for animation
        setTimeout(() => toast.classList.add('show'), 10);
        
        // Remove after delay
        setTimeout(() => {
            toast.classList.remove('show');
            setTimeout(() => toast.remove(), 500);
        }, 4000);
    };


    </script>
</body>
</html>
