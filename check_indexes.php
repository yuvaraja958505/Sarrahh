<?php
require 'includes/db.php';
$res = $conn->query("SHOW INDEX FROM customers");
while ($row = $res->fetch_assoc()) {
    echo "Table: " . $row['Table'] . ", Non_unique: " . $row['Non_unique'] . ", Key_name: " . $row['Key_name'] . ", Column_name: " . $row['Column_name'] . "\n";
}
?>
