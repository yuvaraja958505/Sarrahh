<?php
include 'includes/db.php';

if (!isset($_GET['order_id']) || !is_numeric($_GET['order_id'])) {
    die('Invalid order ID');
}

$order_id = intval($_GET['order_id']);

// Fetch store details
$store_query = $conn->query("
    SELECT s.store_name, s.store_address, s.contact_number, o.store_id
    FROM stores s
    JOIN orders o ON s.store_id = o.store_id
    WHERE o.order_id = $order_id
");

if ($store_query === false) {
    die("Query failed: " . $conn->error);
}

if ($store_query->num_rows === 0) {
    $store_id_query = $conn->query("SELECT store_id FROM orders WHERE order_id = $order_id");
    $store_id = ($store_id_query && $store_id_query->num_rows > 0) 
        ? $store_id_query->fetch_assoc()['store_id'] 
        : 'unknown';
    
    die("Store details not found for order ID: $order_id (store ID: $store_id)");
}

$store = $store_query->fetch_assoc();

$order_query = $conn->query("
    SELECT o.*, s.store_name, u1.name as order_taken_by, u2.name as assigned_master,
           c.customer_name, c.address as customer_address, c.mobile as customer_mobile, c.whatsapp_number as customer_whatsapp
    FROM orders o
    LEFT JOIN stores s ON o.store_id = s.store_id
    LEFT JOIN users u1 ON o.order_taken_by = u1.id
    LEFT JOIN users u2 ON o.assigned_master = u2.id
    LEFT JOIN customers c ON o.customer_id = c.customer_id
    WHERE o.order_id = $order_id
");

if ($order_query === false) {
    die("Query failed: " . $conn->error);
}

if ($order_query->num_rows === 0) {
    die('Order not found');
}

$order = $order_query->fetch_assoc();

$particulars_query = $conn->query("
    SELECT * FROM order_items 
    WHERE order_id = $order_id
    ORDER BY item_id
");

if ($particulars_query === false) {
    die("Particulars query failed: " . $conn->error);
}

$particulars = [];
while ($row = $particulars_query->fetch_assoc()) {
    $particulars[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice #<?php echo htmlspecialchars($order['order_number']); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #2c3e50;
            --secondary: #3498db;
            --accent: #e74c3c;
            --light-bg: #f8f9fa;
            --border: #e0e0e0;
            --text: #333;
            --text-light: #777;
            --whatsapp: #25D366;
            --error: #d9534f;
        }
        
        body {
            font-family: 'Roboto', sans-serif;
            background-color: #f5f7fa;
            color: var(--text);
            line-height: 1.6;
            margin: 0;
            padding: 20px;
        }
        
        .invoice-wrapper {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            box-shadow: 0 5px 30px rgba(0,0,0,0.1);
            position: relative;
            overflow: hidden;
        }
        
        .watermark {
            position: absolute;
            font-family: 'Playfair Display', serif;
            font-size: 120px;
            color: rgba(0,0,0,0.03);
            font-weight: 700;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-30deg);
            z-index: 0;
            pointer-events: none;
            white-space: nowrap;
        }
        
        .invoice-header {
            padding: 30px;
            background: var(--primary);
            color: white;
            position: relative;
            overflow: hidden;
        }
        
        .header-content {
            display: flex;
            justify-content: space-between;
            position: relative;
            z-index: 1;
        }
        
        .company-info h1 {
            font-family: 'Playfair Display', serif;
            font-size: 28px;
            margin: 0 0 10px;
        }
        
        .company-info p {
            margin: 5px 0;
            opacity: 0.9;
            font-size: 14px;
        }
        
        .invoice-meta {
            text-align: right;
        }
        
        .invoice-meta h2 {
            font-size: 24px;
            margin: 0 0 10px;
            font-weight: 500;
        }
        
        .invoice-meta .badge {
            display: inline-block;
            background: rgba(255,255,255,0.2);
            padding: 5px 15px;
            border-radius: 4px;
            font-size: 14px;
        }
        
        .invoice-body {
            padding: 30px;
            position: relative;
        }
        
        .grid-2col {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 30px;
        }
        
        .info-card {
            border: 1px solid var(--border);
            border-radius: 6px;
            padding: 20px;
        }
        
        .info-card h3 {
            font-family: 'Playfair Display', serif;
            font-size: 18px;
            margin: 0 0 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--border);
        }
        
        .info-row {
            display: flex;
            margin-bottom: 8px;
            font-size: 14px;
        }
        
        .info-label {
            min-width: 120px;
            font-weight: 500;
            color: var(--text-light);
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 30px 0;
        }
        
        th {
            text-align: left;
            padding: 12px 15px;
            background: var(--light-bg);
            font-weight: 500;
            text-transform: uppercase;
            font-size: 13px;
            letter-spacing: 0.5px;
            color: var(--text-light);
        }
        
        td {
            padding: 12px 15px;
            border-bottom: 1px solid var(--border);
        }
        
        .text-right {
            text-align: right;
        }
        
        .totals-table {
            width: 300px;
            margin-left: auto;
            margin-top: 20px;
        }
        
        .totals-table td {
            border-bottom: none;
            padding: 8px 15px;
        }
        
        .totals-table tr:last-child td {
            border-top: 2px solid var(--border);
            font-weight: 700;
            font-size: 16px;
            color: var(--accent);
        }
        
        .invoice-footer {
            padding: 20px 30px;
            background: var(--light-bg);
            text-align: center;
            font-size: 14px;
            color: var(--text-light);
        }
        
        .signature-area {
            margin-top: 50px;
            display: flex;
            justify-content: flex-end;
        }
        
        .signature-box {
            width: 250px;
            text-align: center;
        }
        
        .signature-line {
            height: 1px;
            background: var(--text);
            margin: 20px 0 5px;
        }
        
        .print-actions {
            text-align: center;
            margin: 30px auto;
            max-width: 800px;
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .btn {
            padding: 10px 25px;
            border-radius: 4px;
            border: none;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-primary {
            background: var(--primary);
            color: white;
        }
        
        .btn-primary:hover {
            background: #1a252f;
        }
        
        .btn-secondary {
            background: #e0e0e0;
            color: var(--text);
        }
        
        .btn-secondary:hover {
            background: #d0d0d0;
        }
        
        .btn-whatsapp {
            background: var(--whatsapp);
            color: white;
        }
        
        .btn-whatsapp:hover {
            background: #128C7E;
        }
        
        .btn:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }
        
        .error-message {
            color: var(--error);
            background-color: #f2dede;
            padding: 10px;
            border-radius: 4px;
            margin: 10px 0;
            border: 1px solid #ebccd1;
            display: none;
            width: 100%;
            text-align: center;
        }
        
        .number-format-hint {
            font-size: 12px;
            color: var(--text-light);
            margin-top: 5px;
        }
        
        @media print {
            body {
                background: none;
                padding: 0;
            }
            .invoice-wrapper {
                box-shadow: none;
            }
            .no-print {
                display: none;
            }
            .watermark {
                opacity: 0.1;
            }
        }
        
        @media (max-width: 600px) {
            .grid-2col {
                grid-template-columns: 1fr;
            }
            
            .header-content {
                flex-direction: column;
                gap: 20px;
            }
            
            .invoice-meta {
                text-align: left;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="print-actions no-print">
        <div id="whatsappError" class="error-message"></div>
       
        <button class="btn btn-whatsapp" onclick="sendViaWhatsApp()">
            <i class="fab fa-whatsapp"></i> Send via WhatsApp (Web)
        </button>
        <button class="btn btn-whatsapp" onclick="sendViaWhatsAppMobile()">
            <i class="fab fa-whatsapp"></i> Send via WhatsApp (Mobile App)
        </button>
        
        <button class="btn btn-primary" onclick="window.print()">
            <i class="fas fa-print"></i> Print Invoice
        </button>

        <button class="btn btn-secondary" onclick="downloadInvoicePDF()">
            <i class="fas fa-file-pdf"></i> Download PDF
        </button>

         <button class="btn btn-secondary" onclick="window.close()">
            <i class="fas fa-times"></i> Close
        </button>
        
        <div class="number-format-hint">
            Note: WhatsApp numbers should include country code (e.g., 91xxxxxxxxxx for India)
        </div>
    </div>
    
    <div class="invoice-wrapper">
        <div class="watermark">SARRAHH</div>
        
        <div class="invoice-header">
            <div class="header-content">
                <div class="company-info">
                    <h1>Sarrahh Boutique & Tailors</h1>
                    <p><?php echo htmlspecialchars($store['store_address']); ?></p>
                    <p>Phone: <?php echo htmlspecialchars($store['contact_number']); ?></p>
                </div>
                <div class="invoice-meta">
                    <h2>INVOICE</h2>
                    <p>Date: <?php echo htmlspecialchars(date('F j, Y', strtotime($order['order_date']))); ?></p>
                    <span class="badge">#<?php echo htmlspecialchars($order['order_number']); ?></span>
                </div>
            </div>
        </div>
        
        <div class="invoice-body">
            <div class="grid-2col">
                <div class="info-card">
                    <h3>Bill To</h3>
                    <div class="info-row">
                        <div class="info-label">Name:</div>
                        <div><?php echo htmlspecialchars($order['customer_name']); ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Address:</div>
                        <div><?php echo htmlspecialchars($order['customer_address']); ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Mobile:</div>
                        <div><?php echo htmlspecialchars($order['customer_mobile']); ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">WhatsApp:</div>
                        <div><?php echo htmlspecialchars($order['customer_whatsapp']); ?></div>
                    </div>
                </div>
                
                <div class="info-card">
                    <h3>Order Details</h3>
                    <div class="info-row">
                        <div class="info-label">Delivery Date:</div>
                        <div><?php echo htmlspecialchars(date('F j, Y', strtotime($order['delivery_date_customer']))); ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Order Taken By:</div>
                        <div><?php echo htmlspecialchars($order['order_taken_by']); ?></div>
                    </div>
                </div>
            </div>
            
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Description</th>
                        <th>Type</th>
                        <th class="text-right">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($particulars as $index => $item): ?>
                    <tr>
                        <td><?php echo $index + 1; ?></td>
                        <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                        <td><?php echo htmlspecialchars(ucfirst($item['item_type'])); ?></td>
                        <td class="text-right editable-amount" 
                            contenteditable="true"
                            style="background:#fffbe6; border:1px dashed #f59e0b;"
                            data-item-id="<?php echo $item['item_id']; ?>"
                        >₹<?php echo number_format($item['price'], 2); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <table class="totals-table">
                <tr>
                    <td>Subtotal:</td>
                    <td class="text-right" id="subtotalCell">₹<?php echo number_format($order['total_amount'], 2); ?></td>
                </tr>
                <tr>
                    <td>Advance Paid:</td>
                    <td class="text-right editable-advance" 
                        id="advanceCell"
                        contenteditable="true"
                        style="background:#fffbe6; border:1px dashed #f59e0b;"
                    >₹<?php echo number_format($order['advance_amount'], 2); ?></td>
                </tr>
                <tr>
                    <td>Balance Due:</td>
                    <td class="text-right" id="balanceCell">₹<?php echo number_format($order['balance_amount'], 2); ?></td>
                </tr>
            </table>
            
            <div class="signature-area">
                <div class="signature-box">
                    <div class="signature-line"></div>
                    <p>Authorized Signature</p>
                </div>
            </div>
        </div>
        
        <div class="invoice-footer">
            <p>Thank you for your trust in us! • For any inquiries, please contact <?php echo htmlspecialchars($store['store_name']); ?> at <?php echo htmlspecialchars($store['contact_number']); ?></p>
        </div>
    </div>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <script>
        // Helper function to format WhatsApp numbers
        function formatWhatsAppNumber(number) {
            if (!number) return null;
            
            // Remove all non-digit characters
            let cleanNumber = number.replace(/\D/g, '');
            
            // Remove leading zeros (international dialing prefix)
            while (cleanNumber.startsWith('0')) {
                cleanNumber = cleanNumber.substring(1);
            }
            
            // If number starts with '+' but wasn't removed by replace, handle it
            if (cleanNumber.startsWith('+')) {
                cleanNumber = cleanNumber.substring(1);
            }
            
            // Ensure number has minimum required digits
            if (cleanNumber.length < 10) {
                return null; // Invalid number
            }
            
            // If number is 10 digits, assume it's Indian and add country code
            if (cleanNumber.length === 10) {
                cleanNumber = '91' + cleanNumber;
            }
            
            return cleanNumber;
        }
        
        // Show error message
        function showError(message) {
            const errorDiv = document.getElementById('whatsappError');
            errorDiv.textContent = message;
            errorDiv.style.display = 'block';
            setTimeout(() => {
                errorDiv.style.display = 'none';
            }, 5000);
        }
        
        async function sendViaWhatsApp() {
            try {
                // Check if WhatsApp number exists
                const whatsappNumber = '<?php echo $order["customer_whatsapp"]; ?>';
                if (!whatsappNumber) {
                    showError('No WhatsApp number found for this customer.');
                    return;
                }

                // Format and validate WhatsApp number
                const cleanWhatsappNumber = formatWhatsAppNumber(whatsappNumber);
                if (!cleanWhatsappNumber) {
                    showError('Invalid WhatsApp number format. Please ensure it contains country code and proper digits.');
                    return;
                }

                // Show loading indicator
                const whatsappBtn = document.querySelector('.btn-whatsapp');
                const originalText = whatsappBtn.innerHTML;
                whatsappBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Preparing...';
                whatsappBtn.disabled = true;

                // Create the PDF
                const element = document.querySelector('.invoice-wrapper');
                const opt = {
                    margin: 10,
                    filename: 'invoice_<?php echo $order["order_number"]; ?>.pdf',
                    image: { type: 'jpeg', quality: 0.98 },
                    html2canvas: { scale: 2 },
                    jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
                };

                // Generate PDF as Blob
                const pdfBlob = await html2pdf().from(element).set(opt).outputPdf('blob');
                
                // Create WhatsApp message
                const message = `💠 Sarrahh Boutique & Tailors Invoice - Order Confirmation\n\nDear <?php echo $order["customer_name"]; ?>,\n\nWe're delighted to confirm your order with Sarrahh Boutique & Tailors!\n\n📌 Order Details:\nInvoice No: #<?php echo $order['order_number']; ?>\nDate: <?php echo date('F j, Y', strtotime($order['order_date'])); ?>\nDelivery Date: <?php echo date('F j, Y', strtotime($order['delivery_date_customer'])); ?>\n\n💰 Payment Summary:\nTotal Amount: ₹<?php echo number_format($order['total_amount'], 2); ?>\nAdvance Paid: ₹<?php echo number_format($order['advance_amount'], 2); ?>\nBalance Due: ₹<?php echo number_format($order['balance_amount'], 2); ?>\n\nYour style journey with us has begun! We're crafting your order with care and will keep you updated on its progress.\n\nFor any queries or support:\n📍 <?php echo $store['store_address']; ?>\n📞 <?php echo $store['contact_number']; ?>\n\nThank you for choosing Sarrahh Boutique & Tailors. We appreciate your trust in us!\n\n✨ Step in. Style up. Stand out.`;
              
                // Create download link
                const pdfUrl = URL.createObjectURL(pdfBlob);
                const link = document.createElement('a');
                link.href = pdfUrl;
                link.download = 'invoice_<?php echo $order["order_number"]; ?>.pdf';
                
                // Open WhatsApp Web
                const whatsappWebUrl = `https://web.whatsapp.com/send?phone=${cleanWhatsappNumber}&text=${encodeURIComponent(message)}`;
                window.open(whatsappWebUrl, '_blank');
                
                // Wait a moment for WhatsApp to open
                await new Promise(resolve => setTimeout(resolve, 1000));
                
                // Trigger download
                link.click();
                URL.revokeObjectURL(pdfUrl);
                
                // Show instructions
                showError('Please complete these steps:\n1. Switch to the WhatsApp Web tab\n2. The invoice PDF has been downloaded\n3. Drag and drop the PDF into the WhatsApp chat\n4. Send the message');
                
            } catch (error) {
                console.error('Error:', error);
                showError('An error occurred while preparing the WhatsApp message. Please try again.');
            } finally {
                // Restore button state
                const whatsappBtn = document.querySelector('.btn-whatsapp');
                if (whatsappBtn) {
                    whatsappBtn.innerHTML = '<i class="fab fa-whatsapp"></i> Send via WhatsApp (Web)';
                    whatsappBtn.disabled = false;
                }
            }
        }

        async function sendViaWhatsAppMobile() {
            try {
                const whatsappNumber = '<?php echo $order["customer_whatsapp"]; ?>';
                if (!whatsappNumber) {
                    showError('No WhatsApp number found for this customer.');
                    return;
                }

                // Format and validate WhatsApp number with special handling
                let cleanWhatsappNumber = formatWhatsAppNumber(whatsappNumber);
                if (!cleanWhatsappNumber) {
                    showError('Invalid WhatsApp number format. Please ensure it contains country code and proper digits.');
                    return;
                }

                const whatsappBtn = document.querySelectorAll('.btn-whatsapp')[1];
                const originalText = whatsappBtn.innerHTML;
                whatsappBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Preparing...';
                whatsappBtn.disabled = true;
                
                const message = `💠 Sarrahh Boutique & Tailors Invoice - Order Confirmation\n\nDear <?php echo $order["customer_name"]; ?>,\n\nWe're delighted to confirm your order with Sarrahh Boutique & Tailors!\n\n📌 Order Details:\nInvoice No: #<?php echo $order['order_number']; ?>\nDate: <?php echo date('F j, Y', strtotime($order['order_date'])); ?>\nDelivery Date: <?php echo date('F j, Y', strtotime($order['delivery_date_customer'])); ?>\n\n💰 Payment Summary:\nTotal Amount: ₹<?php echo number_format($order['total_amount'], 2); ?>\nAdvance Paid: ₹<?php echo number_format($order['advance_amount'], 2); ?>\nBalance Due: ₹<?php echo number_format($order['balance_amount'], 2); ?>\n\nYour style journey with us has begun! We're crafting your order with care and will keep you updated on its progress.\n\nFor any queries or support:\n📍 <?php echo $store['store_address']; ?>\n📞 <?php echo $store['contact_number']; ?>\n\nThank you for choosing Sarrahh Boutique & Tailors. We appreciate your trust in us!\n\n✨ Step in. Style up. Stand out.`;
                
                // Create WhatsApp link with properly formatted number
                const whatsappMobileUrl = `https://wa.me/${cleanWhatsappNumber}?text=${encodeURIComponent(message)}`;
                
                // Try to open WhatsApp
                const newWindow = window.open(whatsappMobileUrl, '_blank');
                
                // Fallback mechanism
                setTimeout(() => {
                    if (!newWindow || newWindow.closed || typeof newWindow.closed === 'undefined') {
                        // If mobile app didn't open, try alternative methods
                        if (/Android|iPhone|iPad|iPod/i.test(navigator.userAgent)) {
                            // For mobile devices, try intent link
                            window.location.href = `intent://send/+${cleanWhatsappNumber}#Intent;scheme=smsto;package=com.whatsapp;action=android.intent.action.SENDTO;end`;
                        } else {
                            // For desktop, fall back to web version
                            window.open(`https://web.whatsapp.com/send?phone=${cleanWhatsappNumber}&text=${encodeURIComponent(message)}`, '_blank');
                        }
                    }
                }, 2000);
                
            } catch (error) {
                console.error('Error:', error);
                showError('Failed to open WhatsApp. Please ensure the number is correct and try again.');
            } finally {
                const whatsappBtn = document.querySelectorAll('.btn-whatsapp')[1];
                if (whatsappBtn) {
                    whatsappBtn.innerHTML = '<i class="fab fa-whatsapp"></i> Send via WhatsApp (Mobile App)';
                    whatsappBtn.disabled = false;
                }
            }
        }

        async function downloadInvoicePDF() {
            try {
                const downloadBtn = document.querySelector('button[onclick="downloadInvoicePDF()"]');
                if (downloadBtn) {
                    downloadBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Preparing...';
                    downloadBtn.disabled = true;
                }
                const element = document.querySelector('.invoice-wrapper');
                const opt = {
                    margin: 10,
                    filename: 'invoice_<?php echo $order["order_number"]; ?>.pdf',
                    image: { type: 'jpeg', quality: 0.98 },
                    html2canvas: { scale: 2 },
                    jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
                };
                await html2pdf().from(element).set(opt).save();
            } catch (error) {
                showError('An error occurred while downloading the PDF. Please try again.');
            } finally {
                const downloadBtn = document.querySelector('button[onclick="downloadInvoicePDF()"]');
                if (downloadBtn) {
                    downloadBtn.innerHTML = '<i class="fas fa-file-pdf"></i> Download PDF';
                    downloadBtn.disabled = false;
                }
            }
        }

        // Add: Allow editing of amounts before sending
        function enableAmountEditing() {
            document.querySelectorAll('.editable-amount').forEach(function(td) {
                td.contentEditable = true;
                td.style.background = '#fffbe6';
                td.style.border = '1px dashed #f59e0b';
                td.addEventListener('input', updateTotalsFromEdit);
            });
        }

        function updateTotalsFromEdit() {
            // Update subtotal, balance, etc. after editing
            let subtotal = 0;
            document.querySelectorAll('.editable-amount').forEach(function(td) {
                let val = parseFloat(td.textContent.replace(/[^\d.]/g, '')) || 0;
                subtotal += val;
            });
            document.getElementById('subtotalCell').textContent = '₹' + subtotal.toFixed(2);

            // Get advance from DOM (not editable)
            let advance = parseFloat(document.getElementById('advanceCell').textContent.replace(/[^\d.]/g, '')) || 0;
            let balance = subtotal - advance;
            document.getElementById('balanceCell').textContent = '₹' + balance.toFixed(2);
        }

        // Call enableAmountEditing on page load
        document.addEventListener('DOMContentLoaded', function() {
            enableAmountEditing();
        });

        // Update amount in DB on change
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.editable-amount').forEach(function(td) {
                td.addEventListener('input', function() { // changed from 'blur' to 'input'
                    let itemId = td.getAttribute('data-item-id');
                    let val = parseFloat(td.textContent.replace(/[^\d.]/g, '')) || 0;
                    fetch('', {
                        method: 'POST',
                        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                        body: `action=update_amount&item_id=${itemId}&amount=${val}`
                    });
                });
            });

            // Advance editable
            let advCell = document.getElementById('advanceCell');
            advCell.addEventListener('input', function() { // changed from 'blur' to 'input'
                let val = parseFloat(advCell.textContent.replace(/[^\d.]/g, '')) || 0;
                fetch('', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: `action=update_advance&order_id=<?php echo $order_id; ?>&advance=${val}`
                });
            });
        });
    </script>
</body>
</html>

<?php
// Handle AJAX updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($_POST['action'] === 'update_amount' && isset($_POST['item_id'], $_POST['amount'])) {
        $item_id = intval($_POST['item_id']);
        $amount = floatval($_POST['amount']);
        $conn->query("UPDATE order_items SET price = $amount WHERE item_id = $item_id");
        exit;
    }
    if ($_POST['action'] === 'update_advance' && isset($_POST['order_id'], $_POST['advance'])) {
        $order_id = intval($_POST['order_id']);
        $advance = floatval($_POST['advance']);
        $conn->query("UPDATE orders SET advance_amount = $advance, balance_amount = total_amount - $advance WHERE order_id = $order_id");
        exit;
    }
}
?>