<?php
require 'includes/db.php';

$orderId = $argv[1] ?? die("No order ID provided");
$conn = getDatabaseConnection();

// Create final upload directory if it doesn't exist
$finalUploadDir = "uploads/orders/$orderId/";
if (!file_exists($finalUploadDir)) {
    mkdir($finalUploadDir, 0777, true);
}

// Process profile images
$items = $conn->query("SELECT item_id, image, temp_image_path FROM order_items 
                      WHERE order_id = $orderId AND temp_image_path IS NOT NULL");

while ($item = $items->fetch_assoc()) {
    if (file_exists($item['temp_image_path'])) {
        // Process image with Imagick (faster than GD)
        try {
            $imagick = new Imagick($item['temp_image_path']);
            
            // Optimize image
            $imagick->setImageCompressionQuality(85);
            $imagick->stripImage(); // Remove metadata
            
            // Resize if too large (optional)
            if ($imagick->getImageWidth() > 2000 || $imagick->getImageHeight() > 2000) {
                $imagick->resizeImage(2000, 2000, Imagick::FILTER_LANCZOS, 1, true);
            }
            
            // Save to final location
            $imagick->writeImage($item['image']);
            $imagick->destroy();
            
            // Update database
            $conn->query("UPDATE order_items SET temp_image_path = NULL WHERE item_id = {$item['item_id']}");
            
            // Delete temp file
            unlink($item['temp_image_path']);
            
        } catch (Exception $e) {
            error_log("Failed to process image for item {$item['item_id']}: " . $e->getMessage());
        }
    }
}

// Process drawings
$drawings = $conn->query("SELECT id, description_image FROM description_items 
                         WHERE item_id IN (SELECT item_id FROM order_items WHERE order_id = $orderId)");

while ($drawing = $drawings->fetch_assoc()) {
    $tempPath = str_replace('/orders/', '/tmp/', $drawing['description_image']);
    if (file_exists($tempPath)) {
        rename($tempPath, $drawing['description_image']);
    }
}

// Process photos
$photos = $conn->query("SELECT photo_id, photo_path, temp_photo_path FROM photos 
                        WHERE item_id IN (SELECT item_id FROM order_items WHERE order_id = $orderId)");

while ($photo = $photos->fetch_assoc()) {
    if (file_exists($photo['temp_photo_path'])) {
        try {
            $imagick = new Imagick($photo['temp_photo_path']);
            $imagick->setImageCompressionQuality(85);
            $imagick->stripImage();
            $imagick->writeImage($photo['photo_path']);
            $imagick->destroy();
            
            $conn->query("UPDATE photos SET temp_photo_path = NULL WHERE photo_id = {$photo['photo_id']}");
            unlink($photo['temp_photo_path']);
            
        } catch (Exception $e) {
            error_log("Failed to process photo {$photo['photo_id']}: " . $e->getMessage());
        }
    }
}

// Clean up temp directory if empty
$tempDir = "uploads/tmp/$orderId/";
if (file_exists($tempDir) && count(glob("$tempDir/*")) === 0) {
    rmdir($tempDir);
}