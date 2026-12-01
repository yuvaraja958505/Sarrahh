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
    $where = "brand_name LIKE '%$s%'";
}

/* ================= ADD / UPDATE ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $id   = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['brand_name']);

    if ($name !== '') {
        $name_esc = mysqli_real_escape_string($conn, $name);

        /* DUPLICATE CHECK */
        $dup = mysqli_query(
            $conn,
            "SELECT id FROM brands 
             WHERE brand_name='$name_esc' AND id!=$id 
             LIMIT 1"
        );

        if (mysqli_num_rows($dup) > 0) {
            $alert = "Brand already exists";
        } else {

            if ($id > 0) {
                mysqli_query(
                    $conn,
                    "UPDATE brands 
                     SET brand_name='$name_esc' 
                     WHERE id=$id"
                );
            } else {
                mysqli_query(
                    $conn,
                    "INSERT INTO brands (brand_name) 
                     VALUES ('$name_esc')"
                );
            }

            header("Location: brands.php");
            exit;
        }
    }
}

/* ================= DELETE ================= */
if (isset($_GET['delete'])) {
    mysqli_query(
        $conn,
        "DELETE FROM brands WHERE id=".(int)$_GET['delete']
    );
    header("Location: brands.php");
    exit;
}

/* ================= EDIT ================= */
$edit = null;
if (isset($_GET['edit'])) {
    $edit = mysqli_fetch_assoc(
        mysqli_query(
            $conn,
            "SELECT * FROM brands WHERE id=".(int)$_GET['edit']
        )
    );
}

/* ================= TOTAL ================= */
$total = mysqli_fetch_row(
    mysqli_query($conn,"SELECT COUNT(*) FROM brands WHERE $where")
)[0];

$pages = max(1, ceil($total / $limit));

/* ================= FETCH ================= */
$res = mysqli_query(
    $conn,
    "SELECT * FROM brands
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
            <span>BRANDS</span>
            <span>Total: <?= $total ?></span>
        </div>

        <!-- SEARCH -->
        <div class="search-bar">
            <form class="d-flex gap-2">
                <input type="text"
                       name="q"
                       class="form-control"
                       placeholder="Search brand"
                       value="<?= htmlspecialchars($search) ?>">
                <button class="btn btn-accent">Search</button>
            </form>
        </div>

        <table class="table table-bordered">
            <thead>
                <tr>
                    <th width="80">ID</th>
                    <th>Brand Name</th>
                    <th width="160">Action</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($total == 0): ?>
                <tr><td colspan="3" class="text-center">No brands</td></tr>
            <?php endif; ?>

            <?php while ($b = mysqli_fetch_assoc($res)): ?>
                <tr>
                    <td><?= $b['id'] ?></td>
                    <td><?= htmlspecialchars($b['brand_name']) ?></td>
                    <td>
                        <a href="?edit=<?= $b['id'] ?>" class="btn btn-warning btn-sm">Edit</a>
                        <a href="?delete=<?= $b['id'] ?>"
                           class="btn btn-danger btn-sm"
                           onclick="return confirm('Delete brand?')">Del</a>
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
        <div class="box-header"><?= $edit ? 'EDIT' : 'ADD' ?> BRAND</div>

        <?php if ($alert): ?>
            <script>alert("<?= $alert ?>");</script>
        <?php endif; ?>

        <form method="post" class="mt-3">
            <input type="hidden" name="id" value="<?= $edit['id'] ?? '' ?>">

            <label>Brand Name *</label>
            <input type="text"
                   name="brand_name"
                   class="form-control mb-3"
                   value="<?= htmlspecialchars($edit['brand_name'] ?? '') ?>"
                   required>

            <button class="btn btn-accent w-100">
                <?= $edit ? 'UPDATE' : 'SAVE' ?>
            </button>

            <?php if ($edit): ?>
                <a href="brands.php" class="btn btn-secondary w-100 mt-2">Cancel</a>
            <?php endif; ?>
        </form>
    </div>

</div>
</div>
