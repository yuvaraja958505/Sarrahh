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
</style>

<div class="purchase-container">
<!-- Order Mode Selector -->complete="off" enctype="multipart/form-data">
<div id="orderModeSelector" class="mb-4">
  <button type="button" class="btn btn-success me-2" id="newOrderBtn">New Order</button>
  <button type="button" class="btn btn-primary" id="appendParticularsBtn">Append Particulars</button>
</div>  <i class="bi bi-file-earmark-text"></i> Order & Customer Information
      </div>
<form id="purchaseForm" autocomplete="off" enctype="multipart/form-data">
    <!-- Order & Customer Info Card -->bi-person-circle"></i> Order Details</h5>       
    <div class="card mb-4">">  
      <div class="card-header bg-primary text-white">
        <i class="bi bi-file-earmark-text"></i> Order & Customer Information
      </div><label for="store" class="form-label">Store <span class="text-danger">*</span></label>
      <div class="card-body">" name="store" class="form-select" required>
         <h5 class="mb-3"><i class="bi bi-person-circle"></i> Order Details</h5>       
        <div class="row g-4">  
                $stores = $conn->query("SELECT * FROM stores WHERE is_active = 1");
          <div class="col-md-3">$stores->fetch_assoc()) {
            <label for="store" class="form-label">Store <span class="text-danger">*</span></label>
            <select id="store" name="store" class="form-select" required>
              <option value="">Select Store</option>
              <?phpt>
                $stores = $conn->query("SELECT * FROM stores WHERE is_active = 1");
                while ($store = $stores->fetch_assoc()) {
                    echo "<option value='{$store['store_id']}'>{$store['store_name']}</option>";
                }l for="orderTakenBy" class="form-label">Order By <span class="text-danger">*</span></label>
              ?>ect id="orderTakenBy" name="orderTakenBy" class="form-select" required>
            </select> value="">Select Staff</option>
          </div>php
                $staff = $conn->query("SELECT * FROM users WHERE role = 'staff' AND is_active = 1");
          <div class="col-md-3">staff->fetch_assoc()) {
            <label for="orderTakenBy" class="form-label">Order By <span class="text-danger">*</span></label>
            <select id="orderTakenBy" name="orderTakenBy" class="form-select" required>
              <option value="">Select Staff</option>
              <?phpt>
                $staff = $conn->query("SELECT * FROM users WHERE role = 'staff' AND is_active = 1");
                while ($user = $staff->fetch_assoc()) {
                    echo "<option value='{$user['id']}'>{$user['name']}</option>";
                }l for="assignToMaster" class="form-label">Assign To <span class="text-danger">*</span></label>
              ?>ect id="assignToMaster" name="assignToMaster" class="form-select" required>
            </select> value="">Select Master</option>
          </div>php
                $staff = $conn->query("SELECT * FROM users WHERE role = 'user' AND is_active = 1");
          <div class="col-md-3">staff->fetch_assoc()) {
            <label for="assignToMaster" class="form-label">Assign To <span class="text-danger">*</span></label>
            <select id="assignToMaster" name="assignToMaster" class="form-select" required>
              <option value="">Select Master</option>
              <?phpt>
                $staff = $conn->query("SELECT * FROM users WHERE role = 'user' AND is_active = 1");
                while ($user = $staff->fetch_assoc()) {
                    echo "<option value='{$user['id']}'>{$user['name']}</option>";
                }l for="orderDate" class="form-label">Order Date <span class="text-danger">*</span></label>
              ?>ut type="date" id="orderDate" name="orderDate" class="form-control" required>
            </select>
          </div>
          <div class="col-md-3">
          <div class="col-md-3">Date" class="form-label">Delivery Date <span class="text-danger">*</span></label>
            <label for="orderDate" class="form-label">Order Date <span class="text-danger">*</span></label>
            <input type="date" id="orderDate" name="orderDate" class="form-control" required>
          </div>
        </div>
          <div class="col-md-3">
            <label for="deliveryDateInhouse" class="form-label">Delivery Date (Inhouse) <span class="text-danger">*</span></label>
            <input type="date" id="deliveryDateInhouse" name="deliveryDateInhouse" class="form-control" required>
          </div>ss="row g-4">
          <div class="col-md-3">
          <div class="col-md-3">Name" class="form-label">Full Name <span class="text-danger">*</span></label>
            <label for="deliveryDateCustomer" class="form-label">Delivery Date (Customer) <span class="text-danger">*</span></label>
            <input type="date" id="deliveryDateCustomer" name="deliveryDateCustomer" class="form-control" required>
          </div>
          <div class="col-md-3">
            <label for="customerAddress" class="form-label">Address</label>
        </div>nput type="text" id="customerAddress" name="customerAddress" class="form-control">
          </div>
        <h5 class="mt-4 mb-3"><i class="bi bi-person-circle"></i> Customer Details</h5>
          <div class="col-md-3">
        <div class="row g-4">merMobile" class="form-label">Mobile <span class="text-danger">*</span></label>
          <div class="col-md-3">="customerMobile" name="customerMobile" class="form-control" pattern="[0-9]{10}" required>
            <label for="customerName" class="form-label">Full Name <span class="text-danger">*</span></label>
            <input type="text" id="customerName" name="customerName" class="form-control" required>
          </div>lass="col-md-3">
            <label for="customerWhatsapp" class="form-label">WhatsApp</label>
          <div class="col-md-3">="customerWhatsapp" name="customerWhatsapp" class="form-control" pattern="[0-9]{10}">
            <label for="customerAddress" class="form-label">Address</label>
            <input type="text" id="customerAddress" name="customerAddress" class="form-control">
          </div>lass="form-group form-check">
            <input type="checkbox" id="whatsappSame" name="whatsappSame" class="form-check-input" checked>
          <div class="col-md-3">Same" class="form-check-label">WhatsApp same as mobile</label>
            <label for="customerMobile" class="form-label">Mobile <span class="text-danger">*</span></label>
            <input type="tel" id="customerMobile" name="customerMobile" class="form-control" pattern="[0-9]{10}" required>
          </div>
          
          <div class="col-md-3">
            <label for="customerWhatsapp" class="form-label">WhatsApp</label>
            <input type="tel" id="customerWhatsapp" name="customerWhatsapp" class="form-control" pattern="[0-9]{10}">
          </div>ss="bi bi-list-check"></i> Order Items</span>
  </div>
          <div class="form-group form-check">
            <input type="checkbox" id="whatsappSame" name="whatsappSame" class="form-check-input" checked>
            <label for="whatsappSame" class="form-check-label">WhatsApp same as mobile</label>
          </div>
        </div>="text-center mt-3">
      </div>n type="button" class="btn btn-primary btn-sm py-0 px-2" id="addParticularBtn">
    </div> class="bi bi-plus-lg" style="font-size: 0.8rem;"></i>
        <span style="font-size: 0.8rem;">Add Item</span>
   <div class="card mb-4">
  <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
    <span><i class="bi bi-list-check"></i> Order Items</span>
  </div>
  <div class="card-body">
    <div id="particularsContainer">
      <!-- Particular rows will be added here dynamically -->
    </div> class="card-header bg-primary text-white">
    <div class="text-center mt-3">></i> Billing
      <button type="button" class="btn btn-primary btn-sm py-0 px-2" id="addParticularBtn">
        <i class="bi bi-plus-lg" style="font-size: 0.8rem;"></i>
        <span style="font-size: 0.8rem;">Add Item</span>
      </button>class="col-md-4">
    </div>  <label for="totalAmount" class="form-label">Total Amount</label>
  </div>    <input type="number" id="totalAmount" name="totalAmount" class="form-control" readonly step="0.01">
</div>    </div>
          <div class="col-md-4">
    <!-- Billing Section -->nceAmount" class="form-label">Advance Amount</label>
    <div class="card mb-4">mber" id="advanceAmount" name="advanceAmount" class="form-control" min="0" step="0.01">
      <div class="card-header bg-primary text-white">
        <i class="bi bi-cash-coin"></i> Billing
      </div><label for="balanceAmount" class="form-label">Balance Amount</label>
      <div class="card-body">er" id="balanceAmount" name="balanceAmount" class="form-control" readonly step="0.01">
        <div class="row g-4">
          <div class="col-md-4">
            <label for="totalAmount" class="form-label">Total Amount</label>
            <input type="number" id="totalAmount" name="totalAmount" class="form-control" readonly step="0.01">
          </div>
          <div class="col-md-4">
            <label for="advanceAmount" class="form-label">Advance Amount</label>
            <input type="number" id="advanceAmount" name="advanceAmount" class="form-control" min="0" step="0.01">
          </div>="bi bi-arrow-counterclockwise"></i> Reset Form
          <div class="col-md-4">
            <label for="balanceAmount" class="form-label">Balance Amount</label>
            <input type="number" id="balanceAmount" name="balanceAmount" class="form-control" readonly step="0.01">
          </div>
        </div>
      </div>
    </div>

    <!-- Form Actions -->late -->
    <div class="d-flex justify-content-between mb-4">
      <button type="reset" class="btn btn-outline-secondary">th: 420px;">
        <i class="bi bi-arrow-counterclockwise"></i> Reset Form
      </button>s="mb-4">
      <button type="submit" class="btn btn-success">circle d-inline-flex align-items-center justify-content-center" style="width:70px; height:70px;">
        <i class="bi bi-check-circle"></i> Save Ordertyle="font-size:2.5rem;"></i>
      </button>
    </div>v>
</form>h3 class="fw-bold mb-2 text-success">Order Saved!</h3>
</div><p class="mb-3 fs-5">Your order number is<br>
        <span class="order-number-display fw-bold fs-4 text-primary"></span>
<!-- Success Message Template -->
<div id="successTemplate" style="display:none;">
  <div class="card shadow-lg border-0 mx-auto" style="max-width: 420px;">
    <div class="card-body text-center py-5">t Receipt
      <div class="mb-4">
        <span class="bg-success bg-gradient rounded-circle d-inline-flex align-items-center justify-content-center" style="width:70px; height:70px;">
          <i class="bi bi-check2-circle text-white" style="font-size:2.5rem;"></i>
        </span>n>
      </div>ton class="btn btn-outline-secondary btn-lg" id="viewOrder">
      <h3 class="fw-bold mb-2 text-success">Order Saved!</h3>
      <p class="mb-3 fs-5">Your order number is<br>
        <span class="order-number-display fw-bold fs-4 text-primary"></span>
      </p>
      <div class="d-grid gap-2 mt-4">
        <button class="btn btn-success btn-lg" id="printReceipt">
          <i class="bi bi-printer"></i> Print Receipt
        </button>s://code.jquery.com/jquery-3.7.1.min.js"></script>
        <button class="btn btn-outline-primary btn-lg" id="newOrder">tstrap.bundle.min.js"></script>
          <i class="bi bi-plus-circle"></i> New Order
        </button>s = {
        <button class="btn btn-outline-secondary btn-lg" id="viewOrder">,A]', 'Point', 'Thigh', 'FN', 'BN', 'Pant L', 'Pant W', 'Bottom'],
          <i class="bi bi-list"></i> View Orders, 'SL[L W ,A]', 'Point', 'FN', 'BN'],
        </button>L', 'SH', 'UB', 'MB', 'W', 'Arm', 'SL[L W ,A]', 'Point', 'FN', 'BN', 'Skirt L', 'SkirtW', 'Skirt Seat'],
      </div> ['L','Point', 'Yoke', 'SH', 'UB', 'MB', 'W', 'Seat', 'Arm', 'SL[L W ,A]'],
    </div>s': ['L', 'SH', 'UB', 'MB', 'W', 'Hip', 'Seat', 'Arm', 'SL[L W ,A]', 'Point', 'Thigh', 'FN', 'BN', 'Pant L', 'Pant W', 'Bottom']
  </div>
