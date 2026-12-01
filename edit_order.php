<?php
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/db.php';

// Check if order ID is provided
if (!isset($_GET['id'])) {
    header('Location: view_pending_purchases.php');
    exit();
}

$order_id = $_GET['id'];

// Fetch order details
$order_query = $conn->prepare("
    SELECT o.*, s.store_name, 
           u1.name as order_taken_by_name,
           c.customer_name, c.address, c.mobile, c.whatsapp_number
    FROM orders o
    LEFT JOIN stores s ON o.store_id = s.store_id
    LEFT JOIN users u1 ON o.order_taken_by = u1.id
    LEFT JOIN customers c ON o.customer_id = c.customer_id
    WHERE o.order_id = ?
");
$order_query->bind_param("i", $order_id);
$order_query->execute();
$order_result = $order_query->get_result();

if ($order_result->num_rows === 0) {
    header('Location: view_pending_purchases.php');
    exit();
}

$order = $order_result->fetch_assoc();

// Fetch particulars (order items)
$order_items_query = $conn->prepare("SELECT * FROM order_items WHERE order_id = ?");
$order_items_query->bind_param("i", $order_id);
$order_items_query->execute();
$order_items_result = $order_items_query->get_result();

// Define this function at the top, before the while loop
function normalize_measurement_name($name) {
    return preg_replace('/[\s\W]+/', '_', $name);
}

$particulars = [];
while ($item = $order_items_result->fetch_assoc()) {
    $item_id = $item['item_id'];
    
    // Main item image
    $image_path = $item['image'] ? $item['image'] : null;

    // Reference images from the photos table
    $reference_images = [];
    $photos_query = $conn->prepare("SELECT photo_id, photo_path FROM photos WHERE item_id = ?");
    $photos_query->bind_param("i", $item_id);
    $photos_query->execute();
    $photos_result = $photos_query->get_result();
    while ($photo = $photos_result->fetch_assoc()) {
        $reference_images[] = $photo['photo_path'];
    }

    // Drawings from description_items
    $drawings = [];
    $drawings_query = $conn->prepare("SELECT * FROM description_items WHERE item_id = ?");
    $drawings_query->bind_param("i", $item_id);
    $drawings_query->execute();
    $drawings_result = $drawings_query->get_result();
    while ($drawing = $drawings_result->fetch_assoc()) {
        $drawings[] = [
            'id' => $drawing['id'],
            'name' => $drawing['description_name'],
            'image' => $drawing['description_image']
        ];
    }
    // Fetch measurements
    $measurements_query = $conn->prepare("SELECT measurement_name, measurement_value FROM measurements WHERE item_id = ?");
    $measurements_query->bind_param("i", $item_id);
    $measurements_query->execute();
    $measurements_result = $measurements_query->get_result();
    $measurements = [];
    $customMeasurements = [];

    // List of standard measurements for all types (must match JS exactly, including underscores)
    $standard_measurements_all = [
        'L', 'SH', 'UB', 'MB', 'W', 'Hip', 'Seat', 'Arm', 'SL(L W ,A)', 'Point', 'Thigh', 'FN', 'BN', 'Pant L', 'Pant W', 'Bottom',
        'Skirt L', 'SkirtW', 'Skirt Seat', 'Yoke',
        // Add underscore variants for HTML field names
        'SL(L_W_,A)', 'Pant_L', 'Pant_W', 'Skirt_L', 'SkirtW', 'Skirt_Seat'
    ];

    // Build normalized set for quick lookup
    $normalized_standard = [];
    foreach ($standard_measurements_all as $std) {
        $normalized_standard[normalize_measurement_name($std)] = true;
    }

    while ($m = $measurements_result->fetch_assoc()) {
        $m_name = $m['measurement_name'];
        $norm_name = normalize_measurement_name($m_name);

        if (
            strpos($m_name, 'custom_') === 0 // legacy custom
            || !isset($normalized_standard[$norm_name]) // treat as custom if not standard (normalized)
        ) {
            $customMeasurements[] = [
                'id' => uniqid(),
                'name' => $m_name,
                'value' => $m['measurement_value']
            ];
        } else {
            $measurements[$m_name] = $m['measurement_value'];
        }
    }
    $particulars[] = [
        'id' => $item_id,
        'name' => $item['item_name'],
        'type' => $item['item_type'],
        'price' => $item['price'],
        'description' => $item['description'],
        'is_embroidery' => $item['is_embroidery'],
        'image' => $image_path,
        'referenceImages' => $reference_images,
        'measurements' => $measurements,
        'customMeasurements' => $customMeasurements,
        'measurement_summary' => $item['measurement'] ?? '',
        'drawings' => $drawings // <-- Add this line
    ];
}
?>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href="assets/css/addPurchases.css" rel="stylesheet" />

<style>
.whiteboard-tools {
  flex-wrap: wrap;
  gap: 0.5rem !important;
}

.whiteboard-tools .drawing-tool {
  min-width: 80px;
  margin-bottom: 0.25rem;
  white-space: nowrap;
  text-align: center;
  flex: 1 1 auto;
}

@media (max-width: 575.98px) {
  .whiteboard-tools .drawing-tool {
    min-width: 48%;
    font-size: 0.95rem;
    padding-left: 0.5rem;
    padding-right: 0.5rem;
  }
}

.whiteboard-tools .drawing-tool.active {
  background: #0d6efd;
  color: #fff;
}

/* Responsive drawing canvas container */
.drawing-canvas {
  width: 100% !important;
  height: auto !important;
  min-width: 250px;
  min-height: 200px;
  max-width: 100%;
  max-height: 60vw;
  aspect-ratio: 16/9;
  background: #fff;
  border-radius: 8px;
  cursor: crosshair;
  display: block;
}

/* Make the drawing block padding smaller on mobile */
@media (max-width: 767.98px) {
  .drawing-block {
    padding: 1rem !important;
  }
  .drawing-canvas {
    min-width: 150px;
    min-height: 120px;
    aspect-ratio: 16/10;
  }
}

/* Success message styling */
.success-message {
  display: none;
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background-color: rgba(0,0,0,0.5);
  z-index: 1050;
  align-items: center;
  justify-content: center;
}

.success-card {
  max-width: 500px;
  width: 90%;
}

/* Image containers */
.image-upload-container {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  height: 250px !important;
  cursor: pointer;
  border: 2px dashed #dee2e6;
  border-radius: 8px;
  overflow: hidden;
}

.image-upload-container.has-image {
  padding: 0;
  justify-content: flex-start;
}

.image-upload-container.has-image img {
  width: 100%;
  height: 100%;
  object-fit: contain;
}

.reference-image-wrapper {
  position: relative;
  width: 120px;
  height: 120px;
  border-radius: 8px;
  overflow: hidden;
}

.reference-image-wrapper img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.remove-reference-btn {
  padding: 0.1rem 0.25rem;
  font-size: 0.7rem;
}
.add-reference-btn {
  position: relative;
  cursor: pointer;
}
.add-reference-btn *:not(input[type="file"]) {
  pointer-events: none;
}
.add-reference-btn input[type="file"] {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  opacity: 0;
  cursor: pointer;
  z-index: 2;
  pointer-events: auto;
}
</style>

<div class="purchase-container">
<form id="purchaseForm" autocomplete="off" enctype="multipart/form-data">
    <input type="hidden" name="order_id" value="<?= $order_id ?>">
    <div id="deleted-particulars-container"></div>
    
    <!-- Order & Customer Info Card -->
    <div class="card mb-4">
      <div class="card-header bg-primary text-white">
        <i class="bi bi-file-earmark-text"></i> Order & Customer Information
      </div>
      <div class="card-body">
         <h5 class="mb-3"><i class="bi bi-person-circle"></i> Order Details</h5>       
        <div class="row g-4">  
             
          <div class="col-md-3">
            <label for="store" class="form-label">Store <span class="text-danger">*</span></label>
            <select id="store" name="store" class="form-select" required>
              <option value="">Select Store</option>
              <?php
                $stores = $conn->query("SELECT * FROM stores WHERE is_active = 1");
                while ($store = $stores->fetch_assoc()) {
                    $selected = $store['store_id'] == $order['store_id'] ? 'selected' : '';
                    echo "<option value='{$store['store_id']}' $selected>{$store['store_name']}</option>";
                }
              ?>
            </select>
          </div>
          
          <div class="col-md-3">
            <label for="orderTakenBy" class="form-label">Order By <span class="text-danger">*</span></label>
            <select id="orderTakenBy" name="orderTakenBy" class="form-select" required>
              <option value="">Select Staff</option>
              <?php
                $staff = $conn->query("SELECT * FROM users WHERE role = 'staff' AND is_active = 1");
                while ($user = $staff->fetch_assoc()) {
                    $selected = $user['id'] == $order['order_taken_by'] ? 'selected' : '';
                    echo "<option value='{$user['id']}' $selected>{$user['name']}</option>";
                }
              ?>
            </select>
          </div>
          
          <div class="col-md-3">
            <label for="assignToMaster" class="form-label">Assign To <span class="text-danger">*</span></label>
            <select id="assignToMaster" name="assignToMaster" class="form-select" required>
              <option value="">Select Master</option>
              <?php
                $staff = $conn->query("SELECT * FROM users WHERE role = 'user' AND is_active = 1");
                while ($user = $staff->fetch_assoc()) {
                    $selected = $user['id'] == $order['assigned_master'] ? 'selected' : '';
                    echo "<option value='{$user['id']}' $selected>{$user['name']}</option>";
                }
              ?>
            </select>
          </div>
          
          <div class="col-md-3">
            <label for="orderDate" class="form-label">Order Date <span class="text-danger">*</span></label>
            <input type="date" id="orderDate" name="orderDate" class="form-control" value="<?= $order['order_date'] ?>" required>
          </div>

          <div class="col-md-3">
            <label for="deliveryDateInhouse" class="form-label">Delivery Date (Inhouse) <span class="text-danger">*</span></label>
            <input type="date" id="deliveryDateInhouse" name="deliveryDateInhouse" class="form-control" value="<?= $order['delivery_date_inhouse'] ?>" required>
          </div>
          
          <div class="col-md-3">
            <label for="deliveryDateCustomer" class="form-label">Delivery Date (Customer) <span class="text-danger">*</span></label>
            <input type="date" id="deliveryDateCustomer" name="deliveryDateCustomer" class="form-control" value="<?= $order['delivery_date_customer'] ?>" required>
          </div>
        </div>

        <h5 class="mt-4 mb-3"><i class="bi bi-person-circle"></i> Customer Details</h5>
        
        <div class="row g-4">
          <div class="col-md-3">
            <label for="customerName" class="form-label">Full Name <span class="text-danger">*</span></label>
            <input type="text" id="customerName" name="customerName" class="form-control" value="<?= htmlspecialchars($order['customer_name'] ?? '') ?>" required>
          </div>
        
          <div class="col-md-3">
            <label for="customerAddress" class="form-label">Address</label>
            <input type="text" id="customerAddress" name="customerAddress" class="form-control" value="<?= htmlspecialchars($order['address'] ?? '') ?>">
          </div>
          
          <div class="col-md-3">
            <label for="customerMobile" class="form-label">Mobile <span class="text-danger">*</span></label>
            <input type="tel" id="customerMobile" name="customerMobile" class="form-control" pattern="[0-9]{10}" value="<?= htmlspecialchars($order['mobile'] ?? '') ?>" required>
          </div>
          
          <div class="col-md-3">
            <label for="customerWhatsapp" class="form-label">WhatsApp</label>
            <input type="tel" id="customerWhatsapp" name="customerWhatsapp" class="form-control" pattern="[0-9]{10}" value="<?= htmlspecialchars($order['whatsapp_number'] ?? '') ?>">
          </div>

          <div class="form-group form-check">
            <input type="checkbox" id="whatsappSame" name="whatsappSame" class="form-check-input" <?= ($order['whatsapp_number'] ?? '') == ($order['mobile'] ?? '') ? 'checked' : '' ?>>
            <label for="whatsappSame" class="form-check-label">WhatsApp same as mobile</label>
          </div>
        </div>
      </div>
    </div>
    
   <div class="card mb-4">
      <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
        <span><i class="bi bi-list-check"></i> Order Items</span>
      </div>
      <div class="card-body">
        <div id="particularsContainer">
          <!-- Particular rows will be added here dynamically -->
        </div>
        <div class="text-center mt-3">
          <button type="button" class="btn btn-primary btn-sm py-0 px-2" id="addParticularBtn">
            <i class="bi bi-plus-lg" style="font-size: 0.8rem;"></i>
            <span style="font-size: 0.8rem;">Add Item</span>
          </button>
        </div>
      </div>
    </div>

    <!-- Billing Section -->
    <div class="card mb-4">
      <div class="card-header bg-primary text-white">
        <i class="bi bi-cash-coin"></i> Billing
      </div>
      <div class="card-body">
        <div class="row g-4">
          <div class="col-md-4">
            <label for="totalAmount" class="form-label">Total Amount</label>
            <input type="number" id="totalAmount" name="totalAmount" class="form-control" readonly step="0.01" value="<?= $order['total_amount'] ?>">
          </div>
          <div class="col-md-4">
            <label for="advanceAmount" class="form-label">Advance Amount</label>
            <input type="number" id="advanceAmount" name="advanceAmount" class="form-control" min="0" step="0.01" value="<?= $order['advance_amount'] ?>">
          </div>
          <div class="col-md-4">
            <label for="balanceAmount" class="form-label">Balance Amount</label>
            <input type="number" id="balanceAmount" name="balanceAmount" class="form-control" readonly step="0.01" value="<?= $order['balance_amount'] ?>">
          </div>
        </div>
      </div>
    </div>

    <!-- Form Actions -->
    <div class="d-flex justify-content-between mb-4">
      <button type="reset" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-counterclockwise"></i> Reset Form
      </button>
      <button type="submit" class="btn btn-success">
        <i class="bi bi-check-circle"></i> Update Order
      </button>
    </div>
</form>
</div>

<!-- Success Message Template -->
<div class="success-message" id="successMessage">
  <div class="card shadow-lg border-0 success-card">
    <div class="card-body text-center py-5">
      <div class="mb-4">
        <span class="bg-success bg-gradient rounded-circle d-inline-flex align-items-center justify-content-center" style="width:70px; height:70px;">
          <i class="bi bi-check2-circle text-white" style="font-size:2.5rem;"></i>
        </span>
      </div>
      <h3 class="fw-bold mb-2 text-success">Order Updated!</h3>
      <p class="mb-3 fs-5">Your Invoice is<br>
        <span class="order-number-display fw-bold fs-4 text-primary"><?= $order['order_number'] ?></span>
      </p>
      <div class="d-grid gap-2 mt-4">
        <button class="btn btn-success btn-lg" id="printReceipt">
          <i class="bi bi-printer"></i> Print Invoice
        </button>
        <button class="btn btn-outline-primary btn-lg" id="newOrder">
          <i class="bi bi-plus-circle"></i> New Order
        </button>
        <button class="btn btn-outline-secondary btn-lg" id="viewOrder">
          <i class="bi bi-list"></i> View Orders
        </button>
      </div>
    </div>
  </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/browser-image-compression@2.0.2/dist/browser-image-compression.js"></script>
<script>
const measurements = {
    'chudi': ['L', 'SH', 'UB', 'MB', 'W', 'Hip', 'Seat', 'Arm', 'SL(L W ,A)', 'Point', 'Thigh', 'FN', 'BN', 'Pant L', 'Pant W', 'Bottom'],
    'blouse': ['L', 'SH', 'UB', 'MB', 'W', 'Arm', 'SL(L W ,A)', 'Point', 'FN', 'BN'],
    'lehenga': ['L', 'SH', 'UB', 'MB', 'W', 'Arm', 'SL(L W ,A)', 'Point', 'FN', 'BN', 'Skirt L', 'SkirtW', 'Skirt Seat'],
    'frock': ['L','Point', 'Yoke', 'SH', 'UB', 'MB', 'W', 'Seat', 'Arm', 'SL(L W ,A)'],
    'others': ['L', 'SH', 'UB', 'MB', 'W', 'Hip', 'Seat', 'Arm', 'SL(L W ,A)', 'Point', 'Thigh', 'FN', 'BN', 'Pant L', 'Pant W', 'Bottom']
};

let particularIndex = 0;
let formChanged = false;

// Preload existing items
const existingItems = <?= json_encode($particulars) ?>;

function createParticularRow(index, data = null) {
  const hasData = data !== null;
  
  // Handle existing image
  const imageHtml = hasData && data.image ? 
    `<img src="${data.image}" class="w-100 h-100 object-fit-contain">
     <input type="hidden" name="particulars[${index}][existing_image]" value="${data.image}">
     <input type="file" name="particulars[${index}][image]" class="d-none" accept="image/*">` : 
    `<i class="bi bi-cloud-arrow-up fs-3 text-primary"></i>
     <div class="small">Click to upload</div>
     <input type="file" name="particulars[${index}][image]" class="d-none" accept="image/*">`;

  const imageContainerClass = hasData && data.image ? 'has-image' : '';

  // Handle reference images
  let referenceImagesHtml = '';
  if (hasData && data.referenceImages && data.referenceImages.length > 0) {
    referenceImagesHtml = data.referenceImages.map(img => `
      <div class="reference-image-wrapper position-relative" style="width:120px; height:120px;">
        <img src="${img}" class="w-100 h-100 object-fit-cover rounded">
        <input type="hidden" name="particulars[${index}][existing_references][]" value="${img}">
        <button type="button" class="btn btn-danger btn-sm remove-reference-btn position-absolute top-0 end-0 m-1">
          <i class="bi bi-x"></i>
        </button>
      </div>
    `).join('');
  }

  // Handle drawings
  let drawingsHtml = '';
  if (hasData && data.drawings && data.drawings.length > 0) {
    drawingsHtml = data.drawings.map((drawing, i) => `
      <div class="drawing-block border rounded p-3 mb-3" data-drawing-index="${i}">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h6 class="mb-0">Drawing #${i + 1}</h6>
          <button type="button" class="btn btn-link text-danger p-0 remove-drawing-btn" title="Remove">
            <i class="bi bi-x-circle fs-5"></i>
          </button>
        </div>
        <div class="row g-3">
          <div class="col-md-12">
            <label class="form-label">Drawing Name</label>
            <input type="text" name="particulars[${index}][drawings][${i}][name]" class="form-control" value="${drawing.name}" placeholder="Drawing name" required>
            ${drawing.id ? `<input type="hidden" name="particulars[${index}][drawings][${i}][id]" value="${drawing.id}">` : ''}
          </div>
          <div class="col-md-12 mt-2">
            <label class="form-label">Drawing</label>
            <div class="whiteboard-tools mb-2 d-flex align-items-center gap-2">
              <button type="button" class="drawing-tool active btn btn-outline-secondary btn-sm" data-tool="pen">Pen</button>
              <button type="button" class="drawing-tool btn btn-outline-secondary btn-sm" data-tool="line">Line</button>
              <button type="button" class="drawing-tool btn btn-outline-secondary btn-sm" data-tool="rectangle">Rectangle</button>
              <button type="button" class="drawing-tool btn btn-outline-secondary btn-sm" data-tool="circle">Circle</button>
              <button type="button" class="drawing-tool btn btn-outline-secondary btn-sm" data-tool="eraser">Eraser</button>
              <input type="color" class="form-control form-control-color" style="width:2.5rem;" value="#000000">
              <button type="button" class="btn btn-outline-danger btn-sm clear-drawing-btn" title="Clear">Clear</button>
            </div>
            <div class="position-relative" style="background:#fff; border:1px solid #ccc; border-radius:8px;">
              <canvas width="900" height="500" class="drawing-canvas w-100" style="display:block; background:#fff; border-radius:8px; cursor:crosshair; min-height:400px; min-width:600px;"></canvas>
              <input type="hidden" name="particulars[${index}][drawings][${i}][image]" class="drawing-data" value="${drawing.image}">
              ${drawing.image ? `<input type="hidden" name="particulars[${index}][drawings][${i}][existing_image]" value="${drawing.image}">` : ''}
            </div>
          </div>
        </div>
      </div>
    `).join('');
  } else {
    drawingsHtml = '<p class="text-muted">No drawings added yet</p>';
  }

  // Handle measurements
  let measurementsHtml = '';
  if (hasData && data.type && measurements[data.type]) {
    measurementsHtml = measurements[data.type].map(m => `
      <div class="col-md-3 col-6">
        <div class="measurement-item">
          <label class="form-label">${m}</label>
          <input type="text" 
                 name="particulars[${index}][measurements][${m.replace(/\s+/g, '_')}]" 
                 class="form-control form-control-sm" 
                 placeholder="${m}"
                 value="${data.measurements && data.measurements[m] ? data.measurements[m] : ''}">
        </div>
      </div>
    `).join('');
  }

  // Handle custom measurements
  let customMeasurementsHtml = '';
  if (hasData && data.customMeasurements && data.customMeasurements.length > 0) {
    customMeasurementsHtml = data.customMeasurements.map(cm => `
    <div class="custom-measurement-item" data-custom-id="${cm.id}">
      <div class="row g-2">
        <div class="col-md-6">
          <div class="measurement-item">
            <label class="form-label">Measurement Name</label>
            <input type="text" 
                   class="form-control form-control-sm custom-measurement-name" 
                   placeholder="Measurement name"
                   value="${cm.name.replace(/^custom_\d+_name:?/, '')}"  // Remove custom ID prefix
                   required>
          </div>
        </div>
        <div class="col-md-6">
          <div class="measurement-item">
            <label class="form-label">Value</label>
            <input type="text" 
                   class="form-control form-control-sm custom-measurement-value" 
                   placeholder="Measurement value"
                   value="${cm.value}"
                   required>
          </div>
        </div>
      </div>
      <div class="text-end mt-2">
        <button type="button" class="btn btn-sm btn-outline-danger remove-custom-measurement-btn">
          <i class="bi bi-trash"></i> Remove
        </button>
      </div>
    </div>
  `).join('');
  }

  // Handle measurement summary
  let measurementSummaryHtml = '';
  if (hasData && data.measurement_summary) {
    measurementSummaryHtml = `
      <div class="alert alert-info py-2 px-3 mb-2">
        <strong>Measurement Summary:</strong> ${data.measurement_summary}
      </div>
    `;
  }

  // Return the complete row HTML
  return `
<div class="particular-row border rounded p-3 mb-3" data-index="${index}" ${hasData && data.id ? `data-item-id="${data.id}"` : ''}>
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0">Particular ${parseInt(index) + 1}</h5>
    <div class="d-flex align-items-center gap-2">
      <div class="form-check me-2">
        <input class="form-check-input" type="checkbox" name="particulars[${index}][is_embroidery]" id="isEmbroidery${index}" ${hasData && data.is_embroidery ? 'checked' : ''}>
        <label class="form-check-label" for="isEmbroidery${index}">
          Embroidery
        </label>
      </div>
      <button type="button" class="btn btn-sm btn-outline-primary copy-measurements-btn py-0 px-2">
        <i class="bi bi-files me-1"></i> Copy
      </button>
      <button type="button" class="btn btn-sm btn-danger remove-particular-btn py-0 px-2">
        <i class="bi bi-x-lg"></i>
      </button>
    </div>
  </div>
  <div class="row g-4">
    <div class="col-md-3">
      <label class="form-label">Item Image <span class="text-danger">*</span></label>
      <div class="image-upload-container border border-2 border-dashed rounded p-3 text-center mb-3 ${imageContainerClass}" style="height:120px; cursor:pointer;">
        ${imageHtml}
      </div>
      <div class="mt-3">
        <label class="form-label">Reference Images</label>
        <div class="reference-images-container d-flex flex-wrap gap-2">
          ${referenceImagesHtml}
          <!-- Only the input is clickable now -->
          <div class="add-reference-btn border border-2 border-dashed rounded p-2 text-center" style="width:120px; height:120px; cursor:pointer; position:relative;">
  <i class="bi bi-plus-lg text-primary"></i>
  <div class="small">Add Reference</div>
  <input type="file" style="opacity:0;position:absolute;inset:0;width:100%;height:100%;cursor:pointer;" name="particulars[${index}][photos][]" accept="image/*" multiple>
</div>
        </div>
      </div>
    </div>
    
    <div class="col-md-9">
      <div class="row g-4">
        <div class="col-md-4">
          <label class="form-label">Item Name <span class="text-danger">*</span></label>
          <input type="text" name="particulars[${index}][name]" class="form-control" value="${hasData ? data.name : ''}" required>
          ${hasData && data.id ? `<input type="hidden" name="particulars[${index}][id]" value="${data.id}">` : ''}
        </div>
        <div class="col-md-4">
          <label class="form-label">Type <span class="text-danger">*</span></label>
          <select name="particulars[${index}][type]" class="form-select particular-type" required>
            <option value="">Select Type</option>
            <option value="chudi" ${hasData && data.type === 'chudi' ? 'selected' : ''}>Chudidhar</option>
            <option value="blouse" ${hasData && data.type === 'blouse' ? 'selected' : ''}>Blouse</option>
            <option value="lehenga" ${hasData && data.type === 'lehenga' ? 'selected' : ''}>Lehenga</option>
            <option value="frock" ${hasData && data.type === 'frock' ? 'selected' : ''}>Frock</option>
            <option value="others" ${hasData && data.type === 'others' ? 'selected' : ''}>Others</option>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label">Price <span class="text-danger">*</span></label>
          <input type="number" name="particulars[${index}][price]" class="form-control item-price" min="0" placeholder="0.00" value="${hasData ? data.price : ''}" required>
        </div>
        
        <div class="col-md-12">
          <label class="form-label">Description</label>
          <textarea name="particulars[${index}][description]" class="form-control" placeholder="Item description...">${hasData ? data.description : ''}</textarea>
        </div>
        
        <!-- Measurements Section -->
        <div class="col-12 mt-3 measurements-section" style="${hasData && data.type ? '' : 'display: none;'}">
          ${measurementSummaryHtml}
          <div class="measurements-content">
            <div class="measurements-header d-flex justify-content-between align-items-center mb-3">
              <h5 class="mb-0">
                <i class="bi bi-rulers"></i> Measurements
              </h5>
              <button type="button" class="btn btn-sm btn-outline-primary add-custom-measurement-btn">
                <i class="bi bi-plus-circle"></i> Add Custom
              </button>
            </div>
            
            <div class="measurements-grid row g-3">
              ${measurementsHtml}
            </div>
            
            <div class="custom-measurements-container mt-3">
              ${customMeasurementsHtml}
            </div>
          </div>
        </div>
        
        <!-- Drawings Section -->
        <div class="col-12 mt-3">
          <label class="form-label mb-2">Design Drawings</label>
          <div class="drawings-container">
            ${drawingsHtml}
          </div>
          <button type="button" class="btn btn-outline-primary btn-sm add-drawing-btn mt-2">
            <i class="bi bi-plus-circle"></i> Add Drawing
          </button>
        </div>
      </div>
    </div>
  </div>
</div>
  `;
}

async function handleImageUpload(input, container, isReference = false) {
  const files = input.files;
  if (!files || files.length === 0) return;

  // Compression options
  const options = {
    maxSizeMB: 0.3, // Target max size in MB (300KB)
    maxWidthOrHeight: 1200, // Max width or height
    useWebWorker: true
  };

  if (isReference) {
    const referenceContainer = container.closest('.reference-images-container');
    for (let i = 0; i < files.length; i++) {
      const file = files[i];
      try {
        const compressedFile = await imageCompression(file, options);
        const dataUrl = await imageCompression.getDataUrlFromFile(compressedFile);

        const wrapper = document.createElement('div');
        wrapper.className = 'reference-image-wrapper position-relative';
        wrapper.style.width = '120px';
        wrapper.style.height = '120px';
        wrapper.innerHTML = `
          <img src="${dataUrl}" class="w-100 h-100 object-fit-cover rounded">
          <button type="button" class="btn btn-danger btn-sm remove-reference-btn position-absolute top-0 end-0 m-1">
            <i class="bi bi-x"></i>
          </button>
        `;
        referenceContainer.insertBefore(wrapper, referenceContainer.querySelector('.add-reference-btn'));
      } catch (err) {
        alert('Image compression failed: ' + err.message);
      }
    }
    input.value = '';
  } else {
    const file = files[0];
    try {
      const compressedFile = await imageCompression(file, options);
      const dataUrl = await imageCompression.getDataUrlFromFile(compressedFile);

      // Remove any previous preview image
      const oldImg = container.querySelector('img');
      if (oldImg) oldImg.remove();

      // Add preview image
      const img = document.createElement('img');
      img.src = dataUrl;
      img.className = 'w-100 h-100 object-fit-contain';
      container.prepend(img);

      container.classList.add('has-image');
    } catch (err) {
      alert('Image compression failed: ' + err.message);
    }
    input.value = '';
  }

  formChanged = true;
}

function setupCanvas(canvas) {
  if (!canvas || canvas._drawingSetup) return;

  // Get tool controls
  const toolsBar = canvas.closest('.col-md-12').querySelector('.whiteboard-tools');
  const toolBtns = toolsBar.querySelectorAll('.drawing-tool');
  const colorInput = toolsBar.querySelector('input[type="color"]');
  const clearBtn = toolsBar.querySelector('.clear-drawing-btn');
  const hiddenInput = canvas.parentElement.querySelector('.drawing-data');

  // Set up canvas
  canvas.width = 900;
  canvas.height = 500;
  const ctx = canvas.getContext('2d');
  ctx.lineWidth = 2;
  ctx.strokeStyle = colorInput.value;
  ctx.lineCap = 'round';

  // Load existing image if any
  if (hiddenInput.value) {
    const img = new Image();
    img.onload = function() {
      ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
    };
    img.src = hiddenInput.value;
  } else {
    ctx.fillStyle = '#fff';
    ctx.fillRect(0, 0, canvas.width, canvas.height);
  }

  // Tool state
  let tool = 'pen';
  let drawing = false, startX = 0, startY = 0, lastX = 0, lastY = 0, snapshot = null;

  // Tool switching
  toolBtns.forEach(btn => {
    btn.onclick = function() {
      toolBtns.forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      tool = btn.dataset.tool;
      canvas.style.cursor = (tool === 'eraser') ? 'not-allowed' : 'crosshair';
    };
  });

  // Color
  colorInput.oninput = function() {
    ctx.strokeStyle = colorInput.value;
  };

  // Drawing logic
  function getPos(e) {
    const rect = canvas.getBoundingClientRect();
    let x, y;
    if (e.touches && e.touches.length) {
      x = e.touches[0].clientX - rect.left;
      y = e.touches[0].clientY - rect.top;
    } else if (e.changedTouches && e.changedTouches.length) {
      x = e.changedTouches[0].clientX - rect.left;
      y = e.changedTouches[0].clientY - rect.top;
    } else if (e.clientX !== undefined) {
      x = e.clientX - rect.left;
      y = e.clientY - rect.top;
    }
    return { x: x * (canvas.width / rect.width), y: y * (canvas.height / rect.height) };
  }

  function start(e) {
    drawing = true;
    const pos = getPos(e);
    startX = lastX = pos.x;
    startY = lastY = pos.y;
    snapshot = ctx.getImageData(0, 0, canvas.width, canvas.height);
    if (tool === 'pen' || tool === 'eraser') {
      // draw(e); // Removed undefined function call
    }
  }

  function move(e) {
    if (!drawing) return;
    const pos = getPos(e);
    ctx.putImageData(snapshot, 0, 0);

    if (tool === 'pen') {
      ctx.strokeStyle = colorInput.value;
      ctx.beginPath();
      ctx.moveTo(lastX, lastY);
      ctx.lineTo(pos.x, pos.y);
      ctx.stroke();
      lastX = pos.x; lastY = pos.y;
      snapshot = ctx.getImageData(0, 0, canvas.width, canvas.height);
    } else if (tool === 'eraser') {
      ctx.save();
      ctx.globalCompositeOperation = 'destination-out';
      ctx.beginPath();
      ctx.arc(pos.x, pos.y, 12, 0, 2 * Math.PI);
      ctx.fill();
      ctx.restore();
      snapshot = ctx.getImageData(0, 0, canvas.width, canvas.height);
    } else if (tool === 'line') {
      ctx.strokeStyle = colorInput.value;
      ctx.beginPath();
      ctx.moveTo(startX, startY);
      ctx.lineTo(pos.x, pos.y);
      ctx.stroke();
    } else if (tool === 'rectangle') {
      ctx.strokeStyle = colorInput.value;
      ctx.strokeRect(startX, startY, pos.x - startX, pos.y - startY);
    } else if (tool === 'circle') {
      ctx.strokeStyle = colorInput.value;
      const radius = Math.sqrt(Math.pow(pos.x - startX, 2) + Math.pow(pos.y - startY, 2));
      ctx.beginPath();
      ctx.arc(startX, startY, radius, 0, 2 * Math.PI);
      ctx.stroke();
    }
  }

  function end(e) {
    if (!drawing) return;
    move(e);
    drawing = false;
    updateHidden();
  }

  function updateHidden() {
    hiddenInput.value = canvas.toDataURL();
    formChanged = true;
  }

  // Event listeners
  canvas.addEventListener('pointerdown', start);
  canvas.addEventListener('pointermove', function(e) { if (drawing) move(e); });
  canvas.addEventListener('pointerup', end);
  canvas.addEventListener('pointerleave', end);

  canvas.addEventListener('touchstart', function(e) { start(e); e.preventDefault(); }, {passive: false});
  canvas.addEventListener('touchmove', function(e) { if (drawing) move(e); e.preventDefault(); }, {passive: false});
  canvas.addEventListener('touchend', function(e) { end(e); e.preventDefault(); }, {passive: false});

  canvas.addEventListener('mousedown', start);
  canvas.addEventListener('mousemove', function(e) { if (drawing) move(e); });
  canvas.addEventListener('mouseup', end);
  canvas.addEventListener('mouseleave', end);

  // Clear
  clearBtn.onclick = function() {
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    ctx.fillStyle = '#fff';
    ctx.fillRect(0, 0, canvas.width, canvas.height);
    updateHidden();
  };

  canvas._drawingSetup = true;
}

function updateMeasurements(row, type) {
  const container = row.querySelector('.measurements-grid');
  container.innerHTML = '';

  measurements[type].forEach(m => {
    container.innerHTML += `
      <div class="col-md-3 col-6">
        <div class="measurement-item">
          <label class="form-label">${m}</label>
          <input type="text" 
                 name="particulars[${row.dataset.index}][measurements][${m.replace(/\s+/g, '_')}]" 
                 class="form-control form-control-sm" 
                 placeholder="${m}">
        </div>
      </div>
    `;
  });

  row.querySelector('.measurements-section').style.display = 'block';
  formChanged = true;
}

function updateBilling() {
  let total = 0;
  document.querySelectorAll('.item-price').forEach(input => {
    const val = parseFloat(input.value) || 0;
    total += val;
  });
  
  document.getElementById('totalAmount').value = total.toFixed(2);

  const advance = parseFloat(document.getElementById('advanceAmount').value) || 0;
  document.getElementById('balanceAmount').value = (total - advance).toFixed(2);
  formChanged = true;
}

document.addEventListener('DOMContentLoaded', function() {
  // Load existing items
  const container = document.getElementById('particularsContainer');
  existingItems.forEach((item, index) => {
  container.insertAdjacentHTML('beforeend', createParticularRow(index, {
    id: item.id,
    name: item.name,
    type: item.type,
    price: item.price,
    description: item.description,
    is_embroidery: item.is_embroidery,
    image: item.image,
    referenceImages: item.referenceImages,
    measurements: item.measurements,
    drawings: item.drawings,
    customMeasurements: item.customMeasurements // <-- Pass existing custom measurements here!
  }));
  particularIndex++;
  });

  // Setup all canvases after items are loaded
  document.querySelectorAll('.drawing-canvas').forEach(canvas => {
    setupCanvas(canvas);
  });

  const whatsappSameCheckbox = document.getElementById('whatsappSame');
  const customerMobile = document.getElementById('customerMobile');
  const customerWhatsapp = document.getElementById('customerWhatsapp');
  
  whatsappSameCheckbox.addEventListener('change', function() {
    customerWhatsapp.disabled = this.checked;
    if (this.checked) customerWhatsapp.value = customerMobile.value;
    formChanged = true;
  });
  
  customerMobile.addEventListener('input', function() {
    if (whatsappSameCheckbox.checked) customerWhatsapp.value = this.value;
    formChanged = true;
  });
  
  whatsappSameCheckbox.dispatchEvent(new Event('change'));
  
  document.getElementById('purchaseForm').addEventListener('change', () => formChanged = true);
  document.getElementById('purchaseForm').addEventListener('input', () => formChanged = true);
  
  // Update balance live as you type in advanceAmount
  document.getElementById('advanceAmount').addEventListener('input', updateBilling);
});

document.getElementById('addParticularBtn').addEventListener('click', function() {
  const container = document.getElementById('particularsContainer');
  container.insertAdjacentHTML('beforeend', createParticularRow(particularIndex++));
  formChanged = true;
  
  const items = container.querySelectorAll('.particular-row');
  items[items.length - 1].scrollIntoView({ behavior: 'smooth', block: 'nearest' });
});

document.getElementById('particularsContainer').addEventListener('change', function(e) {
  if (e.target.classList.contains('particular-type')) {
    const row = e.target.closest('.particular-row');
    if (e.target.value) {
      updateMeasurements(row, e.target.value);
    } else {
      row.querySelector('.measurements-section').style.display = 'none';
    }
  }
  if (e.target.type === 'file') {
    const container = e.target.closest('.image-upload-container');
    if (container) handleImageUpload(e.target, container);
  }
  if (e.target.type === 'file' && e.target.closest('.add-reference-btn')) {
    handleImageUpload(e.target, e.target.closest('.add-reference-btn'), true);
  }
  
  if (e.target.classList.contains('item-price') || e.target.id === 'advanceAmount') {
    updateBilling();
  }
});

document.getElementById('particularsContainer').addEventListener('click', function(e) {
  if (e.target.closest('.copy-measurements-btn')) {
    const row = e.target.closest('.particular-row');
    const container = document.getElementById('particularsContainer');
    const rows = container.querySelectorAll('.particular-row');
    const currentIndex = Array.from(rows).indexOf(row);

    if (currentIndex <= 0) {
      alert('No previous item to copy measurements from');
      return;
    }

    const previousRow = rows[currentIndex - 1];

    // Copy all standard measurement fields that exist in both previous and current
    const prevInputs = previousRow.querySelectorAll('[name^="particulars"][name*="[measurements]"]');
    prevInputs.forEach(prevInput => {
      const prevName = prevInput.getAttribute('name');
      const keyMatch = prevName.match(/\[measurements\]\[([^\]]+)\]/);
      if (!keyMatch) return;
      const key = keyMatch[1];
      const currInput = row.querySelector(`[name$="[measurements][${key}]"]`);
      if (currInput) {
        currInput.value = prevInput.value;
      }
    });

    // Copy custom measurements (name/value pairs)
    const prevCustoms = previousRow.querySelectorAll('.custom-measurement-item');
    const currCustomsContainer = row.querySelector('.custom-measurements-container');
    currCustomsContainer.innerHTML = ''; // Clear current custom measurements

    prevCustoms.forEach(prevCustom => {
      const nameInput = prevCustom.querySelector('.custom-measurement-name');
      const valueInput = prevCustom.querySelector('.custom-measurement-value');
      if (nameInput && valueInput) {
        const customId = Date.now() + Math.floor(Math.random() * 10000); // Unique ID
        currCustomsContainer.insertAdjacentHTML('beforeend', `
          <div class="custom-measurement-item" data-custom-id="${customId}">
            <div class="row g-2">
              <div class="col-md-6">
                <div class="measurement-item">
                  <label class="form-label">Measurement Name</label>
                  <input type="text" 
                         class="form-control form-control-sm custom-measurement-name" 
                         placeholder="Measurement name"
                         value="${nameInput.value}"
                         required>
                </div>
              </div>
              <div class="col-md-6">
                <div class="measurement-item">
                  <label class="form-label">Value</label>
                  <input type="text" 
                         class="form-control form-control-sm custom-measurement-value" 
                         placeholder="Measurement value"
                         value="${valueInput.value}"
                         required>
                </div>
              </div>
            </div>
            <div class="text-end mt-2">
              <button type="button" class="btn btn-sm btn-outline-danger remove-custom-measurement-btn">
                <i class="bi bi-trash"></i> Remove
              </button>
            </div>
          </div>
        `);
      }
    });

    formChanged = true;
  }
  
  if (e.target.closest('.remove-particular-btn')) {
    if (confirm('Are you sure you want to remove this item?')) {
      const row = e.target.closest('.particular-row');
      const itemId = row.dataset.itemId;

      if (itemId) {
        const hiddenInput = document.createElement('input');
        hiddenInput.type = 'hidden';
        hiddenInput.name = 'deleted_particulars[]';
        hiddenInput.value = itemId;
        document.getElementById('deleted-particulars-container').appendChild(hiddenInput);
      }

      row.remove();
      formChanged = true;
      updateBilling();
    }
  }
  
  if (e.target.closest('.image-upload-container')) {
    e.target.closest('.image-upload-container').querySelector('input[type="file"]').click();
  }
  
  if (e.target.closest('.remove-reference-btn')) {
    e.target.closest('.reference-image-wrapper').remove();
    formChanged = true;
  }
  
  if (e.target.closest('.add-drawing-btn')) {
    const row = e.target.closest('.particular-row');
    const container = row.querySelector('.drawings-container');
    const drawingIndex = container.querySelectorAll('.drawing-block').length;
    
    const newBlock = `
      <div class="drawing-block border rounded p-3 mb-3" data-drawing-index="${drawingIndex}">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h6 class="mb-0">Drawing #${drawingIndex + 1}</h6>
          <button type="button" class="btn btn-link text-danger p-0 remove-drawing-btn" title="Remove">
            <i class="bi bi-x-circle fs-5"></i>
          </button>
        </div>
        <div class="row g-3">
          <div class="col-md-12">
            <label class="form-label">Drawing Name</label>
            <input type="text" name="particulars[${row.dataset.index}][drawings][${drawingIndex}][name]" class="form-control" placeholder="Drawing name" required>
          </div>
          <div class="col-md-12 mt-2">
            <label class="form-label">Drawing</label>
            <div class="whiteboard-tools mb-2 d-flex align-items-center gap-2">
              <button type="button" class="drawing-tool active btn btn-outline-secondary btn-sm" data-tool="pen">Pen</button>
              <button type="button" class="drawing-tool btn btn-outline-secondary btn-sm" data-tool="line">Line</button>
              <button type="button" class="drawing-tool btn btn-outline-secondary btn-sm" data-tool="rectangle">Rectangle</button>
              <button type="button" class="drawing-tool btn btn-outline-secondary btn-sm" data-tool="circle">Circle</button>
              <button type="button" class="drawing-tool btn btn-outline-secondary btn-sm" data-tool="eraser">Eraser</button>
              <input type="color" class="form-control form-control-color" style="width:2.5rem;" value="#000000">
              <button type="button" class="btn btn-outline-danger btn-sm clear-drawing-btn" title="Clear">Clear</button>
            </div>
            <div class="position-relative" style="background:#fff; border:1px solid #ccc; border-radius:8px;">
              <canvas width="900" height="500" class="drawing-canvas w-100" style="display:block; background:#fff; border-radius:8px; cursor:crosshair; min-height:400px; min-width:600px;"></canvas>
              <input type="hidden" name="particulars[${row.dataset.index}][drawings][${drawingIndex}][image]" class="drawing-data" value="">
            </div>
          </div>
        </div>
      </div>
    `;
    
    container.insertAdjacentHTML('beforeend', newBlock);
    
    const newCanvas = container.lastElementChild.querySelector('.drawing-canvas');
    setupCanvas(newCanvas);
    
    formChanged = true;
  }

  if (e.target.closest('.remove-drawing-btn')) {
    const row = e.target.closest('.particular-row');
    const drawingBlock = e.target.closest('.drawing-block');
    drawingBlock.remove();

    const container = row.querySelector('.drawings-container');
    const remainingDrawings = container.querySelectorAll('.drawing-block');
    
    remainingDrawings.forEach((block, index) => {
      block.dataset.drawingIndex = index;
      block.querySelector('h6').textContent = `Drawing #${index + 1}`;
      
      const nameInput = block.querySelector('input[type="text"]');
      nameInput.name = nameInput.name.replace(/\[\d+\]/, `[${index}]`);
      
      const drawingInput = block.querySelector('.drawing-data');
      drawingInput.name = drawingInput.name.replace(/\[\d+\]/, `[${index}]`);
    });

    formChanged = true;
  }

  if (e.target.closest('.clear-drawing-btn')) {
    const canvas = e.target.closest('.drawing-block').querySelector('.drawing-canvas');
    const ctx = canvas.getContext('2d');
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    ctx.fillStyle = '#ffffff';
    ctx.fillRect(0, 0, canvas.width, canvas.height);
    e.target.closest('.drawing-block').querySelector('.drawing-data').value = '';
    formChanged = true;
  }

  if (e.target.closest('.add-custom-measurement-btn')) {
    const row = e.target.closest('.particular-row');
    const container = row.querySelector('.custom-measurements-container');
    const customId = Date.now();

    container.insertAdjacentHTML('beforeend', `
      <div class="custom-measurement-item" data-custom-id="${customId}">
        <div class="row g-2">
          <div class="col-md-6">
            <div class="measurement-item">
              <label class="form-label">Measurement Name</label>
              <input type="text" 
                     class="form-control form-control-sm custom-measurement-name" 
                     placeholder="Measurement name"
                     required>
            </div>
          </div>
          <div class="col-md-6">
            <div class="measurement-item">
              <label class="form-label">Value</label>
              <input type="text" 
                     class="form-control form-control-sm custom-measurement-value" 
                     placeholder="Measurement value"
                     required>
            </div>
          </div>
        </div>
        <div class="text-end mt-2">
          <button type="button" class="btn btn-sm btn-outline-danger remove-custom-measurement-btn">
            <i class="bi bi-trash"></i> Remove
          </button>
        </div>
      </div>
    `);
    
    formChanged = true;
  }

  if (e.target.closest('.remove-custom-measurement-btn')) {
    e.target.closest('.custom-measurement-item').remove();
    formChanged = true;
  }

  // Open reference image in new tab when clicked
  if (e.target.matches('.reference-image-wrapper img')) {
    window.open(e.target.src, '_blank');
    return;
  }
});

