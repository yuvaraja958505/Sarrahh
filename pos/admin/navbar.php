<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit;
}


date_default_timezone_set("Asia/Kolkata");
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>POS</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">

<style>
/* ================= GLOBAL LOCK ================= */
html, body {
    height: 100%;
    margin: 0;
    font-family: "Segoe UI", Arial, sans-serif;
    background: #f4f1ea;
    overflow: hidden;
}

/* ================= TOP BAR ================= */
.top-bar {
    background: #1f2d3d;
    color: #ffffff;
    font-size: 14px;
    padding: 6px 16px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.top-bar a {
    color: #1abc9c;
    text-decoration: none;
    font-weight: 600;
}

/* ================= MAIN NAV ================= */
.main-nav {
    background: #2c3e50;
    padding: 10px 16px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    border-bottom: 3px solid #1abc9c;
}

/* ================= BRAND ================= */
.brand {
    color: #ffffff;
    font-size: 20px;
    font-weight: 800;
    letter-spacing: 1px;
    text-transform: uppercase;
}

/* ================= MENU ================= */
.menu {
    display: flex;
    gap: 22px;
}

.menu a {
    color: #ecf0f1;
    text-decoration: none;
    font-size: 14px;
    font-weight: 600;
    text-align: center;
    min-width: 78px;
}

.menu a i {
    display: block;
    font-size: 20px;
    margin-bottom: 4px;
}

.menu a:hover {
    color: #1abc9c;
}

.menu a.active {
    color: #ffffff;
    border-bottom: 3px solid #1abc9c;
    padding-bottom: 6px;
}

/* ================= APP LAYOUT ================= */
.app-layout {
    display: grid;
    grid-template-rows: auto 1fr;
    height: 100vh;
    overflow: hidden;
}

/* ================= CONTENT ================= */
.pos-wrap {
    display: grid;
    grid-template-columns: 1fr 360px;
    gap: 14px;
    padding: 12px;
    background: #f4f1ea;
    box-sizing: border-box;
    overflow: hidden;
}

/* ================= PANELS ================= */
.list-box,
.form-box {
    background: #fbf9f4;
    border: 2px solid #3a4a5a;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    padding: 10px;
}

/* ================= HEADERS ================= */
.box-header {
    background: #3a4a5a;
    color: #ffffff;
    padding: 12px;
    font-size: 16px;
    font-weight: 700;
    display: flex;
    justify-content: space-between;
}

/* ================= SEARCH ================= */
.search-bar {
    padding: 10px;
    border-bottom: 2px solid #3a4a5a;
}

/* ================= TABLE ================= */
.table {
    font-size: 15px;
    margin: 0;
    table-layout: fixed;
}

.table thead th {
    background: #465a6e;
    color: #ffffff;
    padding: 10px;
}

.table tbody td {
    padding: 9px;
    border-color: #d6d6d6;
}

/* ================= PAGINATION ================= */
.pager {
    margin-top: auto;
    padding: 10px;
    border-top: 2px solid #3a4a5a;
    background: #f0ede7;
    display: flex;
    justify-content: space-between;
    font-size: 14px;
}

.pg-btn {
    padding: 6px 10px;
    margin: 0 2px;
    background: #ddd;
    text-decoration: none;
    color: #333;
    border-radius: 4px;
}

.pg-btn.active {
    background: #1abc9c;
    color: #fff;
}

/* ================= FORM ================= */
label {
    font-size: 14px;
    font-weight: 600;
}

input, select {
    font-size: 15px;
    height: 40px;
}

/* ================= BUTTONS ================= */
.btn-accent {
    background: #2fa4a9;
    color: #ffffff;
    border: none;
    font-size: 16px;
    padding: 10px;
}

.btn-warning {
    background: #d4a017;
    border: none;
}

.btn-danger {
    background: #b23b3b;
    border: none;
}
</style>
</head>

<body>

<!-- ================= TOP STRIP ================= -->
<div class="top-bar">
    <div id="clock"></div>
    <div>
        <?= strtoupper(htmlspecialchars($_SESSION['admin_username'])) ?> |
        <a href="../logout.php">LOGOUT</a>
    </div>
</div>

<!-- ================= MAIN NAV ================= -->
<div class="main-nav">

    <div class="brand">SARRAHH POS</div>

    <div class="menu">
        <a href="customers.php" class="<?= $current_page=='customers.php'?'active':'' ?>">
            <i class="fa fa-users"></i>Customers
        </a>
      
        <a href="categories.php" class="<?= $current_page=='categories.php'?'active':'' ?>">
            <i class="fa fa-layer-group"></i>Categories
        </a>

          <a href="products.php" class="<?= $current_page=='products.php'?'active':'' ?>">
            <i class="fa fa-box"></i>Products
        </a>

        <a href="print_barcodes.php" class="<?= $current_page=='print_barcodes.php'?'active':'' ?>">
            <i class="fa fa-cart-shopping"></i>Print Barcode
        </a>


         <a href="billing.php" class="<?= $current_page=='billing.php'?'active':'' ?>">
            <i class="fa fa-cash-register"></i>Billing
        </a>
        
        
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function updateClock() {
    const now = new Date();
    const pad = n => n.toString().padStart(2,'0');
    document.getElementById('clock').innerText =
        pad(now.getDate()) + '/' +
        pad(now.getMonth()+1) + '/' +
        now.getFullYear() + ' ' +
        pad(now.getHours()) + ':' +
        pad(now.getMinutes()) + ':' +
        pad(now.getSeconds());
}
setInterval(updateClock, 1000);
updateClock();
</script>

</body>
</html>