</div>
let particularIndex = 0;
<div id="appendOrderSection" style="display:none;">
  <label for="searchPhone" class="form-label">Enter Customer Phone Number</label>
  <input type="tel" id="searchPhone" class="form-control" placeholder="Enter phone number">
  <button type="button" class="btn btn-secondary mt-2" id="searchOrdersBtn">Search Orders</button>
  <div id="orderListSection" class="mt-3"></div>
</div> class="bi bi-cloud-arrow-up fs-3 text-primary"></i>
    <div class="small">Click to upload</div>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>-none" accept="image/*">
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
const measurements = {sData && data.image ? 
    'chudi': ['L', 'SH', 'UB', 'MB', 'W', 'Hip', 'Seat', 'Arm', 'SL[L W ,A]', 'Point', 'Thigh', 'FN', 'BN', 'Pant L', 'Pant W', 'Bottom'],
    'blouse': ['L', 'SH', 'UB', 'MB', 'W', 'Arm', 'SL[L W ,A]', 'Point', 'FN', 'BN'],age/*">` : 
    'lehenga': ['L', 'SH', 'UB', 'MB', 'W', 'Arm', 'SL[L W ,A]', 'Point', 'FN', 'BN', 'Skirt L', 'SkirtW', 'Skirt Seat'],
    'frock': ['L','Point', 'Yoke', 'SH', 'UB', 'MB', 'W', 'Seat', 'Arm', 'SL[L W ,A]'],
    'others': ['L', 'SH', 'UB', 'MB', 'W', 'Hip', 'Seat', 'Arm', 'SL[L W ,A]', 'Point', 'Thigh', 'FN', 'BN', 'Pant L', 'Pant W', 'Bottom']
};
  return `
let particularIndex = 0;ow border rounded p-3 mb-3" data-index="${index}">
let formChanged = false;tify-content-between align-items-center mb-3">
    <h5 class="mb-0">Particular ${parseInt(index) + 1}</h5>
function createParticularRow(index, data = null) {
  const hasData = data !== null;s="btn btn-sm btn-outline-primary copy-measurements-btn py-0 px-2">
  const defaultImageHtml = `s me-1"></i> Copy
    <i class="bi bi-cloud-arrow-up fs-3 text-primary"></i>
    <div class="small">Click to upload</div>m btn-danger remove-particular-btn py-0 px-2">
    <input type="file" name="particulars[${index}][image]" class="d-none" accept="image/*">
  `;  </button>
    </div>
  const imageHtml = hasData && data.image ? 
    `<img src="${data.image}" class="w-100 h-100 object-fit-cover">
     <input type="file" name="particulars[${index}][image]" class="d-none" accept="image/*">` : 
    defaultImageHtml;d-3">
      <label class="form-label">Item Image <span class="text-danger">*</span></label>
  const imageContainerClass = hasData && data.image ? 'has-image' : '';rounded p-3 text-center mb-3 ${imageContainerClass}" style="height:120px; cursor:pointer;">
        ${imageHtml}
  return `v>
<div class="particular-row border rounded p-3 mb-3" data-index="${index}">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0">Particular ${parseInt(index) + 1}</h5>wrap gap-2">
    <div class="d-flex align-items-center gap-2">
      <div class="form-check me-2">p(img => `
        <input class="form-check-input" type="checkbox" name="particulars[${index}][is_embroidery]" id="isEmbroidery${index}" ${hasData && data.is_embroidery ? 'checked' : ''}>
        <label class="form-check-label" for="isEmbroidery${index}">er rounded">
          Embroideryton type="button" class="btn btn-danger btn-sm remove-reference-btn position-absolute top-0 end-0 m-1">
        </label>  <i class="bi bi-x"></i>
      </div>    </button>
      <button type="button" class="btn btn-sm btn-outline-primary copy-measurements-btn py-0 px-2">
        <i class="bi bi-files me-1"></i> Copy
      </button>
      <button type="button" class="btn btn-sm btn-danger remove-particular-btn py-0 px-2">ter" style="width:120px; height:120px; cursor:pointer;">
        <i class="bi bi-x-lg"></i>g text-primary"></i>
      </button>v class="small">Add Reference</div>
    </div>  <input type="file" class="d-none" name="particulars[${index}][photos][]" accept="image/*" multiple>
  </div>  </div>
  <div class="row g-4">
    <div class="col-md-3">
      <label class="form-label">Item Image <span class="text-danger">*</span></label>
      <div class="image-upload-container border border-2 border-dashed rounded p-3 text-center mb-3 ${imageContainerClass}" style="height:120px; cursor:pointer;">
        ${imageHtml}md-9">
      </div>lass="row g-4">
      <div class="mt-3">md-4">
        <label class="form-label">Reference Images</label>"text-danger">*</span></label>
        <div class="reference-images-container d-flex flex-wrap gap-2">form-control" value="${hasData ? data.name : ''}" required>
          ${hasData && data.referenceImages ? 
            data.referenceImages.map(img => `
              <div class="reference-image-wrapper position-relative" style="width:120px; height:120px;">
                <img src="${img}" class="w-100 h-100 object-fit-cover rounded">lar-type" required>
                <button type="button" class="btn btn-danger btn-sm remove-reference-btn position-absolute top-0 end-0 m-1">
                  <i class="bi bi-x"></i>ta && data.type === 'chudi' ? 'selected' : ''}>Chudidhar</option>
                </button>="blouse" ${hasData && data.type === 'blouse' ? 'selected' : ''}>Blouse</option>
              </div>value="lehenga" ${hasData && data.type === 'lehenga' ? 'selected' : ''}>Lehenga</option>
            `).join('') : ''rock" ${hasData && data.type === 'frock' ? 'selected' : ''}>Frock</option>
          } <option value="others" ${hasData && data.type === 'others' ? 'selected' : ''}>Others</option>
          <div class="add-reference-btn border border-2 border-dashed rounded p-2 text-center" style="width:120px; height:120px; cursor:pointer;">
            <i class="bi bi-plus-lg text-primary"></i>
            <div class="small">Add Reference</div>
            <input type="file" class="d-none" name="particulars[${index}][photos][]" accept="image/*" multiple>
          </div> type="number" name="particulars[${index}][price]" class="form-control item-price" min="0" placeholder="0.00" value="${hasData ? data.price : ''}" required>
        </div>
      </div>
    </div>iv class="col-md-12">
          <label class="form-label">Description</label>
    <div class="col-md-9">particulars[${index}][description]" class="form-control" placeholder="Item description...">${hasData ? data.description : ''}</textarea>
      <div class="row g-4">
        <div class="col-md-4">
          <label class="form-label">Item Name <span class="text-danger">*</span></label>
          <input type="text" name="particulars[${index}][name]" class="form-control" value="${hasData ? data.name : ''}" required>
        </div> class="measurements-content">
        <div class="col-md-4">ements-header d-flex justify-content-between align-items-center mb-3">
          <label class="form-label">Type <span class="text-danger">*</span></label>
          <select name="particulars[${index}][type]" class="form-select particular-type" required>
            <option value="">Select Type</option>
            <option value="chudi" ${hasData && data.type === 'chudi' ? 'selected' : ''}>Chudidhar</option>
            <option value="blouse" ${hasData && data.type === 'blouse' ? 'selected' : ''}>Blouse</option>
            <option value="lehenga" ${hasData && data.type === 'lehenga' ? 'selected' : ''}>Lehenga</option>
            <option value="frock" ${hasData && data.type === 'frock' ? 'selected' : ''}>Frock</option>
            <option value="others" ${hasData && data.type === 'others' ? 'selected' : ''}>Others</option>
          </select>ass="measurements-grid row g-3">
        </div>${hasData && data.type ? 
        <div class="col-md-4">ata.type].map(m => `
          <label class="form-label">Price <span class="text-danger">*</span></label>
          <input type="number" name="particulars[${index}][price]" class="form-control item-price" min="0" placeholder="0.00" value="${hasData ? data.price : ''}" required>
        </div>        <label class="form-label">${m}</label>
                      <input type="text" 
        <div class="col-md-12">me="particulars[${index}][measurements][${m.replace(/\s+/g, '_')}]" 
          <label class="form-label">Description</label>ontrol-sm" 
          <textarea name="particulars[${index}][description]" class="form-control" placeholder="Item description...">${hasData ? data.description : ''}</textarea>
        </div>               value="${data.measurements && data.measurements[m] ? data.measurements[m] : ''}">
                    </div>
        <!-- Measurements Section -->
        <div class="col-12 mt-3 measurements-section" style="${hasData && data.type ? '' : 'display: none;'}">
          <div class="measurements-content">
            <div class="measurements-header d-flex justify-content-between align-items-center mb-3">
              <h5 class="mb-0">
                <i class="bi bi-rulers"></i> Measurements3">
              </h5>Data && data.customMeasurements ? 
              <button type="button" class="btn btn-sm btn-outline-primary add-custom-measurement-btn">
                <i class="bi bi-plus-circle"></i> Add Customcustom-id="${cm.id}">
              </button>v class="row g-2">
            </div>    <div class="col-md-6">
                        <div class="measurement-item">
            <div class="measurements-grid row g-3">>Measurement Name</label>
              ${hasData && data.type ? text" 
                measurements[data.type].map(m => `[${index}][measurements][custom_${cm.id}_name]" 
                  <div class="col-md-3 col-6">ontrol form-control-sm" 
                    <div class="measurement-item">urement name"
                      <label class="form-label">${m}</label>
                      <input type="text" >
                             name="particulars[${index}][measurements][${m.replace(/\s+/g, '_')}]" 
                             class="form-control form-control-sm" 
                             placeholder="${m}"
                             value="${data.measurements && data.measurements[m] ? data.measurements[m] : ''}">
                    </div><label class="form-label">Value</label>
                  </div>  <input type="text" 
                `).join('') : '' name="particulars[${index}][measurements][custom_${cm.id}_value]" 
              }                  class="form-control form-control-sm" 
            </div>               placeholder="Measurement value"
                                 value="${cm.value}"
            <div class="custom-measurements-container mt-3">
              ${hasData && data.customMeasurements ? 
                data.customMeasurements.map(cm => `
                  <div class="custom-measurement-item" data-custom-id="${cm.id}">
                    <div class="row g-2">mt-2">
                      <div class="col-md-6">class="btn btn-sm btn-outline-danger remove-custom-measurement-btn">
                        <div class="measurement-item">move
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
                                 placeholder="Measurement value"3" data-drawing-index="${i}">
                                 value="${cm.value}"-between align-items-center mb-3">
                                 required>ng #${i + 1}</h6>
                        </div>pe="button" class="btn btn-link text-danger p-0 remove-drawing-btn" title="Remove">
                      </div>ss="bi bi-x-circle fs-5"></i>
                    </div>on>
                    <div class="text-end mt-2">
                      <button type="button" class="btn btn-sm btn-outline-danger remove-custom-measurement-btn">
                        <i class="bi bi-trash"></i> Remove
                      </button>ass="form-label">Drawing Name</label>
                    </div>ut type="text" name="particulars[${index}][drawings][${i}][name]" class="form-control" value="${drawing.name}" placeholder="Drawing name" required>
                  </div>v>
                `).join('') : ''col-md-12 mt-2">
              }       <label class="form-label">Drawing</label>
            </div>    <div class="whiteboard-tools mb-2 d-flex align-items-center gap-2">
          </div>        <button type="button" class="drawing-tool active btn btn-outline-secondary btn-sm" data-tool="pen">Pen</button>
        </div>          <button type="button" class="drawing-tool btn btn-outline-secondary btn-sm" data-tool="line">Line</button>
                        <button type="button" class="drawing-tool btn btn-outline-secondary btn-sm" data-tool="rectangle">Rectangle</button>
        <!-- Drawings Section -->ype="button" class="drawing-tool btn btn-outline-secondary btn-sm" data-tool="circle">Circle</button>
        <div class="col-12 mt-3">ype="button" class="drawing-tool btn btn-outline-secondary btn-sm" data-tool="eraser">Eraser</button>
          <label class="form-label mb-2">Design Drawings</label>form-control-color" style="width:2.5rem;" value="#000000">
          <div class="drawings-container">on" class="btn btn-outline-danger btn-sm clear-drawing-btn" title="Clear">Clear</button>
            ${hasData && data.drawings ? 
              data.drawings.map((drawing, i) => `ve" style="background:#fff; border:1px solid #ccc; border-radius:8px;">
                <div class="drawing-block border rounded p-3 mb-3" data-drawing-index="${i}">display:block; background:#fff; border-radius:8px; cursor:crosshair; min-height:400px; min-width:600px;"></canvas>
                  <div class="d-flex justify-content-between align-items-center mb-3">}][image]" class="drawing-data" value="${drawing.image}">
                    <h6 class="mb-0">Drawing #${i + 1}</h6>
                    <button type="button" class="btn btn-link text-danger p-0 remove-drawing-btn" title="Remove">
                      <i class="bi bi-x-circle fs-5"></i>
                    </button>
                  </div>) : ''
                  <div class="row g-3">
                    <div class="col-md-12">
                      <label class="form-label">Drawing Name</label>m add-drawing-btn mt-2">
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
                        <input type="color" class="form-control form-control-color" style="width:2.5rem;" value="#000000">
                        <button type="button" class="btn btn-outline-danger btn-sm clear-drawing-btn" title="Clear">Clear</button>
                      </div>
                      <div class="position-relative" style="background:#fff; border:1px solid #ccc; border-radius:8px;">
                        <canvas width="900" height="500" class="drawing-canvas w-100" style="display:block; background:#fff; border-radius:8px; cursor:crosshair; min-height:400px; min-width:600px;"></canvas>
                        <input type="hidden" name="particulars[${index}][drawings][${i}][image]" class="drawing-data" value="${drawing.image}">
                      </div>ol-6">
                    </div>ement-item">
                  </div>form-label">${m}</label>
                </div>"text" 
              `).join('') : ''lars[${row.dataset.index}][measurements][${m.replace(/\s+/g, '_')}]" 
            }    class="form-control form-control-sm" 
          </div> placeholder="${m}">
          <button type="button" class="btn btn-outline-primary btn-sm add-drawing-btn mt-2">
            <i class="bi bi-plus-circle"></i> Add Drawing
          </button>
        </div>
      </div>
    </div>ySelector('.measurements-section').style.display = 'block';
  </div>
</div>
  `;tion handleImageUpload(input, container, isReference = false) {
} const files = input.files;
  if (!files || files.length === 0) return;
function updateMeasurements(row, type) {
  const container = row.querySelector('.measurements-grid');
  container.innerHTML = '';r = container.closest('.reference-images-container');
    for (let i = 0; i < files.length; i++) {
  measurements[type].forEach(m => {
    container.innerHTML += `eReader();
      <div class="col-md-3 col-6">nt) {
        <div class="measurement-item">eElement('div');
          <label class="form-label">${m}</label>pper position-relative';
          <input type="text"  '120px';
                 name="particulars[${row.dataset.index}][measurements][${m.replace(/\s+/g, '_')}]" 
                 class="form-control form-control-sm" 
                 placeholder="${m}">esult}" class="w-100 h-100 object-fit-cover rounded">
        </div>ton type="button" class="btn btn-danger btn-sm remove-reference-btn position-absolute top-0 end-0 m-1">
      </div><i class="bi bi-x"></i>
    `;    </button>
  });   `;
        referenceContainer.insertBefore(wrapper, referenceContainer.querySelector('.add-reference-btn'));
  row.querySelector('.measurements-section').style.display = 'block';
}     reader.readAsDataURL(file);
    }
function handleImageUpload(input, container, isReference = false) {if needed
  const files = input.files;
  if (!files || files.length === 0) return;
    const file = files[0];
  if (isReference) {ew FileReader();
    const referenceContainer = container.closest('.reference-images-container');
    for (let i = 0; i < files.length; i++) {
      const file = files[i]; preview image
      const reader = new FileReader();lector('img');
      reader.onload = function(event) {
        const wrapper = document.createElement('div');
        wrapper.className = 'reference-image-wrapper position-relative';
        wrapper.style.width = '120px';nt('img');
        wrapper.style.height = '120px';
        wrapper.innerHTML = `h-100 object-fit-cover';
          <img src="${event.target.result}" class="w-100 h-100 object-fit-cover rounded">
          <button type="button" class="btn btn-danger btn-sm remove-reference-btn position-absolute top-0 end-0 m-1">
            <i class="bi bi-x"></i>image');
          </button>
        `;
        referenceContainer.insertBefore(wrapper, referenceContainer.querySelector('.add-reference-btn'));
      };t.value = '';
      reader.readAsDataURL(file);
    }
    // Reset the file input so the same file can be uploaded again if needed
    input.value = '';
  } else {
    const file = files[0];s) {
    const reader = new FileReader();p) return;

    reader.onload = function(event) {
      // Remove any previous preview image-12').querySelector('.whiteboard-tools');
      const oldImg = container.querySelector('img');ng-tool');
      if (oldImg) oldImg.remove();ySelector('input[type="color"]');
  const clearBtn = toolsBar.querySelector('.clear-drawing-btn');
      // Add preview image, but DO NOT remove or replace the file input!);
      const img = document.createElement('img');
      img.src = event.target.result;
      img.className = 'w-100 h-100 object-fit-cover';
      container.prepend(img);
  const ctx = canvas.getContext('2d');
      container.classList.add('has-image');
    };strokeStyle = colorInput.value;
  ctx.lineCap = 'round';
    reader.readAsDataURL(file);
    input.value = '';age if any
  }f (hiddenInput.value) {
    const img = new Image();
  formChanged = true;tion() {
}     ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
    };
function setupCanvas(canvas) {e;
  if (!canvas || canvas._drawingSetup) return;
    ctx.fillStyle = '#fff';
  // Get tool controls canvas.width, canvas.height);
  const toolsBar = canvas.closest('.col-md-12').querySelector('.whiteboard-tools');
  const toolBtns = toolsBar.querySelectorAll('.drawing-tool');
  const colorInput = toolsBar.querySelector('input[type="color"]');
  const clearBtn = toolsBar.querySelector('.clear-drawing-btn');
  const hiddenInput = canvas.parentElement.querySelector('.drawing-data');hot = null;

  // Set up canvasg
  canvas.width = 900;n => {
  canvas.height = 500;tion() {
  const ctx = canvas.getContext('2d');t.remove('active'));
  ctx.lineWidth = 2;add('active');
  ctx.strokeStyle = colorInput.value;
  ctx.lineCap = 'round';r = (tool === 'eraser') ? 'not-allowed' : 'crosshair';
    };
  // Load existing image if any
  if (hiddenInput.value) {
    const img = new Image();
    img.onload = function() {on() {
      ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
    };
    img.src = hiddenInput.value;
  } else {ng logic
    ctx.fillStyle = '#fff';
    ctx.fillRect(0, 0, canvas.width, canvas.height);
  } let x, y;
    if (e.touches) {
  // Tool stateches[0].clientX - rect.left;
  let tool = 'pen';[0].clientY - rect.top;
  let drawing = false, startX = 0, startY = 0, lastX = 0, lastY = 0, snapshot = null;
      x = e.clientX - rect.left;
  // Tool switching - rect.top;
  toolBtns.forEach(btn => {
    btn.onclick = function() {dth / rect.width), y: y * (canvas.height / rect.height) };
      toolBtns.forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      tool = btn.dataset.tool;
      canvas.style.cursor = (tool === 'eraser') ? 'not-allowed' : 'crosshair';
    };nst pos = getPos(e);
  });tartX = lastX = pos.x;
    startY = lastY = pos.y;
  // Colorot = ctx.getImageData(0, 0, canvas.width, canvas.height);
  colorInput.oninput = function() {'eraser') draw(e);
    ctx.strokeStyle = colorInput.value;
  };
  function move(e) {
  // Drawing logicreturn;
  function getPos(e) {(e);
    const rect = canvas.getBoundingClientRect();
    let x, y;
    if (e.touches) {n') {
      x = e.touches[0].clientX - rect.left;
      y = e.touches[0].clientY - rect.top;
    } else if (e.clientX !== undefined) {
      x = e.clientX - rect.left;
      y = e.clientY - rect.top;
    } else if (e.pointerType) {s.y;
      x = e.clientX - rect.left;a(0, 0, canvas.width, canvas.height);
      y = e.clientY - rect.top;') {
    } ctx.save();
    return { x: x * (canvas.width / rect.width), y: y * (canvas.height / rect.height) };
  }   ctx.beginPath();
      ctx.arc(pos.x, pos.y, 12, 0, 2 * Math.PI);
  function start(e) {
    drawing = true;;
    const pos = getPos(e);ine') {
    startX = lastX = pos.x;orInput.value;
    startY = lastY = pos.y;
    snapshot = ctx.getImageData(0, 0, canvas.width, canvas.height);
    if (tool === 'pen' || tool === 'eraser') draw(e);
  }   ctx.stroke();
    } else if (tool === 'rectangle') {
  function move(e) {e = colorInput.value;
    if (!drawing) return;tX, startY, pos.x - startX, pos.y - startY);
    const pos = getPos(e);ircle') {
    ctx.putImageData(snapshot, 0, 0);lue;
      const radius = Math.sqrt(Math.pow(pos.x - startX, 2) + Math.pow(pos.y - startY, 2));
    if (tool === 'pen') {
      ctx.strokeStyle = colorInput.value;2 * Math.PI);
      ctx.beginPath();
      ctx.moveTo(lastX, lastY);
      ctx.lineTo(pos.x, pos.y);
      ctx.stroke();
      lastX = pos.x; lastY = pos.y;
      snapshot = ctx.getImageData(0, 0, canvas.width, canvas.height);
    } else if (tool === 'eraser') {
      ctx.save();se;
      ctx.globalCompositeOperation = 'destination-out';
      ctx.beginPath();
      ctx.arc(pos.x, pos.y, 12, 0, 2 * Math.PI);
      ctx.fill();Hidden() {
      ctx.restore();e = canvas.toDataURL();
    } else if (tool === 'line') {
      ctx.strokeStyle = colorInput.value;
      ctx.beginPath();
      ctx.moveTo(startX, startY);
      ctx.lineTo(pos.x, pos.y);
      ctx.stroke();= end;
    } else if (tool === 'rectangle') {
      ctx.strokeStyle = colorInput.value;
      ctx.strokeRect(startX, startY, pos.x - startX, pos.y - startY);
    } else if (tool === 'circle') { { e.preventDefault(); start(e); };
      ctx.strokeStyle = colorInput.value;
      const radius = Math.sqrt(Math.pow(pos.x - startX, 2) + Math.pow(pos.y - startY, 2));
      ctx.beginPath();
      ctx.arc(startX, startY, radius, 0, 2 * Math.PI);
      ctx.stroke();
    }vas.ontouchend = function(e) { e.preventDefault(); end(e); };
  }
  // Clear
  function end(e) {= function() {
    if (!drawing) return;anvas.width, canvas.height);
    move(e);Style = '#fff';
    drawing = false;0, canvas.width, canvas.height);
    updateHidden();
  };

  function updateHidden() {ue;
    hiddenInput.value = canvas.toDataURL();
  }
function updateBilling() {
  // --- Use pointer events for best compatibility ---
  canvas.onpointerdown = function(e) {ce').forEach(input => {
    canvas.setPointerCapture(e.pointerId); 0;
    start(e);val;
  };;
  canvas.onpointermove = function(e) {
    if (drawing) move(e);('totalAmount').value = total.toFixed(2);
  };
  canvas.onpointerup = function(e) {t.getElementById('advanceAmount').value) || 0;
    canvas.releasePointerCapture(e.pointerId);ue = (total - advance).toFixed(2);
    end(e);
  };
  canvas.onpointerleave = function(e) {aded', function() {
    end(e);ay = new Date().toISOString().split('T')[0];
  };cument.getElementById('orderDate').value = today;
  
  // Remove old mouse/touch events if present
  canvas.onmousedown = null;getDate() + 7);
  canvas.onmousemove = null;eliveryDate').value = nextWeek.toISOString().split('T')[0];
  canvas.onmouseup = null;
  canvas.onmouseleave = null;rticularsContainer').innerHTML = createParticularRow(particularIndex++);
  canvas.ontouchstart = null;
  canvas.ontouchmove = null; = document.getElementById('whatsappSame');
  canvas.ontouchend = null;cument.getElementById('customerMobile');
  const customerWhatsapp = document.getElementById('customerWhatsapp');
  // Clear
  clearBtn.onclick = function() {stener('change', function() {
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    ctx.fillStyle = '#fff';merWhatsapp.value = customerMobile.value;
    ctx.fillRect(0, 0, canvas.width, canvas.height);
    updateHidden();
  };stomerMobile.addEventListener('input', function() {
    if (whatsappSameCheckbox.checked) customerWhatsapp.value = this.value;
  canvas._drawingSetup = true;
} 
  whatsappSameCheckbox.dispatchEvent(new Event('change'));
function updateBilling() {
  let total = 0;ementById('purchaseForm').addEventListener('change', () => formChanged = true);
  document.querySelectorAll('.item-price').forEach(input => {nput', () => formChanged = true);
    const val = parseFloat(input.value) || 0;
    total += val;ce live as you type in advanceAmount
  });ument.getElementById('advanceAmount').addEventListener('input', updateBilling);
  
  document.getElementById('totalAmount').value = total.toFixed(2);
  const firstCanvas = document.querySelector('.drawing-canvas');
  const advance = parseFloat(document.getElementById('advanceAmount').value) || 0;
  document.getElementById('balanceAmount').value = (total - advance).toFixed(2);
}
document.getElementById('addParticularBtn').addEventListener('click', function() {
document.addEventListener('DOMContentLoaded', function() {ntainer');
  const today = new Date().toISOString().split('T')[0];cularRow(particularIndex++));
  document.getElementById('orderDate').value = today;
  
  document.getElementById('particularsContainer').innerHTML = createParticularRow(particularIndex++);
  items[items.length - 1].scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  const whatsappSameCheckbox = document.getElementById('whatsappSame');
  const customerMobile = document.getElementById('customerMobile');
  const customerWhatsapp = document.getElementById('customerWhatsapp');e', function(e) {
  if (e.target.classList.contains('particular-type')) {
  whatsappSameCheckbox.addEventListener('change', function() {
    customerWhatsapp.disabled = this.checked;
    if (this.checked) customerWhatsapp.value = customerMobile.value;
  }); else {
      row.querySelector('.measurements-section').style.display = 'none';
  customerMobile.addEventListener('input', function() {
    if (whatsappSameCheckbox.checked) customerWhatsapp.value = this.value;
  });
  if (e.target.type === 'file') {
  whatsappSameCheckbox.dispatchEvent(new Event('change'));ainer');
    if (container) handleImageUpload(e.target, container);
  document.getElementById('purchaseForm').addEventListener('change', () => formChanged = true);
  document.getElementById('purchaseForm').addEventListener('input', () => formChanged = true);
    if (referenceBtn) handleImageUpload(e.target, e.target.closest('.add-reference-btn'), true);
  // Update balance live as you type in advanceAmount
  document.getElementById('advanceAmount').addEventListener('input', updateBilling);
  if (e.target.classList.contains('item-price') || e.target.id === 'advanceAmount') {
  // Initialize first canvas if any
  const firstCanvas = document.querySelector('.drawing-canvas');
  if (firstCanvas) setupCanvas(firstCanvas);

  // Hide form and append section initiallyer').addEventListener('click', function(e) {
  document.getElementById('purchaseForm').style.display = 'none';
  document.getElementById('appendOrderSection').style.display = 'none';
    const container = document.getElementById('particularsContainer');
  // Button handlerstainer.querySelectorAll('.particular-row');
  document.getElementById('newOrderBtn').onclick = function() {
    document.getElementById('orderModeSelector').style.display = 'none';
    document.getElementById('appendOrderSection').style.display = 'none';
    document.getElementById('purchaseForm').style.display = '';
  };  return;
  document.getElementById('appendParticularsBtn').onclick = function() {
    document.getElementById('orderModeSelector').style.display = 'none';
    document.getElementById('purchaseForm').style.display = 'none';
    document.getElementById('appendOrderSection').style.display = '';
  };const previousType = previousRow.querySelector('[name$="[type]"]').value;
}); 
    if (!currentType || !previousType) {
document.getElementById('addParticularBtn').addEventListener('click', function() {
  const container = document.getElementById('particularsContainer');
  container.insertAdjacentHTML('beforeend', createParticularRow(particularIndex++));
  formChanged = true;
    if (currentType !== previousType) {
  const items = container.querySelectorAll('.particular-row');');
  items[items.length - 1].scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}); }
    
document.getElementById('particularsContainer').addEventListener('change', function(e) {
  if (e.target.classList.contains('particular-type')) {measurements][${m.replace(/\s+/g, '_')}]"]`);
    const row = e.target.closest('.particular-row');r(`[name$="[measurements][${m.replace(/\s+/g, '_')}]"]`);
    if (e.target.value) {
      updateMeasurements(row, e.target.value);
    } else {entInput.value = previousInput.value;
      row.querySelector('.measurements-section').style.display = 'none';
    });
  } 
    formChanged = true;
  if (e.target.type === 'file') {
    const container = e.target.closest('.image-upload-container');
    if (container) handleImageUpload(e.target, container);
    if (confirm('Are you sure you want to remove this item?')) {
    const referenceBtn = e.target.closest('.add-reference-btn input[type="file"]');
    if (referenceBtn) handleImageUpload(e.target, e.target.closest('.add-reference-btn'), true);
  }   updateBilling();
    }
  if (e.target.classList.contains('item-price') || e.target.id === 'advanceAmount') {
    updateBilling();
  }f (e.target.closest('.image-upload-container')) {
}); e.target.closest('.image-upload-container').querySelector('input[type="file"]').click();
  }
document.getElementById('particularsContainer').addEventListener('click', function(e) {
  if (e.target.closest('.copy-measurements-btn')) {
    const row = e.target.closest('.particular-row');ctor('input[type="file"]').click();
    const container = document.getElementById('particularsContainer');
    const rows = container.querySelectorAll('.particular-row');
    const currentIndex = Array.from(rows).indexOf(row);
    e.target.closest('.reference-image-wrapper').remove();
    if (currentIndex <= 0) {
      alert('No previous item to copy measurements from');
      return;
    }(e.target.closest('.add-drawing-btn')) {
    const row = e.target.closest('.particular-row');
    const previousRow = rows[currentIndex - 1];ngs-container');
    const drawingIndex = container.querySelectorAll('.drawing-block').length;
    // Copy all standard measurement fields that exist in both previous and current
    const prevInputs = previousRow.querySelectorAll('[name^="particulars"][name*="[measurements]"]');
    prevInputs.forEach(prevInput => {r rounded p-3 mb-3" data-drawing-index="${drawingIndex}">
      // Get the full key (with underscores etc.)n align-items-center mb-3">
      const prevName = prevInput.getAttribute('name');}</h6>
      const keyMatch = prevName.match(/\[measurements\]\[([^\]]+)\]/);move-drawing-btn" title="Remove">
      if (!keyMatch) return;x-circle fs-5"></i>
      const key = keyMatch[1];
      // Find the corresponding input in the current row by the same key
      const currInput = row.querySelector(`[name$="[measurements][${key}]"]`);
      if (currInput) {col-md-12">
        currInput.value = prevInput.value;ing Name</label>
      }     <input type="text" name="particulars[${row.dataset.index}][drawings][${drawingIndex}][name]" class="form-control" placeholder="Drawing name" required>
    });   </div>
          <div class="col-md-12 mt-2">
    // Copy custom measurements (name/value pairs)el>
    const prevCustoms = previousRow.querySelectorAll('.custom-measurement-item');
    const currCustomsContainer = row.querySelector('.custom-measurements-container');ary btn-sm" data-tool="pen">Pen</button>
    currCustomsContainer.innerHTML = ''; // Clear current custom measurementsdary btn-sm" data-tool="line">Line</button>
              <button type="button" class="drawing-tool btn btn-outline-secondary btn-sm" data-tool="rectangle">Rectangle</button>
    prevCustoms.forEach(prevCustom => {ss="drawing-tool btn btn-outline-secondary btn-sm" data-tool="circle">Circle</button>
      const nameInput = prevCustom.querySelector('input[name*="_name"]');econdary btn-sm" data-tool="eraser">Eraser</button>
      const valueInput = prevCustom.querySelector('input[name*="_value"]');tyle="width:2.5rem;" value="#000000">
      if (nameInput && valueInput) {class="btn btn-outline-danger btn-sm clear-drawing-btn" title="Clear">Clear</button>
        const customId = Date.now() + Math.floor(Math.random() * 10000); // Unique ID
        currCustomsContainer.insertAdjacentHTML('beforeend', `fff; border:1px solid #ccc; border-radius:8px;">
          <div class="custom-measurement-item" data-custom-id="${customId}">style="display:block; background:#fff; border-radius:8px; cursor:crosshair; min-height:400px; min-width:600px;"></canvas>
            <div class="row g-2">" name="particulars[${row.dataset.index}][drawings][${drawingIndex}][image]" class="drawing-data" value="">
              <div class="col-md-6">
                <div class="measurement-item">
                  <label class="form-label">Measurement Name</label>
                  <input type="text" 
                         name="particulars[${row.dataset.index}][measurements][custom_${customId}_name]" 
                         class="form-control form-control-sm" 
                         placeholder="Measurement name";
                         value="${nameInput.value}"
                         required>stElementChild.querySelector('.drawing-canvas');
                </div>vas);
              </div>
              <div class="col-md-6">
                <div class="measurement-item">
                  <label class="form-label">Value</label>
                  <input type="text" ng-btn')) {
                         name="particulars[${row.dataset.index}][measurements][custom_${customId}_value]" 
                         class="form-control form-control-sm" 
                         placeholder="Measurement value"
                         value="${valueInput.value}"
                         required>ector('.drawings-container');
                </div>wings = container.querySelectorAll('.drawing-block');
              </div>
            </div>ngs.forEach((block, index) => {
            <div class="text-end mt-2">x;
              <button type="button" class="btn btn-sm btn-outline-danger remove-custom-measurement-btn">
                <i class="bi bi-trash"></i> Remove
              </button> block.querySelector('input[type="text"]');
            </div>me = nameInput.name.replace(/\[\d+\]/, `[${index}]`);
          </div>
        `); drawingInput = block.querySelector('.drawing-data');
      }rawingInput.name = drawingInput.name.replace(/\[\d+\]/, `[${index}]`);
    });

    formChanged = true;
  }
  
  if (e.target.closest('.remove-particular-btn')) {
    if (confirm('Are you sure you want to remove this item?')) {tor('.drawing-canvas');
      e.target.closest('.particular-row').remove();
      formChanged = true;anvas.width, canvas.height);
      updateBilling();ffffff';
    }tx.fillRect(0, 0, canvas.width, canvas.height);
  } e.target.closest('.drawing-block').querySelector('.drawing-data').value = '';
    formChanged = true;
  if (e.target.closest('.image-upload-container')) {
    e.target.closest('.image-upload-container').querySelector('input[type="file"]').click();
  }f (e.target.closest('.add-custom-measurement-btn')) {
    const row = e.target.closest('.particular-row');
  if (e.target.closest('.add-reference-btn')) {m-measurements-container');
    e.target.closest('.add-reference-btn').querySelector('input[type="file"]').click();
  }
    container.insertAdjacentHTML('beforeend', `
  if (e.target.closest('.remove-reference-btn')) {stom-id="${customId}">
    e.target.closest('.reference-image-wrapper').remove();
    formChanged = true;ol-md-6">
  }         <div class="measurement-item">
              <label class="form-label">Measurement Name</label>
  if (e.target.closest('.add-drawing-btn')) {
    const row = e.target.closest('.particular-row');.index}][measurements][custom_${customId}_name]" 
    const container = row.querySelector('.drawings-container');
    const drawingIndex = container.querySelectorAll('.drawing-block').length;
                     required>
    const newBlock = `
      <div class="drawing-block border rounded p-3 mb-3" data-drawing-index="${drawingIndex}">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h6 class="mb-0">Drawing #${drawingIndex + 1}</h6>
          <button type="button" class="btn btn-link text-danger p-0 remove-drawing-btn" title="Remove">
            <i class="bi bi-x-circle fs-5"></i>
          </button>  name="particulars[${row.dataset.index}][measurements][custom_${customId}_value]" 
        </div>       class="form-control form-control-sm" 
        <div class="row g-3">der="Measurement value"
          <div class="col-md-12">
            <label class="form-label">Drawing Name</label>
            <input type="text" name="particulars[${row.dataset.index}][drawings][${drawingIndex}][name]" class="form-control" placeholder="Drawing name" required>
          </div>
          <div class="col-md-12 mt-2">
            <label class="form-label">Drawing</label>-outline-danger remove-custom-measurement-btn">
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
      </div>ElementById('purchaseForm').addEventListener('submit', async function(e) {
    `;preventDefault();
    
    container.insertAdjacentHTML('beforeend', newBlock);
    let missingFields = [];
    const newCanvas = container.lastElementChild.querySelector('.drawing-canvas');
    setupCanvas(newCanvas);
    const address = document.getElementById('customerAddress').value.trim();
    formChanged = true;ngFields.push('Customer Address');
  }
    // Check other required fields (add more as needed)
  if (e.target.closest('.remove-drawing-btn')) {
    const row = e.target.closest('.particular-row');
    const drawingBlock = e.target.closest('.drawing-block');
    drawingBlock.remove();ter', label: 'Assign To' },
        { id: 'orderDate', label: 'Order Date' },
    const container = row.querySelector('.drawings-container');
    const remainingDrawings = container.querySelectorAll('.drawing-block');
        { id: 'customerMobile', label: 'Customer Mobile' }
    remainingDrawings.forEach((block, index) => {
      block.dataset.drawingIndex = index;
      block.querySelector('h6').textContent = `Drawing #${index + 1}`;
        if (!val) missingFields.push(f.label);
      const nameInput = block.querySelector('input[type="text"]');
      nameInput.name = nameInput.name.replace(/\[\d+\]/, `[${index}]`);
       Check particulars (at least one item, and required fields in each)
      const drawingInput = block.querySelector('.drawing-data');ow');
      drawingInput.name = drawingInput.name.replace(/\[\d+\]/, `[${index}]`);
    }); missingFields.push('At least one Order Item');
    } else {
    formChanged = true;Each((row, idx) => {
  }         const name = row.querySelector(`[name$="[name]"]`);
            const type = row.querySelector(`[name$="[type]"]`);
  if (e.target.closest('.clear-drawing-btn')) {ame$="[price]"]`);
    const canvas = e.target.closest('.drawing-block').querySelector('.drawing-canvas');
    const ctx = canvas.getContext('2d');ingFields.push(`Type (Item ${idx + 1})`);
    ctx.clearRect(0, 0, canvas.width, canvas.height);sh(`Price (Item ${idx + 1})`);
    ctx.fillStyle = '#ffffff';
    ctx.fillRect(0, 0, canvas.width, canvas.height);
    e.target.closest('.drawing-block').querySelector('.drawing-data').value = '';
    formChanged = true;ength > 0) {
  }     alert('Please fill all mandatory fields:\n\n' + missingFields.join('\n'));
        return;
  if (e.target.closest('.add-custom-measurement-btn')) {
    const row = e.target.closest('.particular-row');
    const container = row.querySelector('.custom-measurements-container');
    const customId = Date.now();itBtn.innerHTML;
    submitBtn.innerHTML = '<i class="bi bi-arrow-repeat spin"></i> Processing...';
    container.insertAdjacentHTML('beforeend', `
      <div class="custom-measurement-item" data-custom-id="${customId}">
        <div class="row g-2">
          <div class="col-md-6">mData(this);
            <div class="measurement-item">
              <label class="form-label">Measurement Name</label> => {
              <input type="text" aset.index;
                     name="particulars[${row.dataset.index}][measurements][custom_${customId}_name]" 
                     class="form-control form-control-sm" 
                     placeholder="Measurement name"s input
                     required>e(`particulars[${index}][image]`);
            </div> Convert dataURL to Blob
          </div>const arr = img.src.split(','), mime = arr[0].match(/:(.*?);/)[1],
          <div class="col-md-6">arr[1]), n = bstr.length, u8arr = new Uint8Array(n);
            <div class="measurement-item">) u8arr[j] = bstr.charCodeAt(j);
              <label class="form-label">Value</label>][image]`, new Blob([u8arr], {type: mime}), `item_${index}.png`);
              <input type="text" 
                     name="particulars[${row.dataset.index}][measurements][custom_${customId}_value]" 
                     class="form-control form-control-sm" 
                     placeholder="Measurement value" particular ---
                     required>All('.particular-row').forEach(row => {
            </div>index = row.dataset.index;
          </div>t wrappers = row.querySelectorAll('.reference-image-wrapper img');
        </div>appers.forEach((img, i) => {
        <div class="text-end mt-2">ith('data:')) {
          <button type="button" class="btn btn-sm btn-outline-danger remove-custom-measurement-btn">
            <i class="bi bi-trash"></i> Remove','), mime = arr[0].match(/:(.*?);/)[1],
          </button>     bstr = atob(arr[1]), n = bstr.length, u8arr = new Uint8Array(n);
        </div>      for (let j = 0; j < n; j++) u8arr[j] = bstr.charCodeAt(j);
      </div>        formData.append(`particulars[${index}][photos][]`, new Blob([u8arr], {type: mime}), `reference_${i}.png`);
    `);         }
            });
    formChanged = true;
  }
        const response = await fetch('save_purchase.php', {
  if (e.target.closest('.remove-custom-measurement-btn')) {
    e.target.closest('.custom-measurement-item').remove();
    formChanged = true;
  }
});     if (!response.ok) throw new Error('Network response was not ok');
        const result = await response.json();
document.getElementById('purchaseForm').addEventListener('submit', async function(e) {
    e.preventDefault();ess) {
            // alert('Order saved successfully!');
    // --- Custom validation for mandatory fields ---esult.order_id);
    let missingFields = [];alse;
        } else {
    // Check addressrror: ' + result.message);
    const address = document.getElementById('customerAddress').value.trim();
    if (!address) missingFields.push('Customer Address');
        console.error('Error:', error);
    // Check other required fields (add more as needed)');
    const requiredFields = [
        { id: 'store', label: 'Store' },nText;
        { id: 'orderTakenBy', label: 'Order By' },
        { id: 'assignToMaster', label: 'Assign To' },
        { id: 'orderDate', label: 'Order Date' },
        { id: 'deliveryDateCustomer', label: 'Delivery Date (Customer)' },
        { id: 'deliveryDateInhouse', label: 'Delivery Date (Inhouse)' },
        { id: 'customerName', label: 'Customer Name' },
        { id: 'customerMobile', label: 'Customer Mobile' }
    ];turn e.returnValue = 'You have unsaved changes. Are you sure you want to leave?';
    requiredFields.forEach(f => {
        const val = document.getElementById(f.id).value.trim();
        if (!val) missingFields.push(f.label);
    }); success message
function showSuccessMessage(orderNumber, orderId) {
    // Check particulars (at least one item, and required fields in each)
    const particulars = document.querySelectorAll('.particular-row');
    if (particulars.length === 0) {e(true);
        missingFields.push('At least one Order Item');
    } else {yle.display = '';
        particulars.forEach((row, idx) => {
            const name = row.querySelector(`[name$="[name]"]`);
            const type = row.querySelector(`[name$="[type]"]`);orderNumber;
            const price = row.querySelector(`[name$="[price]"]`);
            if (!name.value.trim()) missingFields.push(`Item Name (Item ${idx + 1})`);
            if (!type.value.trim()) missingFields.push(`Type (Item ${idx + 1})`);
            if (!price.value.trim()) missingFields.push(`Price (Item ${idx + 1})`);
        });
    }lone.querySelector('#newOrder').onclick = function() {
        location.reload();
    if (missingFields.length > 0) {
        alert('Please fill all mandatory fields:\n\n' + missingFields.join('\n'));
        return;location.href = `view_pending_purchases.php`;
    };

    const submitBtn = e.target.querySelector('button[type="submit"]');
    const originalBtnText = submitBtn.innerHTML;).innerHTML = '';
    submitBtn.innerHTML = '<i class="bi bi-arrow-repeat spin"></i> Processing...';
    submitBtn.disabled = true;
</script>    try {        const formData = new FormData(this);        document.querySelectorAll('.particular-row').forEach(row => {            const index = row.dataset.index;            const img = row.querySelector('.image-upload-container img');            if (img && img.src.startsWith('data:')) {                // Remove any existing file for this input                formData.delete(`particulars[${index}][image]`);                // Convert dataURL to Blob                const arr = img.src.split(','), mime = arr[0].match(/:(.*?);/)[1],                    bstr = atob(arr[1]), n = bstr.length, u8arr = new Uint8Array(n);                for (let j = 0; j < n; j++) u8arr[j] = bstr.charCodeAt(j);                formData.append(`particulars[${index}][image]`, new Blob([u8arr], {type: mime}), `item_${index}.png`);            }        });        // --- Collect all reference images for each particular ---        document.querySelectorAll('.particular-row').forEach(row => {            const index = row.dataset.index;            const wrappers = row.querySelectorAll('.reference-image-wrapper img');            wrappers.forEach((img, i) => {                if (img.src.startsWith('data:')) {                    // Convert dataURL to Blob                    const arr = img.src.split(','), mime = arr[0].match(/:(.*?);/)[1],                        bstr = atob(arr[1]), n = bstr.length, u8arr = new Uint8Array(n);                    for (let j = 0; j < n; j++) u8arr[j] = bstr.charCodeAt(j);                    formData.append(`particulars[${index}][photos][]`, new Blob([u8arr], {type: mime}), `reference_${i}.png`);                }            });        });        const response = await fetch('save_purchase.php', {            method: 'POST',            body: formData        });        if (!response.ok) throw new Error('Network response was not ok');        const result = await response.json();        if (result.success) {            // alert('Order saved successfully!');            showSuccessMessage(result.order_number, result.order_id);            formChanged = false;        } else {            alert('Error: ' + result.message);        }    } catch (error) {        console.error('Error:', error);        alert('An error occurred while saving the order');    } finally {        submitBtn.innerHTML = originalBtnText;        submitBtn.disabled = false;    }});window.addEventListener('beforeunload', function(e) {
  if (formChanged) {
    e.preventDefault();
    return e.returnValue = 'You have unsaved changes. Are you sure you want to leave?';
  }
}); // Show success messagefunction showSuccessMessage(orderNumber, orderId) {    // Clone the template    const template = document.getElementById('successTemplate');    const clone = template.cloneNode(true);    clone.removeAttribute('id');    clone.style.display = '';    // Set order number    clone.querySelector('.order-number-display').textContent = orderNumber;    // Button handlers    clone.querySelector('#printReceipt').onclick = function() {        window.open(`print_receipt.php?order_id=${orderId}`, '_blank');    };    clone.querySelector('#newOrder').onclick = function() {        location.reload();    };    clone.querySelector('#viewOrder').onclick = function() {        window.location.href = `view_pending_purchases.php`;    };    // Replace form with success message    document.querySelector('.purchase-container').innerHTML = '';    document.querySelector('.purchase-container').appendChild(clone);}document.getElementById('searchOrdersBtn').onclick = async function() {  const phone = document.getElementById('searchPhone').value.trim();  if (!phone) return alert('Enter phone number');  const res = await fetch('fetch_orders_by_phone.php?phone=' + encodeURIComponent(phone));  const orders = await res.json();  let html = '';  if (orders.length === 0) {    html = '<div class="alert alert-warning">No orders found for this number.</div>';  } else {    html = '<label>Select Order:</label>';    html += '<div class="list-group">';    orders.forEach(order => {      html += `<label class="list-group-item">        <input type="radio" name="selectedOrderId" value="${order.order_id}" required>        Order #${order.order_number} - ${order.order_date}      </label>`;    });    html += '</div><button type="button" class="btn btn-primary mt-2" id="selectOrderBtn">Select</button>';  }  document.getElementById('orderListSection').innerHTML = html;};document.addEventListener('click', async function(e) {  if (e.target && e.target.id === 'selectOrderBtn') {    const selected = document.querySelector('input[name="selectedOrderId"]:checked');    if (!selected) {      alert('Please select an order.');      return;    }    const orderId = selected.value;    // Fetch order details    const res = await fetch('fetch_order_details.php?order_id=' + encodeURIComponent(orderId));    const data = await res.json();    if (data.error) {      alert('Order not found!');      return;    }    // Fill form fields    document.getElementById('store').value = data.store_id;    document.getElementById('orderTakenBy').value = data.order_taken_by;    document.getElementById('assignToMaster').value = data.assigned_master;    document.getElementById('orderDate').value = data.order_date;    document.getElementById('deliveryDateCustomer').value = data.delivery_date_customer;    document.getElementById('deliveryDateInhouse').value = data.delivery_date_inhouse;    document.getElementById('customerName').value = data.customer_name;    document.getElementById('customerAddress').value = data.customer_address;    document.getElementById('customerMobile').value = data.customer_mobile;    document.getElementById('customerWhatsapp').value = data.customer_whatsapp;    // Store selected order id in a hidden field    let hidden = document.getElementById('appendOrderId');    if (!hidden) {      hidden = document.createElement('input');      hidden.type = 'hidden';      hidden.id = 'appendOrderId';      hidden.name = 'appendOrderId';      document.getElementById('purchaseForm').appendChild(hidden);    }    hidden.value = orderId;    // Hide selector UI, show form    document.getElementById('orderModeSelector').style.display = 'none';    document.getElementById('appendOrderSection').style.display = 'none';    document.getElementById('purchaseForm').style.display = '';    // --- Load and display previous items for this order ---    fetch('fetch_order_items.php?order_id=' + encodeURIComponent(orderId))      .then(res => res.json())      .then(items => {        if (!items.length) {          oldItemsSection.innerHTML = '<div class="alert alert-warning">No previous items found for this order.</div>';          return;        }        let html = '<div class="card"><div class="card-header bg-light fw-bold">Previous Items</div><div class="card-body">';        items.forEach((item, idx) => {          html += `<div class="mb-3 border-bottom pb-2">            <div class="fw-bold">${item.item_name} <span class="badge bg-secondary">${item.item_type}</span></div>            <div class="small text-muted">Measurements:</div>            <div class="row g-2 mb-2">`;          for (const [key, val] of Object.entries(item.measurements || {})) {            html += `<div class="col-auto"><span class="badge bg-info">${key}: ${val}</span></div>`;          }          html += `</div>            <button type="button" class="btn btn-sm btn-outline-primary copy-old-measurements-btn" data-item-index="${idx}">Copy to New Item</button>          </div>`;        });        html += '</div></div>';        oldItemsSection.innerHTML = html;        // Store items for later use        oldItemsSection.dataset.items = JSON.stringify(items);      });  }});</script>