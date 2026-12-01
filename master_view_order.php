<?php
// Enable error reporting for debugging (remove in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

include 'includes/db.php';

session_start();

// Get order items (particulars)
// Only fetch items that are not completed if requested via AJAX
if (
    isset($_GET['ajax']) && $_GET['ajax'] === 'not_completed' &&
    isset($_GET['order_id']) && is_numeric($_GET['order_id'])
) {
    // Prevent any whitespace or output before JSON
    while (ob_get_level()) { ob_end_clean(); }
    header('Content-Type: application/json');
    $orderIdAjax = intval($_GET['order_id']);
    $itemsQuery = $conn->query("
        SELECT item_id, item_name, status 
        FROM order_items 
        WHERE order_id = $orderIdAjax AND (status IS NULL OR status != 'completed')
        ORDER BY item_id
    ");
    $items = [];
    while ($item = $itemsQuery->fetch_assoc()) {
        $items[] = $item;
    }
    echo json_encode(['items' => $items]);
    exit;
}



include 'includes/header.php';

// Check if order ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Invalid order ID");
}

$orderId = intval($_GET['id']);

// Function to format date
function formatDate($dateString) {
    if ($dateString === null || $dateString === '') {
        return 'Not set';
    }
    return date('d M Y', strtotime($dateString));
}

// Function to format currency
function formatCurrency($amount) {
    if ($amount === null || $amount === '') {
        return '₹0.00';
    }
    return '₹' . number_format(floatval($amount), 2);
}

