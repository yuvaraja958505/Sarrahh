<?php
/* ================= SESSION + DB ================= */
session_start();
require "../config/db.php";

/* ================= AUTH ================= */
if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit;
}

$user_id = (int)$_SESSION['admin_id'];
$alert = "";

/* ================= CONFIG ================= */
$limit  = 10;
$page   = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $limit;

/* ================= SEARCH ================= */
$search = trim($_GET['q'] ?? '');
$where  = "1";
if ($search !== '') {
    $s = mysqli_real_escape_string($conn, $search);
    $where = "item_name LIKE '%$s%' OR barcode LIKE '%$s%'";
}

/* ================= ADD / UPDATE ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $id            = (int)($_POST['id'] ?? 0);
    $item_name     = trim($_POST['item_name']);
    $category_id   = (int)$_POST['category_id'];
    $size          = trim($_POST['size']);
    $color         = trim($_POST['color']);
    $mrp           = (float)$_POST['mrp'];
    $selling_price = (float)$_POST['selling_price'];
    $cost_price    = (float)$_POST['cost_price'];
    $quantity      = (int)$_POST['quantity'];
    $reorder_level = (int)$_POST['reorder_level'];
    $status        = isset($_POST['status']) ? 1 : 0;

    if ($item_name === '') {
        $alert = "Item name required";
    } else {

        $name_esc  = mysqli_real_escape_string($conn, $item_name);
        $size_esc  = $size  !== '' ? "'" . mysqli_real_escape_string($conn,$size)  . "'" : "NULL";
        $color_esc = $color !== '' ? "'" . mysqli_real_escape_string($conn,$color) . "'" : "NULL";

        if ($id > 0) {
            mysqli_query($conn,"
                UPDATE items SET
                    item_name='$name_esc',
                    category_id=$category_id,
                    size=$size_esc,
                    color=$color_esc,
                    mrp=$mrp,
                    selling_price=$selling_price,
                    cost_price=$cost_price,
                    quantity=$quantity,
                    reorder_level=$reorder_level,
                    status=$status,
                    updated_by=$user_id
                WHERE id=$id
            ");
        } else {
            mysqli_query($conn,"
                INSERT INTO items (
                    item_name, category_id, size, color,
                    mrp, selling_price, cost_price,
                    quantity, reorder_level, status, created_by
                ) VALUES (
                    '$name_esc',$category_id,$size_esc,$color_esc,
                    $mrp,$selling_price,$cost_price,
                    $quantity,$reorder_level,$status,$user_id
                )
            ");
        }

        header("Location: products.php");
        exit;
    }
}

/* ================= DELETE ================= */
if (isset($_GET['delete'])) {
    mysqli_query($conn,"DELETE FROM items WHERE id=".(int)$_GET['delete']);
    header("Location: products.php");
    exit;
}

/* ================= EDIT ================= */
$edit = null;
if (isset($_GET['edit'])) {
    $edit = mysqli_fetch_assoc(
        mysqli_query($conn,"SELECT * FROM items WHERE id=".(int)$_GET['edit'])
    );
}

/* ================= TOTAL ================= */
$total = mysqli_fetch_row(
    mysqli_query($conn,"SELECT COUNT(*) FROM items WHERE $where")
)[0];
$pages = max(1, ceil($total / $limit));

