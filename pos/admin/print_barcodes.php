<?php
session_start();
require "../config/db.php";
require "navbar.php";

/* ===== AUTH ===== */
if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit;
}

/* ===== MARK PRINTED ===== */
if (isset($_POST['mark_printed'])) {
    $ids = $_POST['ids'] ?? [];
    if ($ids) {
        $ids = array_map('intval', $ids);
        $idlist = implode(',', $ids);
        mysqli_query($conn,"UPDATE items SET barcode_printed=1 WHERE id IN ($idlist)");
    }
    exit("OK");
}

/* ===== PAGINATION ===== */
$limit = 10;
$page  = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $limit;

/* TOTAL COUNT */
$total_q = mysqli_query($conn,"SELECT COUNT(*) total FROM items WHERE barcode_printed=0");
$total = mysqli_fetch_assoc($total_q)['total'];
$total_pages = ceil($total / $limit);

/* FETCH DATA */
$res = mysqli_query($conn,"
    SELECT id,item_name,size,color,barcode,selling_price
    FROM items
    WHERE barcode_printed=0
    ORDER BY id DESC
    LIMIT $offset,$limit
");
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Barcode Print Queue</title>

<style>
body{
    font-family:Inter,Arial;
    background:#f3f4f6;
}
.container{
    max-width:1100px;
    margin:20px auto;
    background:#fff;
    padding:20px;
    border-radius:8px;
    box-shadow:0 5px 20px rgba(0,0,0,.08);
}
h3{
    margin-bottom:15px;
}
table{
    width:100%;
    border-collapse:collapse;
}
th,td{
    padding:10px;
    border-bottom:1px solid #e5e7eb;
    font-size:14px;
}
th{
    background:#f9fafb;
    text-align:left;
    font-weight:600;
}
tr:hover{
    background:#f9fafb;
}
.badge{
    background:#eef2ff;
    padding:3px 8px;
    border-radius:5px;
    font-size:12px;
}
.footer{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-top:15px;
}
button{
    background:#2563eb;
    color:#fff;
    border:none;
    padding:10px 18px;
    border-radius:6px;
    cursor:pointer;
    font-weight:600;
}
button:hover{
    background:#1d4ed8;
}
.pagination a{
    padding:6px 10px;
    margin:0 2px;
    border-radius:5px;
    background:#e5e7eb;
    text-decoration:none;
    color:#111;
    font-size:13px;
}
.pagination a.active{
    background:#2563eb;
    color:#fff;
}
</style>
</head>
<body>

<div class="container">
<h3>🖨️ Barcode Print Queue</h3>

<div style="margin-bottom:10px;font-size:14px">
Total pending labels: <b><?= $total ?></b>
</div>

<table>
<thead>
<tr>
    <th width="40"><input type="checkbox" onclick="toggleAll(this)"></th>
    <th>Barcode</th>
    <th>Item</th>
    <th>Size</th>
    <th>Color</th>
    <th align="right">Price</th>
</tr>
</thead>
<tbody>
<?php if(mysqli_num_rows($res)==0): ?>
<tr><td colspan="6" align="center">No records</td></tr>
<?php endif; ?>

<?php while($r=mysqli_fetch_assoc($res)): ?>
<tr>
<td><input type="checkbox" name="ids[]" value="<?= $r['id'] ?>"></td>
<td><span class="badge"><?= $r['barcode'] ?></span></td>
<td><?= htmlspecialchars($r['item_name']) ?></td>
<td><?= $r['size'] ?></td>
<td><?= $r['color'] ?></td>
<td align="right">₹<?= number_format($r['selling_price'],2) ?></td>
</tr>
<?php endwhile; ?>
</tbody>
</table>

<div class="footer">
    <button onclick="printSelected()">PRINT SELECTED</button>

    <div class="pagination">
        <?php for($p=1;$p<=$total_pages;$p++): ?>
            <a href="?page=<?= $p ?>" class="<?= $p==$page?'active':'' ?>">
                <?= $p ?>
            </a>
        <?php endfor; ?>
    </div>
</div>

</div>

<script>
function toggleAll(src){
    document.querySelectorAll('input[name="ids[]"]').forEach(c=>c.checked=src.checked);
}

function printSelected(){
    let checked = document.querySelectorAll('input[name="ids[]"]:checked');
    if(!checked.length){ alert("Select items"); return; }

    let fd = new FormData();
    checked.forEach(c=>fd.append("ids[]",c.value));

    fetch("tspl_print_labels.php",{method:"POST",body:fd})
    .then(r=>r.text())
    .then(tspl=>{
        return fetch("http://localhost:8080/print",{method:"POST",body:tspl});
    })
    .then(r=>r.text())
    .then(resp=>{
        if(resp.trim()==="OK"){
            let fd2 = new FormData();
            fd2.append("mark_printed",1);
            checked.forEach(c=>fd2.append("ids[]",c.value));
            fetch("",{method:"POST",body:fd2}).then(()=>location.reload());
        } else {
            alert(resp);
        }
    })
    .catch(()=>alert("Printer service not running"));
}
</script>

</body>
</html>
