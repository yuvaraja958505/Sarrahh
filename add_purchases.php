<?php
    include 'includes/header.php';
    include 'includes/db.php'; 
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

/* Stylish Order Mode Selector */
#orderModeSelector {
  display: flex;
  justify-content: center;
  gap: 1.5rem;
  margin-bottom: 2rem;
  flex-wrap: wrap;
}

.order-mode-btn {
  min-width: 180px;
  font-size: 1.15rem;
  font-weight: 500;
  border-radius: 2rem;
  padding: 0.75rem 2rem;
  box-shadow: 0 2px 8px rgba(0,0,0,0.07);
  transition: background 0.2s, color 0.2s, box-shadow 0.2s;
}

.order-mode-btn i {
  font-size: 1.3rem;
  margin-right: 0.5rem;
}

.order-mode-btn.active, .order-mode-btn:focus {
  background: #0d6efd !important;
  color: #fff !important;
  box-shadow: 0 4px 16px rgba(13,110,253,0.08);
}

@media (max-width: 767.98px) {
  #orderModeSelector {
    flex-direction: column;
    gap: 1rem;
  }
  .order-mode-btn {
    width: 100%;
    min-width: unset;
    font-size: 1rem;
    padding: 0.7rem 1.2rem;
  }
}
</style>

<div class="purchase-container">
<!-- Order Mode Selector -->
<div id="orderModeSelector" class="mb-4">
  <button type="button" class="btn btn-success order-mode-btn me-2" id="newOrderBtn">
    <i class="bi bi-plus-circle"></i> New Order
  </button>
  <button type="button" class="btn btn-primary order-mode-btn me-2" id="appendParticularsBtn">
    <i class="bi bi-pencil-square"></i> Add Items to Old Orders
  </button>
  <button type="button" class="btn btn-info text-white order-mode-btn" id="existingMemberBtn">
    <i class="bi bi-person-check"></i> New Order (Existing Member)
  </button>
</div>

<form id="purchaseForm" autocomplete="off" enctype="multipart/form-data">
    <input type="hidden" name="customerId" id="customerId">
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
                    echo "<option value='{$store['store_id']}'>{$store['store_name']}</option>";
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
                    echo "<option value='{$user['id']}'>{$user['name']}</option>";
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
                    echo "<option value='{$user['id']}'>{$user['name']}</option>";
                }
              ?>
            </select>
          </div>
          
          <div class="col-md-3">
            <label for="orderDate" class="form-label">Order Date <span class="text-danger">*</span></label>
            <input type="date" id="orderDate" name="orderDate" class="form-control" required>
          </div>

          <div class="col-md-3">
            <label for="deliveryDateInhouse" class="form-label">Delivery Date (Inhouse) <span class="text-danger">*</span></label>
            <input type="date" id="deliveryDateInhouse" name="deliveryDateInhouse" class="form-control" required>
          </div>
          
          <div class="col-md-3">
            <label for="deliveryDateCustomer" class="form-label">Delivery Date (Customer) <span class="text-danger">*</span></label>
            <input type="date" id="deliveryDateCustomer" name="deliveryDateCustomer" class="form-control" required>
          </div>
          
        
        </div>

        <h5 class="mt-4 mb-3"><i class="bi bi-person-circle"></i> Customer Details</h5>
        
        <div class="row g-4">
          <div class="col-md-3">
            <label for="customerName" class="form-label">Full Name <span class="text-danger">*</span></label>
            <input type="text" id="customerName" name="customerName" class="form-control" required>
          </div>
        
          <div class="col-md-3">
            <label for="customerAddress" class="form-label">Address</label>
            <input type="text" id="customerAddress" name="customerAddress" class="form-control">
          </div>
          
          <div class="col-md-3">
            <label for="customerMobile" class="form-label">Mobile <span class="text-danger">*</span></label>
            <input type="tel" id="customerMobile" name="customerMobile" class="form-control" pattern="[0-9]{10}" required>
          </div>
          
          <div class="col-md-3">
            <label for="customerWhatsapp" class="form-label">WhatsApp</label>
            <input type="tel" id="customerWhatsapp" name="customerWhatsapp" class="form-control" pattern="[0-9]{10}">
          </div>

          <div class="form-group form-check">
            <input type="checkbox" id="whatsappSame" name="whatsappSame" class="form-check-input" checked>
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
            <input type="number" id="totalAmount" name="totalAmount" class="form-control" readonly step="0.01">
          </div>
          <div class="col-md-4">
            <label for="advanceAmount" class="form-label">Advance Amount</label>
            <input type="number" id="advanceAmount" name="advanceAmount" class="form-control" min="0" step="0.01">
          </div>
          <div class="col-md-4">
            <label for="balanceAmount" class="form-label">Balance Amount</label>
            <input type="number" id="balanceAmount" name="balanceAmount" class="form-control" readonly step="0.01">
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
        <i class="bi bi-check-circle"></i> Save Order
      </button>
    </div>
</form>
</div>

