<?php
$host   = "localhost";
$dbname = "cattle_healthcare";
$dbuser = "root";
$dbpass = "";

$conn = new mysqli($host, $dbuser, $dbpass, $dbname);
if ($conn->connect_error) {
    die("<h3 style='color:red;font-family:sans-serif;padding:20px'>
        Database connection failed: " . htmlspecialchars($conn->connect_error) . "
    </h3>");
}
$conn->set_charset("utf8mb4");