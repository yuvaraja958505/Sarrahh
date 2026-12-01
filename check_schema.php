<?php
require 'includes/db.php';
$res = $conn->query("DESCRIBE customers");
while ($row = $res->fetch_assoc()) {
    print_r($row);
}
?>
