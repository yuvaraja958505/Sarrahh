<?php
require "../config/db.php";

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
    $where = "(supplier_name LIKE '%$s%' OR mobile LIKE '%$s%')";
}

/* ================= ADD / UPDATE ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $id   = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['supplier_name']);
    $mob  = trim($_POST['mobile']);
    $gst  = trim($_POST['gst_no']);
    $addr = trim($_POST['address']);

    $name_esc = mysqli_real_escape_string($conn, $name);
    $mob_esc  = mysqli_real_escape_string($conn, $mob);
    $gst_esc  = mysqli_real_escape_string($conn, $gst);
    $addr_esc = mysqli_real_escape_string($conn, $addr);

    /* DUPLICATE MOBILE CHECK */
    if ($mob !== '') {
        $dup = mysqli_query(
            $conn,
            "SELECT id FROM suppliers
             WHERE mobile='$mob_esc' AND id!=$id
             LIMIT 1"
        );

        if (mysqli_num_rows($dup) > 0) {
            $alert = "Supplier mobile already exists";
        }
    }

    if ($alert === "") {

        if ($id > 0) {
            mysqli_query($conn,"
                UPDATE suppliers SET
                    supplier_name='$name_esc',
                    mobile='$mob_esc',
                    gst_no='$gst_esc',
                    address='$addr_esc'
                WHERE id=$id
            ");
        } else {
            mysqli_query($conn,"
                INSERT INTO suppliers (supplier_name, mobile, gst_no, address)
                VALUES ('$name_esc','$mob_esc','$gst_esc','$addr_esc')
            ");
        }

        header("Location: suppliers.php");
        exit;
    }
}

/* ================= DELETE ================= */
if (isset($_GET['delete'])) {
    mysqli_query(
        $conn,
        "DELETE FROM suppliers WHERE id=".(int)$_GET['delete']
    );
    header("Location: suppliers.php");
    exit;
}

/* ================= EDIT ================= */
$edit = null;
if (isset($_GET['edit'])) {
    $edit = mysqli_fetch_assoc(
        mysqli_query(
            $conn,
            "SELECT * FROM suppliers WHERE id=".(int)$_GET['edit']
        )
    );
}

/* ================= TOTAL ================= */
$total = mysqli_fetch_row(
    mysqli_query($conn,"SELECT COUNT(*) FROM suppliers WHERE $where")
)[0];

$pages = max(1, ceil($total / $limit));

/* ================= FETCH ================= */
$res = mysqli_query(
    $conn,
    "SELECT * FROM suppliers
     WHERE $where
     ORDER BY id DESC
     LIMIT $limit OFFSET $offset"
);

/* ================= UI ================= */
require "navbar.php";
?>

<div class="app-layout">
<div class="pos-wrap">

    <!-- LEFT -->
    <div class="list-box">

        <div class="box-header">
            <span>SUPPLIERS</span>
            <span>Total: <?= $total ?></span>
        </div>

        <!-- SEARCH -->
        <div class="search-bar">
            <form class="d-flex gap-2">
                <input type="text"
                       name="q"
                       class="form-control"
                       placeholder="Search name / mobile"
                       value="<?= htmlspecialchars($search) ?>">
                <button class="btn btn-accent">Search</button>
            </form>
        </div>

        <table class="table table-bordered">
            <thead>
                <tr>
                    <th width="70">ID</th>
                    <th>Name</th>
                    <th width="160">Mobile</th>
                    <th width="160">Action</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($total == 0): ?>
                <tr><td colspan="4" class="text-center">No suppliers</td></tr>
            <?php endif; ?>

            <?php while ($s = mysqli_fetch_assoc($res)): ?>
                <tr>
                    <td><?= $s['id'] ?></td>
                    <td><?= htmlspecialchars($s['supplier_name']) ?></td>
                    <td><?= htmlspecialchars($s['mobile']) ?></td>
                    <td>
                        <a href="?edit=<?= $s['id'] ?>" class="btn btn-warning btn-sm">Edit</a>
                        <a href="?delete=<?= $s['id'] ?>"
                           class="btn btn-danger btn-sm"
                           onclick="return confirm('Delete supplier?')">Del</a>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>

        <!-- PAGINATION -->
        <div class="pager">
            <div>
                <?php if ($total > 0): ?>
                    Showing <?= $offset + 1 ?> –
                    <?= min($offset + $limit, $total) ?> of <?= $total ?>
                <?php else: ?>
                    Showing 0
                <?php endif; ?>
            </div>
            <div>
                <?php if ($page > 1): ?>
                    <a class="pg-btn" href="?page=<?= $page - 1 ?>&q=<?= urlencode($search) ?>">Prev</a>
                <?php endif; ?>

                <?php for ($i = max(1, $page - 2); $i <= min($pages, $page + 2); $i++): ?>
                    <a class="pg-btn <?= $i == $page ? 'active' : '' ?>"
                       href="?page=<?= $i ?>&q=<?= urlencode($search) ?>">
                        <?= $i ?>
                    </a>
                <?php endfor; ?>

                <?php if ($page < $pages): ?>
                    <a class="pg-btn" href="?page=<?= $page + 1 ?>&q=<?= urlencode($search) ?>">Next</a>
                <?php endif; ?>
            </div>
        </div>

    </div>

    <!-- RIGHT -->
    <div class="form-box">
        <div class="box-header"><?= $edit ? 'EDIT' : 'ADD' ?> SUPPLIER</div>

        <?php if ($alert): ?>
            <script>alert("<?= $alert ?>");</script>
        <?php endif; ?>

        <form method="post" class="mt-3">
            <input type="hidden" name="id" value="<?= $edit['id'] ?? '' ?>">

            <label>Name *</label>
            <input type="text"
                   name="supplier_name"
                   class="form-control mb-2"
                   value="<?= htmlspecialchars($edit['supplier_name'] ?? '') ?>"
                   required>

            <label>Mobile</label>
            <input type="text"
                   name="mobile"
                   class="form-control mb-2"
                   value="<?= htmlspecialchars($edit['mobile'] ?? '') ?>">

            <label>GST No</label>
            <input type="text"
                   name="gst_no"
                   class="form-control mb-2"
                   value="<?= htmlspecialchars($edit['gst_no'] ?? '') ?>">

            <label>Address</label>
            <textarea name="address"
                      class="form-control mb-3"><?= htmlspecialchars($edit['address'] ?? '') ?></textarea>

            <button class="btn btn-accent w-100">
                <?= $edit ? 'UPDATE' : 'SAVE' ?>
            </button>

            <?php if ($edit): ?>
                <a href="suppliers.php" class="btn btn-secondary w-100 mt-2">Cancel</a>
            <?php endif; ?>
        </form>
    </div>

</div>
</div>
