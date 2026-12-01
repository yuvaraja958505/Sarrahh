<?php
// Enable error reporting for debugging (remove in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

include 'includes/db.php';

session_start();
include 'includes/header.php';

// Check if order ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Invalid order ID");
}

$orderId = intval($_GET['id']);

// Function to format date
function formatDate($dateString) {
    return date('d M Y', strtotime($dateString));
}

// Function to format currency
function formatCurrency($amount) {
    return '₹' . number_format($amount, 2);
}

// Get order details
$orderQuery = $conn->query("
    SELECT o.*, 
           c.customer_name, c.mobile, c.whatsapp_number, c.address,
           s.store_name, s.store_code,
           u1.username as order_taken_by_name,
           u2.username as assigned_master_name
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


// Get order items (particulars)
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
    <title>View Order - <?php echo htmlspecialchars($order['order_number']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="assets/css/view_order.css" rel="stylesheet" />

</head>
<body class="fullscreen-container">
    <div class="container-fluid py-4 px-4">
        <!-- Header with order number and back button -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="order-number">Order #<?php echo htmlspecialchars($order['order_number']); ?></h1>
                <p class="text-muted mb-0">Created on <?php echo formatDate($order['created_at']); ?></p>
            </div>
            <a href="view_pending_purchases.php" class="btn btn-outline-secondary back-btn">
                <i class="fas fa-arrow-left me-2"></i> Back to Orders
            </a>
        </div>

        <!-- Order and Customer Details -->
        <div class="row mb-4">
            <!-- Order Details -->
            <div class="col-lg-6 mb-4">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-header bg-white border-0 py-3">
                        <h5 class="mb-0 section-title">Order Details</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-borderless">
                                <tr>
                                    <th width="40%">Store:</th>
                                    <td><?php echo htmlspecialchars($order['store_name']); ?></td>
                                </tr>
                                <tr>
                                    <th>Order Date:</th>
                                    <td><?php echo formatDate($order['order_date']); ?></td>
                                </tr>
                                <tr>
                                    <th>Delivery Date Inhouse:</th>
                                    <td>
                                        <?php echo formatDate($order['delivery_date_inhouse']); ?>
                                        <?php if (strtotime($order['delivery_date_inhouse']) < time() && $order['status'] !== 'completed'): ?>
                                            <span class="badge bg-danger ms-2">Overdue</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                 <tr>
                                    <th>Delivery Date Customer:</th>
                                    <td>
                                        <?php echo formatDate($order['delivery_date_customer']); ?>
                                        <?php if (strtotime($order['delivery_date_customer']) < time() && $order['status'] !== 'completed'): ?>
                                            <span class="badge bg-danger ms-2">Overdue</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Order Taken By:</th>
                                    <td><?php echo htmlspecialchars($order['order_taken_by_name']); ?></td>
                                </tr>
                                <tr>
                                    <th>Assigned Master:</th>
                                    <td><?php echo htmlspecialchars($order['assigned_master_name']); ?></td>
                                </tr>
                                <tr>
                                    <th>Order Status:</th>
                                    <td>
                                        <span class="status-badge status-<?php echo str_replace(' ', '-', strtolower($order['status'])); ?>">
                                            <?php echo ucfirst($order['status']); ?>
                                        </span>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Customer Details -->
            <div class="col-lg-6 mb-4">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-header bg-white border-0 py-3">
                        <h5 class="mb-0 section-title">Customer Details</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-borderless">
                                <tr>
                                    <th width="40%">Name:</th>
                                    <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                                </tr>
                                <tr>
                                    <th>Mobile:</th>
                                    <td>
                                        <a href="tel:<?php echo htmlspecialchars($order['mobile']); ?>" class="text-decoration-none">
                                            <i class="fas fa-phone-alt me-2 text-primary"></i>
                                            <?php echo htmlspecialchars($order['mobile']); ?>
                                        </a>
                                    </td>
                                </tr>
                                <tr>
                                    <th>WhatsApp:</th>
                                    <td>
                                        <a href="https://wa.me/<?php echo htmlspecialchars($order['whatsapp_number']); ?>" target="_blank" class="text-decoration-none">
                                            <i class="fab fa-whatsapp me-2 text-success"></i>
                                            <?php echo htmlspecialchars($order['whatsapp_number']); ?>
                                        </a>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Address:</th>
                                    <td><?php echo nl2br(htmlspecialchars($order['address'])); ?></td>
                                </tr>
                            </table>
                        </div>
                        <div class="mt-3">
                           
                            <a href="tel:<?php echo htmlspecialchars($order['mobile']); ?>" class="btn btn-sm btn-outline-success me-2">
                                <i class="fas fa-phone me-1"></i> Call
                            </a>
                            <a href="https://wa.me/<?php echo htmlspecialchars($order['whatsapp_number']); ?>" target="_blank" class="btn btn-sm btn-outline-success">
                                <i class="fab fa-whatsapp me-1"></i> WhatsApp
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Financial Summary -->
        <div class="row mb-4">
            <div class="col-md-4 mb-3">
                <div class="financial-card bg-primary bg-opacity-10">
                    <h6 class="text-primary">Total Amount</h6>
                    <p class="text-primary"><?php echo formatCurrency($order['total_amount']); ?></p>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="financial-card bg-success bg-opacity-10">
                    <h6 class="text-success">Advance Paid</h6>
                    <p class="text-success"><?php echo formatCurrency($order['advance_amount']); ?></p>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="financial-card bg-warning bg-opacity-10">
                    <h6 class="text-warning">Balance Due</h6>
                    <p class="text-warning"><?php echo formatCurrency($order['balance_amount']); ?></p>
                </div>
            </div>
        </div>

        <!-- Order Items -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white border-0 py-3">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 section-title">Order Items</h5>
                    <span class="badge bg-primary"><?php echo count($items); ?> Items</span>
                </div>
            </div>
            <div class="card-body">
                <?php if (empty($items)): ?>
                    <div class="alert alert-info">No items found for this order.</div>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($items as $item): ?>
                            <div class="col-lg-6 mb-4">
                                <div class="item-card h-100">
                                    <div class="d-flex justify-content-between align-items-start mb-3">
                                        <div>
                                            <?php if (!empty($item['image'])): ?>
                                                <img src="<?php echo htmlspecialchars($item['image']); ?>" 
                                                     alt="Item image" 
                                                     class="img-fluid rounded mb-2"
                                                     style="max-height: 150px; width: auto;">
                                            <?php endif; ?>
                                            <div class="d-flex align-items-center">
                                                <span class="badge bg-secondary me-2"><?php echo ucfirst($item['item_type']); ?></span>
                                                <span class="status-badge status-<?php echo str_replace(' ', '-', strtolower($item['status'])); ?>">
                                                    <?php echo ucfirst($item['status']); ?>
                                                </span>
                                            </div>
                                        </div>
                                        <div class="text-end">
                                            <!-- <h5 class="text-primary"><?php echo formatCurrency($item['price']); ?></h5> -->
                                        </div>
                                    </div>
                                    
                                    <?php if (!empty($item['description'])): ?>
                                        <div class="mb-3 p-2 bg-light rounded">
                                            <p class="mb-0"><?php echo nl2br(htmlspecialchars(stripcslashes($item['description']))); ?></p>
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
                                    
                                    <?php if (!empty($item['measurements'])): ?>
                                        <div class="mb-3">
                                            <h6 class="d-inline-block me-2">Measurements:</h6>
                                            <div class="mt-2">
                                                <?php foreach ($item['measurements'] as $name => $value): ?>
                                                    <span class="badge measurement-badge bg-light text-dark">
                                                        <i class="fas fa-ruler me-1"></i>
                                                        <?php echo htmlspecialchars($name); ?>: <?php echo htmlspecialchars($value); ?>
                                                    </span>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($item['photos'])): ?>
                                        <div class="mt-3">
                                            <h6>Additional Photos:</h6>
                                            <div class="d-flex flex-wrap">
                                                <?php foreach ($item['photos'] as $photo): ?>
                                                    <img src="<?php echo htmlspecialchars($photo['photo_path']); ?>" 
                                                         alt="Item photo" 
                                                         class="photo-thumbnail"
                                                         data-bs-toggle="modal" 
                                                         data-bs-target="#photoModal"
                                                         data-photo-src="<?php echo htmlspecialchars($photo['photo_path']); ?>">
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Fullscreen Photo Modal -->
    <div class="modal fade fullscreen-modal" id="photoModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <img id="modalPhoto" src="" alt="Enlarged photo" class="img-fluid">
                </div>
                <div class="modal-footer justify-content-center">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i> Close
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Initialize photo modal
        document.addEventListener('DOMContentLoaded', function() {
            var photoModal = document.getElementById('photoModal');
            if (photoModal) {
                photoModal.addEventListener('show.bs.modal', function(event) {
                    var button = event.relatedTarget;
                    var photoSrc = button.getAttribute('data-photo-src');
                    var modalImg = photoModal.querySelector('#modalPhoto');
                    modalImg.src = photoSrc;
                });
            }
            
            // Add keyboard navigation for photos
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    var modal = bootstrap.Modal.getInstance(photoModal);
                    if (modal) modal.hide();
                }
            });
        });
    </script>
</body>
</html>

<style>
.item-card p {
    /* white-space: pre-line; */ /* Commented out to avoid double-spacing when used with nl2br() */
}
</style>    