<?php
require 'includes/db.php';
$res = $conn->query("SHOW CREATE TABLE customers");
$row = $res->fetch_assoc();
echo $row['Create Table'];
?>
