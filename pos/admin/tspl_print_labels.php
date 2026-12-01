<?php
require "../config/db.php";

$ids = $_POST['ids'] ?? [];
if (!$ids) exit;

$ids = array_map('intval', $ids);
$idlist = implode(',', $ids);

$q = mysqli_query($conn,"
    SELECT item_name, size, color, barcode, selling_price
    FROM items
    WHERE id IN ($idlist)
");

header("Content-Type: text/plain");
header("Cache-Control: no-cache");

/* LABEL SETUP */
echo "SIZE 96 mm,25 mm\n";
echo "GAP 3 mm,0 mm\n";
echo "DIRECTION 1\n";
echo "REFERENCE 0,0\n";
echo "OFFSET 0 mm\n";
echo "SET TEAR ON\n";
echo "CLS\n";
echo "CODEPAGE 1252\n";

/* X start positions */
$x_left  = 20;
$x_right = 410;

/* === CENTERING CONTROL ===
   Label height ≈ 200 dots
   Content block height ≈ 120 dots
   Start Y ≈ (200-120)/2 = 40
*/
$y_base = 60;

$i = 0;
while ($r = mysqli_fetch_assoc($q)) {

    $x = ($i % 2 === 0) ? $x_left : $x_right;

    $name  = strtoupper(substr($r['item_name'], 0, 14));
    $size  = strtoupper($r['size']);
    $color = strtoupper($r['color']);
    $price = number_format($r['selling_price'], 2);
    $code  = $r['barcode'];

    /* ===== LEFT TEXT BLOCK (CENTERED) ===== */
    echo "TEXT $x," . ($y_base)     . ",\"ROMAN.TTF\",0,1,9,\"$name\"\n";
    echo "TEXT $x," . ($y_base+26)  . ",\"ROMAN.TTF\",0,1,9,\"/ $color\"\n";
    echo "TEXT $x," . ($y_base+52)  . ",\"ROMAN.TTF\",0,1,9,\"MRP Rs.$price\"\n";

    /* ===== RIGHT QR BLOCK (CENTERED) ===== */
    echo "QRCODE " . ($x+240) . "," . ($y_base-5) . ",L,4,A,0,M2,S7,\"$code\"\n";

    /* BARCODE NUMBER — CLEAR GAP BELOW QR */
    echo "TEXT " . ($x+240) . "," . ($y_base+95) . ",\"ROMAN.TTF\",0,1,8,\"$code\"\n";

    $i++;

    if ($i % 2 === 0) {
        echo "PRINT 1,1\n";
        echo "CLS\n";
    }
}

if ($i % 2 !== 0) {
    echo "PRINT 1,1\n";
}