document.getElementById('purchaseForm').addEventListener('submit', async function(e) {
    e.preventDefault();

    // --- Custom validation for mandatory fields ---
    let missingFields = [];

    // Check address
    const address = document.getElementById('customerAddress').value.trim();
    if (!address) missingFields.push('Customer Address');

    // Check other required fields (add more as needed)
    const requiredFields = [
        { id: 'store', label: 'Store' },
        { id: 'orderTakenBy', label: 'Order By' },
        { id: 'assignToMaster', label: 'Assign To' },
        { id: 'orderDate', label: 'Order Date' },
        { id: 'deliveryDateCustomer', label: 'Delivery Date (Customer)' },
        { id: 'deliveryDateInhouse', label: 'Delivery Date (Inhouse)' },
        { id: 'customerName', label: 'Customer Name' },
        { id: 'customerMobile', label: 'Customer Mobile' }
    ];
    requiredFields.forEach(f => {
        const val = document.getElementById(f.id).value.trim();
        if (!val) missingFields.push(f.label);
    });

    // Check particulars (at least one item, and required fields in each)
    const particulars = document.querySelectorAll('.particular-row');
    if (particulars.length === 0) {
        missingFields.push('At least one Order Item');
    } else {
        particulars.forEach((row, idx) => {
            const name = row.querySelector(`[name$="[name]"]`);
            const type = row.querySelector(`[name$="[type]"]`);
            const price = row.querySelector(`[name$="[price]"]`);
            if (!name.value.trim()) missingFields.push(`Item Name (Item ${idx + 1})`);
            if (!type.value.trim()) missingFields.push(`Type (Item ${idx + 1})`);
            if (!price.value.trim()) missingFields.push(`Price (Item ${idx + 1})`);
        });
    }

    if (missingFields.length > 0) {
        alert('Please fill all mandatory fields:\n\n' + missingFields.join('\n'));
        return;
    }

    const submitBtn = e.target.querySelector('button[type="submit"]');
    const originalBtnText = submitBtn.innerHTML;
    submitBtn.innerHTML = '<i class="bi bi-arrow-repeat spin"></i> Processing...';
    submitBtn.disabled = true;

    try {
        // --- Collect custom measurements as name:value pairs ---
        document.querySelectorAll('.particular-row').forEach(row => {
            const index = row.dataset.index;
            const customs = row.querySelectorAll('.custom-measurement-item');
            customs.forEach(cm => {
                const nameInput = cm.querySelector('.custom-measurement-name');
                const valueInput = cm.querySelector('.custom-measurement-value');
                if (nameInput && valueInput && nameInput.value.trim() && valueInput.value.trim()) {
                    // Remove any previous custom measurement with this name
                    // (in case of duplicate names, last one wins)
                    // Set as particulars[index][measurements][name] = value
                    const fieldName = `particulars[${index}][measurements][${nameInput.value.trim()}]`;
                    // Remove any previous with same name (FormData will append, so we delete first)
                    this.querySelectorAll(`[name="${fieldName}"]`).forEach(el => el.remove());
                    // Add a hidden input so FormData picks it up
                    const hidden = document.createElement('input');
                    hidden.type = 'hidden';
                    hidden.name = fieldName;
                    hidden.value = valueInput.value.trim();
                    row.appendChild(hidden);
                }
            });
        });

        const formData = new FormData(this);

        document.querySelectorAll('.particular-row').forEach(row => {
            const index = row.dataset.index;
            const img = row.querySelector('.image-upload-container img');
            if (img && img.src.startsWith('data:')) {
                // Remove any existing file for this input
                formData.delete(`particulars[${index}][image]`);
                // Convert dataURL to Blob
                const arr = img.src.split(','), mime = arr[0].match(/:(.*?);/)[1],
                    bstr = atob(arr[1]), n = bstr.length, u8arr = new Uint8Array(n);
                for (let j = 0; j < n; j++) u8arr[j] = bstr.charCodeAt(j);
                formData.append(`particulars[${index}][image]`, new Blob([u8arr], {type: mime}), `item_${index}.png`);
            }
        });

        // --- Collect all reference images for each particular ---
        document.querySelectorAll('.particular-row').forEach(row => {
            const index = row.dataset.index;
            const wrappers = row.querySelectorAll('.reference-image-wrapper img');
            wrappers.forEach((img, i) => {
                if (img.src.startsWith('data:')) {
                    // Convert dataURL to Blob
                    const arr = img.src.split(','), mime = arr[0].match(/:(.*?);/)[1],
                        bstr = atob(arr[1]), n = bstr.length, u8arr = new Uint8Array(n);
                    for (let j = 0; j < n; j++) u8arr[j] = bstr.charCodeAt(j);
                    formData.append(`particulars[${index}][photos][]`, new Blob([u8arr], {type: mime}), `reference_${i}.png`);
                }
            });
        });

        const response = await fetch('update_order.php', {
            method: 'POST',
            body: formData
        });

        let result;
        try {
            const text = await response.text();
            try {
                result = JSON.parse(text);
            } catch (err) {
                alert('Server error: ' + text); // Show raw error for debugging
                submitBtn.innerHTML = originalBtnText;
                submitBtn.disabled = false;
                return;
            }
        } catch (error) {
            console.error('Fetch error:', error);
            alert('An error occurred while updating the order. Please try again.');
            submitBtn.innerHTML = originalBtnText;
            submitBtn.disabled = false;
            return;
        }

        // Always check result.success, regardless of response.ok
        if (result && result.success) {
            document.getElementById('successMessage').style.display = 'flex';
            formChanged = false;
        } else if (result && result.message) {
            alert('Error: ' + result.message);
        } else {
            alert('An unknown error occurred while updating the order');
        }
    } catch (error) {
        console.error('Error:', error);
        alert('An error occurred while updating the order');
    } finally {
        submitBtn.innerHTML = originalBtnText;
        submitBtn.disabled = false;
    }
});

window.addEventListener('beforeunload', function(e) {
  if (formChanged) {
    e.preventDefault();
    return e.returnValue = 'You have unsaved changes. Are you sure you want to leave?';
  }
});

// Button handlers for success message
document.getElementById('printReceipt').onclick = function() {
    const orderId = document.querySelector('input[name="order_id"]').value;
    window.open(`print_receipt.php?order_id=${orderId}`, '_blank');
};

document.getElementById('newOrder').onclick = function() {
    window.location.href = 'add_purchases.php';
};

document.getElementById('viewOrder').onclick = function() {
    window.location.href = 'view_pending_purchases.php';
};
</script>

<?php
// Simple footer if the includes/footer.php doesn't exist
if (!file_exists(__DIR__ . '/includes/footer.php')) {
    echo '</body></html>';
} else {
    include __DIR__ . '/includes/footer.php';
}
?>