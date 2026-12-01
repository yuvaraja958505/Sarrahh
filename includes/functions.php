
<?php
include_once "db.php";

function checkLogin($username, $password) {
    global $conn;

    // Sanitize inputs
    $username = $conn->real_escape_string($username);
    // Assuming passwords are stored as MD5 hashes (change if needed)
    $password = md5($password);

    $sql = "SELECT * FROM users WHERE username = '$username' AND password = '$password' LIMIT 1";
    $result = $conn->query($sql);

    if ($result && $result->num_rows === 1) {
        return $result->fetch_assoc();
    } else {
        return false;
    }
}
?>
