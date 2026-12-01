<?php
include 'includes/db.php';
session_start();

header('Content-Type: application/json');

$response = ['success' => false, 'message' => ''];

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }

    $photoId = intval($_POST['photo_id'] ?? 0);
    if ($photoId <= 0) {
        throw new Exception('Invalid photo ID');
    }

    // Get photo path first
    $photoQuery = $conn->query("SELECT photo_path FROM photos WHERE photo_id = $photoId");
    if ($photoQuery->num_rows === 0) {
        throw new Exception('Photo not found');
    }
    $photo = $photoQuery->fetch_assoc();
    $photoPath = $photo['photo_path'];

    // Delete from database
    if (!$conn->query("DELETE FROM photos WHERE photo_id = $photoId")) {
        throw new Exception('Failed to delete photo record');
    }

    // Delete file
    if (file_exists($photoPath)) {
        if (!unlink($photoPath)) {
            throw new Exception('Failed to delete photo file');
        }
    }

    $response['success'] = true;
    $response['message'] = 'Photo deleted successfully';

} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
?>