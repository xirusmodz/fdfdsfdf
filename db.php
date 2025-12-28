<?php
$host = "mysql-saurabhxmodpanel.alwaysdata.net";
$user = "442853_shashi";
$pass = "shashi@123";
$dbname = "saurabhxmodpanel_shashi";

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