/* ================= FETCH ================= */
$res = mysqli_query($conn,"
    SELECT i.*, c.category_name
    FROM items i
    JOIN product_categories c ON c.id=i.category_id
    WHERE $where
    ORDER BY i.id DESC
    LIMIT $limit OFFSET $offset
");

/* ================= MASTER DATA ================= */
$categories = mysqli_query($conn,"
    SELECT id, category_name
    FROM product_categories
    ORDER BY category_name
");

function userName($uid, $conn) {
    if (!$uid) return '-';
    $q = mysqli_query($conn,"SELECT username FROM admins WHERE id=$uid LIMIT 1");
    $r = mysqli_fetch_assoc($q);
    return $r['username'] ?? '-';
}

/* ================= UI ================= */
require "navbar.php";
?>

<div class="app-layout">
<div class="pos-wrap">

<!-- LEFT -->
<div class="list-box">

    <div class="box-header">
        <span>PRODUCTS</span>
        <span>Total: <?= $total ?></span>
    </div>

    <div class="search-bar">
        <form class="d-flex gap-2">
            <input type="text" name="q" class="form-control"
                   placeholder="Search name / barcode"
                   value="<?= htmlspecialchars($search) ?>">
            <button class="btn btn-accent">Search</button>
        </form>
    </div>

    <table class="table table-bordered">
      <thead>
<tr>
    <th>Barcode</th>
    <th>Item Name</th>
    <th>Size</th>
    <th>Color</th>
    <th>MRP</th>
    <th>Selling Price</th>
    <th>Stock</th>
    <th width="140">Action</th>
</tr>
</thead>


        <tbody>
        <?php if ($total == 0): ?>
            <tr><td colspan="7" class="text-center">No products</td></tr>
        <?php endif; ?>

        <?php while($row=mysqli_fetch_assoc($res)): ?>
       <tr>
    <td><?= $row['barcode'] ?></td>
    <td><?= htmlspecialchars($row['item_name']) ?></td>
    <td><?= htmlspecialchars($row['size']) ?></td>
    <td><?= htmlspecialchars($row['color']) ?></td>
    <td><?= number_format($row['mrp'], 2) ?></td>
    <td><?= number_format($row['selling_price'], 2) ?></td>
    <td><?= $row['quantity'] ?></td>
    <td>
        <a href="?edit=<?= $row['id'] ?>" class="btn btn-warning btn-sm">Edit</a>
        <a href="?delete=<?= $row['id'] ?>"
           class="btn btn-danger btn-sm"
           onclick="return confirm('Delete item?')">Del</a>
    </td>
</tr>

        <?php endwhile; ?>
        </tbody>
    </table>

    <div class="pager">
        <div>
            Showing <?= $total ? $offset+1 : 0 ?> –
            <?= min($offset+$limit,$total) ?> of <?= $total ?>
        </div>
        <div>
            <?php if ($page>1): ?>
                <a class="pg-btn" href="?page=<?= $page-1 ?>&q=<?= urlencode($search) ?>">Prev</a>
            <?php endif; ?>
            <?php for($i=max(1,$page-2);$i<=min($pages,$page+2);$i++): ?>
                <a class="pg-btn <?= $i==$page?'active':'' ?>"
                   href="?page=<?= $i ?>&q=<?= urlencode($search) ?>"><?= $i ?></a>
            <?php endfor; ?>
            <?php if ($page<$pages): ?>
                <a class="pg-btn" href="?page=<?= $page+1 ?>&q=<?= urlencode($search) ?>">Next</a>
            <?php endif; ?>
        </div>
    </div>

</div>

<!-- RIGHT -->
<div class="form-box">
    <div class="box-header"><?= $edit?'EDIT':'ADD' ?> PRODUCT</div>

    <?php if ($alert): ?>
        <script>alert("<?= $alert ?>");</script>
    <?php endif; ?>

    <form method="post" class="mt-3">
        <input type="hidden" name="id" value="<?= $edit['id'] ?? '' ?>">

        <label>Item Name *</label>
        <input class="form-control mb-2" name="item_name"
               value="<?= htmlspecialchars($edit['item_name'] ?? '') ?>" required>

        <label>Category *</label>
        <select class="form-select mb-2" name="category_id" required>
            <?php while($c=mysqli_fetch_assoc($categories)): ?>
                <option value="<?= $c['id'] ?>"
                    <?= ($edit && $edit['category_id']==$c['id'])?'selected':'' ?>>
                    <?= htmlspecialchars($c['category_name']) ?>
                </option>
            <?php endwhile; ?>
        </select>

        <div class="row g-2">
            <div class="col">
                <label>Size</label>
                <input class="form-control" name="size"
                       value="<?= htmlspecialchars($edit['size'] ?? '') ?>">
            </div>
            <div class="col">
                <label>Color</label>
                <input class="form-control" name="color"
                       value="<?= htmlspecialchars($edit['color'] ?? '') ?>">
            </div>
        </div>

        <label class="mt-2">MRP</label>
        <input type="number" step="0.01" name="mrp"
               class="form-control mb-2"
               value="<?= $edit['mrp'] ?? '' ?>" required>

        <label>Selling Price</label>
        <input type="number" step="0.01" name="selling_price"
               class="form-control mb-2"
               value="<?= $edit['selling_price'] ?? '' ?>" required>

        <label>Cost Price</label>
        <input type="number" step="0.01" name="cost_price"
               class="form-control mb-2"
               value="<?= $edit['cost_price'] ?? '' ?>" required>

        <label>Stock Qty</label>
        <input type="number" name="quantity"
               class="form-control mb-2"
               value="<?= $edit['quantity'] ?? '' ?>" required>

        <label>Reorder Level</label>
        <input type="number" name="reorder_level"
               class="form-control mb-3"
               value="<?= $edit['reorder_level'] ?? 0 ?>">

        <div class="form-check mb-2">
            <input type="checkbox" name="status" class="form-check-input"
                   <?= (!$edit || $edit['status'])?'checked':'' ?>>
            <label class="form-check-label">Active</label>
        </div>

        <?php if ($edit): ?>
            <div class="alert alert-light">
                Barcode: <b><?= $edit['barcode'] ?></b><br>
                Created by: <b><?= userName($edit['created_by'],$conn) ?></b>
                on <?= $edit['created_at'] ?><br>
                Updated by: <b><?= userName($edit['updated_by'],$conn) ?></b>
                on <?= $edit['updated_at'] ?>
            </div>
        <?php endif; ?>

        <button class="btn btn-accent w-100">
            <?= $edit?'UPDATE':'SAVE' ?>
        </button>

        <?php if ($edit): ?>
            <a href="products.php" class="btn btn-secondary w-100 mt-2">Cancel</a>
        <?php endif; ?>
    </form>
</div>

</div>
</div>
