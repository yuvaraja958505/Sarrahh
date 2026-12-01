<?php
require "navbar.php";
require "../config/db.php";

/* ================= POS CONFIG ================= */
$limit  = 7;
$page   = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $limit;

$alert = "";

/* ================= SEARCH ================= */
$mobile = trim($_GET['mobile'] ?? '');
$where  = "1";
if ($mobile !== '') {
    $m = mysqli_real_escape_string($conn, $mobile);
    $where = "mobile LIKE '%$m%'";
}

/* ================= ADD / UPDATE ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $id   = (int)($_POST['id'] ?? 0);
    $name = mysqli_real_escape_string($conn, trim($_POST['name']));
    $mob  = mysqli_real_escape_string($conn, trim($_POST['mobile']));
    $type = mysqli_real_escape_string($conn, $_POST['customer_type']);
    $gst  = mysqli_real_escape_string($conn, trim($_POST['gst_no']));

    $dup = mysqli_query($conn, "
        SELECT id FROM customers
        WHERE mobile='$mob' AND id!=$id
        LIMIT 1
    ");

    if (mysqli_num_rows($dup) > 0) {
        $alert = "Mobile number already exists";
    } else {

        if ($id > 0) {
            mysqli_query($conn, "
                UPDATE customers SET
                    name='$name',
                    mobile='$mob',
                    customer_type='$type',
                    gst_no='$gst'
                WHERE id=$id
            ");
        } else {
            mysqli_query($conn, "
                INSERT INTO customers (name, mobile, customer_type, gst_no)
                VALUES ('$name','$mob','$type','$gst')
            ");
        }

        header("Location: customers.php");
        exit;
    }
}

/* ================= DELETE ================= */
if (isset($_GET['delete'])) {
    mysqli_query($conn, "DELETE FROM customers WHERE id=".(int)$_GET['delete']);
    header("Location: customers.php");
    exit;
}

/* ================= FETCH ================= */
$total = mysqli_fetch_row(
    mysqli_query($conn, "SELECT COUNT(*) FROM customers WHERE $where")
)[0];

$pages = max(1, ceil($total / $limit));

$res = mysqli_query($conn, "
    SELECT * FROM customers
    WHERE $where
    ORDER BY id DESC
    LIMIT $limit OFFSET $offset
");

/* ================= EDIT ================= */
$edit = null;
if (isset($_GET['edit'])) {
    $edit = mysqli_fetch_assoc(
        mysqli_query($conn, "SELECT * FROM customers WHERE id=".(int)$_GET['edit'])
    );
}
?>

<div class="app-layout">

    <div class="pos-wrap">

        <!-- ================= LEFT : LIST ================= -->
        <div class="list-box">

            <div class="box-header">
                <span>CUSTOMERS</span>
                <span>Total: <?= $total ?></span>
            </div>

            <div class="search-bar">
                <form class="d-flex gap-2">
                    <input type="text"
                           name="mobile"
                           class="form-control"
                           placeholder="Search mobile"
                           value="<?= htmlspecialchars($mobile) ?>">
                    <button class="btn btn-accent">Search</button>
                </form>
            </div>

            <table class="table table-bordered">
                <thead>
                <tr>
                    <th width="60">ID</th>
                    <th>Name</th>
                    <th width="160">Mobile</th>
                    <th width="120">Type</th>
                    <th width="160">Action</th>
                </tr>
                </thead>
                <tbody>
                <?php if (mysqli_num_rows($res) == 0): ?>
                    <tr>
                        <td colspan="5" class="text-center">No customers</td>
                    </tr>
                <?php endif; ?>

                <?php while ($c = mysqli_fetch_assoc($res)): ?>
                    <tr>
                        <td><?= $c['id'] ?></td>
                        <td><?= htmlspecialchars($c['name']) ?></td>
                        <td><?= htmlspecialchars($c['mobile']) ?></td>
                        <td><?= ucfirst($c['customer_type']) ?></td>
                        <td>
                            <a href="?edit=<?= $c['id'] ?>" class="btn btn-warning btn-sm">Edit</a>
                            <a href="?delete=<?= $c['id'] ?>"
                               class="btn btn-danger btn-sm"
                               onclick="return confirm('Delete customer?')">Del</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>

            <div class="pager">
                <div>
                    <?php if ($total > 0): ?>
                        Showing <?= $offset + 1 ?> – <?= min($offset + $limit, $total) ?> of <?= $total ?>
                    <?php else: ?>
                        Showing 0
                    <?php endif; ?>
                </div>
                <div>
                    <?php if ($page > 1): ?>
                        <a class="pg-btn" href="?page=<?= $page - 1 ?>&mobile=<?= urlencode($mobile) ?>">Prev</a>
                    <?php endif; ?>

                    <?php for ($i = max(1, $page - 2); $i <= min($pages, $page + 2); $i++): ?>
                        <a class="pg-btn <?= $i == $page ? 'active' : '' ?>"
                           href="?page=<?= $i ?>&mobile=<?= urlencode($mobile) ?>">
                            <?= $i ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($page < $pages): ?>
                        <a class="pg-btn" href="?page=<?= $page + 1 ?>&mobile=<?= urlencode($mobile) ?>">Next</a>
                    <?php endif; ?>
                </div>
            </div>

        </div>

        <!-- ================= RIGHT : FORM ================= -->
        <div class="form-box">

            <div class="box-header"><?= $edit ? 'EDIT' : 'ADD' ?> CUSTOMER</div>

            <?php if ($alert): ?>
                <script>alert("<?= $alert ?>");</script>
            <?php endif; ?>

            <form method="post" class="mt-3">
                <input type="hidden" name="id" value="<?= $edit['id'] ?? '' ?>">

                <label>Name *</label>
                <input type="text"
                       name="name"
                       class="form-control mb-2"
                       value="<?= htmlspecialchars($edit['name'] ?? '') ?>"
                       required>

                <label>Mobile *</label>
                <input type="text"
                       name="mobile"
                       class="form-control mb-2"
                       value="<?= htmlspecialchars($edit['mobile'] ?? '') ?>"
                       required>

                <label>Customer Type</label>
                <select name="customer_type" class="form-select mb-2">
                    <?php foreach (['walkin', 'regular', 'wholesale'] as $t): ?>
                        <option value="<?= $t ?>"
                            <?= ($edit && $edit['customer_type'] === $t) ? 'selected' : '' ?>>
                            <?= ucfirst($t) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label>GST No</label>
                <input type="text"
                       name="gst_no"
                       class="form-control mb-3"
                       value="<?= htmlspecialchars($edit['gst_no'] ?? '') ?>">

                <button class="btn btn-accent w-100">
                    <?= $edit ? 'UPDATE' : 'SAVE' ?>
                </button>

                <?php if ($edit): ?>
                    <a href="customers.php" class="btn btn-secondary w-100 mt-2">Cancel</a>
                <?php endif; ?>
            </form>

        </div>

    </div>
</div>