<!-- Success Message Template -->
<div id="successTemplate" style="display:none;">
  <div class="card shadow-lg border-0 mx-auto" style="max-width: 420px;">
    <div class="card-body text-center py-5">
      <div class="mb-4">
        <span class="bg-success bg-gradient rounded-circle d-inline-flex align-items-center justify-content-center" style="width:70px; height:70px;">
          <i class="bi bi-check2-circle text-white" style="font-size:2.5rem;"></i>
        </span>
      </div>
      <h3 class="fw-bold mb-2 text-success">Order Saved!</h3>
      <p class="mb-3 fs-5">Your invoice is<br>
        <span class="order-number-display fw-bold fs-4 text-primary"></span>
      </p>
      <div class="d-grid gap-2 mt-4">
        <button class="btn btn-success btn-lg" id="printReceipt">
          <i class="bi bi-printer"></i> Print Receipt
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

<div id="appendOrderSection" style="display:none;">
  <label for="searchPhone" class="form-label">Enter Customer Phone Number</label>
  <input type="tel" id="searchPhone" class="form-control" placeholder="Enter phone number">
  <button type="button" class="btn btn-secondary mt-2" id="searchOrdersBtn">Search Orders</button>
  <div id="orderListSection" class="mt-3"></div>
</div>

<div id="existingMemberSection" style="display:none;">
  <div class="card bg-light border-info">
    <div class="card-body">
      <label for="searchMemberPhone" class="form-label fw-bold">Search Member by Phone Number</label>
      <div class="input-group">
        <input type="tel" id="searchMemberPhone" class="form-control form-control-lg" placeholder="Enter phone number">
        <button type="button" class="btn btn-info text-white" id="searchMemberBtn">
          <i class="bi bi-search"></i> Search
        </button>
      </div>
      <div id="memberListSection" class="mt-3"></div>
    </div>
  </div>
</div>

<div id="memberOrdersSection" style="display:none;">
    <div class="card border-primary">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <span><i class="bi bi-list-stars"></i> Previous Orders for <span id="selectedMemberNameLabel"></span></span>
            <button type="button" class="btn btn-sm btn-light" id="backToMemberListBtn">Back</button>
        </div>
        <div class="card-body">
            <div id="memberOrdersList" class="list-group"></div>
            <div class="text-center mt-3">
                <button type="button" class="btn btn-outline-secondary" id="skipToFormBtn">Skip to Blank Order</button>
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
    'frock': ['L', 'Yoke', 'SH', 'UB', 'MB', 'W','Point', 'Seat', 'Arm', 'SL(L W ,A)'],
    'others': ['L', 'SH', 'UB', 'MB', 'W', 'Hip', 'Seat', 'Arm', 'SL(L W ,A)', 'Point', 'Thigh', 'FN', 'BN', 'Pant L', 'Pant W', 'Bottom']
};

let particularIndex = 0;
let formChanged = false;

