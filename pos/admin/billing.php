<?php
ob_start();
session_start();
require "../config/db.php";

if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit;
}

/* ================= INIT ================= */
if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
if (!isset($_SESSION['customer'])) {
    $_SESSION['customer'] = ['id'=>0,'name'=>'Walk-in','mobile'=>''];
}

$error = "";
$action = $_POST['action'] ?? '';

/* ---------- SCAN BARCODE ---------- */
if ($action === 'scan') {
    $barcode = trim($_POST['barcode'] ?? '');
    if ($barcode !== '') {
        $b = mysqli_real_escape_string($conn,$barcode);
        $q = mysqli_query($conn,"
            SELECT id,item_name,selling_price,quantity
            FROM items WHERE barcode='$b' LIMIT 1
        ");
        if (!$row = mysqli_fetch_assoc($q)) {
            $error = "INVALID BARCODE";
        } elseif ($row['quantity'] <= 0) {
            $error = "OUT OF STOCK";
        } else {
            $id = (int)$row['id'];
            if (!isset($_SESSION['cart'][$id])) {
                $_SESSION['cart'][$id] = [
                    'id'=>$id,
                    'name'=>$row['item_name'],
                    'price'=>(float)$row['selling_price'],
                    'qty'=>0
                ];
            }
            if ($_SESSION['cart'][$id]['qty'] + 1 > $row['quantity']) {
                $error = "ONLY {$row['quantity']} AVAILABLE";
            } else {
                $_SESSION['cart'][$id]['qty']++;
            }
        }
    }
}

/* ---------- CUSTOMER ---------- */
if ($action === 'customer') {
    $name = trim($_POST['name'] ?? '');
    $mobile = trim($_POST['mobile'] ?? '');

    if ($mobile !== '') {
        $m = mysqli_real_escape_string($conn,$mobile);
        $q = mysqli_query($conn,"SELECT id,name,mobile FROM customers WHERE mobile='$m' LIMIT 1");

        if ($c = mysqli_fetch_assoc($q)) {
            $_SESSION['customer'] = $c;
        } else {
            if ($name === '') {
                $error = "CUSTOMER NAME REQUIRED";
            } else {
                mysqli_query($conn,"
                    INSERT INTO customers (name,mobile)
                    VALUES ('".mysqli_real_escape_string($conn,$name)."','$m')
                ");
                $_SESSION['customer'] = [
                    'id'=>mysqli_insert_id($conn),
                    'name'=>$name,
                    'mobile'=>$mobile
                ];
            }
        }
    }
}

/* ---------- TOTAL ---------- */
$subtotal = 0;
foreach ($_SESSION['cart'] as $i) {
    $subtotal += $i['price'] * $i['qty'];
}

/* ---------- SAVE BILL ---------- */
if ($action === 'save_bill' && $_SESSION['cart']) {

    $gst_total = $subtotal * 0.05;
    $grand_total = $subtotal + $gst_total;

    $invoice_no = 'INV'.date('YmdHis');

    mysqli_query($conn,"
        INSERT INTO sales
        (invoice_no, customer_id, bill_no, total, gst_total, created_at)
        VALUES (
            '$invoice_no',
            {$_SESSION['customer']['id']},
            '$invoice_no',
            $grand_total,
            $gst_total,
            NOW()
        )
    ");

    $sale_id = mysqli_insert_id($conn);

    foreach ($_SESSION['cart'] as $i) {
        mysqli_query($conn,"
            INSERT INTO sale_items (sale_id,item_id,qty,price)
            VALUES ($sale_id, {$i['id']}, {$i['qty']}, {$i['price']})
        ");
        mysqli_query($conn,"
            UPDATE items SET quantity = quantity - {$i['qty']}
            WHERE id = {$i['id']}
        ");
    }

    $_SESSION['cart'] = [];
    header("Location: billing.php");
    exit;
}

$invoice_preview = 'INV'.date('YmdHis');
?>
<!DOCTYPE html>
<html>
<head>
<title>POS Billing</title>

<style>
body{
    margin:0;
    font-family:system-ui, Arial;
    background:#f4f6f8;
}
.wrap{
    display:flex;
    height:calc(100vh - 60px);
}
.left{
    flex:7;
    background:#fff;
    padding:12px;
    border-right:1px solid #ddd;
    display:flex;
    flex-direction:column;
    gap:12px;
}
.scan-box input{
    font-size:16px;
    padding:10px;
    border:2px solid #222;
}
.pos-table table{
    width:100%;
    border-collapse:collapse;
}
.pos-table th{
    background:#f1f1f1;
    padding:8px;
    font-size:13px;
    border-bottom:2px solid #ccc;
}
.pos-table td{
    padding:8px;
    border-bottom:1px solid #eee;
}
.customer-box input{
    padding:8px;
    margin-bottom:6px;
}
.totals{
    margin-top:auto;
    font-size:14px;
    border-top:2px solid #ddd;
    padding-top:10px;
}
.right{
    flex:3;
    background:#fafafa;
    padding:12px;
}
.thermal{
    width:300px;
    margin:auto;
    background:#fff;
    padding:10px;
    font-family:monospace;
    font-size:12px;
}
pre{margin:0}
@media print{
    body *{visibility:hidden}
    .thermal, .thermal *{visibility:visible}
    .thermal{position:absolute;left:0;top:0}
}
</style>
</head>

<body>

<?php require "navbar.php"; ?>

<div class="wrap">

<!-- LEFT -->
<div class="left">

<div class="scan-box">
<form method="post">
<input type="hidden" name="action" value="scan">
<input autofocus name="barcode" placeholder="Scan barcode">
</form>
</div>

<?php if($error): ?><div style="color:red;font-weight:bold"><?= $error ?></div><?php endif; ?>

<div class="pos-table">
<table>
<tr><th>Item</th><th>Qty</th><th>Amt</th></tr>
<?php if(!$_SESSION['cart']): ?>
<tr><td colspan="3" align="center">No items</td></tr>
<?php endif; ?>
<?php foreach($_SESSION['cart'] as $i): ?>
<tr>
<td><?= htmlspecialchars($i['name']) ?></td>
<td><?= $i['qty'] ?></td>
<td><?= number_format($i['price']*$i['qty'],2) ?></td>
</tr>
<?php endforeach; ?>
</table>
</div>

<div class="customer-box">
<form method="post">
<input type="hidden" name="action" value="customer">
<input name="name" placeholder="Customer Name">
<input name="mobile" placeholder="Customer Mobile">
<button>Add / Select</button>
</form>
</div>

<div class="totals">
<b>SUBTOTAL : <?= number_format($subtotal,2) ?></b><br>
<b>GST (5%) : <?= number_format($subtotal*0.05,2) ?></b><br>
<b>TOTAL : <?= number_format($subtotal*1.05,2) ?></b>
</div>

</div>

<!-- RIGHT -->
<div class="right">

<div class="thermal">
<div style="text-align:center;font-weight:bold">
Sarrahh boutique and tailors<br>
5/5, majeet street, Kangeyam<br>
Tamil Nadu 638701 <br>
</div>
<hr>
Invoice: <?= $invoice_preview ?><br>
Date: <?= date('d-m-Y H:i:s') ?><br>
Customer: <?= $_SESSION['customer']['name'] ?><br>
<hr>
<pre>
ITEM              QTY   AMT
--------------------------
<?php foreach($_SESSION['cart'] as $i): ?>
<?= str_pad(substr($i['name'],0,16),16) ?>
<?= str_pad($i['qty'],4,' ',STR_PAD_LEFT) ?>
<?= str_pad(number_format($i['price']*$i['qty'],2),8,' ',STR_PAD_LEFT) ?>

<?php endforeach; ?>
--------------------------
SUB TOTAL <?= number_format($subtotal,2) ?><br>
CGST 2.5% <?= number_format($subtotal*0.025,2) ?><br>
SGST 2.5% <?= number_format($subtotal*0.025,2) ?><br>
TOTAL <?= number_format($subtotal*1.05,2) ?>
</pre>
<div style="text-align:center">THANK YOU</div>
</div>

<form method="post" onsubmit="window.print()">
<input type="hidden" name="action" value="save_bill">
<button style="width:100%;padding:10px">PRINT</button>
</form>

</div>
</div>
</body>
</html>
<?php ob_end_flush(); ?>