// Get order details
$orderQuery = $conn->query("
    SELECT o.*, 
           c.customer_name, c.mobile, c.whatsapp_number, c.address,
           s.store_name, s.store_code,
           u1.name as order_taken_by_name,
           u2.name as assigned_master_name
    FROM orders o
    JOIN customers c ON o.customer_id = c.customer_id
    JOIN stores s ON o.store_id = s.store_id
    LEFT JOIN users u1 ON o.order_taken_by = u1.id
    LEFT JOIN users u2 ON o.assigned_master = u2.id
    WHERE o.order_id = $orderId
");

if (!$orderQuery || $orderQuery->num_rows === 0) {
    die("Order not found");
}

$order = $orderQuery->fetch_assoc();



$itemsQuery = $conn->query("
    SELECT * FROM order_items 
    WHERE order_id = $orderId
    ORDER BY item_id
");

$items = [];
while ($item = $itemsQuery->fetch_assoc()) {
    // Get measurements for each item
    $measurementsQuery = $conn->query("
        SELECT * FROM measurements 
        WHERE item_id = {$item['item_id']}
    ");
    
    $measurements = [];
    while ($measurement = $measurementsQuery->fetch_assoc()) {
        $measurements[$measurement['measurement_name']] = $measurement['measurement_value'];
    }
    
    $item['measurements'] = $measurements;
    
    // Get photos for each item
    $photosQuery = $conn->query("
        SELECT photo_id, photo_path FROM photos 
        WHERE item_id = {$item['item_id']}
    ");
    
    $photos = [];
    while ($photo = $photosQuery->fetch_assoc()) {
        $photos[] = $photo;
    }
    
    $item['photos'] = $photos;
    
    // Get description items (drawings) for each item
    $descriptionItemsQuery = $conn->query("
        SELECT * FROM description_items 
        WHERE item_id = {$item['item_id']}
    ");
    
    $descriptionItems = [];
    while ($descItem = $descriptionItemsQuery->fetch_assoc()) {
        $descriptionItems[] = $descItem;
    }
    
    $item['description_items'] = $descriptionItems;
    
    $items[] = $item;
}



?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order #<?php echo htmlspecialchars($order['order_number']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<style>
:root {
    --primary: #4f46e5;
    --primary-light: #6366f1;
    --primary-dark: #4338ca;
    --success: #10b981;
    --warning: #f59e0b;
    --danger: #ef4444;
    --gray-100: #f3f4f6;
    --gray-200: #e5e7eb;
    --gray-500: #6b7280;
    --gray-700: #374151;
    --gray-900: #111827;
}

body {
    font-family: 'Inter', sans-serif;
    background-color: var(--gray-100);
    color: var(--gray-900);
}

.order-header {
    background: white;
    border-radius: 0.5rem;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
    padding: 1.5rem;
    margin-bottom: 1.5rem;
}

.order-title {
    font-size: 1.5rem;
    font-weight: 600;
    color: var(--gray-900);
    margin-bottom: 0.5rem;
}

.order-subtitle {
    color: var(--gray-500);
    font-size: 0.9rem;
    margin-bottom: 1.5rem;
}

.info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    gap: 1rem;
}

.info-card {
    background: white;
    border-radius: 0.5rem;
    padding: 1rem;
    box-shadow: 0 1px 2px rgba(0,0,0,0.05);
}

.info-label {
    font-size: 0.75rem;
    color: var(--gray-500);
    text-transform: uppercase;
    letter-spacing: 0.05em;
    margin-bottom: 0.25rem;
}

.info-value {
    font-weight: 600;
    font-size: 1rem;
}

.status-badge {
    display: inline-block;
    padding: 0.35rem 0.75rem;
    border-radius: 9999px;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: capitalize;
}

.status-pending {
    background-color: #fef3c7;
    color: #92400e;
}

.status-completed {
    background-color: #d1fae5;
    color: #065f46;
}

.status-cancelled {
    background-color: #fee2e2;
    color: #991b1b;
}

.item-card {
    border: none;
    border-radius: 0.5rem;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
    margin-bottom: 1rem;
    overflow: hidden;
}

.item-card-header {
    background-color: white;
    padding: 1rem 1.5rem;
    border-bottom: 1px solid var(--gray-200);
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.item-name {
    font-weight: 600;
    font-size: 1.1rem;
    margin-bottom: 0.25rem;
}

.item-type {
    font-size: 0.75rem;
    color: var(--gray-500);
    background: var(--gray-100);
    padding: 0.25rem 0.5rem;
    border-radius: 0.25rem;
}

.item-price {
    font-weight: 600;
    color: var(--primary-dark);
}

.item-card-body {
    padding: 1.5rem;
    background-color: white;
}

.item-description {
    color: var(--gray-700);
    margin-bottom: 1.5rem;
    font-size: 0.95rem;
    line-height: 1.7;
    padding: 1rem;
    background-color: var(--gray-100);
    border-radius: 0.5rem;
    border-left: 3px solid var(--primary-light);
}

.photos-container {
    display: flex;
    flex-wrap: wrap;
    gap: 0.75rem;
    margin-top: 1.5rem;
}

.photo-thumbnail {
    width: 150px;
    height: auto;
    object-fit: cover;
    border-radius: 0.375rem;
    cursor: pointer;
    transition: transform 0.2s;
    border: 1px solid var(--gray-200);
}

.photo-thumbnail:hover {
    transform: scale(1.05);
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
}

.progress-container {
    margin-bottom: 1.5rem;
}

.progress-label {
    display: flex;
    justify-content: space-between;
    margin-bottom: 0.5rem;
    font-size: 0.875rem;
}

.progress {
    height: 8px;
    border-radius: 4px;
}

.progress-bar {
    background-color: var(--primary);
}

/* Three column layout */
.items-container {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.items-list-column {
    flex: 0 0 auto;
    height: auto;
    max-height: 300px;
    overflow-y: auto;
    background: white;
    border-radius: 0.5rem;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
    padding: 1rem;
    order: 1;
}

.item-details-column {
    flex: 1;
    height: auto;
    background: white;
    border-radius: 0.5rem;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
    padding: 1.5rem;
    order: 2;
}

.item-measurements-column {
    flex: 0 0 auto;
    height: auto;
    background: white;
    border-radius: 0.5rem;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
    padding: 1.5rem;
    order: 3;
}

.measurements-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 1rem;
    margin-top: 1rem;
}

.measurement-card {
    background: var(--gray-100);
    border-radius: 0.5rem;
    padding: 1rem;
    border-left: 4px solid var(--primary-light);
    transition: all 0.2s;
}

.measurement-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}

.measurement-name {
    font-size: 0.8rem;
    color: var(--gray-500);
    margin-bottom: 0.25rem;
    display: flex;
    align-items: center;
}

.measurement-name i {
    margin-right: 0.5rem;
    color: var(--primary);
}

.measurement-value {
    font-size: 1.1rem;
    font-weight: 600;
    color: var(--gray-900);
}

.no-measurements {
    grid-column: 1 / -1;
    text-align: center;
    padding: 2rem;
    color: var(--gray-500);
    background: var(--gray-100);
    border-radius: 0.5rem;
}

.no-measurements i {
    font-size: 2rem;
    margin-bottom: 1rem;
    color: var(--gray-200);
}

.item-list-item {
    padding: 0.75rem 1rem;
    border-radius: 0.375rem;
    cursor: pointer;
    margin-bottom: 0.5rem;
    transition: all 0.2s;
    border-left: 3px solid transparent;
}

.item-list-item:hover {
    background-color: var(--gray-100);
    transform: translateX(2px);
}

.item-list-item.active {
    background-color: var(--gray-100);
    border-left: 3px solid var(--primary);
    transform: translateX(2px);
}

.item-list-name {
    font-weight: 600;
    margin-bottom: 0.25rem;
}

.item-list-meta {
    display: flex;
    justify-content: space-between;
    font-size: 0.8rem;
    color: var(--gray-500);
}

.item-details h4 {
    color: var(--primary-dark);
    margin-bottom: 1rem;
    padding-bottom: 0.5rem;
    border-bottom: 1px solid var(--gray-200);
}

.item-details h5 {
    font-size: 1rem;
    color: var(--gray-700);
    margin-bottom: 0.75rem;
}

/* Status dropdown styling */
.status-dropdown-container {
    position: relative;
    margin-bottom: 1rem;
}

.custom-select-wrapper {
    position: relative;
    width: 100%;
    max-width: 200px;
}

.custom-select {
    width: 100%;
    font-size: 0.85rem;
    padding: 6px 30px 6px 12px;
    border-radius: 6px;
    border: 1px solid var(--gray-200);
    background-color: white;
    cursor: pointer;
    appearance: none;
    -webkit-appearance: none;
    transition: all 0.2s;
}

.custom-select:hover {
    border-color: var(--primary-light);
}

.custom-select:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
    outline: none;
}

.select-icon {
    position: absolute;
    right: 10px;
    top: 50%;
    transform: translateY(-50%);
    color: var(--gray-500);
    pointer-events: none;
    font-size: 0.75rem;
}

.custom-select option {
    padding: 8px 12px;
}

.custom-select:disabled {
    opacity: 0.7;
    cursor: not-allowed;
    background-color: var(--gray-100);
}

/* Status colors */
.custom-select option[value="pending"] {
    color: var(--warning);
}

.custom-select option[value="ordered"] {
    color: var(--primary);
}

.custom-select option[value="embroidery"] {
    color: var(--primary);
}

.custom-select option[value="cutting"] {
    color: var(--danger);
}

.custom-select option[value="stitching"] {
    color: #6366f1;
}

.custom-select option[value="completed"] {
    color: var(--success);
}

/* Desktop styles (992px and up) */
@media (min-width: 992px) {
    .items-container {
        flex-direction: row;
        height: 600px;
    }
    
    .items-list-column {
        flex: 0 0 300px;
        max-height: 100%;
        order: 1;
    }
    
    .item-details-column {
        flex: 1;
        max-height: 100%;
        overflow-y: auto;
        order: 2;
    }
    
    .item-measurements-column {
        flex: 0 0 350px;
        max-height: 100%;
        overflow-y: auto;
        order: 3;
    }
}

/* Tablet styles (768px to 991px) - Fixed 3 columns */
@media (min-width: 768px) and (max-width: 991px) {
    .items-container {
        flex-direction: row;
        height: 600px;
        overflow-x: auto;
        padding-bottom: 10px;
    }
    
    .items-container > div {
        flex-shrink: 0;
    }
    
    .items-list-column {
        flex: 0 0 200px;
        max-height: 100%;
        order: 1;
    }
    
    .item-details-column {
        flex: 1;
        max-height: 100%;
        overflow-y: auto;
        order: 2;
    }
    
    .item-measurements-column {
        flex: 0 0 250px;
        max-height: 100%;
        overflow-y: auto;
        order: 3;
    }
    
    .measurements-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .photo-thumbnail {
        width: 150px;
        height: auto;
    }
    
    .item-name {
        font-size: 1rem;
    }
    
    .measurement-value {
        font-size: 1rem;
    }
}

/* Mobile styles (up to 767px) */
@media (max-width: 767px) {
    .info-grid {
        grid-template-columns: 1fr;
    }
    
    .items-container {
        flex-direction: column;
    }
    
    .items-list-column {
        max-height: 250px;
    }
    
    .item-details-column,
    .item-measurements-column {
        max-height: none;
    }
    
    .measurements-grid {
        grid-template-columns: 1fr;
    }
    
    .photo-thumbnail {
        width: 130px;
        height: auto;
    }
    
    .status-badge {
        font-size: 0.65rem;
        padding: 0.25rem 0.5rem;
    }
}

/* Notification styling */
.notification {
    position: fixed;
    top: 20px;
    right: 20px;
    padding: 1rem 1.5rem;
    border-radius: 0.5rem;
    color: white;
    font-weight: 500;
    z-index: 1000;
    animation: slideIn 0.3s ease-out;
}

.notification-success {
    background-color: var(--success);
}

.notification-error {
    background-color: var(--danger);
}

@keyframes slideIn {
    from {
        transform: translateX(100%);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}


   .order-header {
        background: white;
        border-radius: 0.5rem;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        padding: 1.5rem;
        margin-bottom: 1.5rem;
    }

    .order-title {
        font-size: 1.5rem;
        font-weight: 600;
        color: var(--gray-900);
        margin-bottom: 0.5rem;
    }

    .order-subtitle {
        color: var(--gray-500);
        font-size: 0.9rem;
        margin-bottom: 1.5rem;
    }

    .info-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
        gap: 1rem;
    }

    /* New Card Styles for Order Items */
    .order-items-card-container {
        display: flex;
        gap: 0.75rem;
        overflow-x: auto;
        padding: 1rem 0;
        margin-bottom: 2rem;
        scrollbar-width: thin;
        scrollbar-color: var(--primary-light) var(--gray-100);
    }

    .order-items-card-container::-webkit-scrollbar {
        height: 6px;
    }

    .order-items-card-container::-webkit-scrollbar-track {
        background: var(--gray-100);
        border-radius: 10px;
    }

    .order-items-card-container::-webkit-scrollbar-thumb {
        background-color: var(--primary-light);
        border-radius: 10px;
    }

    .order-item-card {
        flex: 0 0 180px;
        background: white;
        border-radius: 0.75rem;
        box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        overflow: hidden;
        transition: all 0.3s ease;
        border: 1px solid var(--gray-200);
        cursor: pointer;
    }

    .order-item-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 6px 12px rgba(0,0,0,0.1);
    }

    .order-item-card.active {
        border: 2px solid var(--primary);
        box-shadow: 0 4px 8px rgba(79, 70, 229, 0.2);
    }

    .order-item-image-container {
        height: 120px;
        overflow: hidden;
        position: relative;
        cursor: pointer;
    }

    .order-item-image {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.3s ease;
    }

    .order-item-card:hover .order-item-image {
        transform: scale(1.05);
    }

    .image-overlay {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0,0,0,0.3);
        display: flex;
        align-items: center;
        justify-content: center;
        opacity: 0;
        transition: opacity 0.3s ease;
        color: white;
        font-size: 1.2rem;
    }

    .order-item-image-container:hover .image-overlay {
        opacity: 1;
    }

    .order-item-badge {
        position: absolute;
        top: 8px;
        right: 8px;
        background: rgba(0,0,0,0.7);
        color: white;
        padding: 0.2rem 0.4rem;
        border-radius: 0.25rem;
        font-size: 0.65rem;
        font-weight: 600;
    }

    .order-item-content {
        padding: 0.75rem;
    }

    .order-item-title {
        font-weight: 600;
        margin-bottom: 0.4rem;
        color: var(--gray-900);
        font-size: 0.85rem;
        line-height: 1.2;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .order-item-meta {
        display: flex;
        justify-content: space-between;
        font-size: 0.75rem;
        color: var(--gray-500);
        margin-bottom: 0.4rem;
    }

    .order-item-type {
        background: var(--gray-100);
        padding: 0.15rem 0.3rem;
        border-radius: 0.2rem;
        font-size: 0.65rem;
    }

    .order-item-price {
        font-weight: 600;
        color: var(--primary-dark);
        font-size: 0.75rem;
    }

    .order-item-status-container {
        margin-bottom: 0.5rem;
    }

    .order-item-status {
        display: inline-block;
        padding: 0.2rem 0.4rem;
        border-radius: 0.25rem;
        font-size: 0.65rem;
        font-weight: 600;
    }

    .status-pending {
        background-color: #fef3c7;
        color: #92400e;
    }

    .status-completed {
        background-color: #d1fae5;
        color: #065f46;
    }

    .status-in-progress {
        background-color: #dbeafe;
        color: #1e40af;
    }

    .order-item-actions {
        display: flex;
        justify-content: center;
    }

    .btn-view-details {
        background-color: var(--primary);
        color: white;
        border: none;
        padding: 0.25rem 0.5rem;
        border-radius: 0.25rem;
        font-size: 0.7rem;
        transition: all 0.2s;
        width: 100%;
    }

    .btn-view-details:hover {
        background-color: var(--primary-dark);
        transform: translateY(-1px);
    }

    /* Enhanced Image Viewer Modal */
    .image-viewer-modal {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.9);
        z-index: 9999;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 2rem;
    }

    .image-viewer-content {
        position: relative;
        max-width: 90%;
        max-height: 90%;
        text-align: center;
    }

    .image-viewer-image {
        max-width: 100%;
        max-height: 80vh;
        object-fit: contain;
        border-radius: 0.5rem;
        box-shadow: 0 10px 30px rgba(0,0,0,0.5);
    }

    .image-viewer-title {
        color: white;
        font-size: 1.2rem;
        font-weight: 600;
        margin-top: 1rem;
        text-shadow: 0 2px 4px rgba(0,0,0,0.5);
    }

    .image-viewer-close {
        position: absolute;
        top: -50px;
        right: 0;
        background: rgba(255,255,255,0.2);
        border: none;
        color: white;
        width: 40px;
        height: 40px;
        border-radius: 50%;
        font-size: 1.2rem;
        cursor: pointer;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .image-viewer-close:hover {
        background: rgba(255,255,255,0.3);
        transform: scale(1.1);
    }

    /* Responsive adjustments */
    @media (max-width: 768px) {
        .order-item-card {
            flex: 0 0 150px;
        }
        
        .order-item-image-container {
            height: 100px;
        }
        
        .order-item-content {
            padding: 0.5rem;
        }
        
        .order-item-title {
            font-size: 0.8rem;
        }
        
        .order-item-meta {
            font-size: 0.7rem;
        }
        
        .btn-view-details {
            font-size: 0.65rem;
            padding: 0.2rem 0.4rem;
        }
    }

    @media (max-width: 576px) {
        .order-item-card {
            flex: 0 0 130px;
        }
        
        .order-item-image-container {
            height: 90px;
        }
        
        .order-item-content {
            padding: 0.4rem;
        }
        
        .order-item-title {
            font-size: 0.75rem;
        }
        
        .order-item-meta {
            font-size: 0.65rem;
        }
        
        .btn-view-details {
            font-size: 0.6rem;
            padding: 0.15rem 0.3rem;
        }
    }

    .order-item-card.dimmed {
        opacity: 0.6;
        filter: blur(3.5px) grayscale(40%);
        pointer-events: auto; /* Allow clicking to activate */
        transition: all 0.4s ease;
        transform: scale(0.95);
    }
    .order-item-card.dimmed:hover {
        opacity: 0.9;
        filter: blur(0px) grayscale(0%);
        transform: scale(1);
        z-index: 10;
    }
    .order-item-card.active {
        opacity: 1;
        filter: none;
        border: 2px solid var(--primary);
        box-shadow: 0 8px 16px rgba(79, 70, 229, 0.25);
        transform: scale(1.05);
        z-index: 20;
    }

    .view-image-icon {
        position: absolute;
        top: 8px;
        left: 8px;
        background: rgba(0,0,0,0.6);
        color: #fff;
        border-radius: 50%;
        width: 28px;
        height: 28px;
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 2;
        cursor: pointer;
        font-size: 1.1rem;
        transition: background 0.2s;
    }
    .view-image-icon:hover {
        background: rgba(79,70,229,0.85);
        color: #fff;
    }
</style>

</head>
<body>
    <div class="container py-4">
        <!-- Order Header -->
        <div class="order-header">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                    <h1 class="order-title">Order #<?php echo htmlspecialchars($order['order_number']); ?></h1>
                    <p class="order-subtitle">Placed on <?php echo formatDate($order['order_date']); ?></p>
                </div>
                <div>
                    <span class="badge bg-<?php 
                        $orderStatus = $order['order_status'] ?? 'pending';
                        switch(strtolower($orderStatus)) {
                            case 'completed': echo 'success'; break;
                            case 'cancelled': echo 'danger'; break;
                            case 'pending': echo 'warning'; break;
                            default: echo 'primary';
                        }
                    ?> text-capitalize">
                        <?php echo htmlspecialchars($order['order_status'] ?? 'Pending'); ?>
                    </span>
                </div>
            </div>
            
            <div class="info-grid">
                <div class="info-card">
                    <div class="info-label">Customer</div>
                    <div class="info-value"><?php echo htmlspecialchars($order['customer_name']); ?></div>
                </div>
                
                <div class="info-card">
                    <div class="info-label">Contact</div>
                    <div class="info-value">
                        <?php echo htmlspecialchars($order['mobile']); ?>
                        <?php if ($order['whatsapp_number']): ?>
                            <br><small>(WhatsApp: <?php echo htmlspecialchars($order['whatsapp_number']); ?>)</small>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="info-card">
                    <div class="info-label">Store</div>
                    <div class="info-value"><?php echo htmlspecialchars($order['store_name']); ?> (<?php echo htmlspecialchars($order['store_code']); ?>)</div>
                </div>
                
                <div class="info-card">
                    <div class="info-label">Delivery Date</div>
                    <div class="info-value"><?php echo $order['delivery_date_inhouse'] ? formatDate($order['delivery_date_inhouse']) : 'Not set'; ?></div>
                </div>
                
                <div class="info-card">
                    <div class="info-label">Order Taken By</div>
                    <div class="info-value"><?php echo htmlspecialchars($order['order_taken_by_name'] ?? 'N/A'); ?></div>
                </div>
                
                <div class="info-card">
                    <div class="info-label">Assigned Master</div>
                    <div class="info-value"><?php echo htmlspecialchars($order['assigned_master_name'] ?? 'Not assigned'); ?></div>
                </div>
            </div>
        </div>
        
        <!-- Order Items Cards -->
        <div class="order-items-card-container">
            <?php foreach ($items as $index => $item): ?>
                <?php if (($item['status'] ?? '') === 'completed') continue; // Skip completed ?>
                <div class="order-item-card <?php echo $index === 0 ? 'active' : ''; ?>" 
                     data-item-id="<?php echo $item['item_id']; ?>" onclick="showItemDetails(<?php echo $item['item_id']; ?>)">
                    <div class="order-item-image-container">
                        <!-- View Image Icon at top-left -->
                        <span class="view-image-icon" onclick="event.stopPropagation(); openImageViewer('<?php echo !empty($item['image']) ? htmlspecialchars($item['image']) : 'https://via.placeholder.com/300x200?text=No+Image'; ?>', '<?php echo htmlspecialchars($item['item_name'] ?? 'Item ' . ($index + 1)); ?>')">
                            <i class="fas fa-eye"></i>
                        </span>
                        <img src="<?php echo !empty($item['image']) ? htmlspecialchars($item['image']) : 'https://via.placeholder.com/300x200?text=No+Image'; ?>" 
                             alt="<?php echo htmlspecialchars($item['item_name']); ?>" 
                             class="order-item-image"
                             onerror="this.src='https://via.placeholder.com/300x200?text=Image+Not+Available'">
                        <div class="image-overlay">
                            <i class="fas fa-expand-alt"></i>
                        </div>
                        <!-- <span class="order-item-badge">Item <?php echo $index + 1; ?></span> -->
                    </div>
                    <div class="order-item-content">
                        <h6 class="order-item-title"><?php echo htmlspecialchars($item['item_name'] ?? 'Unnamed Item'); ?></h6>
                        <div class="order-item-meta">
                            <!-- <span class="order-item-type"><?php echo ucfirst($item['item_type'] ?? 'unknown'); ?></span> -->
                            <!-- <span class="order-item-price"><?php echo formatCurrency($item['price'] ?? 0); ?></span> -->
                        </div>
                        <!-- <div class="order-item-status-container">
                            <span class="order-item-status status-<?php echo $item['status'] ?? 'pending'; ?>">
                                <?php echo ucfirst($item['status'] ?? 'pending'); ?>
                            </span>
                        </div> -->
                        <div class="order-item-actions">
                            <button class="btn btn-sm btn-view-details" 
                                    onclick="event.stopPropagation(); showItemDetails(<?php echo $item['item_id']; ?>)">
                                <i class="fas fa-eye me-1"></i> Details
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Order Details Section (hidden by default, shown when "View Details" is clicked) -->
        <div class="card mb-4" id="orderDetailsSection" style="display: none;">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Item Details</h5>
                <button class="btn btn-sm btn-outline-secondary" onclick="hideItemDetails()">
                    <i class="fas fa-times"></i> Close
                </button>
            </div>
            <div class="card-body" id="orderDetailsContent">
                <!-- Content will be loaded here via JavaScript -->
            </div>
        </div>
        
        <!-- Full Details Section (shown when no item is selected) -->
        <div class="card" id="fullDetailsSection">
            <div class="card-header bg-white">
                <h5 class="mb-0">Order Details</h5>
            </div>
            <div class="card-body">
                <!-- [Your existing three-column layout code goes here] -->
                <?php if (!empty($items)): ?>
                    <div class="items-container">
                        <!-- First Column - Items List -->
                        <div class="items-list-column">
                            <div class="mb-2 text-muted" style="font-size:0.9em;">Click an item to view its details, photo, and drawing</div>
                            <?php foreach ($items as $index => $item): ?>
                                <?php if (($item['status'] ?? '') === 'completed') continue; // Skip completed ?>
                                <div class="item-list-item <?php echo $index === 0 ? 'active' : ''; ?>" 
                                     data-item-id="<?php echo $item['item_id']; ?>"
                                     onclick="showItemDetails(<?php echo $item['item_id']; ?>)">
                                     
                                    <div class="item-list-name"><?php echo htmlspecialchars($item['item_name'] ?? 'Item ' . ($index + 1)); ?></div>
                                    <div class="item-list-meta">
                                        <span><?php echo ucfirst($item['item_type'] ?? 'unknown'); ?></span>
                                        <span><?php echo formatCurrency($item['price'] ?? 0); ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        
                        <!-- Second Column - Item Details and Photos -->
                        <div class="item-details-column">
                            <?php foreach ($items as $index => $item): ?>
                                
                                <div class="item-details" id="item-details-<?php echo $item['item_id']; ?>" style="<?php echo $index !== 0 ? 'display: none;' : ''; ?>">
                                    <?php
                                    $itemImage = !empty($item['image']) ? htmlspecialchars($item['image']) : 'https://via.placeholder.com/300x200?text=No+Image';
                                    ?>
                                    <div class="d-flex align-items-center gap-3 mb-3">
                                    <div class="mb-3">
                                        <img src="<?php echo $itemImage; ?>" alt="Item Image" class="img-fluid rounded" style="max-width: 150px; max-height: 100px; object-fit: cover;" onerror="this.src='https://via.placeholder.com/300x200?text=No+Image'" onclick="openImageViewer('<?php echo $itemImage; ?>', '<?php echo htmlspecialchars($item['item_name'] ?? 'Item'); ?>')" ondragstart="return false;">
                                    </div>
                                      <?php if (!empty($item['description'])): ?>
                                        <div class="mb-3 p-3 bg-light rounded">
                                            <h6>Description:</h6>
                                            <p class="mb-0"><?php echo nl2br(htmlspecialchars($item['description'])); ?></p>
                                        </div>
                                    <?php endif; ?>
                                    </div>
                                    <h4><?php echo htmlspecialchars($item['item_name'] ?? 'Item ' . ($index + 1)); ?></h4>
                                    
                                    <div class="d-flex justify-content-between mb-3">
                                        <div>
                                            <span class="badge bg-primary"><?php echo ucfirst($item['item_type'] ?? 'unknown'); ?></span>
                                            <!-- <span class="badge bg-success ms-2"><?php echo formatCurrency($item['price'] ?? 0); ?></span> -->
                                        </div>
                                        <div class="status-dropdown-container">
                                            <div class="custom-select-wrapper">
                                                <select class="custom-select status-select" 
                                                        data-item-id="<?php echo $item['item_id']; ?>"
                                                        data-original-value="<?php echo $item['status'] ?? 'pending'; ?>"
                                                        onchange="updateStatus(this)">
                                                    <option value="select">Select Status</option>
                                                    <!-- <option value="pending" <?php echo ($item['status'] ?? 'pending') === 'pending' ? 'selected' : ''; ?>>Pending</option> -->
                                                    <option value="ordered" <?php echo ($item['status'] ?? '') === 'ordered' ? 'selected' : ''; ?>>Ordered</option>
                                                    <!-- <option value="embroidery" <?php echo ($item['status'] ?? '') === 'embroidery' ? 'selected' : ''; ?>>Embroidery</option> -->
                                                    <option value="cutting" <?php echo ($item['status'] ?? '') === 'cutting' ? 'selected' : ''; ?>>Cutting</option>
                                                    <option value="stitching" <?php echo ($item['status'] ?? '') === 'stitching' ? 'selected' : ''; ?>>Stitching</option>
                                                    <!-- <option value="completed" <?php echo ($item['status'] ?? '') === 'completed' ? 'selected' : ''; ?>>Completed</option> -->
                                                </select>
                                                <div class="select-icon"></div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php if (!empty($item['photos'])): ?>
                                        <div class="mt-4">
                                            <h6>Photos</h6>
                                            <div class="photos-container">
                                                <?php foreach ($item['photos'] as $photo): ?>
                                                    <img src="<?php echo htmlspecialchars($photo['photo_path']); ?>" 
                                                         class="photo-thumbnail"
                                                         data-bs-toggle="modal" 
                                                         data-bs-target="#photoModal"
                                                         data-photo-src="<?php echo htmlspecialchars($photo['photo_path']); ?>">
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                    
                                  

                                    <?php if (!empty($item['description_items'])): ?>
                                        <div class="mt-3">
                                            <h6>Description Drawings:</h6>
                                            <div class="d-flex flex-wrap">
                                                <?php foreach ($item['description_items'] as $descItem): ?>
                                                    <div class="me-3 mb-3">
                                                        <div class="fw-bold mb-1"><?php echo nl2br(htmlspecialchars($descItem['description_name'])); ?></div>
                                                        <img src="<?php echo htmlspecialchars($descItem['description_image']); ?>" 
                                                             alt="Description drawing" 
                                                             class="photo-thumbnail"
                                                             data-bs-toggle="modal" 
                                                             data-bs-target="#photoModal"
                                                             data-photo-src="<?php echo htmlspecialchars($descItem['description_image']); ?>">
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                    
                                    
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <!-- Third Column - Measurements -->
                        <div class="item-measurements-column">
                            <?php foreach ($items as $index => $item): ?>
                                <div class="item-measurements" id="item-measurements-<?php echo $item['item_id']; ?>" style="<?php echo $index !== 0 ? 'display: none;' : ''; ?>">
                                    <h4>Measurements</h4>
                                    <?php if (!empty($item['measurements'])): ?>
                                        <div class="measurements-grid">
                                            <?php foreach ($item['measurements'] as $name => $value): ?>
                                                <div class="measurement-card">
                                                    <div class="measurement-name">
                                                        <i class="fas fa-ruler"></i>
                                                        <?php echo htmlspecialchars($name); ?>
                                                    </div>
                                                    <div class="measurement-value">
                                                        <?php echo htmlspecialchars($value); ?>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="no-measurements">
                                            <i class="fas fa-ruler-combined"></i>
                                            <p>No measurements recorded for this item</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Enhanced Image Viewer Modal -->
    <div class="image-viewer-modal" id="imageViewerModal">
        <div class="image-viewer-content">
            <button class="image-viewer-close" onclick="closeImageViewer()">
                <i class="fas fa-times"></i>
            </button>
            <img id="imageViewerImage" src="" alt="Enlarged view" class="image-viewer-image">
            <div class="image-viewer-title" id="imageViewerTitle"></div>
        </div>
    </div>

    <!-- Photo Modal -->
    <div class="modal fade" id="photoModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Photo Preview</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center p-0">
                    <img id="modalPhoto" src="" class="img-fluid w-100" alt="Enlarged photo" style="max-height: 80vh; object-fit: contain;">
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    // Initialize modals
    document.addEventListener('DOMContentLoaded', function() {
        // Photo modal for item photos
        var photoModal = document.getElementById('photoModal');
        if (photoModal) {
            photoModal.addEventListener('show.bs.modal', function (event) {
                var button = event.relatedTarget;
                var photoSrc = button.getAttribute('data-photo-src');
                var modalImg = photoModal.querySelector('#modalPhoto');
                modalImg.src = photoSrc;
            });
        }
        
        // Initialize the first item as active
        const firstItem = document.querySelector('.item-list-item');
        if (firstItem) {
            showItemDetails(firstItem.getAttribute('data-item-id'));
        }

        const cards = document.querySelectorAll('.order-item-card');
        cards.forEach((card, idx) => {
            if (idx === 0) {
                card.classList.add('active');
                card.classList.remove('dimmed');
            } else {
                card.classList.remove('active');
                card.classList.add('dimmed');
            }
        });
    });
    
    // Enhanced Image Viewer Functions
    function openImageViewer(imageSrc, title) {
        const modal = document.getElementById('imageViewerModal');
        const image = document.getElementById('imageViewerImage');
        const titleElement = document.getElementById('imageViewerTitle');
        
        image.src = imageSrc;
        titleElement.textContent = title;
        modal.style.display = 'flex';
        
        // Prevent body scroll
        document.body.style.overflow = 'hidden';
    }
    
    function closeImageViewer() {
        const modal = document.getElementById('imageViewerModal');
        modal.style.display = 'none';
        
        // Restore body scroll
        document.body.style.overflow = 'auto';
    }
    
    // Close image viewer when clicking outside the image
    document.addEventListener('DOMContentLoaded', function() {
        const modal = document.getElementById('imageViewerModal');
        modal.addEventListener('click', function(e) {
            if (e.target === modal) {
                closeImageViewer();
            }
        });
        
        // Close on escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && modal.style.display === 'flex') {
                closeImageViewer();
            }
        });
    });
    
    // Show item details when clicking on "View Details" button
    function showItemDetails(itemId) {
        // Hide the full details section
        document.getElementById('fullDetailsSection').style.display = 'none';
        
        // Show the order details section
        document.getElementById('orderDetailsSection').style.display = 'block';
        
        // Scroll to the details section
        document.getElementById('orderDetailsSection').scrollIntoView({ behavior: 'smooth' });
        
        // Highlight the selected card and dim others
        document.querySelectorAll('.order-item-card').forEach(card => {
            if (card.getAttribute('data-item-id') === itemId.toString()) {
                card.classList.add('active');
                card.classList.remove('dimmed');
            } else {
                card.classList.remove('active');
                card.classList.add('dimmed');
            }
        });
        
        // Show the corresponding item details
        document.querySelectorAll('.item-details').forEach(el => {
            el.style.display = 'none';
        });
        document.querySelectorAll('.item-measurements').forEach(el => {
            el.style.display = 'none';
        });
        document.querySelectorAll('.item-list-item').forEach(el => {
            el.classList.remove('active');
        });
        
        // Show selected item's details and measurements
        document.getElementById('item-details-' + itemId).style.display = 'block';
        document.getElementById('item-measurements-' + itemId).style.display = 'block';
        document.querySelector('.item-list-item[data-item-id="' + itemId + '"]').classList.add('active');
        
        // Scroll details and measurements to top
        document.querySelector('.item-details-column').scrollTop = 0;
        document.querySelector('.item-measurements-column').scrollTop = 0;
        
        // Update the order details content
        const itemDetails = document.getElementById('item-details-' + itemId).innerHTML;
        const itemMeasurements = document.getElementById('item-measurements-' + itemId).innerHTML;
        
        document.getElementById('orderDetailsContent').innerHTML = `
            <div class="row">
                <div class="col-md-8">
                    ${itemDetails}
                </div>
                <div class="col-md-4">
                    ${itemMeasurements}
                </div>
            </div>
        `;
    }
    
    // Hide item details and show full order details
    function hideItemDetails() {
        document.getElementById('orderDetailsSection').style.display = 'none';
        document.getElementById('fullDetailsSection').style.display = 'block';
        
        // Remove active class from all cards
        document.querySelectorAll('.order-item-card').forEach(card => {
            card.classList.remove('active');
        });
        
        // Scroll to top
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
    
    // Function to update status
    function updateStatus(selectElement) {
        const itemId = selectElement.getAttribute('data-item-id');
        const newStatus = selectElement.value;
        const originalValue = selectElement.getAttribute('data-original-value');

        // Don't proceed if "Select Status" is chosen
        if (newStatus === 'select') {
            selectElement.value = originalValue;
            return;
        }

        // If changing to completed, ask for confirmation and show not-completed particulars
        if (newStatus === 'completed') {
            // Fetch not-completed particulars via AJAX
            fetch(window.location.pathname + '?ajax=not_completed&order_id=<?php echo $orderId; ?>')
                .then(res => res.json())
                .then(data => {
                    let msg = 'Are you sure you want to mark this item as completed?';
                    if (data.items && data.items.length > 1) {
                        msg += '\n\nOther items not completed:\n';
                        data.items.forEach(function(item) {
                            if (item.item_id != itemId) {
                                msg += '- ' + item.item_name + '\n';
                            }
                        });
                    }
                    if (!confirm(msg)) {
                        selectElement.value = originalValue;
                        return;
                    }
                    // Proceed with status update after confirmation
                    doStatusUpdate(selectElement, itemId, newStatus, originalValue);
                });
            return; // Prevent normal flow, will continue in AJAX callback
        }

        // For other statuses, proceed directly
        doStatusUpdate(selectElement, itemId, newStatus, originalValue);
    }

    function doStatusUpdate(selectElement, itemId, newStatus, originalValue) {
        // Show loading state
        selectElement.disabled = true;

        // Show loading indicator
        const loadingIndicator = document.createElement('span');
        loadingIndicator.className = 'spinner-border spinner-border-sm ms-2';
        loadingIndicator.setAttribute('role', 'status');
        loadingIndicator.setAttribute('aria-hidden', 'true');
        selectElement.parentNode.appendChild(loadingIndicator);

        // Send AJAX request
        fetch('update_order_status.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                item_id: itemId,
                status: newStatus
            })
        })
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                showNotification('Status updated successfully', 'success');
                // Update the original value attribute
                selectElement.setAttribute('data-original-value', newStatus);

                // Hide the item card, list, details, and measurements if status is completed
                if (newStatus === 'completed') {
                    // Hide card in horizontal scroll
                    const card = document.querySelector('.order-item-card[data-item-id="' + itemId + '"]');
                    if (card) card.style.display = 'none';

                    // Hide in left list
                    const listItem = document.querySelector('.item-list-item[data-item-id="' + itemId + '"]');
                    if (listItem) listItem.style.display = 'none';

                    // Hide details and measurements if visible
                    const details = document.getElementById('item-details-' + itemId);
                    if (details) details.style.display = 'none';
                    const measurements = document.getElementById('item-measurements-' + itemId);
                    if (measurements) measurements.style.display = 'none';

                    // If the currently shown details is this item, show the full details section
                    const detailsSection = document.getElementById('orderDetailsSection');
                    if (detailsSection && detailsSection.style.display !== 'none') {
                        // If no more visible items, show full details
                        let anyVisible = false;
                        document.querySelectorAll('.order-item-card').forEach(card => {
                            if (card.style.display !== 'none') anyVisible = true;
                        });
                        if (!anyVisible) {
                            hideItemDetails();
                        }
                    }
                }
            } else {
                throw new Error(data.message || 'Failed to update status');
            }
        })
        .catch(error => {
            // Revert to original value
            selectElement.value = originalValue;
            showNotification(error.message || 'Failed to update status', 'error');
            console.error('Error:', error);
        })
        .finally(() => {
            // Remove loading indicator
            if (selectElement.parentNode.querySelector('.spinner-border')) {
                selectElement.parentNode.removeChild(selectElement.parentNode.querySelector('.spinner-border'));
            }
            selectElement.disabled = false;
        });
    }

    // Notification function
    function showNotification(message, type) {
        // Create notification element
        const notification = document.createElement('div');
        notification.className = `alert alert-${type} fixed-top mx-auto mt-3`;
        notification.style.maxWidth = '500px';
        notification.style.zIndex = '9999';
        notification.textContent = message;
        
        // Add to body
        document.body.appendChild(notification);
        
        // Auto-remove after 3 seconds
        setTimeout(() => {
            notification.remove();
        }, 3000);
    }
    
    // Store original values when page loads
    document.querySelectorAll('.status-select').forEach(select => {
        select.setAttribute('data-original-value', select.value);
    });
    </script>
</body>
</html>