function createParticularRow(index, data = null) {
  const hasData = data !== null;
  const defaultImageHtml = `
    <i class="bi bi-cloud-arrow-up fs-3 text-primary"></i>
    <div class="small">Click to upload</div>
    <input type="file" name="particulars[${index}][image]" class="d-none" accept="image/*">
  `;
  
  const imageHtml = hasData && data.image ? 
    `<img src="${data.image}" class="w-100 h-100 object-fit-cover">
     <input type="file" name="particulars[${index}][image]" class="d-none" accept="image/*">` : 
    defaultImageHtml;

  const imageContainerClass = hasData && data.image ? 'has-image' : '';

  return `
<div class="particular-row border rounded p-3 mb-3" data-index="${index}">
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
          ${hasData && data.referenceImages ? 
            data.referenceImages.map(img => `
              <div class="reference-image-wrapper position-relative" style="width:120px; height:120px;">
                <img src="${img}" class="w-100 h-100 object-fit-cover rounded">
                <button type="button" class="btn btn-danger btn-sm remove-reference-btn position-absolute top-0 end-0 m-1">
                  <i class="bi bi-x"></i>
                </button>
              </div>
            `).join('') : ''
          }
          <div class="add-reference-btn border border-2 border-dashed rounded p-2 text-center" style="width:120px; height:120px; cursor:pointer;">
            <i class="bi bi-plus-lg text-primary"></i>
            <div class="small">Add Reference</div>
            <input type="file" class="d-none" name="particulars[${index}][photos][]" accept="image/*" multiple>
          </div>
        </div>
      </div>
    </div>
    
    <div class="col-md-9">
      <div class="row g-4">
        <div class="col-md-4">
          <label class="form-label">Item Name <span class="text-danger">*</span></label>
          <input type="text" name="particulars[${index}][name]" class="form-control" value="${hasData ? data.name : ''}" required>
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
              ${hasData && data.type ? 
                measurements[data.type].map(m => `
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
                `).join('') : ''
              }
            </div>
            
            <div class="custom-measurements-container mt-3">
              ${hasData && data.customMeasurements ? 
                data.customMeasurements.map(cm => `
                  <div class="custom-measurement-item" data-custom-id="${cm.id}">
                    <div class="row g-2">
                      <div class="col-md-6">
                        <div class="measurement-item">
                          <label class="form-label">Measurement Name</label>
                          <input type="text" 
                                 name="particulars[${index}][measurements][custom_${cm.id}_name]" 
                                 class="form-control form-control-sm" 
                                 placeholder="Measurement name"
                                 value="${cm.name}"
                                 required>
                        </div>
                      </div>
                      <div class="col-md-6">
                        <div class="measurement-item">
                          <label class="form-label">Value</label>
                          <input type="text" 
                                 name="particulars[${index}][measurements][custom_${cm.id}_value]" 
                                 class="form-control form-control-sm" 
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
                `).join('') : ''
              }
            </div>
          </div>
        </div>
        
        <!-- Drawings Section -->
        <div class="col-12 mt-3">
          <label class="form-label mb-2">Design Drawings</label>
          <div class="drawings-container">
            ${hasData && data.drawings ? 
              data.drawings.map((drawing, i) => `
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
                    </div>
                    <div class="col-md-12 mt-2">
                      <label class="form-label">Drawing</label>
                      <div class="whiteboard-tools mb-2 d-flex align-items-center gap-2">
                        <button type="button" class="drawing-tool active btn btn-outline-secondary btn-sm" data-tool="pen">Pen</button>
                        <button type="button" class="drawing-tool btn btn-outline-secondary btn-sm" data-tool="line">Line</button>
                        <button type="button" class="drawing-tool btn btn-outline-secondary btn-sm" data-tool="rectangle">Rectangle</button>
                        <button type="button" class="drawing-tool btn btn-outline-secondary btn-sm" data-tool="circle">Circle</button>
                        <button type="button" class="drawing-tool btn btn-outline-secondary btn-sm" data-tool="eraser">Eraser</button>
                        <button type="button" class="drawing-tool btn btn-outline-secondary btn-sm" data-tool="text">Text</button>
                        <input type="text" class="form-control form-control-sm text-tool-input" placeholder="Text" style="width:120px; display:none;">
                        <input type="color" class="form-control form-control-color" style="width:2.5rem;" value="#000000">
                        <button type="button" class="btn btn-outline-danger btn-sm clear-drawing-btn" title="Clear">Clear</button>
                      </div>
                      <div class="position-relative" style="background:#fff; border:1px solid #ccc; border-radius:8px;">
                        <canvas width="900" height="500" class="drawing-canvas w-100" style="display:block; background:#fff; border-radius:8px; cursor:crosshair; min-height:400px; min-width:600px;"></canvas>
                        <input type="hidden" name="particulars[${index}][drawings][${i}][image]" class="drawing-data" value="${drawing.image}">
                      </div>
                    </div>
                  </div>
                </div>
              `).join('') : ''
            }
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
  const textInput = toolsBar.querySelector('.text-tool-input');
  const clearBtn = toolsBar.querySelector('.clear-drawing-btn');
  const hiddenInput = canvas.parentElement.querySelector('.drawing-data');
  const container = canvas.parentElement; 

  // Set up canvas
  canvas.width = 900;
  canvas.height = 500;
  const ctx = canvas.getContext('2d');
  ctx.lineWidth = 2;
  ctx.strokeStyle = colorInput.value;
  ctx.lineCap = 'round';
  ctx.font = '20px Arial';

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
      canvas.style.cursor = (tool === 'eraser') ? 'not-allowed' : (tool === 'text') ? 'text' : 'crosshair';
      
      if (textInput) {
        textInput.style.display = (tool === 'text') ? 'block' : 'none';
      }
    };
  });

  // Color
  colorInput.oninput = function() {
    ctx.strokeStyle = colorInput.value;
    ctx.fillStyle = colorInput.value;
  };

  // Helper to create floating text
  function createFloatingText(x, y, text) {
    if (!text) return;
    
    const div = document.createElement('div');
    div.innerText = text;
    div.style.position = 'absolute';
    div.style.left = x + 'px';
    div.style.top = y + 'px';
    div.style.color = colorInput.value;
    div.style.font = 'bold 20px Arial';
    div.style.cursor = 'move';
    div.style.userSelect = 'none'; // prevent text selection while dragging
    div.style.border = '1px dashed transparent';
    div.style.padding = '2px';
    div.style.whiteSpace = 'nowrap';
    div.classList.add('canvas-floating-text');

    // Delete button
    const closeBtn = document.createElement('div');
    closeBtn.innerHTML = '<i class="bi bi-x-circle-fill text-danger"></i>';
    closeBtn.style.position = 'absolute';
    closeBtn.style.top = '-15px';
    closeBtn.style.right = '-15px';
    closeBtn.style.cursor = 'pointer';
    closeBtn.style.display = 'none'; // hidden by default
    closeBtn.onclick = function(e) {
      e.stopPropagation(); // prevent drag start
      div.remove();
      updateHidden();
    };
    div.appendChild(closeBtn);

    // Interaction events
    div.onmouseenter = () => {
      div.style.border = '1px dashed #666';
      closeBtn.style.display = 'block';
    };
    div.onmouseleave = () => {
      div.style.border = '1px dashed transparent';
      closeBtn.style.display = 'none';
    };

    // Drag functionality
    let isDragging = false;
    let dragStartX = 0;
    let dragStartY = 0;

    const startDrag = (e) => {
        // Only left mouse button or touch
        if (e.type === 'mousedown' && e.button !== 0) return;
        
        isDragging = true;
        const pageX = e.type.includes('touch') ? e.touches[0].pageX : e.pageX;
        const pageY = e.type.includes('touch') ? e.touches[0].pageY : e.pageY;
        
        // Calculate offset from current position
        const rect = div.getBoundingClientRect();
        const containerRect = container.getBoundingClientRect();
        
        // current relative pos
        const currentLeft = parseFloat(div.style.left);
        const currentTop = parseFloat(div.style.top);
        
        dragStartX = pageX - currentLeft;
        dragStartY = pageY - currentTop;
        
        e.preventDefault();
    };

    const doDrag = (e) => {
        if (!isDragging) return;
        const pageX = e.type.includes('touch') ? e.touches[0].pageX : e.pageX;
        const pageY = e.type.includes('touch') ? e.touches[0].pageY : e.pageY;

        let newX = pageX - dragStartX;
        let newY = pageY - dragStartY;

        // Boundary check (optional, but good for UI)
        newX = Math.max(0, Math.min(newX, canvas.width - div.offsetWidth));
        newY = Math.max(0, Math.min(newY, canvas.height - div.offsetHeight));

        div.style.left = newX + 'px';
        div.style.top = newY + 'px';
    };

    const stopDrag = () => {
      if(isDragging) {
        isDragging = false;
        updateHidden(); // Update canvas data when move ends
      }
    };

    div.addEventListener('mousedown', startDrag);
    div.addEventListener('touchstart', startDrag, {passive: false});
    
    // We attach move/up to window to handle dragging outside the element smoothly
    window.addEventListener('mousemove', doDrag);
    window.addEventListener('touchmove', doDrag, {passive: false});
    window.addEventListener('mouseup', stopDrag);
    window.addEventListener('touchend', stopDrag);

    container.appendChild(div);
  }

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
    // If clicking on a floating text, don't start drawing on canvas
    if (e.target.closest('.canvas-floating-text')) return;

    drawing = true;
    const pos = getPos(e);
    startX = lastX = pos.x;
    startY = lastY = pos.y;
    snapshot = ctx.getImageData(0, 0, canvas.width, canvas.height);
    
    if (tool === 'text') {
        if (textInput && textInput.value) {
           createFloatingText(pos.x, pos.y, textInput.value);
           updateHidden();
        }
        drawing = false;
        return;
    }

    if (tool === 'pen' || tool === 'eraser') move(e);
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
    // Create a temp canvas to combine logic
    const tempCanvas = document.createElement('canvas');
    tempCanvas.width = canvas.width;
    tempCanvas.height = canvas.height;
    const tempCtx = tempCanvas.getContext('2d');
    
    // Draw original canvas (background + drawings)
    tempCtx.drawImage(canvas, 0, 0);

    // Draw all floating text on top
    const texts = container.querySelectorAll('.canvas-floating-text');
    texts.forEach(div => {
       const rect = div.getBoundingClientRect();
       // We need positions relative to the canvas itself. 
       // Since the div is absolute in the container, and canvas assumes to fill container:
       // We can use div.style.left/top directly if we parsed them.
       const x = parseFloat(div.style.left);
       const y = parseFloat(div.style.top);
       
       // Because of 'dy' or padding, we might need a small adjustment
       // The text is drawn with baseline bottom-left usually in canvas, but div is top-left.
       // Roughly:
       tempCtx.font = div.style.font; // "bold 20px Arial"
       tempCtx.fillStyle = div.style.color;
       tempCtx.textBaseline = 'top';
       tempCtx.fillText(div.innerText, x, y);
    });

    hiddenInput.value = tempCanvas.toDataURL();
  }

  // Always add pointer, touch, and mouse events for maximum compatibility

  // Pointer events (for pen, stylus, some touch, and mouse)
  canvas.addEventListener('pointerdown', start);
  canvas.addEventListener('pointermove', function(e) { if (drawing) move(e); });
  canvas.addEventListener('pointerup', end);
  canvas.addEventListener('pointerleave', end);

  // Touch events (for finger on mobile/tablet)
  canvas.addEventListener('touchstart', function(e) { start(e); e.preventDefault(); }, {passive: false});
  canvas.addEventListener('touchmove', function(e) { if (drawing) move(e); e.preventDefault(); }, {passive: false});
  canvas.addEventListener('touchend', function(e) { end(e); e.preventDefault(); }, {passive: false});

  // Mouse events (for desktop)
  canvas.addEventListener('mousedown', start);
  canvas.addEventListener('mousemove', function(e) { if (drawing) move(e); });
  canvas.addEventListener('mouseup', end);
  canvas.addEventListener('mouseleave', end);

  // Remove old mouse/touch events if present
  canvas.onmousedown = null;
  canvas.onmousemove = null;
  canvas.onmouseup = null;
  canvas.onmouseleave = null;
  canvas.ontouchstart = null;
  canvas.ontouchmove = null;
  canvas.ontouchend = null;

  // Clear
  clearBtn.onclick = function() {
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    ctx.fillStyle = '#fff';
    ctx.fillRect(0, 0, canvas.width, canvas.height);
    // Remove all text
    container.querySelectorAll('.canvas-floating-text').forEach(t => t.remove());
    updateHidden();
  };

  canvas._drawingSetup = true;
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
}

document.addEventListener('DOMContentLoaded', function() {
  const today = new Date().toISOString().split('T')[0];
  document.getElementById('orderDate').value = today;

  document.getElementById('particularsContainer').innerHTML = createParticularRow(particularIndex++);
  
  const whatsappSameCheckbox = document.getElementById('whatsappSame');
  const customerMobile = document.getElementById('customerMobile');
  const customerWhatsapp = document.getElementById('customerWhatsapp');
  
  whatsappSameCheckbox.addEventListener('change', function() {
    customerWhatsapp.disabled = this.checked;
    if (this.checked) customerWhatsapp.value = customerMobile.value;
  });
  
  customerMobile.addEventListener('input', function() {
    if (whatsappSameCheckbox.checked) customerWhatsapp.value = this.value;
  });
  
  whatsappSameCheckbox.dispatchEvent(new Event('change'));
  
  document.getElementById('purchaseForm').addEventListener('change', () => formChanged = true);
  document.getElementById('purchaseForm').addEventListener('input', () => formChanged = true);
  
  // Update balance live as you type in advanceAmount
  document.getElementById('advanceAmount').addEventListener('input', updateBilling);

  // Initialize first canvas if any
  const firstCanvas = document.querySelector('.drawing-canvas');
  if (firstCanvas) setupCanvas(firstCanvas);

  // Hide form and append section initially
  document.getElementById('purchaseForm').style.display = 'none';
  document.getElementById('appendOrderSection').style.display = 'none';

  // Button handlers
  document.getElementById('newOrderBtn').onclick = function() {
    this.classList.add('active');
    document.getElementById('appendParticularsBtn').classList.remove('active');
    document.getElementById('orderModeSelector').style.display = 'none';
    document.getElementById('appendOrderSection').style.display = 'none';
    document.getElementById('purchaseForm').style.display = '';
    document.getElementById('customerId').value = ''; // Clear for new order
  };
  document.getElementById('appendParticularsBtn').onclick = function() {
    this.classList.add('active');
    document.getElementById('newOrderBtn').classList.remove('active');
    document.getElementById('existingMemberBtn').classList.remove('active');
    document.getElementById('orderModeSelector').style.display = 'none';
    document.getElementById('purchaseForm').style.display = 'none';
    document.getElementById('appendOrderSection').style.display = '';
    document.getElementById('existingMemberSection').style.display = 'none';
    document.getElementById('memberOrdersSection').style.display = 'none';
    document.getElementById('customerId').value = ''; // Reset
  };

  document.getElementById('existingMemberBtn').onclick = function() {
    this.classList.add('active');
    document.getElementById('newOrderBtn').classList.remove('active');
    document.getElementById('appendParticularsBtn').classList.remove('active');
    document.getElementById('orderModeSelector').style.display = 'none';
    document.getElementById('purchaseForm').style.display = 'none';
    document.getElementById('appendOrderSection').style.display = 'none';
    document.getElementById('existingMemberSection').style.display = '';
    document.getElementById('memberOrdersSection').style.display = 'none';
    document.getElementById('customerId').value = ''; // Reset
  };

  document.getElementById('backToMemberListBtn').onclick = function() {
    document.getElementById('memberOrdersSection').style.display = 'none';
    document.getElementById('existingMemberSection').style.display = '';
  };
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
    
    const referenceBtn = e.target.closest('.add-reference-btn input[type="file"]');
    if (referenceBtn) handleImageUpload(e.target, e.target.closest('.add-reference-btn'), true);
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
      // Get the full key (with underscores etc.)
      const prevName = prevInput.getAttribute('name');
      const keyMatch = prevName.match(/\[measurements\]\[([^\]]+)\]/);
      if (!keyMatch) return;
      const key = keyMatch[1];
      // Find the corresponding input in the current row by the same key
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
      const nameInput = prevCustom.querySelector('input[name*="_name"]');
      const valueInput = prevCustom.querySelector('input[name*="_value"]');
      if (nameInput && valueInput) {
        const customId = Date.now() + Math.floor(Math.random() * 10000); // Unique ID
        currCustomsContainer.insertAdjacentHTML('beforeend', `
          <div class="custom-measurement-item" data-custom-id="${customId}">
            <div class="row g-2">
              <div class="col-md-6">
                <div class="measurement-item">
                  <label class="form-label">Measurement Name</label>
                  <input type="text" 
                         name="particulars[${row.dataset.index}][measurements][custom_${customId}_name]" 
                         class="form-control form-control-sm" 
                         placeholder="Measurement name"
                         value="${nameInput.value}"
                         required>
                </div>
              </div>
              <div class="col-md-6">
                <div class="measurement-item">
                  <label class="form-label">Value</label>
                  <input type="text" 
                         name="particulars[${row.dataset.index}][measurements][custom_${customId}_value]" 
                         class="form-control form-control-sm" 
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
      e.target.closest('.particular-row').remove();
      formChanged = true;
      updateBilling();
    }
  }
  
  if (e.target.closest('.image-upload-container')) {
    e.target.closest('.image-upload-container').querySelector('input[type="file"]').click();
  }
  
  if (e.target.closest('.add-reference-btn')) {
    e.target.closest('.add-reference-btn').querySelector('input[type="file"]').click();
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
              <button type="button" class="drawing-tool btn btn-outline-secondary btn-sm" data-tool="text">Text</button>
              <input type="text" class="form-control form-control-sm text-tool-input" placeholder="Text" style="width:120px; display:none;">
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
                     name="particulars[${row.dataset.index}][measurements][custom_${customId}_name]" 
                     class="form-control form-control-sm" 
                     placeholder="Measurement name"
                     required>
            </div>
          </div>
          <div class="col-md-6">
            <div class="measurement-item">
              <label class="form-label">Value</label>
              <input type="text" 
                     name="particulars[${row.dataset.index}][measurements][custom_${customId}_value]" 
                     class="form-control form-control-sm" 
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

        const response = await fetch('save_purchase.php', {
            method: 'POST',
            body: formData
        });

        let result;
        try {
            result = await response.json();
        } catch (err) {
            alert('Server error: Invalid JSON response');
            submitBtn.innerHTML = originalBtnText;
            submitBtn.disabled = false;
            return;
        }

        // Always check result.success, regardless of response.ok
        if (result && result.success) {
            showSuccessMessage(result.order_number, result.order_id);
            formChanged = false;
        } else if (result && result.message) {
            alert('Error: ' + result.message);
        } else {
            alert('An unknown error occurred while saving the order');
        }
    } catch (error) {
        console.error('Error:', error);
        alert('An error occurred while saving the order');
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

// Show success message
function showSuccessMessage(orderNumber, orderId) {
    // Clone the template
    const template = document.getElementById('successTemplate');
    const clone = template.cloneNode(true);
    clone.removeAttribute('id');
    clone.style.display = '';

    // Set order number
    clone.querySelector('.order-number-display').textContent = orderNumber;

    // Button handlers
    clone.querySelector('#printReceipt').onclick = function() {
        window.open(`print_receipt.php?order_id=${orderId}`, '_blank');
    };
    clone.querySelector('#newOrder').onclick = function() {
        location.reload();
    };
    clone.querySelector('#viewOrder').onclick = function() {
        window.location.href = `view_pending_purchases.php`;
    };
    const appendBtn = clone.querySelector('#appendParticularsSameOrder');
if (appendBtn) {
    appendBtn.onclick = function() {
        // Hide success message and show phone search section
        document.querySelector('.purchase-container').innerHTML = '';
        document.getElementById('orderModeSelector').style.display = 'none';
        document.getElementById('purchaseForm').style.display = 'none';
        document.getElementById('appendOrderSection').style.display = '';
    };
}

    // Replace form with success message
    document.querySelector('.purchase-container').innerHTML = '';
    document.querySelector('.purchase-container').appendChild(clone);
}

document.getElementById('searchOrdersBtn').onclick = async function() {
  const phone = document.getElementById('searchPhone').value.trim();
  if (!phone) return alert('Enter phone number');
  const res = await fetch('fetch_orders_by_phone.php?phone=' + encodeURIComponent(phone));
  const orders = await res.json();
  let html = '';
  if (orders.length === 0) {
    html = '<div class="alert alert-warning">No orders found for this number.</div>';
  } else {
    html = '<label>Select Order:</label>';
    html += '<div class="list-group">';
    orders.forEach(order => {
      html += `<label class="list-group-item">
        <input type="radio" name="selectedOrderId" value="${order.order_id}" required>
        Order #${order.order_number} - ${order.order_date} - ${order.customer_name}
      </label>`;
    });
    html += '</div><button type="button" class="btn btn-primary mt-2" id="selectOrderBtn">Select</button>';
  }
  document.getElementById('orderListSection').innerHTML = html;
};

document.addEventListener('click', async function(e) {
  if (e.target && e.target.id === 'selectOrderBtn') {
    const selected = document.querySelector('input[name="selectedOrderId"]:checked');
    if (!selected) {
      alert('Please select an order.');
      return;
    }
    const orderId = selected.value;
    // Fetch order details
    const res = await fetch('fetch_order_details.php?order_id=' + encodeURIComponent(orderId));
    const data = await res.json();
    if (data.error) {
      alert('Order not found!');
      return;
    }
    // Fill form fields
    document.getElementById('store').value = data.store_id;
    document.getElementById('orderTakenBy').value = data.order_taken_by;
    document.getElementById('assignToMaster').value = data.assigned_master;
    document.getElementById('orderDate').value = data.order_date;
    document.getElementById('deliveryDateCustomer').value = data.delivery_date_customer;
    document.getElementById('deliveryDateInhouse').value = data.delivery_date_inhouse;
    document.getElementById('customerName').value = data.customer_name;
    document.getElementById('customerAddress').value = data.customer_address;
    document.getElementById('customerMobile').value = data.customer_mobile;
    document.getElementById('customerWhatsapp').value = data.customer_whatsapp;

    // Store selected order id in a hidden field
    let hidden = document.getElementById('appendOrderId');
    if (!hidden) {
      hidden = document.createElement('input');
      hidden.type = 'hidden';
      hidden.id = 'appendOrderId';
      hidden.name = 'appendOrderId';
      document.getElementById('purchaseForm').appendChild(hidden);
    }
    hidden.value = orderId;

    // Hide selector UI, show form
    document.getElementById('orderModeSelector').style.display = 'none';
    document.getElementById('appendOrderSection').style.display = 'none';
    document.getElementById('purchaseForm').style.display = '';

    // --- Load and display previous items for this order ---
    const oldItemsSectionId = 'oldItemsSection';
    let oldItemsSection = document.getElementById(oldItemsSectionId);
    if (!oldItemsSection) {
      oldItemsSection = document.createElement('div');
      oldItemsSection.id = oldItemsSectionId;
      oldItemsSection.className = 'mb-4';
      document.getElementById('purchaseForm').insertAdjacentElement('beforebegin', oldItemsSection);
    }

      fetch('fetch_order_items.php?order_id=' + encodeURIComponent(orderId))
        .then(res => res.json())
        .then(items => {
          if (!items.length) {
            oldItemsSection.innerHTML = '<div class="alert alert-warning">No previous items found for this order.</div>';
            return;
          }
          let html = '<div class="card"><div class="card-header bg-light fw-bold">Previous Items</div><div class="card-body">';
          items.forEach((item, idx) => {
            html += `<div class="mb-3 border-bottom pb-2">
              <div class="fw-bold">${item.item_name} <span class="badge bg-secondary">${item.item_type}</span></div>
              <div class="small text-muted">Measurements:</div>
              <div class="row g-2 mb-2">`;
            for (const [key, val] of Object.entries(item.measurements || {})) {
              html += `<div class="col-auto"><span class="badge bg-info">${key}: ${val}</span></div>`;
            }
            html += `</div>
              <button type="button" class="btn btn-sm btn-outline-primary copy-old-measurements-btn" data-item-index="${idx}">Copy to New Item</button>
            </div>`;
          });
          html += '</div></div>';
          oldItemsSection.innerHTML = html;
          // Store items for later use
          oldItemsSection.dataset.items = JSON.stringify(items);
        });
    }

  if (e.target.classList.contains('copy-old-measurements-btn')) {
    const idx = e.target.getAttribute('data-item-index');
    const oldItemsSection = document.getElementById('oldItemsSection');
    const items = JSON.parse(oldItemsSection.dataset.items || '[]');
    const item = items[idx];
    if (!item) return;

    // Find the last (currently editing) particular row
    const container = document.getElementById('particularsContainer');
    const rows = container.querySelectorAll('.particular-row');
    const row = rows[rows.length - 1];
    if (!row) return;

    // Fill measurements
    Object.entries(item.measurements || {}).forEach(([key, val]) => {
      const input = row.querySelector(`[name$="[measurements][${key}]"]`);
      if (input) input.value = val;
    });
    // Optionally, scroll to the row
    row.scrollIntoView({ behavior: 'smooth', block: 'center' });
  }

  if (e.target.classList.contains('copy-last-measurements-btn')) {
    const oldItemsSection = document.getElementById('oldMeasurementsSection');
    const item = JSON.parse(oldItemsSection.dataset.item || '{}');
    if (!item.measurements) return;

    // Find the last (currently editing) particular row
    const container = document.getElementById('particularsContainer');
    let rows = container.querySelectorAll('.particular-row');
    if (rows.length === 0) {
      document.getElementById('addParticularBtn').click();
      rows = container.querySelectorAll('.particular-row');
    }
    const row = rows[rows.length - 1];
    if (!row) return;

    // Fill measurements
    Object.entries(item.measurements || {}).forEach(([key, val]) => {
      const input = row.querySelector(`[name$="[measurements][${key}]"]`);
      if (input) input.value = val;
    });
    // Optionally, scroll to the row
    row.scrollIntoView({ behavior: 'smooth', block: 'center' });
  }
});

// Existing Member Search Logic
document.getElementById('searchMemberBtn').onclick = async function() {
  const phone = document.getElementById('searchMemberPhone').value.trim();
  if (!phone) return alert('Enter phone number');
  
  const res = await fetch('fetch_customers_by_phone.php?phone=' + encodeURIComponent(phone));
  const customers = await res.json();
  
  let html = '';
  if (customers.length === 0) {
    html = '<div class="alert alert-warning">No members found with this number.</div>';
  } else {
    html = '<label class="fw-bold mb-2">Select Member:</label>';
    html += '<div class="list-group shadow-sm">';
    customers.forEach(customer => {
      html += `<button type="button" class="list-group-item list-group-item-action select-member-btn" 
                data-id="${customer.customer_id}" 
                data-name="${customer.customer_name}" 
                data-mobile="${customer.mobile}"
                data-whatsapp="${customer.whatsapp_number}"
                data-address="${customer.address || ''}">
        <div class="d-flex justify-content-between align-items-center">
          <div>
            <div class="fw-bold">${customer.customer_name}</div>
            <div class="small text-muted"><i class="bi bi-phone"></i> ${customer.mobile}</div>
          </div>
          <i class="bi bi-chevron-right text-primary"></i>
        </div>
      </button>`;
    });
    html += `
      <button type="button" class="list-group-item list-group-item-action list-group-item-info create-new-member-btn mt-2 border-dashed" 
              data-mobile="${phone}">
        <div class="d-flex justify-content-between align-items-center">
          <div>
            <div class="fw-bold text-info"><i class="bi bi-person-plus-fill me-2"></i>Add as New Member</div>
            <div class="small text-muted">Create a fresh profile for this number</div>
          </div>
          <i class="bi bi-chevron-right"></i>
        </div>
      </button>
    `;
    html += '</div>';
  }
  document.getElementById('memberListSection').innerHTML = html;
};

document.addEventListener('click', async function(e) {
  const selectBtn = e.target.closest('.select-member-btn');
  if (selectBtn) {
    const data = selectBtn.dataset;
    document.getElementById('selectedMemberNameLabel').textContent = data.name;
    
    // Store customer data on the section for later use
    const ordersSection = document.getElementById('memberOrdersSection');
    ordersSection.dataset.customer = JSON.stringify(data);
    
    // Fetch orders for this member
    const res = await fetch(`fetch_orders_by_phone.php?phone=${encodeURIComponent(data.mobile)}&name=${encodeURIComponent(data.name)}`);
    const orders = await res.json();
    
    let html = '';
    if (orders.length === 0) {
      html = '<div class="alert alert-info">No previous orders found for this member.</div>';
    } else {
      orders.forEach(order => {
        html += `<button type="button" class="list-group-item list-group-item-action select-member-order-btn" 
                  data-order-id="${order.order_id}" 
                  data-order-number="${order.order_number}">
          <div class="d-flex justify-content-between align-items-center">
            <div>
              <div class="fw-bold">Order #${order.order_number} - ${order.customer_name}</div>
              <div class="small text-muted"><i class="bi bi-calendar-event"></i> ${order.order_date}</div>
            </div>
            <span class="badge bg-primary rounded-pill">Select</span>
          </div>
        </button>`;
      });
    }
    document.getElementById('memberOrdersList').innerHTML = html;
    
    // Switch UI
    document.getElementById('existingMemberSection').style.display = 'none';
    ordersSection.style.display = '';
    return;
  }

  const createNewBtn = e.target.closest('.create-new-member-btn');
  if (createNewBtn) {
    const mobile = createNewBtn.dataset.mobile;
    preFillAndShowForm({ 
      id: '', 
      name: '', 
      mobile: mobile, 
      whatsapp: mobile, 
      address: '' 
    });
    return;
  }

  const orderSelectBtn = e.target.closest('.select-member-order-btn');
  if (orderSelectBtn) {
    const orderId = orderSelectBtn.dataset.orderId;
    const customerData = JSON.parse(document.getElementById('memberOrdersSection').dataset.customer);
    
    preFillAndShowForm(customerData);
    
    // Fetch measurements for this SPECIFIC order
    fetchMeasurementsForOrder(orderId);
    return;
  }

  if (e.target.id === 'skipToFormBtn') {
    const customerData = JSON.parse(document.getElementById('memberOrdersSection').dataset.customer);
    preFillAndShowForm(customerData);
    
    // Try to fetch last measurements anyway as a fallback
    fetchLastMeasurementsForCustomer(customerData.id);
    return;
  }
});

function preFillAndShowForm(data) {
    document.getElementById('customerId').value = data.id || ''; // Set existing customer ID
    document.getElementById('customerName').value = data.name;
    document.getElementById('customerMobile').value = data.mobile;
    document.getElementById('customerWhatsapp').value = data.whatsapp;
    document.getElementById('customerAddress').value = data.address;
    
    if (data.mobile === data.whatsapp) {
      document.getElementById('whatsappSame').checked = true;
      document.getElementById('customerWhatsapp').disabled = true;
    } else {
      document.getElementById('whatsappSame').checked = false;
      document.getElementById('customerWhatsapp').disabled = false;
    }

    document.getElementById('orderModeSelector').style.display = 'none';
    document.getElementById('existingMemberSection').style.display = 'none';
    document.getElementById('memberOrdersSection').style.display = 'none';
    document.getElementById('purchaseForm').style.display = '';
}

async function fetchMeasurementsForOrder(orderId) {
    // We need an endpoint to get measurements from an order's items
    // Since fetch_order_items.php already exists, we can use it to get the last item's measurements
    const res = await fetch('fetch_order_items.php?order_id=' + encodeURIComponent(orderId));
    const items = await res.json();
    
    if (items && items.length > 0) {
        const lastItem = items[items.length - 1]; // Use last item of that order
        displayLastMeasurements({
            item_name: lastItem.item_name,
            item_type: lastItem.item_type,
            measurements: lastItem.measurements
        });
    } else {
        displayNoMeasurements();
    }
}

async function fetchLastMeasurementsForCustomer(customerId) {
    const res = await fetch('fetch_customer_last_measurements.php?customer_id=' + encodeURIComponent(customerId));
    const data = await res.json();
    if (data.error) {
        displayNoMeasurements();
    } else {
        displayLastMeasurements(data);
    }
}

function displayLastMeasurements(data) {
    const oldSectionId = 'oldMeasurementsSection';
    let oldSection = document.getElementById(oldSectionId);
    if (!oldSection) {
      oldSection = document.createElement('div');
      oldSection.id = oldSectionId;
      oldSection.className = 'mb-4';
      document.getElementById('purchaseForm').insertAdjacentElement('beforebegin', oldSection);
    }

    let mHtml = `<div class="card border-info shadow-sm">
      <div class="card-header bg-info text-white py-2">
        <i class="bi bi-rulers"></i> Measurements from Previous Order ${data.item_name ? '(' + data.item_name + ')' : ''}
      </div>
      <div class="card-body py-2">
        <div class="row g-2 mb-2">`;
    for (const [key, val] of Object.entries(data.measurements || {})) {
      mHtml += `<div class="col-auto"><span class="badge bg-light text-dark border">${key}: ${val}</span></div>`;
    }
    mHtml += `</div>
        <button type="button" class="btn btn-sm btn-info text-white copy-last-measurements-btn">Copy to Current Item</button>
      </div>
    </div>`;
    oldSection.innerHTML = mHtml;
    oldSection.dataset.item = JSON.stringify(data);
}

function displayNoMeasurements() {
    const oldSectionId = 'oldMeasurementsSection';
    let oldSection = document.getElementById(oldSectionId);
    if (oldSection) {
        oldSection.innerHTML = '<div class="alert alert-light border small text-muted">No measurements available to copy.</div>';
    }
}
</script>