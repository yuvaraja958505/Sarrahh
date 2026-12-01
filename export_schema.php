<?php
require 'includes/db.php';
$res = $conn->query("SHOW CREATE TABLE customers");
$row = $res->fetch_assoc();
file_put_contents('customers_schema.txt', $row['Create Table']);
echo "Schema written to customers_schema.txt";
?>
