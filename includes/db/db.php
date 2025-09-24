<?php
$servername = "localhost";
$username = "root";
$password = ""; 
$dbname = "shopping";


$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("فشل الاتصال بقاعدة البيانات: " . $conn->connect_error);
}
?>
